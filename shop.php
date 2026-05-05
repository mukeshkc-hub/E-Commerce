<?php
// shop.php - Complete working version
require_once 'config/database.php';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$limit = 9;
$offset = ($page - 1) * $limit;

// Build query
$count_sql = "SELECT COUNT(*) FROM products WHERE 1=1";
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($category_id > 0) {
    $count_sql .= " AND category_id = ?";
    $sql .= " AND category_id = ?";
    $params[] = $category_id;
}
if ($search) {
    $count_sql .= " AND (name LIKE ? OR description LIKE ?)";
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$total_pages = ceil($total / $limit);

$sql .= " ORDER BY id DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get user's wishlist items if logged in
$wishlist_ids = [];
if(isLoggedIn() && !isAdmin()) {
    $wishlist_stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
    $wishlist_stmt->execute([$_SESSION['user_id']]);
    $wishlist_ids = $wishlist_stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo t('shop'); ?> - ShopHub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --secondary: #3f37c9; --dark: #1a1a2e; }
        .product-card { background: white; border-radius: 15px; overflow: hidden; transition: 0.4s; margin-bottom: 25px; cursor: pointer; position: relative; }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 10px 30px rgba(0,0,0,0.15); }
        .product-img { height: 200px; object-fit: cover; width: 100%; transition: 0.3s; }
        .product-card:hover .product-img { transform: scale(1.05); }
        .sidebar-filter { background: white; border-radius: 10px; padding: 20px; position: sticky; top: 80px; }
        .filter-group { margin-bottom: 20px; }
        .wishlist-btn { position: absolute; top: 15px; right: 15px; background: white; border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 10; }
        .wishlist-btn:hover { transform: scale(1.1); background: #ff6b6b; }
        .wishlist-btn:hover i { color: white; }
        .wishlist-btn i { font-size: 18px; color: #ff6b6b; transition: 0.3s; }
        .wishlist-btn.active { background: #ff6b6b; }
        .wishlist-btn.active i { color: white; }
        .add-to-cart-btn { background: var(--primary); color: white; border: none; padding: 8px; border-radius: 8px; transition: 0.3s; width: 100%; margin-top: 10px; }
        .add-to-cart-btn:hover { background: var(--secondary); transform: scale(1.02); }
        .pagination .page-link { transition: 0.3s; }
        .pagination .page-link:hover { background: var(--primary); color: white; }
        .rating { color: #ffc107; }
        .toast-notification { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .toast-custom { animation: slideInRight 0.3s ease; }
        .btn-loading { opacity: 0.6; pointer-events: none; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <script src="assets/js/main.js"></script>
    
    <div class="container my-5">
        <div class="row">
            <div class="col-md-3">
                <div class="sidebar-filter">
                    <h4><i class="fas fa-filter"></i> <?php echo t('filter'); ?></h4>
                    <div class="filter-group">
                        <h5><?php echo t('categories'); ?></h5>
                        <a href="shop.php" class="d-block <?php echo !$category_id ? 'text-primary' : 'text-dark'; ?>">All Categories</a>
                        <?php foreach($categories as $cat): ?>
                        <a href="?category=<?php echo $cat['id']; ?>" class="d-block <?php echo $category_id == $cat['id'] ? 'text-primary' : 'text-dark'; ?>">
                            <?php echo $cat['name']; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <form method="GET" action="shop.php">
                        <div class="filter-group">
                            <h5><?php echo t('search'); ?></h5>
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" value="<?php echo $search; ?>" placeholder="<?php echo t('search'); ?>">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-md-9">
                <div class="row">
                    <?php if(empty($products)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle"></i> No products found.
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php foreach($products as $product): 
                        $in_wishlist = in_array($product['id'], $wishlist_ids);
                    ?>
                    <div class="col-md-4">
                        <div class="product-card" onclick="location.href='product.php?id=<?php echo $product['id']; ?>'">
                            <!-- Wishlist Button -->
                            <?php if(isLoggedIn() && !isAdmin()): ?>
                            <button class="wishlist-btn wishlist-toggle <?php echo $in_wishlist ? 'active' : ''; ?>" data-id="<?php echo $product['id']; ?>" onclick="event.stopPropagation()">
                                <i class="<?php echo $in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                            </button>
                            <?php endif; ?>
                            
                            <img src="<?php echo $product['image']; ?>" class="product-img" alt="<?php echo $product['name']; ?>">
                            <div class="p-3">
                                <h6><?php echo htmlspecialchars($product['name']); ?></h6>
                                <p class="text-primary fw-bold">$<?php echo number_format($product['price'], 2); ?></p>
                                <div class="rating small">
                                    <?php for($i=1; $i<=5; $i++): ?>
                                        <?php if($i <= round($product['rating'])): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span>(<?php echo $product['rating']; ?>)</span>
                                </div>
                                <button class="add-to-cart-btn" data-id="<?php echo $product['id']; ?>" onclick="event.stopPropagation()">
                                    <i class="fas fa-cart-plus"></i> <?php echo t('add_to_cart'); ?>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if($total_pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php for($i=1; $i<=$total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?><?php echo $category_id ? '&category='.$category_id : ''; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Toast Container -->
    <div class="toast-notification" id="toastContainer"></div>
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showToast(message, type = 'success') {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast align-items-center text-white bg-${type} border-0 show toast-custom`;
            toast.setAttribute('role', 'alert');
            toast.style.minWidth = '280px';
            toast.style.marginBottom = '10px';
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="fas ${type === 'success' ? 'fa-check-circle' : type === 'danger' ? 'fa-exclamation-circle' : 'fa-info-circle'} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            `;
            toastContainer.appendChild(toast);
            
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Add to cart functionality
        $(document).on('click', '.add-to-cart-btn', function(e) {
            e.stopPropagation();
            let button = $(this);
            let productId = button.data('id');
            let originalText = button.html();
            
            button.prop('disabled', true);
            button.html('<i class="fas fa-spinner fa-spin"></i> Adding...');
            
            $.ajax({
                url: 'add_to_cart.php',
                method: 'POST',
                data: { product_id: productId, quantity: 1 },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        $('#cartCount').text(response.count);
                        showToast(response.message, 'success');
                    } else {
                        showToast(response.message, 'danger');
                    }
                },
                error: function(xhr) {
                    let errorMsg = 'Error adding to cart';
                    try {
                        const response = JSON.parse(xhr.responseText);
                        errorMsg = response.message || errorMsg;
                    } catch(e) {}
                    showToast(errorMsg, 'danger');
                },
                complete: function() {
                    button.prop('disabled', false);
                    button.html(originalText);
                }
            });
        });
        
        // Add to wishlist functionality
        $(document).on('click', '.wishlist-toggle', function(e) {
            e.stopPropagation();
            let button = $(this);
            let productId = button.data('id');
            let icon = button.find('i');
            
            button.prop('disabled', true);
            
            $.ajax({
                url: 'add_to_wishlist.php',
                method: 'POST',
                data: { product_id: productId },
                dataType: 'json',
                timeout: 10000,
                success: function(response) {
                    if (response.success) {
                        if (response.action === 'added') {
                            icon.removeClass('far').addClass('fas');
                            button.addClass('active');
                            showToast(response.message, 'success');
                        } else if (response.action === 'removed') {
                            icon.removeClass('fas').addClass('far');
                            button.removeClass('active');
                            showToast(response.message, 'info');
                        }
                    } else {
                        if (response.redirect) {
                            if (confirm(response.message + '\n\nGo to login page?')) {
                                window.location.href = response.redirect;
                            }
                        } else {
                            showToast(response.message, 'danger');
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', status, error);
                    console.error('Response:', xhr.responseText);
                    
                    let errorMsg = 'Something went wrong. Please try again.';
                    if (xhr.status === 404) {
                        errorMsg = 'Server endpoint not found. Please check configuration.';
                    } else if (xhr.status === 500) {
                        errorMsg = 'Server error. Please try again later.';
                    }
                    showToast(errorMsg, 'danger');
                },
                complete: function() {
                    button.prop('disabled', false);
                }
            });
        });
    </script>
</body>
</html>