<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Shop';

$search = $_GET['search'] ?? '';
$category_id = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'name';
$page = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$offset = ($page - 1) * $per_page;

$query = "SELECT p.*, c.name as category_name FROM products p
          JOIN categories c ON p.category_id = c.id WHERE 1=1";
$count_query = "SELECT COUNT(*) as total FROM products WHERE 1=1";
$params = [];
$types = '';

if (!empty($search)) {
    $search_term = "%$search%";
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $count_query .= " AND (name LIKE ? OR description LIKE ?)";
    $params = [$search_term, $search_term];
    $types = 'ss';
}

if (!empty($category_id)) {
    $category_id = intval($category_id);
    $query .= " AND p.category_id = ?";
    $count_query .= " AND category_id = ?";
    if (!empty($params)) {
        $params[] = $category_id;
        $types .= 'i';
    } else {
        $params = [$category_id];
        $types = 'i';
    }
}

switch ($sort) {
    case 'price_low':
        $query .= " ORDER BY p.price ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY p.price DESC";
        break;
    case 'newest':
        $query .= " ORDER BY p.created_at DESC";
        break;
    default:
        $query .= " ORDER BY p.name ASC";
}

$query .= " LIMIT ? OFFSET ?";
$count_params = $params;
$count_types = $types;

$stmt_count = $db->prepare($count_query);
if (!empty($count_params)) {
    $stmt_count->bind_param($count_types, ...$count_params);
}
$db->execute($stmt_count);
$count_result = $db->getResult($stmt_count);
$count_row = $count_result->fetch_assoc();
$total_products = $count_row['total'];
$total_pages = ceil($total_products / $per_page);
$db->closeStatement($stmt_count);

$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$db->execute($stmt);
$products = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$stmt_cats = $db->prepare("SELECT * FROM categories ORDER BY name");
$db->execute($stmt_cats);
$categories = $db->getResult($stmt_cats)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt_cats);

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Shop Our Gadgets</h1>

        <div class="row" style="margin-bottom: 30px;">
            <div class="col">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 20px;">
                    <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 10px; border: 1px solid var(--border-color); border-radius: 4px; flex: 1; min-width: 200px;">

                    <select name="category" style="padding: 10px; border: 1px solid var(--border-color); border-radius: 4px;">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat) : ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category_id == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="sort" style="padding: 10px; border: 1px solid var(--border-color); border-radius: 4px;">
                        <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                        <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price (Low to High)</option>
                        <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price (High to Low)</option>
                        <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest</option>
                    </select>

                    <button type="submit" class="btn btn-primary">Search</button>
                </form>
            </div>
        </div>

        <?php if (empty($products)) : ?>
            <div class="empty-state">
                <div class="empty-state-icon">🔍</div>
                <h3>No products found</h3>
                <p>Try adjusting your search or filters</p>
                <a href="<?php echo SITE_URL; ?>/user/browse.php" class="btn btn-primary">Clear Filters</a>
            </div>
        <?php else : ?>
            <div class="grid grid-4">
                <?php foreach ($products as $product) : ?>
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
                                    <button class="btn-add-cart" onclick="addToCart(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">Add</button>
                                <?php else : ?>
                                    <button class="btn-add-cart" disabled>Out of Stock</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_pages > 1) : ?>
                <div class="pagination">
                    <?php if ($page > 1) : ?>
                        <a href="?page=1&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo $sort; ?>">First</a>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo $sort; ?>">Previous</a>
                    <?php endif; ?>

                    <?php
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $page + 2);
                    for ($i = $start; $i <= $end; $i++) :
                    ?>
                        <span class="<?php echo $i === $page ? 'active' : ''; ?>">
                            <?php if ($i === $page) : ?>
                                <?php echo $i; ?>
                            <?php else : ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo $sort; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        </span>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages) : ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo $sort; ?>">Next</a>
                        <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo $sort; ?>">Last</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
