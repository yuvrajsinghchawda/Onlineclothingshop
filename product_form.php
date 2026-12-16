<?php
require '_header.php';

function save_image(array $file, array &$errors) {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $errors[] = 'Image upload failed.'; return null; }
    if ($file['size'] > 2 * 1024 * 1024) { $errors[] = 'Image must be smaller than 2 MB.'; return null; }

    $info = @getimagesize($file['tmp_name']);
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($allowed[$info[2]])) { $errors[] = 'Only JPG, PNG or WEBP images are allowed.'; return null; }

    $name = bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $errors[] = 'Could not save the image. Check that the uploads folder is writable.';
        return null;
    }
    return $name;
}

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$errors = [];
$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$p = ['category_id' => $categories[0]['id'] ?? 0, 'name' => '', 'description' => '', 'price' => '', 'stock' => 0, 'image' => null, 'category' => ''];

if ($id) {
    $existing = get_product($pdo, $id);
    if (!$existing) { flash('Product not found.'); header('Location: products.php'); exit; }
    $p = $existing;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $oldImage = $p['image'];
    $p['category_id'] = (int)($_POST['category_id'] ?? 0);
    $p['name'] = trim($_POST['name'] ?? '');
    $p['description'] = trim($_POST['description'] ?? '');
    $p['price'] = $_POST['price'] ?? '';
    $p['stock'] = (int)($_POST['stock'] ?? 0);

    $catIds = array_column($categories, 'id');
    if ($p['name'] === '') $errors[] = 'Product name is required.';
    if (!in_array($p['category_id'], array_map('intval', $catIds), true)) $errors[] = 'Choose a valid category.';
    if (!is_numeric($p['price']) || $p['price'] <= 0) $errors[] = 'Enter a valid price.';
    if ($p['stock'] < 0) $errors[] = 'Stock cannot be negative.';

    $newImage = save_image($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE], $errors);

    if (!$errors) {
        $image = $newImage ?: $oldImage;
        $vals = [$p['category_id'], $p['name'], $p['description'], $p['price'], $p['stock'], $image];
        if ($id) {
            // UPDATE
            $vals[] = $id;
            $pdo->prepare('UPDATE products SET category_id=?, name=?, description=?, price=?, stock=?, image=? WHERE id=?')->execute($vals);
            if ($newImage && $oldImage && is_file(UPLOAD_DIR . basename($oldImage))) {
                unlink(UPLOAD_DIR . basename($oldImage));
            }
            flash('Product updated successfully.');
        } else {
            // INSERT
            $pdo->prepare('INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?,?,?,?,?,?)')->execute($vals);
            flash('Product added successfully.');
        }
        header('Location: products.php');
        exit;
    } elseif ($newImage) {
        unlink(UPLOAD_DIR . $newImage); // validation failed, discard the upload
    }
}
?>
<h1><?= $id ? 'Edit Product #' . $id : 'Add Product' ?></h1>
<?php foreach ($errors as $err): ?><div class="msg error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <label>Name <input type="text" name="name" value="<?= e($p['name']) ?>" required></label>
    <label>Category
        <select name="category_id">
            <?php foreach ($categories as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $p['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Price (₹) <input type="number" step="0.01" min="0.01" name="price" value="<?= e($p['price']) ?>" required></label>
    <label>Stock <input type="number" min="0" name="stock" value="<?= e($p['stock']) ?>" required></label>
    <label>Description <textarea name="description" rows="4"><?= e($p['description']) ?></textarea></label>
    <label>Image (JPG/PNG/WEBP, max 2 MB)
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if ($id && $p['image']): ?>
        <p class="muted">Current image:</p>
        <div class="thumb tiny"><?= product_image($p, '../') ?></div>
    <?php endif; ?>
    <button class="btn" type="submit"><?= $id ? 'Update Product' : 'Add Product' ?></button>
    <a href="products.php">Cancel</a>
</form>
</main></body></html>
