<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireAdmin();
$page_title = 'Manage Orders';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $order_id = intval($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if ($action === 'update_status' && $order_id > 0 && in_array($status, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'])) {
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $status, $order_id);

        if ($db->execute($stmt)) {
            $success = 'Order status updated';
        } else {
            $error = 'Failed to update order status';
        }
        $db->closeStatement($stmt);
    }
}

$filter_status = $_GET['status'] ?? '';

$query = "
    SELECT o.id, o.total_price, o.status, o.created_at, u.name, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE 1=1
";

if (!empty($filter_status)) {
    $query .= " AND o.status = '" . $db->getConnection()->real_escape_string($filter_status) . "'";
}

$query .= " ORDER BY o.created_at DESC";

$stmt = $db->prepare($query);
$db->execute($stmt);
$orders = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Manage Orders</h1>

        <?php if ($error) : ?>
            <div class="alert alert-error">
                <span>⚠️</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success) : ?>
            <div class="alert alert-success">
                <span>✓</span>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 20px;">
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="?status=" class="btn <?php echo empty($filter_status) ? 'btn-primary' : 'btn-outline-primary'; ?>">All Orders</a>
                <?php foreach ($statuses as $st) : ?>
                    <a href="?status=<?php echo $st; ?>" class="btn <?php echo $filter_status === $st ? 'btn-primary' : 'btn-outline-primary'; ?>">
                        <?php echo ucfirst($st); ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <?php if (empty($orders)) : ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📭</div>
                    <h3>No orders found</h3>
                    <p>No orders match your filter</p>
                </div>
            <?php else : ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order) : ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($order['name']); ?></div>
                                    <small style="color: var(--neutral-gray);"><?php echo htmlspecialchars($order['email']); ?></small>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                <td>$<?php echo number_format($order['total_price'], 2); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="status" onchange="this.form.submit();" style="padding: 5px; border-radius: 4px; border: 1px solid var(--border-color);">
                                            <?php foreach ($statuses as $st) : ?>
                                                <option value="<?php echo $st; ?>" <?php echo $order['status'] === $st ? 'selected' : ''; ?>>
                                                    <?php echo ucfirst($st); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <a href="<?php echo SITE_URL; ?>/user/order_details.php?order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary" target="_blank">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
