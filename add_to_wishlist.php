<?php
// add_to_wishlist.php - Complete working version
error_reporting(0);
session_start();

header('Content-Type: application/json');

try {
    require_once 'config/database.php';
    
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        echo json_encode([
            'success' => false, 
            'message' => 'Please login to add items to wishlist', 
            'redirect' => 'login.php'
        ]);
        exit();
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    
    if ($product_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        exit();
    }
    
    // Check if product exists
    $check_product = $pdo->prepare("SELECT id, name FROM products WHERE id = ?");
    $check_product->execute([$product_id]);
    $product = $check_product->fetch();
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    // Check if already in wishlist
    $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check->execute([$user_id, $product_id]);
    
    if ($check->fetch()) {
        // Remove from wishlist
        $delete = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
        if ($delete->execute([$user_id, $product_id])) {
            $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
            $count_stmt->execute([$user_id]);
            $count = $count_stmt->fetch()['count'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Removed from wishlist',
                'action' => 'removed',
                'wishlist_count' => $count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to remove from wishlist']);
        }
    } else {
        // Add to wishlist
        $insert = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        if ($insert->execute([$user_id, $product_id])) {
            $count_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
            $count_stmt->execute([$user_id]);
            $count = $count_stmt->fetch()['count'];
            
            echo json_encode([
                'success' => true,
                'message' => 'Added to wishlist!',
                'action' => 'added',
                'wishlist_count' => $count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add to wishlist']);
        }
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>