<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireAdmin();
$page_title = 'Manage Categories';

$action = $_GET['action'] ?? 'list';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post_action = $_POST['action'] ?? '';

    if ($post_action === 'create' || $post_action === 'update') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $category_id = intval($_POST['category_id'] ?? 0);

        if (empty($name)) {
            $error = 'Category name is required';
        } else {
            if ($post_action === 'create') {
                $stmt = $db->prepare("INSERT INTO categories (name, description) VALUES (?, ?)");
                $stmt->bind_param('ss', $name, $description);

                if ($db->execute($stmt)) {
                    $success = 'Category created successfully';
                    $action = 'list';
                } else {
                    $error = 'Failed to create category';
                }
                $db->closeStatement($stmt);
            } elseif ($post_action === 'update' && $category_id > 0) {
                $stmt = $db->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
                $stmt->bind_param('ssi', $name, $description, $category_id);

                if ($db->execute($stmt)) {
                    $success = 'Category updated successfully';
                    $action = 'list';
                } else {
                    $error = 'Failed to update category';
                }
                $db->closeStatement($stmt);
            }
        }
    } elseif ($post_action === 'delete') {
        $category_id = intval($_POST['category_id'] ?? 0);

        if ($category_id > 0) {
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
            $stmt->bind_param('i', $category_id);
            $db->execute($stmt);
            $check = $db->getResult($stmt)->fetch_assoc();
            $db->closeStatement($stmt);

            if ($check['count'] > 0) {
                $error = 'Cannot delete category: ' . $check['count'] . ' product(s) linked to this category';
            } else {
                $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->bind_param('i', $category_id);

                if ($db->execute($stmt)) {
                    $success = 'Category deleted successfully';
                } else {
                    $error = 'Failed to delete category';
                }
                $db->closeStatement($stmt);
            }
        }
    }
}

$categories = [];
$category = null;

if ($action === 'list' || empty($action)) {
    $stmt = $db->prepare("SELECT id, name, description FROM categories ORDER BY name");
    $db->execute($stmt);
    $categories = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
    $db->closeStatement($stmt);
} elseif ($action === 'edit') {
    $category_id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param('i', $category_id);
    $db->execute($stmt);
    $category = $db->getResult($stmt)->fetch_assoc();
    $db->closeStatement($stmt);
}

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h1>Manage Categories</h1>
            <?php if ($action === 'list' || empty($action)) : ?>
                <a href="?action=create" class="btn btn-primary">+ Add Category</a>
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
            <div class="card" style="max-width: 500px;">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $action === 'edit' ? 'update' : 'create'; ?>">
                    <?php if ($action === 'edit' && $category) : ?>
                        <input type="hidden" name="category_id" value="<?php echo $category['id']; ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="name">Category Name *</label>
                        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $action === 'edit' ? 'Update Category' : 'Create Category'; ?>
                        </button>
                        <a href="?action=list" class="btn btn-outline-primary">Cancel</a>
                    </div>
                </form>
            </div>
        <?php else : ?>
            <div class="card">
                <?php if (empty($categories)) : ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📁</div>
                        <h3>No categories yet</h3>
                        <p>Create your first category</p>
                        <a href="?action=create" class="btn btn-primary">Add Category</a>
                    </div>
                <?php else : ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $cat) : ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($cat['description'] ?? '', 0, 60)); ?></td>
                                    <td>
                                        <a href="?action=edit&id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this category?');">Delete</button>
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
