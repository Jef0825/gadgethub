<?php

require_once __DIR__ . '/../includes/auth.php';

$page_title = 'Login';

if ($auth->isLoggedIn()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $result = $auth->login($email, $password);
    if ($result['success']) {
        header('Location: ' . SITE_URL . '/index.php');
        exit;
    } else {
        $error = $result['message'];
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
                    <div class="card-title">Welcome Back</div>
                    <div class="card-subtitle">Login to your GadgetHub account</div>

                    <?php if ($error) : ?>
                        <div class="alert alert-error">
                            <span>⚠️</span>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                    </form>

                    <p style="text-align: center; margin-top: 20px; font-size: 14px;">
                        Don't have an account?
                        <a href="<?php echo SITE_URL; ?>/user/register.php" style="color: var(--primary-color); text-decoration: none;">Register here</a>
                    </p>

                    <div style="background-color: var(--neutral-light); padding: 15px; border-radius: 4px; margin-top: 20px; font-size: 12px;">
                        <strong>Demo Credentials:</strong><br>
                        Email: admin@gadgethub.com<br>
                        Password: password
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
