<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'add') {
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $p = get_product($pdo, $id);
        if ($p && $p['stock'] > 0) {
            $current = $_SESSION['cart'][$id] ?? 0;
            $_SESSION['cart'][$id] = min($p['stock'], $current + $qty);
            flash($p['name'] . ' added to cart.');
        } else {
            flash('This product is not available.');
        }
        $back = ($_POST['back'] ?? '') === 'product' ? 'product.php?id=' . $id : 'index.php';
        header('Location: ' . $back);
        exit;
    }

    if ($action === 'update') {
        $qty = (int)($_POST['qty'] ?? 0);
        $p = get_product($pdo, $id);
        if ($qty <= 0 || !$p) {
            unset($_SESSION['cart'][$id]);
        } else {
            $_SESSION['cart'][$id] = min($qty, $p['stock']);
        }
        flash('Cart updated.');
        header('Location: cart.php');
        exit;
    }

    if ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
        flash('Item removed from cart.');
        header('Location: cart.php');
        exit;
    }
}

$title = 'Your Cart';
require 'header.php';

$rows = [];
$total = 0;
foreach ($_SESSION['cart'] as $pid => $qty) {
    $p = get_product($pdo, $pid);
    if (!$p || $p['stock'] <= 0) { unset($_SESSION['cart'][$pid]); continue; }
    $qty = min($qty, $p['stock']);
    $_SESSION['cart'][$pid] = $qty;
    $line = $p['price'] * $qty;
    $total += $line;
    $rows[] = ['p' => $p, 'qty' => $qty, 'line' => $line];
}
?>
<h1>Your Cart</h1>
<?php if (!$rows): ?>
    <p>Your cart is empty. <a href="index.php">Start shopping</a></p>
<?php else: ?>
<table>
    <tr><th>Product</th><th>Price</th><th>Quantity</th><th>Subtotal</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
        <td><a href="product.php?id=<?= $r['p']['id'] ?>"><?= e($r['p']['name']) ?></a></td>
        <td><?= money($r['p']['price']) ?></td>
        <td>
            <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= $r['p']['id'] ?>">
                <input type="number" name="qty" value="<?= $r['qty'] ?>" min="0" max="<?= $r['p']['stock'] ?>" style="width:65px">
                <button class="btn small" type="submit">Update</button>
            </form>
        </td>
        <td><?= money($r['line']) ?></td>
        <td>
            <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?= $r['p']['id'] ?>">
                <button class="btn small danger" type="submit">Remove</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <tr><td colspan="3" class="right"><strong>Total</strong></td><td colspan="2"><strong><?= money($total) ?></strong></td></tr>
</table>
<p><a href="index.php">&larr; Continue shopping</a> &nbsp; <a class="btn" href="checkout.php">Proceed to Checkout</a></p>
<?php endif; ?>
<?php require 'footer.php'; ?>
