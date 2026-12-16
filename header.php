<?php
require_once __DIR__ . '/db.php';
$cartCount = array_sum($_SESSION['cart']);
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$me = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Online Shopping') ?> | ShopEasy</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="nav">
    <a class="brand" href="index.php">🛒 ShopEasy</a>
    <div>
        <a href="index.php">Shop</a>
        <a href="cart.php">Cart (<?= $cartCount ?>)</a>
        <?php if ($me): ?>
            <a href="my_orders.php">My Orders</a>
            <?php if (is_admin()): ?><a href="admin/index.php">Admin</a><?php endif; ?>
            <a href="logout.php">Logout (<?= e($me['name']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
<?php if ($flash): ?><div class="msg"><?= e($flash) ?></div><?php endif; ?>
