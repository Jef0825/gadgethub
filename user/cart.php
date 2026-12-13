<?php

require_once __DIR__ . '/../database/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';

$auth->requireLogin();
$page_title = 'Shopping Cart';

$user_id = $_SESSION['user_id'];

$stmt = $db->prepare("
    SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.stock
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
    ORDER BY c.added_at DESC
");
$stmt->bind_param('i', $user_id);
$db->execute($stmt);
$cart_items = $db->getResult($stmt)->fetch_all(MYSQLI_ASSOC);
$db->closeStatement($stmt);

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

?>

<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrapper">
    <div class="page-container">
        <h1 style="margin-bottom: 30px;">Shopping Cart</h1>

        <?php if (empty($cart_items)) : ?>
            <div class="empty-state">
                <div class="empty-state-icon">🛒</div>
                <h3>Your cart is empty</h3>
                <p>Add some gadgets to get started!</p>
                <a href="<?php echo SITE_URL; ?>/user/browse.php" class="btn btn-primary">Continue Shopping</a>
            </div>
        <?php else : ?>
            <div class="row">
                <div class="col" style="flex: 2;">
                    <div class="card">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item) : ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($item['name']); ?></td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td>
                                            <input type="number" min="1" max="<?php echo $item['stock']; ?>" value="<?php echo $item['quantity']; ?>"
                                                   onchange="updateCartItem(<?php echo $item['id']; ?>, this.value, <?php echo $item['product_id']; ?>)"
                                                   style="width: 60px; padding: 5px; border: 1px solid var(--border-color); border-radius: 4px;">
                                        </td>
                                        <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        <td>
                                            <button class="btn btn-danger btn-sm" onclick="removeFromCart(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')">Remove</button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="col" style="flex: 1;">
                    <div class="card">
                        <div class="card-title">Order Summary</div>
                        <div style="margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <span>Subtotal:</span>
                                <span id="subtotal">$<?php echo number_format($total, 2); ?></span>
                            </div>
                            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                <span>Shipping:</span>
                                <span id="shipping">$10.00</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding-top: 10px; border-top: 1px solid var(--border-color); font-weight: 600; font-size: 18px;">
                                <span>Total:</span>
                                <span id="total">$<?php echo number_format($total + 10, 2); ?></span>
                            </div>
                        </div>
                        <a href="<?php echo SITE_URL; ?>/user/checkout.php" class="btn btn-primary btn-block">Proceed to Checkout</a>
                        <a href="<?php echo SITE_URL; ?>/user/browse.php" class="btn btn-outline-primary btn-block" style="margin-top: 10px;">Continue Shopping</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function updateCartItem(cartId, quantity, productId) {
    quantity = parseInt(quantity);
    if (quantity < 1) {
        removeFromCart(cartId, '');
        return;
    }

    fetch('<?php echo SITE_URL; ?>/api/update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            cart_id: cartId,
            quantity: quantity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            showToast(data.message || 'Failed to update cart', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('Error updating cart', 'error');
    });
}

function removeFromCart(cartId, productName) {
    if (confirm('Remove this item from cart?')) {
        fetch('<?php echo SITE_URL; ?>/api/remove_from_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                cart_id: cartId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Item removed from cart', 'success');
                window.dispatchEvent(new Event('cart-updated'));
                location.reload();
            } else {
                showToast(data.message || 'Failed to remove item', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('Error removing from cart', 'error');
        });
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
