<?php
require_once 'db.php';
if (current_user()) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
        flash('Logged in successfully.');

        $next = $_SESSION['after_login'] ?? '';
        unset($_SESSION['after_login']);
        if ($u['role'] === 'admin') {
            header('Location: admin/index.php');
        } elseif (in_array($next, ['checkout.php', 'my_orders.php', 'cart.php'], true)) {
            header('Location: ' . $next);
        } else {
            header('Location: index.php');
        }
        exit;
    }
    $error = 'Invalid email or password.';
}

$title = 'Login';
require 'header.php';
?>
<div class="narrow">
    <h1>Login</h1>
    <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" required></label>
        <label>Password <input type="password" name="password" required></label>
        <button class="btn" type="submit">Login</button>
    </form>
    <p>New here? <a href="register.php">Create an account</a></p>
    <p class="muted">Demo admin: admin@shop.com / admin123</p>
</div>
<?php require 'footer.php'; ?>
