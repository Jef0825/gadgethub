<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireAdmin();
$page_title = 'Admin Dashboard';

$stmt = $db->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'user'");
$db->execute($stmt);
$user_count = $db->getResult($stmt)->fetch_assoc()['count'];
$db->closeStatement($stmt);

$stmt = $db->prepare("SELECT COUNT(*) as count FROM products");
$db->execute($stmt);
$product_count = $db->getResult($stmt)->fetch_assoc()['count'];
$db->closeStatement($stmt);

$stmt = $db->prepare("SELECT SUM(total_price) as total FROM orders WHERE status = 'delivered'");
$db->execute($stmt);
$total_sales = $db->getResult($stmt)->fetch_assoc()['total'] ?? 0;
$db->closeStatement($stmt);

$stmt = $db->prepare("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
$db->execute($stmt);
$pending_orders = $db->getResult($stmt)->fetch_assoc()['count'];
$db->closeStatement($stmt);

$stmt = $db->prepare("
    SELECT COUNT(*) as count FROM products
    WHERE stock < 10
");
$db->execute($stmt);
$low_stock = $db->getResult($stmt)->fetch_assoc()['count'];
$db->closeStatement($stmt);

$stmt = $db->prepare("
    SELECT p.id, p.name, p.stock
    FROM products p
    WHERE p.stock < 10
    ORDER BY p.stock ASC
    LIMIT 5
");
$db->execute($stmt);
$low_stock_products = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$stmt = $db->prepare("
    SELECT o.id, o.total_price, o.created_at, u.name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.status = 'pending'
    ORDER BY o.created_at DESC
    LIMIT 5
");
$db->execute($stmt);
$recent_orders = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Admin Dashboard</h1>

        <div class="row" style="margin-bottom: 30px;">
            <div class="col" style="flex: 0 0 calc(25% - 15px);">
                <div class="card" style="text-align: center;">
                    <div style="font-size: 28px; color: var(--primary-color); font-weight: 700; margin-bottom: 10px;"><?php echo $user_count; ?></div>
                    <div style="color: var(--neutral-gray); font-size: 14px;">Total Users</div>
                </div>
            </div>
            <div class="col" style="flex: 0 0 calc(25% - 15px);">
                <div class="card" style="text-align: center;">
                    <div style="font-size: 28px; color: var(--secondary-color); font-weight: 700; margin-bottom: 10px;"><?php echo $product_count; ?></div>
                    <div style="color: var(--neutral-gray); font-size: 14px;">Total Products</div>
                </div>
            </div>
            <div class="col" style="flex: 0 0 calc(25% - 15px);">
                <div class="card" style="text-align: center;">
                    <div style="font-size: 28px; color: var(--success-color); font-weight: 700; margin-bottom: 10px;">$<?php echo number_format($total_sales, 2); ?></div>
                    <div style="color: var(--neutral-gray); font-size: 14px;">Total Sales</div>
                </div>
            </div>
            <div class="col" style="flex: 0 0 calc(25% - 15px);">
                <div class="card" style="text-align: center;">
                    <div style="font-size: 28px; color: var(--warning-color); font-weight: 700; margin-bottom: 10px;"><?php echo $pending_orders; ?></div>
                    <div style="color: var(--neutral-gray); font-size: 14px;">Pending Orders</div>
                </div>
            </div>
        </div>

        <div class="row" style="margin-bottom: 30px;">
            <div class="col" style="flex: 0 0 calc(50% - 10px);">
                <div class="card">
                    <div class="card-title">⚠️ Low Stock Alert</div>
                    <div class="card-subtitle"><?php echo $low_stock; ?> products with stock below 10</div>
                    <?php if (empty($low_stock_products)) : ?>
                        <p style="color: var(--neutral-gray); text-align: center; padding: 20px 0;">All products have healthy stock levels</p>
                    <?php else : ?>
                        <table class="table" style="margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Stock</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($low_stock_products as $product) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td>
                                            <span class="badge badge-warning"><?php echo $product['stock']; ?> units</span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col" style="flex: 0 0 calc(50% - 10px);">
                <div class="card">
                    <div class="card-title">📦 Pending Orders</div>
                    <div class="card-subtitle"><?php echo $pending_orders; ?> orders awaiting processing</div>
                    <?php if (empty($recent_orders)) : ?>
                        <p style="color: var(--neutral-gray); text-align: center; padding: 20px 0;">No pending orders</p>
                    <?php else : ?>
                        <table class="table" style="margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order) : ?>
                                    <tr>
                                        <td>#<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['name']); ?></td>
                                        <td>$<?php echo number_format($order['total_price'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col">
                <div class="card">
                    <div class="card-title">Quick Actions</div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px;">
                        <a href="<?php echo SITE_URL; ?>/admin/products.php" class="btn btn-primary">Manage Products</a>
                        <a href="<?php echo SITE_URL; ?>/admin/orders.php" class="btn btn-primary">View Orders</a>
                        <a href="<?php echo SITE_URL; ?>/admin/categories.php" class="btn btn-primary">Manage Categories</a>
                        <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-primary">Manage Users</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
