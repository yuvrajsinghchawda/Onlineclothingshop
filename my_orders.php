<?php
require_once 'db.php';
require_login();
$me = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'cancel') {
        $id = (int)($_POST['id'] ?? 0);
        flash(cancel_order($pdo, $id, $me['id']) ? "Order #$id cancelled." : 'This order cannot be cancelled.');
    }
    header('Location: my_orders.php');
    exit;
}

$title = 'My Orders';
require 'header.php';

$stmt = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$me['id']]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
?>
<h1>My Orders</h1>
<?php if (!$orders): ?>
    <p>You haven't placed any orders yet. <a href="index.php">Start shopping</a></p>
<?php endif; ?>

<?php foreach ($orders as $o):
    $itemStmt->execute([$o['id']]);
    $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="order-box">
    <div class="order-head">
        <strong>Order #<?= $o['id'] ?></strong>
        <span class="badge <?= strtolower($o['status']) ?>"><?= e($o['status']) ?></span>
        <span class="muted"><?= e($o['created_at']) ?></span>
    </div>
    <table>
        <tr><th>Product</th><th>Qty</th><th>Price</th></tr>
        <?php foreach ($items as $i): ?>
            <tr><td><?= e($i['product_name']) ?></td><td><?= $i['qty'] ?></td><td><?= money($i['price']) ?></td></tr>
        <?php endforeach; ?>
    </table>
    <p>Total: <strong><?= money($o['total']) ?></strong> &middot; <?= e($o['payment_method']) ?><br>
       <span class="muted">Deliver to: <?= e($o['shipping_address']) ?></span></p>
    <?php if ($o['status'] === 'Pending'): ?>
        <form method="post" onsubmit="return confirm('Cancel this order?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="cancel">
            <input type="hidden" name="id" value="<?= $o['id'] ?>">
            <button class="btn small danger" type="submit">Cancel Order</button>
        </form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php require 'footer.php'; ?>
