<?php
// checkout.php - Complete fixed version
require_once 'config/database.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

// Initialize cart if not exists
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    redirect('cart.php');
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Calculate cart total and get items
$cart_items = [];
$total = 0;
$product_ids = array_keys($_SESSION['cart']);
$placeholders = str_repeat('?,', count($product_ids) - 1) . '?';
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
$stmt->execute($product_ids);
$products = $stmt->fetchAll();

foreach ($products as $product) {
    $quantity = $_SESSION['cart'][$product['id']];
    $subtotal = $product['price'] * $quantity;
    $total += $subtotal;
    $cart_items[] = [
        'product' => $product,
        'quantity' => $quantity,
        'subtotal' => $subtotal
    ];
}

// Process order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $postal_code = sanitize($_POST['postal_code']);
    $payment_method = sanitize($_POST['payment_method']);
    
    $full_address = "$address, $city, $postal_code";
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Insert order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$user_id, $total, $full_address, $payment_method]);
        $order_id = $pdo->lastInsertId();
        
        // Insert order items
        foreach ($cart_items as $item) {
            $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt->execute([$order_id, $item['product']['id'], $item['quantity'], $item['product']['price']]);
            
            // Update stock
            $new_stock = $item['product']['stock'] - $item['quantity'];
            $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $stmt->execute([$new_stock, $item['product']['id']]);
        }
        
        // Clear cart
        unset($_SESSION['cart']);
        
        // Commit transaction
        $pdo->commit();
        
        $_SESSION['order_success'] = "Order placed successfully! Order #: " . $order_id;
        redirect('user/dashboard.php');
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $error = "Failed to place order: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ShopHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; }
        body { background: #f0f2f5; }
        .checkout-container { max-width: 1200px; margin: 50px auto; padding: 0 20px; }
        .checkout-header { background: linear-gradient(135deg, #1a1a2e, #4361ee); color: white; padding: 30px; border-radius: 15px; margin-bottom: 30px; }
        .form-card, .order-summary { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .btn-place-order { background: linear-gradient(135deg, #28a745, #20c997); border: none; padding: 15px; font-size: 1.1rem; font-weight: bold; border-radius: 50px; transition: 0.3s; }
        .btn-place-order:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .order-item { border-bottom: 1px solid #eee; padding: 10px 0; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="checkout-container">
        <div class="checkout-header">
            <h1><i class="fas fa-clipboard-list"></i> Checkout</h1>
            <p class="mb-0">Complete your order by providing shipping information</p>
        </div>
        
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-7">
                <div class="form-card">
                    <h3><i class="fas fa-shipping-fast"></i> Shipping Information</h3>
                    <hr>
                    <form method="POST" id="checkoutForm">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Street Address *</label>
                            <input type="text" name="address" class="form-control" placeholder="House number, street name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">City *</label>
                                <input type="text" name="city" class="form-control" placeholder="Kathmandu" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Postal Code</label>
                                <input type="text" name="postal_code" class="form-control" placeholder="44600">
                            </div>
                        </div>
                        
                        <h3 class="mt-4"><i class="fas fa-credit-card"></i> Payment Method</h3>
                        <hr>
                        <div class="mb-3">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="cod" value="cod" checked>
                                <label class="form-check-label" for="cod">
                                    <i class="fas fa-money-bill-wave"></i> Cash on Delivery (COD)
                                </label>
                                <p class="small text-muted ms-4">Pay when you receive the product</p>
                            </div>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method" id="online" value="online" disabled>
                                <label class="form-check-label" for="online">
                                    <i class="fas fa-credit-card"></i> Online Payment (Coming Soon)
                                </label>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="col-md-5">
                <div class="order-summary">
                    <h3><i class="fas fa-shopping-cart"></i> Order Summary</h3>
                    <hr>
                    <?php foreach($cart_items as $item): ?>
                        <div class="order-item d-flex justify-content-between">
                            <div>
                                <strong><?php echo htmlspecialchars($item['product']['name']); ?></strong>
                                <br>
                                <small>Quantity: <?php echo $item['quantity']; ?></small>
                            </div>
                            <div>$<?php echo number_format($item['subtotal'], 2); ?></div>
                        </div>
                    <?php endforeach; ?>
                    <hr>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal:</span>
                        <span>$<?php echo number_format($total, 2); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping:</span>
                        <span class="text-success">FREE</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <strong>Total:</strong>
                        <strong class="h5 text-primary">$<?php echo number_format($total, 2); ?></strong>
                    </div>
                    <hr>
                    <button type="submit" form="checkoutForm" class="btn btn-place-order w-100">
                        <i class="fas fa-check-circle"></i> Place Order
                    </button>
                    <a href="cart.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="fas fa-arrow-left"></i> Back to Cart
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>