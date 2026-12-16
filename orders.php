<?php
require '_header.php';

$statuses = ['Pending', 'Shipped', 'Delivered', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $new = $_POST['status'] ?? '';
        if ($new === 'Cancelled') {
            // restores stock
            flash(cancel_order($pdo, $id) ? "Order #$id cancelled and stock restored." : 'This order cannot be cancelled.');
        } elseif (in_array($new, $statuses, true)) {
            // UPDATE status (cancelled orders stay cancelled)
            $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND status <> 'Cancelled'")->execute([$new, $id]);
            flash("Order #$id status updated.");
        }
    } elseif ($action === 'delete') {
        // DELETE (order items go too: ON DELETE CASCADE)
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$id]);
        flash("Order #$id deleted.");
    }
    header('Location: orders.php');
    exit;
}

$orders = $pdo->query('SELECT o.*, u.name AS customer, u.email FROM orders o
                       JOIN users u ON u.id = o.user_id ORDER BY o.id DESC')->fetchAll(PDO::FETCH_ASSOC);
$itemStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
?>
<h1>Orders</h1>
<?php if (!$orders): ?><p>No orders yet.</p><?php else: ?>
<table>
    <tr><th>#</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr>
    <?php foreach ($orders as $o):
        $itemStmt->execute([$o['id']]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <tr>
        <td><?= $o['id'] ?><br><span class="muted"><?= e($o['created_at']) ?></span></td>
        <td><?= e($o['customer']) ?><br><span class="muted"><?= e($o['email']) ?> · <?= e($o['phone']) ?></span><br>
            <span class="muted"><?= e($o['shipping_address']) ?></span></td>
        <td><?php foreach ($items as $i): ?><?= e($i['product_name']) ?> &times; <?= $i['qty'] ?><br><?php endforeach; ?></td>
        <td><?= money($o['total']) ?><br><span class="muted"><?= e($o['payment_method']) ?></span></td>
        <td>
            <?php if ($o['status'] === 'Cancelled'): ?>
                <span class="badge cancelled">Cancelled</span>
            <?php else: ?>
            <form method="post" class="inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id" value="<?= $o['id'] ?>">
                <select name="status">
                    <?php foreach ($statuses as $s): ?>
                        <option <?= $s === $o['status'] ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn small" type="submit">Update</button>
            </form>
            <?php endif; ?>
        </td>
        <td>
            <form method="post" class="inline" onsubmit="return confirm('Delete this order permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $o['id'] ?>">
                <button class="btn small danger" type="submit">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</main></body></html>
