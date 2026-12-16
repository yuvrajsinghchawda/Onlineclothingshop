<?php
require '_header.php';

$stats = [
    'Customers' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
    'Products'  => $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'Orders'    => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'Pending'   => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn(),
];
$revenue = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'Cancelled'")->fetchColumn();
$low = $pdo->query('SELECT id, name, stock FROM products WHERE stock <= 5 ORDER BY stock, name')->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Dashboard</h1>
<div class="stats">
    <?php foreach ($stats as $label => $val): ?>
        <div class="stat"><div class="num"><?= (int)$val ?></div><div class="muted"><?= e($label) ?></div></div>
    <?php endforeach; ?>
    <div class="stat"><div class="num"><?= money($revenue) ?></div><div class="muted">Revenue (excl. cancelled)</div></div>
</div>

<h2>Low stock (5 or fewer)</h2>
<?php if (!$low): ?><p>All products are well stocked.</p><?php else: ?>
<table>
    <tr><th>ID</th><th>Product</th><th>Stock</th><th></th></tr>
    <?php foreach ($low as $p): ?>
    <tr><td><?= $p['id'] ?></td><td><?= e($p['name']) ?></td><td><?= $p['stock'] ?></td>
        <td><a class="btn small" href="product_form.php?id=<?= $p['id'] ?>">Restock</a></td></tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</main></body></html>
