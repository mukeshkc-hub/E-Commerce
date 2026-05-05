<?php
// index.php - Main Frontend with Image Slider
require_once 'config/database.php';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('site_title'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #4361ee; --secondary: #3f37c9; --dark: #1a1a2e; --light: #f8f9fa; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: var(--light); }
        
        /* Navbar Styles */
        .navbar { background: var(--dark); padding: 1rem 2rem; box-shadow: 0 2px 10px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .navbar-brand { font-size: 1.8rem; font-weight: bold; color: white !important; }
        .navbar-brand img { transition: transform 0.3s; }
        .navbar-brand:hover img { transform: rotate(5deg); }
        .nav-link { color: white !important; transition: 0.3s; position: relative; }
        .nav-link:hover { color: var(--primary) !important; transform: translateY(-2px); }
        .cart-badge { position: absolute; top: -8px; right: -8px; background: #e94560; color: white; border-radius: 50%; padding: 2px 6px; font-size: 12px; animation: bounce 1s infinite; }
        @keyframes bounce { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-3px); } }
        .language-switch { display: flex; gap: 10px; margin-left: 20px; }
        .language-switch a { color: white; text-decoration: none; padding: 5px 10px; border-radius: 5px; transition: 0.3s; }
        .language-switch a:hover { background: var(--primary); transform: scale(1.1); }
        .language-switch a.active { background: var(--primary); }
        
        /* Hero Slider Styles */
        .hero-slider {
            position: relative;
            width: 100%;
            height: 600px;
            overflow: hidden;
        }
        .slider-container {
            position: relative;
            width: 100%;
            height: 100%;
        }
        .slide {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            transition: opacity 1s ease-in-out;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        .slide.active {
            opacity: 1;
        }
        .slide-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            color: white;
            z-index: 10;
            width: 80%;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        .slide-content h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            animation: fadeInUp 0.8s ease;
        }
        .slide-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            animation: fadeInUp 1s ease;
        }
        .slide-content .btn {
            animation: fadeInUp 1.2s ease;
        }
        .slider-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(0,0,0,0.6), rgba(0,0,0,0.4));
            z-index: 1;
        }
        
        /* Slider Navigation Buttons */
        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.3);
            color: white;
            border: none;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            cursor: pointer;
            z-index: 20;
            transition: 0.3s;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .slider-btn:hover {
            background: var(--primary);
            transform: translateY(-50%) scale(1.1);
        }
        .slider-btn.prev {
            left: 20px;
        }
        .slider-btn.next {
            right: 20px;
        }
        
        /* Slider Dots */
        .slider-dots {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 20;
        }
        .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            cursor: pointer;
            transition: 0.3s;
        }
        .dot.active {
            background: var(--primary);
            width: 30px;
            border-radius: 10px;
        }
        .dot:hover {
            background: var(--primary);
            transform: scale(1.2);
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Product Card Styles */
        .product-card { background: white; border-radius: 15px; overflow: hidden; transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); margin-bottom: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); cursor: pointer; position: relative; }
        .product-card:hover { transform: scale(1.05) translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.15); z-index: 10; }
        .product-img { height: 250px; object-fit: cover; width: 100%; transition: transform 0.5s; }
        .product-card:hover .product-img { transform: scale(1.1); }
        .product-info { padding: 20px; position: relative; background: white; }
        .price { color: var(--primary); font-size: 1.5rem; font-weight: bold; }
        .rating { color: #ffc107; margin: 10px 0; }
        .add-to-cart-btn { background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 25px; transition: 0.3s; width: 100%; margin-top: 10px; }
        .add-to-cart-btn:hover { background: var(--secondary); transform: scale(1.05); }
        .wishlist-btn { position: absolute; top: 15px; right: 15px; background: white; border: none; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.3s; box-shadow: 0 2px 10px rgba(0,0,0,0.1); z-index: 10; }
        .wishlist-btn:hover { transform: scale(1.1); background: #ff6b6b; }
        .wishlist-btn:hover i { color: white; }
        .wishlist-btn i { font-size: 18px; color: #ff6b6b; transition: 0.3s; }
        .wishlist-btn.active { background: #ff6b6b; }
        .wishlist-btn.active i { color: white; }
        .shop-now-btn { background: transparent; border: 2px solid var(--primary); color: var(--primary); padding: 8px 20px; border-radius: 25px; transition: 0.3s; margin-top: 10px; width: 100%; }
        .shop-now-btn:hover { background: var(--primary); color: white; }
        
        /* WhatsApp Float */
        .whatsapp-float { position: fixed; bottom: 30px; right: 30px; background: #25D366; color: white; width: 60px; height: 60px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; cursor: pointer; z-index: 1000; transition: all 0.3s ease; box-shadow: 0 2px 10px rgba(0,0,0,0.2); animation: pulse 2s infinite; }
        .whatsapp-float:hover { transform: scale(1.15) rotate(5deg); background: #128C7E; }
        @keyframes pulse { 0% { box-shadow: 0 0 0 0 rgba(37,211,102,0.7); } 70% { box-shadow: 0 0 0 15px rgba(37,211,102,0); } 100% { box-shadow: 0 0 0 0 rgba(37,211,102,0); } }
        
        /* Category Card */
        .category-card { background: white; border-radius: 10px; padding: 20px; text-align: center; transition: 0.3s; cursor: pointer; margin-bottom: 20px; }
        .category-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); background: var(--primary); color: white; }
        .category-card i { font-size: 2rem; margin-bottom: 10px; }
        
        footer { background: var(--dark); color: white; padding: 50px 0 20px; margin-top: 50px; }
        
        @media (max-width: 768px) {
            .hero-slider { height: 400px; }
            .slide-content h1 { font-size: 2rem; }
            .slide-content p { font-size: 1rem; }
            .slider-btn { width: 35px; height: 35px; font-size: 1rem; }
            .product-card:hover { transform: scale(1.02); }
        }
        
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
    <script src="assets/js/main.js"></script>
    
    <!-- Hero Slider Section -->
    <div class="hero-slider">
        <div class="slider-container">
            <?php
            // Slide images array - you can add more images here
            $slides = [
                [
                    'image' => 'https://images.unsplash.com/photo-1441986300917-64674bd600d8?w=1200&h=600&fit=crop',
                    'title' => 'Discover Amazing Products',
                    'subtitle' => 'Shop the latest trends with exclusive discounts up to 50% off',
                    'btn_text' => 'Shop Now',
                    'btn_link' => 'shop.php'
                ],
                [
                    'image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?w=1200&h=600&fit=crop',
                    'title' => 'Electronics Sale',
                    'subtitle' => 'Get the best deals on smartphones, laptops, and more',
                    'btn_text' => 'Explore Electronics',
                    'btn_link' => 'shop.php?category=1'
                ],
                [
                    'image' => 'https://images.unsplash.com/photo-1441984904996-e0b6ba687e04?w=1200&h=600&fit=crop',
                    'title' => 'Fashion Collection',
                    'subtitle' => 'Latest fashion trends at unbeatable prices',
                    'btn_text' => 'Shop Fashion',
                    'btn_link' => 'shop.php?category=2'
                ],
                [
                    'image' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?w=1200&h=600&fit=crop',
                    'title' => 'Premium Quality Products',
                    'subtitle' => 'Free shipping on orders over $50',
                    'btn_text' => 'View All Products',
                    'btn_link' => 'shop.php'
                ]
            ];
            
            foreach($slides as $index => $slide):
            ?>
            <div class="slide <?php echo $index === 0 ? 'active' : ''; ?>" style="background-image: url('<?php echo $slide['image']; ?>');">
                <div class="slider-overlay"></div>
                <div class="slide-content">
                    <h1><?php echo $slide['title']; ?></h1>
                    <p><?php echo $slide['subtitle']; ?></p>
                    <a href="<?php echo $slide['btn_link']; ?>" class="btn btn-primary btn-lg"><?php echo $slide['btn_text']; ?> <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Navigation Buttons -->
            <button class="slider-btn prev" onclick="changeSlide(-1)">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slider-btn next" onclick="changeSlide(1)">
                <i class="fas fa-chevron-right"></i>
            </button>
            
            <!-- Dots -->
            <div class="slider-dots">
                <?php foreach($slides as $index => $slide): ?>
                <div class="dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="goToSlide(<?php echo $index; ?>)"></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Categories Section -->
    <div class="container my-5">
        <h2 class="text-center mb-4"><?php echo t('categories'); ?></h2>
        <div class="row">
            <?php
            $categories = $pdo->query("SELECT * FROM categories LIMIT 8")->fetchAll();
            $icons = ['fas fa-mobile-alt', 'fas fa-tshirt', 'fas fa-book', 'fas fa-home', 'fas fa-futbol', 'fas fa-gamepad', 'fas fa-smile', 'fas fa-car'];
            foreach($categories as $index => $cat):
            ?>
            <div class="col-md-3 col-6">
                <div class="category-card" onclick="location.href='shop.php?category=<?php echo $cat['id']; ?>'">
                    <i class="<?php echo $icons[$index % count($icons)]; ?>"></i>
                    <h5><?php echo $cat['name']; ?></h5>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Featured Products -->
    <div class="container my-5">
        <h2 class="text-center mb-4"><?php echo t('featured_products'); ?></h2>
        <div class="row" id="productsContainer">
            <?php
            $stmt = $pdo->query("SELECT * FROM products LIMIT 8");
            
            // Get user's wishlist items if logged in
            $wishlist_ids = [];
            if(isLoggedIn() && !isAdmin()) {
                $wishlist_stmt = $pdo->prepare("SELECT product_id FROM wishlist WHERE user_id = ?");
                $wishlist_stmt->execute([$_SESSION['user_id']]);
                $wishlist_ids = $wishlist_stmt->fetchAll(PDO::FETCH_COLUMN);
            }
            
            while($product = $stmt->fetch()):
                $in_wishlist = in_array($product['id'], $wishlist_ids);
            ?>
            <div class="col-md-4 col-lg-3">
                <div class="product-card" onclick="location.href='product.php?id=<?php echo $product['id']; ?>'">
                    <!-- Wishlist Button -->
                    <?php if(isLoggedIn() && !isAdmin()): ?>
                    <button class="wishlist-btn wishlist-toggle <?php echo $in_wishlist ? 'active' : ''; ?>" data-id="<?php echo $product['id']; ?>" onclick="event.stopPropagation()">
                        <i class="<?php echo $in_wishlist ? 'fas' : 'far'; ?> fa-heart"></i>
                    </button>
                    <?php endif; ?>
                    
                    <img src="<?php echo $product['image']; ?>" class="product-img" alt="<?php echo $product['name']; ?>">
                    <div class="product-info">
                        <h5><?php echo $product['name']; ?></h5>
                        <p class="price">$<?php echo number_format($product['price'], 2); ?></p>
                        <div class="rating">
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
                            <i class="fas fa-shopping-cart"></i> <?php echo t('add_to_cart'); ?>
                        </button>
                        <button class="shop-now-btn" onclick="event.stopPropagation(); location.href='product.php?id=<?php echo $product['id']; ?>'">
                            <i class="fas fa-eye"></i> <?php echo t('shop_now'); ?>
                        </button>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- WhatsApp Floating Button -->
    <div class="whatsapp-float" onclick="window.open('https://wa.me/9779746487498', '_blank')">
        <i class="fab fa-whatsapp"></i>
    </div>

    <!-- Toast Container -->
    <div class="toast-notification" id="toastContainer"></div>

    <footer>
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h4>ShopHub</h4>
                    <p><?php echo t('welcome'); ?></p>
                </div>
                <div class="col-md-4">
                    <h4><?php echo t('newsletter'); ?></h4>
                    <form method="POST" action="newsletter.php" class="d-flex">
                        <input type="email" name="email" class="form-control" placeholder="Your email" required>
                        <button type="submit" class="btn btn-primary ms-2">Subscribe</button>
                    </form>
                </div>
                <div class="col-md-4">
                    <h4><?php echo t('contact_us'); ?></h4>
                    <p><i class="fas fa-phone"></i> +977 9746487498<br><i class="fas fa-envelope"></i> info@shophub.com</p>
                </div>
            </div>
            <hr>
            <p class="text-center">&copy; 2024 ShopHub. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Slider Variables
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.dot');
        const totalSlides = slides.length;
        let autoSlideInterval;
        
        // Show Slide Function
        function showSlide(index) {
            // Handle index bounds
            if (index < 0) index = totalSlides - 1;
            if (index >= totalSlides) index = 0;
            
            // Remove active class from all slides
            slides.forEach(slide => slide.classList.remove('active'));
            dots.forEach(dot => dot.classList.remove('active'));
            
            // Add active class to current slide
            slides[index].classList.add('active');
            dots[index].classList.add('active');
            
            currentSlide = index;
        }
        
        // Change Slide Function
        function changeSlide(direction) {
            showSlide(currentSlide + direction);
            resetAutoSlide();
        }
        
        // Go to specific slide
        function goToSlide(index) {
            showSlide(index);
            resetAutoSlide();
        }
        
        // Auto Slide Function
        function startAutoSlide() {
            autoSlideInterval = setInterval(() => {
                changeSlide(1);
            }, 5000); // Change slide every 5 seconds
        }
        
        function resetAutoSlide() {
            clearInterval(autoSlideInterval);
            startAutoSlide();
        }
        
        // Initialize slider
        startAutoSlide();
        
        // Pause auto slide on hover
        const sliderContainer = document.querySelector('.hero-slider');
        sliderContainer.addEventListener('mouseenter', () => {
            clearInterval(autoSlideInterval);
        });
        
        sliderContainer.addEventListener('mouseleave', () => {
            startAutoSlide();
        });
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') {
                changeSlide(-1);
            } else if (e.key === 'ArrowRight') {
                changeSlide(1);
            }
        });
        
        // Show Toast Function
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
                error: function() {
                    showToast('Error adding to cart', 'danger');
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
                error: function() {
                    showToast('Error updating wishlist', 'danger');
                },
                complete: function() {
                    button.prop('disabled', false);
                }
            });
        });
    </script>
</body>
</html>