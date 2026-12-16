<?php
require_once 'db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$s->execute([$id, current_user()['id']]);
$order = $s->fetch(PDO::FETCH_ASSOC);
if (!$order) { header('Location: my_orders.php'); exit; }

$title = 'Order Placed';
require 'header.php';
?>
<div class="center">
    <h1>🎉 Order placed successfully!</h1>
    <p>Your order number is <strong>#<?= $order['id'] ?></strong> &middot; Total <strong><?= money($order['total']) ?></strong> (<?= e($order['payment_method']) ?>)</p>
    <p><a class="btn" href="my_orders.php">View My Orders</a> &nbsp; <a href="index.php">Continue shopping</a></p>
</div>
<?php require 'footer.php'; ?>
