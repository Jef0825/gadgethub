<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireLogin();
$page_title = 'Order Confirmation';

$user_id = $_SESSION['user_id'];
$order_id = intval($_GET['order_id'] ?? 0);

if ($order_id === 0) {
    header('Location: ' . SITE_URL . '/user/orders.php');
    exit;
}

$stmt = $db->prepare("
    SELECT o.*, u.name, u.email
    FROM orders o
    JOIN users u ON o.user_id = u.id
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
        <div class="row">
            <div class="col">
                <div class="card" style="max-width: 600px; margin: 0 auto; text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 20px;">✓</div>
                    <div class="card-title">Order Confirmed!</div>
                    <p style="color: var(--neutral-gray); margin-bottom: 20px;">Thank you for your purchase. Your order has been received and will be processed shortly.</p>

                    <div style="background-color: var(--neutral-light); padding: 20px; border-radius: 4px; margin-bottom: 20px; text-align: left;">
                        <h3 style="margin-bottom: 15px;">Order Details</h3>
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; font-size: 14px;">
                            <div>
                                <span style="color: var(--neutral-gray);">Order ID:</span><br>
                                <strong>#<?php echo $order_id; ?></strong>
                            </div>
                            <div>
                                <span style="color: var(--neutral-gray);">Order Date:</span><br>
                                <strong><?php echo date('M d, Y', strtotime($order['created_at'])); ?></strong>
                            </div>
                            <div>
                                <span style="color: var(--neutral-gray);">Status:</span><br>
                                <strong><span class="badge badge-primary"><?php echo ucfirst($order['status']); ?></span></strong>
                            </div>
                            <div>
                                <span style="color: var(--neutral-gray);">Total:</span><br>
                                <strong style="color: var(--primary-color); font-size: 16px;">$<?php echo number_format($order['total_price'], 2); ?></strong>
                            </div>
                        </div>
                    </div>

                    <div style="background-color: var(--neutral-light); padding: 20px; border-radius: 4px; margin-bottom: 20px; text-align: left;">
                        <h3 style="margin-bottom: 15px;">Items</h3>
                        <table class="table" style="margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="background-color: var(--neutral-light); padding: 20px; border-radius: 4px; margin-bottom: 20px; text-align: left;">
                        <h3 style="margin-bottom: 15px;">Shipping Address</h3>
                        <p style="white-space: pre-wrap;"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
                    </div>

                    <p style="color: var(--neutral-gray); font-size: 14px; margin-bottom: 20px;">A confirmation email has been sent to <strong><?php echo htmlspecialchars($order['email']); ?></strong></p>

                    <a href="<?php echo SITE_URL; ?>/user/orders.php" class="btn btn-primary">View All Orders</a>
                    <a href="<?php echo SITE_URL; ?>/user/browse.php" class="btn btn-outline-primary" style="margin-left: 10px;">Continue Shopping</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
