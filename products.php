<?php
require '_header.php';
$products = $pdo->query('SELECT p.*, c.name AS category FROM products p
                         JOIN categories c ON c.id = p.category_id ORDER BY p.id')->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Manage Products</h1>
<p><a class="btn" href="product_form.php">+ Add Product</a></p>

<table>
    <tr><th>ID</th><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
    <?php foreach ($products as $p): ?>
    <tr>
        <td><?= $p['id'] ?></td>
        <td><div class="thumb tiny"><?= product_image($p, '../') ?></div></td>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['category']) ?></td>
        <td><?= money($p['price']) ?></td>
        <td><?= $p['stock'] ?></td>
        <td>
            <a class="btn small" href="product_form.php?id=<?= $p['id'] ?>">Edit</a>
            <form class="inline" method="post" action="delete_product.php"
                  onsubmit="return confirm('Delete this product?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <button class="btn small danger" type="submit">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
</main></body></html>
