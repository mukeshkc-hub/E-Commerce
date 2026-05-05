<?php
// navbar.php - Fixed with proper logo image
?>
<nav class="navbar navbar-expand-lg navbar-dark" style="background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); padding: 10px 0; box-shadow: 0 2px 20px rgba(0,0,0,0.1);">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php" style="gap: 12px;">
            <div class="logo-container" style="width: 45px; height: 45px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
                <?php
                // Check if custom logo exists
                $logo_path = 'uploads/logo.png';
                if (file_exists($logo_path)) {
                    echo '<img src="image/shophob.webp" alt="Logo" style="width: 100%; height: 100%; object-fit: cover;">';
                } else {
                    echo '<i class="fas fa-store" style="font-size: 24px; color: white;"></i>';
                }
                ?>
            </div>
            <span style="font-size: 1.5rem; font-weight: bold; background: linear-gradient(135deg, #fff 0%, #a8c0ff 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;">
                ShopHub
            </span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="index.php"><i class="fas fa-home"></i> <?php echo t('home'); ?></a></li>
                <li class="nav-item"><a class="nav-link" href="shop.php"><i class="fas fa-store"></i> <?php echo t('shop'); ?></a></li>
                <?php if(isLoggedIn()): ?>
                    <li class="nav-item"><a class="nav-link" href="user/dashboard.php"><i class="fas fa-tachometer-alt"></i> <?php echo t('dashboard'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo t('logout'); ?></a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php"><i class="fas fa-lock"></i> <?php echo t('login'); ?></a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> <?php echo t('register'); ?></a></li>
                <?php endif; ?>
                <li class="nav-item"><a class="nav-link position-relative" href="cart.php">
                    <i class="fas fa-shopping-cart"></i> <?php echo t('cart'); ?> 
                    <span class="cart-badge" id="cartCount"><?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?></span>
                </a></li>
            </ul>
            <div class="language-switch ms-3">
                <a href="?lang=en" class="<?php echo $lang == 'en' ? 'active' : ''; ?>">🇬🇧 EN</a>
                <a href="?lang=np" class="<?php echo $lang == 'np' ? 'active' : ''; ?>">🇳🇵 NP</a>
            </div>
        </div>
    </div>
</nav>

<style>
    .navbar {
        position: sticky;
        top: 0;
        z-index: 1000;
    }
    
    .navbar-brand {
        transition: transform 0.3s ease;
    }
    
    .navbar-brand:hover {
        transform: scale(1.05);
    }
    
    .logo-container {
        transition: all 0.3s ease;
    }
    
    .navbar-brand:hover .logo-container {
        transform: rotate(5deg);
        box-shadow: 0 6px 15px rgba(0,0,0,0.3);
    }
    
    .nav-link {
        position: relative;
        margin: 0 5px;
        transition: all 0.3s ease;
    }
    
    .nav-link:hover {
        transform: translateY(-2px);
        color: #667eea !important;
    }
    
    .nav-link::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 50%;
        width: 0;
        height: 2px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        transition: all 0.3s ease;
        transform: translateX(-50%);
    }
    
    .nav-link:hover::after {
        width: 80%;
    }
    
    .cart-badge {
        position: absolute;
        top: -8px;
        right: -12px;
        background: linear-gradient(135deg, #e94560, #ff6b6b);
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 11px;
        font-weight: bold;
        min-width: 18px;
        text-align: center;
        box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    
    .language-switch {
        display: flex;
        gap: 8px;
        margin-left: 15px;
        padding-left: 15px;
        border-left: 1px solid rgba(255,255,255,0.2);
    }
    
    .language-switch a {
        color: white;
        text-decoration: none;
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        background: rgba(255,255,255,0.1);
    }
    
    .language-switch a:hover {
        background: linear-gradient(135deg, #667eea, #764ba2);
        transform: translateY(-2px);
    }
    
    .language-switch a.active {
        background: linear-gradient(135deg, #667eea, #764ba2);
        box-shadow: 0 2px 8px rgba(102,126,234,0.4);
    }
    
    @media (max-width: 992px) {
        .language-switch {
            margin-left: 0;
            padding-left: 0;
            border-left: none;
            margin-top: 10px;
            justify-content: center;
        }
        
        .navbar-nav {
            text-align: center;
            padding: 10px 0;
        }
        
        .nav-link::after {
            display: none;
        }
    }
</style>

<script>
    // Update cart count dynamically
    function updateCartCount() {
        fetch('get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const cartBadge = document.getElementById('cartCount');
                if (cartBadge) {
                    cartBadge.textContent = data.count;
                    if (data.count > 0) {
                        cartBadge.style.display = 'inline-block';
                    }
                }
            })
            .catch(error => console.error('Error:', error));
    }
    
    // Update cart count every 5 seconds
    setInterval(updateCartCount, 5000);
</script>