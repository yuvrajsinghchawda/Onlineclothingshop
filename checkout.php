<?php
require_once 'db.php';
require_login();

if (!$_SESSION['cart']) {
    header('Location: cart.php');
    exit;
}

function cart_rows($pdo) {
    $rows = []; $total = 0;
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $p = get_product($pdo, $pid);
        if (!$p) continue;
        $line = $p['price'] * $qty;
        $total += $line;
        $rows[] = ['p' => $p, 'qty' => $qty, 'line' => $line];
    }
    return [$rows, $total];
}

$me = current_user();
$u = $pdo->prepare('SELECT phone, address FROM users WHERE id = ?');
$u->execute([$me['id']]);
$profile = $u->fetch(PDO::FETCH_ASSOC) ?: ['phone' => '', 'address' => ''];

$errors = [];
$old = ['phone' => $profile['phone'] ?? '', 'address' => $profile['address'] ?? '', 'payment' => 'COD'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = [
        'phone'   => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'payment' => $_POST['payment'] ?? '',
    ];
    if (!preg_match('/^[0-9+\- ]{10,15}$/', $old['phone'])) $errors[] = 'Enter a valid phone number.';
    if (strlen($old['address']) < 10) $errors[] = 'Enter a complete delivery address.';
    if (!in_array($old['payment'], ['COD', 'Online (demo)'], true)) $errors[] = 'Choose a payment method.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            [$rows, $total] = cart_rows($pdo);

            // Lock rows and re-check stock
            foreach ($rows as $r) {
                $s = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
                $s->execute([$r['p']['id']]);
                if ((int)$s->fetchColumn() < $r['qty']) {
                    throw new Exception('Sorry, "' . $r['p']['name'] . '" does not have enough stock.');
                }
            }

            $pdo->prepare('INSERT INTO orders (user_id, total, shipping_address, phone, payment_method) VALUES (?,?,?,?,?)')
                ->execute([$me['id'], $total, $old['address'], $old['phone'], $old['payment']]);
            $orderId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, qty, price) VALUES (?,?,?,?,?)');
            $upd = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($rows as $r) {
                $ins->execute([$orderId, $r['p']['id'], $r['p']['name'], $r['qty'], $r['p']['price']]);
                $upd->execute([$r['qty'], $r['p']['id']]);
            }

            // Save address/phone to profile for next time
            $pdo->prepare('UPDATE users SET phone = ?, address = ? WHERE id = ?')
                ->execute([$old['phone'], $old['address'], $me['id']]);

            $pdo->commit();
            $_SESSION['cart'] = [];
            header('Location: order_success.php?id=' . $orderId);
            exit;
        } catch (Exception $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}

$title = 'Checkout';
require 'header.php';
[$rows, $total] = cart_rows($pdo);
?>
<h1>Checkout</h1>
<?php foreach ($errors as $err): ?><div class="msg error"><?= e($err) ?></div><?php endforeach; ?>

<div class="two-col">
    <form method="post" class="form">
        <?= csrf_field() ?>
        <p>Ordering as <strong><?= e($me['name']) ?></strong> (<?= e($me['email']) ?>)</p>
        <label>Phone <input type="text" name="phone" value="<?= e($old['phone']) ?>" required></label>
        <label>Delivery address <textarea name="address" rows="4" required><?= e($old['address']) ?></textarea></label>
        <label>Payment method
            <select name="payment">
                <option value="COD" <?= $old['payment'] === 'COD' ? 'selected' : '' ?>>Cash on Delivery</option>
                <option value="Online (demo)" <?= $old['payment'] === 'Online (demo)' ? 'selected' : '' ?>>Online payment (demo)</option>
            </select>
        </label>
        <button class="btn" type="submit">Place Order</button>
    </form>

    <div class="summary">
        <h3>Order Summary</h3>
        <?php foreach ($rows as $r): ?>
            <p><?= e($r['p']['name']) ?> &times; <?= $r['qty'] ?> <span class="right"><?= money($r['line']) ?></span></p>
        <?php endforeach; ?>
        <hr>
        <p><strong>Total: <?= money($total) ?></strong></p>
    </div>
</div>
<?php require 'footer.php'; ?>
