<?php
require '_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    try {
        if ($action === 'add') {
            if ($name === '') { flash('Category name is required.'); }
            else {
                $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
                flash('Category added.');
            }
        } elseif ($action === 'rename') {
            if ($name === '') { flash('Category name is required.'); }
            else {
                $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                flash('Category updated.');
            }
        } elseif ($action === 'delete') {
            $c = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
            $c->execute([$id]);
            if ($c->fetchColumn() > 0) {
                flash('Cannot delete: this category still has products.');
            } else {
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash('Category deleted.');
            }
        }
    } catch (PDOException $ex) {
        flash('A category with this name already exists.');
    }
    header('Location: categories.php');
    exit;
}

$cats = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total
                     FROM categories c ORDER BY c.name')->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Categories</h1>

<form method="post" class="filters">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <input type="text" name="name" placeholder="New category name" required>
    <button class="btn" type="submit">+ Add Category</button>
</form>

<table>
    <tr><th>ID</th><th>Name (edit and press Update)</th><th>Products</th><th>Actions</th></tr>
    <?php foreach ($cats as $c): ?>
    <tr>
        <td><?= $c['id'] ?></td>
        <td>
            <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                <input type="text" name="name" value="<?= e($c['name']) ?>" required>
                <button class="btn small" type="submit">Update</button>
            </form>
        </td>
        <td><?= $c['total'] ?></td>
        <td>
            <form method="post" class="inline" onsubmit="return confirm('Delete this category?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                <button class="btn small danger" type="submit">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</main></body></html>
