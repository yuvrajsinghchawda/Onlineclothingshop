<?php
require_once 'db.php';
if (current_user()) { header('Location: index.php'); exit; }

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $old = [
        'name'  => trim($_POST['name'] ?? ''),
        'email' => strtolower(trim($_POST['email'] ?? '')),
        'phone' => trim($_POST['phone'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if ($old['name'] === '') $errors[] = 'Name is required.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\- ]{10,15}$/', $old['phone'])) $errors[] = 'Enter a valid phone number.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $chk->execute([$old['email']]);
        if ($chk->fetch()) {
            $errors[] = 'This email is already registered. Try logging in.';
        }
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO users (name, email, password, phone) VALUES (?,?,?,?)')
            ->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT), $old['phone'] ?: null]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $old['name'], 'email' => $old['email'], 'role' => 'customer'];
        flash('Welcome, ' . $old['name'] . '! Your account has been created.');
        header('Location: index.php');
        exit;
    }
}

$title = 'Register';
require 'header.php';
?>
<div class="narrow">
    <h1>Create Account</h1>
    <?php foreach ($errors as $err): ?><div class="msg error"><?= e($err) ?></div><?php endforeach; ?>
    <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Full name <input type="text" name="name" value="<?= e($old['name']) ?>" required></label>
        <label>Email <input type="email" name="email" value="<?= e($old['email']) ?>" required></label>
        <label>Phone (optional) <input type="text" name="phone" value="<?= e($old['phone']) ?>"></label>
        <label>Password <input type="password" name="password" required></label>
        <label>Confirm password <input type="password" name="confirm" required></label>
        <button class="btn" type="submit">Register</button>
    </form>
    <p>Already have an account? <a href="login.php">Login</a></p>
</div>
<?php require 'footer.php'; ?>
