<?php
// cart.php - Complete fixed version
require_once 'config/database.php';

// Initialize cart if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update quantities
    if (isset($_POST['update']) && isset($_POST['quantity']) && is_array($_POST['quantity'])) {
        foreach ($_POST['quantity'] as $product_id => $quantity) {
            $product_id = (int)$product_id;
            $quantity = (int)$quantity;
            
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$product_id]);
            } else {
                $_SESSION['cart'][$product_id] = $quantity;
            }
        }
        $_SESSION['cart_message'] = "Cart updated successfully!";
    }
    
    // Remove single item
    if (isset($_POST['remove']) && isset($_POST['remove_id'])) {
        $remove_id = (int)$_POST['remove_id'];
        unset($_SESSION['cart'][$remove_id]);
        $_SESSION['cart_message'] = "Item removed from cart!";
    }
    
    // Clear entire cart
    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
        $_SESSION['cart_message'] = "Cart cleared successfully!";
    }
    
    // Redirect to refresh page
    header("Location: cart.php");
    exit();
}

// Get cart items
$cart_items = [];
$total = 0;
$cart_count = 0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $product_ids = array_keys($_SESSION['cart']);
    $placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
    $stmt->execute($product_ids);
    $products = $stmt->fetchAll();
    
    foreach ($products as $product) {
        $product_id = $product['id'];
        $quantity = isset($_SESSION['cart'][$product_id]) ? (int)$_SESSION['cart'][$product_id] : 0;
        
        if ($quantity > 0) {
            $subtotal = $product['price'] * $quantity;
            $total += $subtotal;
            $cart_count += $quantity;
            
            $cart_items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $subtotal,
                'image' => $product['image'],
                'stock' => $product['stock']
            ];
        }
    }
}

// Get cart message
$cart_message = isset($_SESSION['cart_message']) ? $_SESSION['cart_message'] : '';
unset($_SESSION['cart_message']);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart - ShopHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --secondary: #3f37c9; --dark: #1a1a2e; }
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .cart-container { max-width: 1200px; margin: 50px auto; padding: 0 20px; }
        .cart-header { background: linear-gradient(135deg, var(--dark), var(--primary)); color: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; }
        .cart-table { background: white; border-radius: 15px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .cart-item { border-bottom: 1px solid #eee; transition: 0.3s; }
        .cart-item:hover { background: #f8f9fa; }
        .product-image { width: 80px; height: 80px; object-fit: cover; border-radius: 10px; }
        .quantity-input { width: 70px; text-align: center; border: 1px solid #ddd; border-radius: 8px; padding: 5px; }
        .btn-update { background: var(--primary); color: white; border: none; padding: 8px 20px; border-radius: 8px; transition: 0.3s; }
        .btn-update:hover { background: var(--secondary); transform: translateY(-2px); }
        .btn-remove { background: #dc3545; color: white; border: none; padding: 8px 15px; border-radius: 8px; transition: 0.3s; }
        .btn-remove:hover { background: #c82333; transform: translateY(-2px); }
        .btn-checkout { background: linear-gradient(135deg, #28a745, #20c997); color: white; border: none; padding: 15px 40px; border-radius: 50px; font-size: 1.1rem; font-weight: bold; transition: 0.3s; }
        .btn-checkout:hover { transform: translateY(-3px); box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .btn-continue { background: #6c757d; color: white; border: none; padding: 15px 30px; border-radius: 50px; transition: 0.3s; }
        .btn-continue:hover { background: #5a6268; transform: translateY(-2px); }
        .total-card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); position: sticky; top: 20px; }
        .empty-cart { text-align: center; padding: 60px 20px; background: white; border-radius: 15px; }
        .empty-cart i { font-size: 80px; color: #ddd; margin-bottom: 20px; }
        .quantity-control { display: flex; align-items: center; gap: 10px; }
        .quantity-btn { width: 30px; height: 30px; border-radius: 50%; border: 1px solid #ddd; background: white; cursor: pointer; transition: 0.3s; }
        .quantity-btn:hover { background: var(--primary); color: white; border-color: var(--primary); }
        @media (max-width: 768px) {
            .cart-table thead { display: none; }
            .cart-item { display: block; padding: 15px; }
            .cart-item td { display: block; text-align: right; padding: 8px 15px; }
            .cart-item td::before { content: attr(data-label); float: left; font-weight: bold; }
            .product-image { width: 60px; height: 60px; }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <script src="assets/js/main.js"></script>
    
    <div class="cart-container">
        <div class="cart-header">
            <h1><i class="fas fa-shopping-cart"></i> Shopping Cart</h1>
            <p class="mb-0">Review and manage your items before checkout</p>
        </div>
        
        <?php if($cart_message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo $cart_message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Your cart is empty</h3>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="shop.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-store"></i> Continue Shopping
                </a>
            </div>
        <?php else: ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="cart-table">
                        <table class="table mb-0">
                            <thead style="background: var(--dark); color: white;">
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <form method="POST" id="cartForm">
                                <?php foreach($cart_items as $item): ?>
                                    <tr class="cart-item">
                                        <td data-label="Product">
                                            <div class="d-flex align-items-center gap-3">
                                                <img src="<?php echo $item['image']; ?>" class="product-image" alt="<?php echo $item['name']; ?>">
                                                <div>
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                    <?php if($item['stock'] < 10): ?>
                                                        <small class="text-warning">⚠️ Only <?php echo $item['stock']; ?> left!</small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="Price">$<?php echo number_format($item['price'], 2); ?></td>
                                        <td data-label="Quantity">
                                            <div class="quantity-control">
                                                <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, -1)">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" name="quantity[<?php echo $item['id']; ?>]" 
                                                       value="<?php echo $item['quantity']; ?>" 
                                                       min="1" max="<?php echo $item['stock']; ?>"
                                                       class="quantity-input" id="qty_<?php echo $item['id']; ?>">
                                                <button type="button" class="quantity-btn" onclick="updateQuantity(<?php echo $item['id']; ?>, 1)">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td data-label="Subtotal">$<?php echo number_format($item['subtotal'], 2); ?></td>
                                        <td data-label="Action">
                                            <button type="submit" name="remove" value="1" class="btn-remove">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                            <input type="hidden" name="remove_id" value="<?php echo $item['id']; ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </form>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="d-flex justify-content-between mt-3 gap-3">
                        <button type="submit" form="cartForm" name="update" class="btn-update">
                            <i class="fas fa-sync-alt"></i> Update Cart
                        </button>
                        <form method="POST" onsubmit="return confirm('Clear entire cart?')">
                            <button type="submit" name="clear_cart" class="btn btn-danger">
                                <i class="fas fa-trash-alt"></i> Clear Cart
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="total-card">
                        <h4>Order Summary</h4>
                        <hr>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal (<?php echo $cart_count; ?> items):</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Shipping:</span>
                            <span class="text-success">FREE</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Tax (10%):</span>
                            <span>$<?php echo number_format($total * 0.1, 2); ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-3">
                            <strong>Total:</strong>
                            <strong class="text-primary h4">$<?php echo number_format($total + ($total * 0.1), 2); ?></strong>
                        </div>
                        <a href="checkout.php" class="btn-checkout w-100 mb-2">
                            <i class="fas fa-credit-card"></i> Proceed to Checkout <br><br><br>
                        </a>
                        <a href="shop.php" class="btn-continue w-100">
                            <i class="fas fa-store"></i> Continue Shopping
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateQuantity(productId, change) {
            let input = document.getElementById('qty_' + productId);
            let currentValue = parseInt(input.value);
            let newValue = currentValue + change;
            let maxValue = parseInt(input.max);
            
            if (newValue >= 1 && newValue <= maxValue) {
                input.value = newValue;
                // Auto-submit the form after a short delay
                clearTimeout(window.updateTimeout);
                window.updateTimeout = setTimeout(() => {
                    document.getElementById('cartForm').submit();
                }, 500);
            }
        }
        
        // Handle quantity input changes
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                clearTimeout(window.updateTimeout);
                window.updateTimeout = setTimeout(() => {
                    document.getElementById('cartForm').submit();
                }, 500);
            });
        });
    </script>
</body>
</html>