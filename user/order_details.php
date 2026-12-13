<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireLogin();
$page_title = 'Order Details';

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);

$stmt = $db->prepare("
    SELECT o.id, o.total_price, o.status, o.created_at, o.shipping_address
    FROM orders o
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->bind_param('ii', $order_id, $user_id);
$db->execute($stmt);
$order = $db->getResult($stmt)->fetch_assoc();
$db->closeStatement($stmt);

if (!$order) {
    header('Location: ' . SITE_URL . '/user/orders.php');
    exit;
}

$stmt = $db->prepare("
    SELECT oi.*, p.name as product_name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");
$stmt->bind_param('i', $order_id);
$db->execute($stmt);
$items = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <div style="margin-bottom: 30px;">
            <a href="<?php echo SITE_URL; ?>/user/orders.php" style="color: var(--primary-color); text-decoration: none;">← Back to Orders</a>
        </div>

        <h1 style="margin-bottom: 30px;">Order #<?php echo $order_id; ?></h1>

        <div class="row">
            <div class="col" style="flex: 2;">
                <div class="card">
                    <div class="card-title">Order Items</div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item) : ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>$<?php echo number_format($item['unit_price'], 2); ?></td>
                                    <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="col" style="flex: 1;">
                <div class="card">
                    <div class="card-title">Order Information</div>

                    <div style="margin-bottom: 20px;">
                        <div style="margin-bottom: 15px;">
                            <span style="color: var(--neutral-gray); font-size: 12px; text-transform: uppercase;">Order Date</span><br>
                            <strong><?php echo date('M d, Y H:i', strtotime($order['created_at'])); ?></strong>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <span style="color: var(--neutral-gray); font-size: 12px; text-transform: uppercase;">Status</span><br>
                            <span class="badge badge-<?php
                                echo match($order['status']) {
                                    'pending' => 'warning',
                                    'processing' => 'primary',
                                    'shipped' => 'info',
                                    'delivered' => 'success',
                                    'cancelled' => 'danger',
                                    default => 'primary'
                                };
                            ?>">
                                <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <span style="color: var(--neutral-gray); font-size: 12px; text-transform: uppercase;">Shipping Address</span><br>
                            <p style="white-space: pre-wrap; margin: 5px 0 0 0;"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                        </div>
                    </div>

                    <div style="padding-top: 20px; border-top: 1px solid var(--border-color);">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($order['total_price'] - 10, 2); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                            <span>Shipping:</span>
                            <span>$10.00</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-weight: 600; font-size: 16px;">
                            <span>Total:</span>
                            <span style="color: var(--primary-color);">$<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
