<?php

require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Register';

if ($auth->isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        $result = $auth->register($name, $email, $password);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <div class="row">
            <div class="col">
                <div class="card" style="max-width: 500px; margin: 0 auto;">
                    <div class="card-title">Create Account</div>
                    <div class="card-subtitle">Join GadgetHub and start shopping</div>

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
                        <p style="text-align: center; margin-top: 20px;">
                            <a href="<?php echo SITE_URL; ?>/user/login.php" class="btn btn-primary">Go to Login</a>
                        </p>
                    <?php else : ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="name">Full Name</label>
                                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label for="email">Email Address</label>
                                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>

                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" id="password" name="password" required>
                            </div>

                            <div class="form-group">
                                <label for="confirm_password">Confirm Password</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>

                            <button type="submit" class="btn btn-primary btn-block">Register</button>
                        </form>

                        <p style="text-align: center; margin-top: 20px; font-size: 14px;">
                            Already have an account?
                            <a href="<?php echo SITE_URL; ?>/user/login.php" style="color: var(--primary-color); text-decoration: none;">Login here</a>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
