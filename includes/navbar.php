<?php

require_once __DIR__ . '/../includes/auth.php';

$is_logged_in = $auth->isLoggedIn();
$current_user = $auth->getCurrentUser();
$is_admin = $auth->isAdmin();

?>

<nav class="navbar">
    <div class="navbar-container">
        <div class="navbar-brand">
            <a href="<?php echo SITE_URL; ?>/index.php" class="logo">
                <span class="logo-text">GadgetHub</span>
            </a>
        </div>

        <button class="navbar-toggle" id="navbarToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="navbar-menu" id="navbarMenu">
            <div class="navbar-left">
                <a href="<?php echo SITE_URL; ?>/index.php" class="nav-link">Home</a>
                <a href="<?php echo SITE_URL; ?>/user/browse.php" class="nav-link">Shop</a>
            </div>

            <div class="navbar-right">
                <?php if ($is_logged_in) : ?>
                    <?php if ($is_admin) : ?>
                        <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="nav-link admin-link">Admin</a>
                    <?php endif; ?>

                    <a href="<?php echo SITE_URL; ?>/user/cart.php" class="nav-link cart-link">
                        <span class="cart-icon">🛒</span>
                        <span id="cart-count">0</span>
                    </a>

                    <div class="nav-user-menu">
                        <button class="nav-link user-menu-toggle" id="userMenuToggle">
                            <span class="user-icon">👤</span>
                            <?php echo htmlspecialchars($current_user['name']); ?>
                        </button>
                        <div class="dropdown-menu" id="userDropdown">
                            <a href="<?php echo SITE_URL; ?>/user/profile.php" class="dropdown-item">Profile</a>
                            <a href="<?php echo SITE_URL; ?>/user/orders.php" class="dropdown-item">My Orders</a>
                            <a href="<?php echo SITE_URL; ?>/user/logout.php" class="dropdown-item">Logout</a>
                        </div>
                    </div>
                <?php else : ?>
                    <a href="<?php echo SITE_URL; ?>/user/login.php" class="nav-link">Login</a>
                    <a href="<?php echo SITE_URL; ?>/user/register.php" class="nav-link btn-primary">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<script>
    document.getElementById('navbarToggle').addEventListener('click', function() {
        document.getElementById('navbarMenu').classList.toggle('active');
    });

    document.getElementById('userMenuToggle')?.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('userDropdown').classList.toggle('active');
    });

    document.addEventListener('click', function(event) {
        const userMenu = document.querySelector('.nav-user-menu');
        if (userMenu && !userMenu.contains(event.target)) {
            document.getElementById('userDropdown')?.classList.remove('active');
        }
    });

    function updateCartCount() {
        fetch('<?php echo SITE_URL; ?>/api/get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const cartCount = document.getElementById('cart-count');
                if (cartCount) {
                    cartCount.textContent = data.count || 0;
                }
            })
            .catch(error => console.error('Error:', error));
    }

    if (document.getElementById('cart-count')) {
        updateCartCount();
        window.addEventListener('cart-updated', updateCartCount);
    }
</script>
