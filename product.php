<?php
// product.php - Complete working product page
require_once 'config/database.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
$product->execute([$product_id]);
$product_data = $product->fetch();

if (!$product_data) {
    redirect('shop.php');
}

// Get reviews
$reviews = $pdo->prepare("SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.product_id = ? ORDER BY r.created_at DESC");
$reviews->execute([$product_id]);

// Get related products
$related = $pdo->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
$related->execute([$product_data['category_id'], $product_id]);

// Check if product is in wishlist
$in_wishlist = false;
if(isLoggedIn() && !isAdmin()) {
    $check_wishlist = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $check_wishlist->execute([$_SESSION['user_id'], $product_id]);
    $in_wishlist = $check_wishlist->fetch();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && isLoggedIn()) {
    $rating = (int)$_POST['rating'];
    $comment = sanitize($_POST['comment']);
    
    if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $product_id, $rating, $comment]);
        
        // Update product rating
        $avg = $pdo->prepare("SELECT AVG(rating) as avg_rating FROM reviews WHERE product_id = ?");
        $avg->execute([$product_id]);
        $avg_rating = round($avg->fetch()['avg_rating'], 1);
        $update = $pdo->prepare("UPDATE products SET rating = ? WHERE id = ?");
        $update->execute([$avg_rating, $product_id]);
        
        redirect("product.php?id=$product_id");
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product_data['name']); ?> - ShopHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --secondary: #3f37c9; }
        body { background: #f0f2f5; }
        .product-image { width: 100%; border-radius: 15px; transition: transform 0.3s; }
        .product-image:hover { transform: scale(1.02); }
        .related-card { background: white; border-radius: 10px; overflow: hidden; transition: 0.3s; margin-bottom: 20px; cursor: pointer; }
        .related-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .related-img { height: 150px; object-fit: cover; width: 100%; }
        .review-card { background: #f8f9fa; border-radius: 10px; padding: 15px; margin-bottom: 15px; }
        .star-rating { color: #ffc107; }
        .btn-primary { background: var(--primary); border: none; transition: 0.3s; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(67,97,238,0.4); }
        .stock-badge { position: absolute; top: 10px; right: 10px; background: #28a745; color: white; padding: 5px 10px; border-radius: 5px; }
        .stock-low { background: #dc3545; }
        .toast-notification { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .toast-custom { animation: slideInRight 0.3s ease; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container my-5">
        <div class="row">
            <div class="col-md-6">
                <div class="position-relative">
                    <img src="<?php echo $product_data['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($product_data['name']); ?>">
                    <div class="stock-badge <?php echo $product_data['stock'] < 10 ? 'stock-low' : ''; ?>">
                        <?php echo $product_data['stock'] > 0 ? 'In Stock (' . $product_data['stock'] . ')' : 'Out of Stock'; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <h1><?php echo htmlspecialchars($product_data['name']); ?></h1>
                <p class="text-muted">Category: <?php echo $product_data['category_name']; ?></p>
                <div class="rating mb-3">
                    <?php for($i=1; $i<=5; $i++): ?>
                        <?php if($i <= round($product_data['rating'])): ?>
                            <i class="fas fa-star text-warning"></i>
                        <?php else: ?>
                            <i class="far fa-star text-warning"></i>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <span>(<?php echo $product_data['rating']; ?> / 5)</span>
                </div>
                <h2 class="price text-primary">$<?php echo number_format($product_data['price'], 2); ?></h2>
                <p class="mt-3"><?php echo nl2br(htmlspecialchars($product_data['description'])); ?></p>
                
                <?php if($product_data['stock'] > 0): ?>
                    <div class="d-flex gap-3 mt-4 flex-wrap">
                        <input type="number" id="quantity" value="1" min="1" max="<?php echo $product_data['stock']; ?>" class="form-control" style="width: 80px;">
                        <button class="btn btn-primary btn-lg add-to-cart-btn" data-id="<?php echo $product_id; ?>" id="addToCartBtn">
                            <i class="fas fa-shopping-cart"></i> <?php echo t('add_to_cart'); ?>
                        </button>
                        <button class="btn btn-outline-primary btn-lg" id="buyNowBtn">
                            <i class="fas fa-bolt"></i> <?php echo t('shop_now'); ?>
                        </button>
                        
                        <!-- Wishlist Button -->
                        <?php if(isLoggedIn() && !isAdmin()): ?>
                        <button class="btn btn-outline-danger btn-lg wishlist-toggle <?php echo $in_wishlist ? 'active' : ''; ?>" data-id="<?php echo $product_id; ?>" data-loggedin="true">
                            <i class="<?php echo $in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i> 
                            <span><?php echo $in_wishlist ? 'Remove from Wishlist' : 'Add to Wishlist'; ?></span>
                        </button>
                        <?php else: ?>
                        <button class="btn btn-outline-danger btn-lg wishlist-toggle" data-id="<?php echo $product_id; ?>" data-loggedin="false">
                            <i class="far fa-heart"></i> Add to Wishlist
                        </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <button class="btn btn-secondary btn-lg" disabled>Out of Stock</button>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Reviews Section -->
        <div class="row mt-5">
            <div class="col-md-8">
                <h3><?php echo t('reviews'); ?> (<?php echo $reviews->rowCount(); ?>)</h3>
                <?php while($review = $reviews->fetch()): ?>
                    <div class="review-card">
                        <div class="d-flex justify-content-between">
                            <strong><?php echo htmlspecialchars($review['name']); ?></strong>
                            <div class="star-rating">
                                <?php for($i=1; $i<=5; $i++): ?>
                                    <?php echo $i <= $review['rating'] ? '★' : '☆'; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="mt-2"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></p>
                        <small class="text-muted"><?php echo $review['created_at']; ?></small>
                    </div>
                <?php endwhile; ?>
                
                <?php if(isLoggedIn() && !isAdmin()): ?>
                    <div class="mt-4">
                        <h4><?php echo t('write_review_btn'); ?></h4>
                        <form method="POST">
                            <div class="mb-3">
                                <label>Rating</label>
                                <select name="rating" class="form-select" required>
                                    <option value="5">5 - Excellent</option>
                                    <option value="4">4 - Good</option>
                                    <option value="3">3 - Average</option>
                                    <option value="2">2 - Poor</option>
                                    <option value="1">1 - Terrible</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Comment</label>
                                <textarea name="comment" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" name="submit_review" class="btn btn-primary"><?php echo t('submit'); ?></button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Related Products -->
        <?php if($related->rowCount() > 0): ?>
        <div class="row mt-5">
            <h3><?php echo t('related_products'); ?></h3>
            <?php while($rel = $related->fetch()): ?>
            <div class="col-md-3">
                <div class="related-card" onclick="location.href='product.php?id=<?php echo $rel['id']; ?>'">
                    <img src="<?php echo $rel['image']; ?>" class="related-img" alt="<?php echo htmlspecialchars($rel['name']); ?>">
                    <div class="p-3">
                        <h6><?php echo htmlspecialchars($rel['name']); ?></h6>
                        <p class="text-primary">$<?php echo $rel['price']; ?></p>
                        <button class="btn btn-sm btn-primary w-100 add-to-cart-btn" data-id="<?php echo $rel['id']; ?>" onclick="event.stopPropagation()">
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-notification" id="toastContainer"></div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/main.js"></script>
    <script>
        // Buy Now functionality
        $('#buyNowBtn').click(function() {
            let quantity = $('#quantity').val();
            let productId = <?php echo $product_id; ?>;
            $.ajax({
                url: 'add_to_cart.php',
                method: 'POST',
                data: { product_id: productId, quantity: quantity },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        window.location.href = 'cart.php';
                    } else {
                        showToast(response.message, 'danger');
                    }
                }
            });
        });
        
        // Handle quantity input for add to cart
        $('#addToCartBtn').click(function() {
            let quantity = $('#quantity').val();
            let productId = $(this).data('id');
            
            $.ajax({
                url: 'add_to_cart.php',
                method: 'POST',
                data: { product_id: productId, quantity: quantity },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#cartCount').text(response.count);
                        showToast(response.message, 'success');
                    } else {
                        showToast(response.message, 'danger');
                    }
                }
            });
        });
    </script>
</body>
</html>