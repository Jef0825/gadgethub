<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireAdmin();
$page_title = 'Manage Products';

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $price = floatval($_POST['price'] ?? 0);
        $stock = intval($_POST['stock'] ?? 0);
        $category_id = intval($_POST['category_id'] ?? 0);
        $product_id = intval($_POST['product_id'] ?? 0);

        if (empty($name) || $price <= 0 || $stock < 0 || $category_id <= 0) {
            $error = 'Please fill all required fields correctly';
        } else {
            if ($post_action === 'create') {
                $stmt = $db->prepare("
                    INSERT INTO products (name, description, price, stock, category_id, image)
                    VALUES (?, ?, ?, ?, ?, 'product.jpg')
                ");
                $stmt->bind_param('ssdii', $name, $description, $price, $stock, $category_id);

                if ($db->execute($stmt)) {
                    $success = 'Product created successfully';
                    $action = 'list';
                } else {
                    $error = 'Failed to create product';
                }
                $db->closeStatement($stmt);
            } elseif ($post_action === 'update' && $product_id > 0) {
                $stmt = $db->prepare("
                    UPDATE products SET name = ?, description = ?, price = ?, stock = ?, category_id = ?
                    WHERE id = ?
                ");
                $stmt->bind_param('ssdiii', $name, $description, $price, $stock, $category_id, $product_id);

                if ($db->execute($stmt)) {
                    $success = 'Product updated successfully';
                    $action = 'list';
                } else {
                    $error = 'Failed to update product';
                }
                $db->closeStatement($stmt);
            }
        }
    } elseif ($post_action === 'delete') {
        $product_id = intval($_POST['product_id'] ?? 0);

        if ($product_id > 0) {
            $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param('i', $product_id);

            if ($db->execute($stmt)) {
                $success = 'Product deleted successfully';
            } else {
                $error = 'Failed to delete product';
            }
            $db->closeStatement($stmt);
        }
    }
}

$categories = [];
$stmt = $db->prepare("SELECT id, name FROM categories ORDER BY name");
$db->execute($stmt);
$categories = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$products = [];
$product = null;

if ($action === 'list' || empty($action)) {
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.price, p.stock, p.category_id, c.name as category_name
        FROM products p
        JOIN categories c ON p.category_id = c.id
        ORDER BY p.name
    ");
    $db->execute($stmt);
    $products = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
    $db->closeStatement($stmt);
} elseif ($action === 'edit') {
    $product_id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $db->execute($stmt);
    $product = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);
}

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Manage Products</h1>
            <?php if ($action === 'list' || empty($action)) : ?>
                <a href="?action=create" class="btn btn-primary">+ Add Product</a>
            <?php endif; ?>
        </div>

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

        <?php if ($action === 'create' || $action === 'edit') : ?>
            <div class="card" style="max-width: 600px;">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                    <?php if ($action === 'edit' && $product) : ?>
                        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category *</label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Select a category</option>
                            <?php foreach ($categories as $cat) : ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col">
                            <div class="form-group">
                                <label for="price">Price ($) *</label>
                                <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo $product['price'] ?? ''; ?>">
                            </div>
                        </div>
                        <div class="col">
                            <div class="form-group">
                                <label for="stock">Stock *</label>
                                <input type="number" id="stock" name="stock" min="0" required value="<?php echo $product['stock'] ?? ''; ?>">
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $action === 'edit' ? 'Update Product' : 'Create Product'; ?>
                        </button>
                        <a href="?action=list" class="btn btn-outline-primary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php else : ?>
            <div class="card">
                <?php if (empty($products)) : ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📦</div>
                        <h3>No products yet</h3>
                        <p>Start by adding your first product</p>
                        <a href="?action=create" class="btn btn-primary">Add Product</a>
                    </div>
                <?php else : ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $prod) : ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($prod['name']); ?></td>
                                    <td><?php echo htmlspecialchars($prod['category_name']); ?></td>
                                    <td>$<?php echo number_format($prod['price'], 2); ?></td>
                                    <td>
                                        <span class="badge <?php echo $prod['stock'] < 10 ? 'badge-warning' : 'badge-success'; ?>">
                                            <?php echo $prod['stock']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $prod['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="product_id" value="<?php echo $prod['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?');">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
