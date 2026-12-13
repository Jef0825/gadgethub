<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireLogin();
$page_title = 'Checkout';

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT c.quantity, p.id as product_id, p.price
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param('i', $user_id);
$db->execute($stmt);
$cart_items = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

if (empty($cart_items)) {
    header('Location: ' . SITE_URL . '/user/cart.php');
    exit;
}

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

$shipping = 10.00;
$grand_total = $total + $shipping;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = $_POST['shipping_address'] ?? '';

    if (empty($address)) {
        $error = 'Shipping address is required';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO orders (user_id, total_price, shipping_address, status)
                VALUES (?, ?, ?, 'pending')
            ");
            $stmt->bind_param('ids', $user_id, $grand_total, $address);
            if ($db->execute($stmt)) {
                $order_id = $db->lastInsertId();
                $db->closeStatement($stmt);

                foreach ($cart_items as $item) {
                    $stmt = $db->prepare("
                        INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $subtotal = $item['price'] * $item['quantity'];
                    $stmt->bind_param('iiidd', $order_id, $item['product_id'], $item['quantity'], $item['price'], $subtotal);
                    $db->execute($stmt);
                    $db->closeStatement($stmt);

                    $stmt = $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
                    $stmt->bind_param('ii', $item['quantity'], $item['product_id']);
                    $db->execute($stmt);
                    $db->closeStatement($stmt);
                }

                $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
                $stmt->bind_param('i', $user_id);
                $db->execute($stmt);
                $db->closeStatement($stmt);

                header('Location: ' . SITE_URL . '/user/order_confirmation.php?order_id=' . $order_id);
                exit;
            }
        } catch (Exception $e) {
            $error = 'Failed to process order. Please try again.';
            $db->logError('Checkout error: ' . $e->getMessage());
        }
    }
}

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Checkout</h1>

        <?php if ($error) : ?>
            <div class="alert alert-error">
                <span>⚠️</span>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col" style="flex: 2;">
                <div class="card">
                    <div class="card-title">Shipping Address</div>
                    <form method="POST">
                        <div class="form-group">
                            <label for="shipping_address">Enter your shipping address</label>
                            <textarea id="shipping_address" name="shipping_address" required placeholder="123 Main Street, City, State 12345"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Complete Order</button>
                    </form>
                </div>
            </div>

            <div class="col" style="flex: 1;">
                <div class="card">
                    <div class="card-title">Order Summary</div>

                    <div style="margin-bottom: 20px;">
                        <h4 style="margin-bottom: 10px;">Items:</h4>
                        <?php foreach ($cart_items as $item) : ?>
                            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border-color); font-size: 14px;">
                                <span>Qty: <?php echo $item['quantity']; ?> x $<?php echo number_format($item['price'], 2); ?></span>
                                <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                            <span>Subtotal:</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                            <span>Shipping:</span>
                            <span>$<?php echo number_format($shipping, 2); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid var(--border-color); font-weight: 600; font-size: 16px;">
                            <span>Total:</span>
                            <span>$<?php echo number_format($grand_total, 2); ?></span>
                        </div>
                    </div>

                    <a href="<?php echo SITE_URL; ?>/user/cart.php" class="btn btn-outline-primary btn-block">Back to Cart</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
