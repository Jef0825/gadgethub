<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireAdmin();
$page_title = 'Manage Users';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $user_id = intval($_POST['user_id'] ?? 0);

        if ($user_id > 0 && $user_id != $_SESSION['user_id']) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param('i', $user_id);

            if ($db->execute($stmt)) {
                $success = 'User deleted successfully';
            } else {
                $error = 'Failed to delete user';
            }
            $db->closeStatement($stmt);
        } else {
            $error = 'Cannot delete your own account';
        }
    } elseif ($action === 'change_role') {
        $user_id = intval($_POST['user_id'] ?? 0);
        $role = $_POST['role'] ?? 'user';

        if (in_array($role, ['user', 'admin']) && $user_id > 0) {
            $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->bind_param('si', $role, $user_id);

            if ($db->execute($stmt)) {
                $success = 'User role updated';
            } else {
                $error = 'Failed to update user role';
            }
            $db->closeStatement($stmt);
        }
    }
}

$stmt = $db->prepare("
    SELECT id, name, email, role, created_at,
           (SELECT COUNT(*) FROM orders WHERE user_id = users.id) as order_count
    FROM users
    ORDER BY created_at DESC
");
$db->execute($stmt);
$users = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Manage Users</h1>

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

        <div class="card">
            <?php if (empty($users)) : ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👥</div>
                    <h3>No users</h3>
                    <p>No users registered yet</p>
                </div>
            <?php else : ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Orders</th>
                            <th>Joined</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user) : ?>
                            <tr>
                                <td><?php echo htmlspecialchars($user['name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="change_role">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="role" onchange="this.form.submit();" style="padding: 5px; border-radius: 4px; border: 1px solid var(--border-color);">
                                            <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                            <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </form>
                                </td>
                                <td><?php echo $user['order_count']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']) : ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?');">Delete</button>
                                        </form>
                                    <?php else : ?>
                                        <span class="badge badge-primary">You</span>
                                    <?php endif; ?>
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
