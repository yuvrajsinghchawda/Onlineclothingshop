<?php
require_once __DIR__ . '/../db.php';
if (!is_admin()) { header('Location: ../login.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);

    $s = $pdo->prepare('SELECT image FROM products WHERE id = ?');
    $s->execute([$id]);
    $image = $s->fetchColumn();

    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([$id]);

    if ($stmt->rowCount()) {
        if ($image && is_file(UPLOAD_DIR . basename($image))) unlink(UPLOAD_DIR . basename($image));
        flash('Product deleted.');
    } else {
        flash('Product not found.');
    }
}
header('Location: products.php');
