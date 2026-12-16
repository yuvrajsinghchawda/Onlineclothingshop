<?php
require '_header.php';
$users = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS orders
                      FROM users u WHERE u.role = 'customer' ORDER BY u.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<h1>Customers</h1>
<?php if (!$users): ?><p>No customers have registered yet.</p><?php else: ?>
<table>
    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Orders</th><th>Joined</th></tr>
    <?php foreach ($users as $u): ?>
    <tr><td><?= $u['id'] ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td>
        <td><?= e($u['phone']) ?></td><td><?= $u['orders'] ?></td><td><?= e($u['created_at']) ?></td></tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</main></body></html>
