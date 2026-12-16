<?php
require_once 'db.php';
$id = (int)($_GET['id'] ?? 0);
$p = get_product($pdo, $id);
if (!$p) {
    flash('Product not found.');
    header('Location: index.php');
    exit;
}
$title = $p['name'];
require 'header.php';
?>
<p><a href="index.php">&larr; Back to shop</a></p>
<div class="two-col">
    <div class="thumb big"><?= product_image($p) ?></div>
    <div>
        <h1><?= e($p['name']) ?></h1>
        <p class="muted">Category: <?= e($p['category']) ?></p>
        <p class="price large"><?= money($p['price']) ?></p>
        <p><?= nl2br(e($p['description'])) ?></p>

        <?php if ($p['stock'] > 0): ?>
            <p class="<?= $p['stock'] <= 5 ? 'out' : 'muted' ?>">
                <?= $p['stock'] <= 5 ? 'Hurry! Only ' . $p['stock'] . ' left' : 'In stock' ?>
            </p>
            <form method="post" action="cart.php">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="id" value="<?= $p['id'] ?>">
                <input type="hidden" name="back" value="product">
                <label>Quantity
                    <input type="number" name="qty" value="1" min="1" max="<?= $p['stock'] ?>" style="width:70px">
                </label>
                <button class="btn" type="submit">Add to Cart</button>
            </form>
        <?php else: ?>
            <p class="out">Out of stock</p>
        <?php endif; ?>
    </div>
</div>
<?php require 'footer.php'; ?>
