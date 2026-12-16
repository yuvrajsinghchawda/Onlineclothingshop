<?php
require_once __DIR__ . '/../db.php';
if (!is_admin()) {
    flash('Admin access only. Please login as admin.');
    header('Location: ../login.php');
    exit;
}
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin | ShopEasy</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<nav class="nav admin">
    <a class="brand" href="index.php">ShopEasy Admin</a>
    <div>
        <a href="index.php">Dashboard</a>
        <a href="categories.php">Categories</a>
        <a href="products.php">Products</a>
        <a href="orders.php">Orders</a>
        <a href="users.php">Customers</a>
        <a href="../index.php">View Store</a>
        <a href="../logout.php">Logout</a>
    </div>
</nav>
<main class="container">
<?php if ($flash): ?><div class="msg"><?= e($flash) ?></div><?php endif; ?>
