<?php
// add_to_cart.php - Complete working version
error_reporting(0);
session_start();

header('Content-Type: application/json');

try {
    // Database connection
    require_once 'config/database.php';
    
    // Initialize cart if not exists
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Get product ID and quantity
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit();
    }
    
    if ($quantity <= 0) {
        $quantity = 1;
    }
    
    // Check if product exists and has stock
    $check = $pdo->prepare("SELECT id, name, stock, price FROM products WHERE id = ?");
    $check->execute([$product_id]);
    $product = $check->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    // Get current quantity in cart
    $current_qty = isset($_SESSION['cart'][$product_id]) ? $_SESSION['cart'][$product_id] : 0;
    $new_quantity = $current_qty + $quantity;
    
    // Check stock availability
    if ($new_quantity > $product['stock']) {
        echo json_encode([
            'success' => false, 
            'message' => 'Not enough stock. Only ' . $product['stock'] . ' items available.'
        ]);
        exit();
    }
    
    // Add to cart
    $_SESSION['cart'][$product_id] = $new_quantity;
    
    // Get total cart count
    $cart_count = array_sum($_SESSION['cart']);
    
    echo json_encode([
        'success' => true,
        'count' => $cart_count,
        'message' => $product['name'] . ' added to cart!'
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>