<?php

require_once __DIR__ . '/database/db_connect.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = 'Home';

$stmt = $db->prepare("SELECT * FROM categories LIMIT 5");
$db->execute($stmt);
$featured_categories = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$stmt = $db->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id ORDER BY RAND() LIMIT 8");
$db->execute($stmt);
$featured_products = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

?>

<?php include __DIR__ . '/includes/header.php'; ?>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <div class="hero">
            <h1>Welcome to GadgetHub</h1>
            <p>Discover the latest gadgets and tech products at unbeatable prices</p>
            <div class="hero-buttons">
                <a href="<?php echo SITE_URL; ?>/user/browse.php" class="btn btn-light">Shop Now</a>
                <?php if (!$auth->isLoggedIn()) : ?>
                    <a href="<?php echo SITE_URL; ?>/user/register.php" class="btn btn-outline">Create Account</a>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-bottom: 60px;">
            <div class="section-title">
                <h2>Featured Categories</h2>
                <p>Browse our popular product categories</p>
            </div>

            <div class="grid grid-4">
                <?php foreach ($featured_categories as $cat) : ?>
                    <a href="<?php echo SITE_URL; ?>/user/browse.php?category=<?php echo $cat['id']; ?>" class="product-card" style="text-decoration: none; display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 200px; cursor: pointer; background: linear-gradient(135deg, #f5f5f5, #e0e0e0);">
                        <div style="font-size: 48px; margin-bottom: 15px;"><?php echo substr($cat['name'], 0, 1); ?></div>
                        <div style="font-weight: 600; color: var(--neutral-dark); text-align: center;"><?php echo htmlspecialchars($cat['name']); ?></div>
                        <div style="font-size: 12px; color: var(--neutral-gray); margin-top: 8px;">Browse →</div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div style="margin-bottom: 60px;">
            <div class="section-title">
                <h2>Featured Products</h2>
                <p>Check out our best-selling gadgets</p>
            </div>

            <div class="grid grid-4">
                <?php foreach ($featured_products as $product) : ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php echo substr($product['category_name'], 0, 1); ?>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?php echo htmlspecialchars($product['category_name']); ?></div>
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-description"><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 80)); ?></div>
                            <div class="product-footer">
                                <div class="product-price">$<?php echo number_format($product['price'], 2); ?></div>
                                <?php if ($product['stock'] > 0) : ?>
                                    <button class="btn-add-cart" onclick="<?php echo $auth->isLoggedIn() ? "addToCart({$product['id']}, '" . htmlspecialchars($product['name']) . "')" : "window.location.href='" . SITE_URL . "/user/login.php'"; ?>">
                                        <?php echo $auth->isLoggedIn() ? 'Add' : 'Login'; ?>
                                    </button>
                                <?php else : ?>
                                    <button class="btn-add-cart" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: var(--neutral-white); text-align: center; padding: 40px; margin-bottom: 60px;">
            <h2 style="color: var(--neutral-white); margin-bottom: 15px;">Why Shop at GadgetHub?</h2>
            <div class="grid grid-3">
                <div>
                    <div style="font-size: 32px; margin-bottom: 10px;">🚚</div>
                    <strong>Fast Shipping</strong>
                    <p style="margin-top: 8px;">Get your gadgets delivered quickly and safely</p>
                </div>
                <div>
                    <div style="font-size: 32px; margin-bottom: 10px;">💰</div>
                    <strong>Great Prices</strong>
                    <p style="margin-top: 8px;">Competitive pricing on all products</p>
                </div>
                <div>
                    <div style="font-size: 32px; margin-bottom: 10px;">✓</div>
                    <strong>Quality Assured</strong>
                    <p style="margin-top: 8px;">All products guaranteed authentic</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function addToCart(productId, productName) {
    const quantity = prompt('Enter quantity:', '1');
    if (quantity && !isNaN(quantity) && quantity > 0) {
        fetch('<?php echo SITE_URL; ?>/api/add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                quantity: parseInt(quantity)
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast(productName + ' added to cart!', 'success');
                window.dispatchEvent(new Event('cart-updated'));
            } else {
                showToast(data.message || 'Failed to add to cart', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error adding to cart', 'error');
        });
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
