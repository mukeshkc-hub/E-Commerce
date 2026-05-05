<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include functions if not already included
if (!function_exists('sanitize')) {
    require_once 'functions.php';
}

// Default contact information (fallback if database not available)
$site_phone = '01-5918239';
$site_email = 'info@sithm.edu.np';
$site_address = 'Mitranagar-26, Kathmandu, Nepal';
$facebook_url = 'https://www.facebook.com/skillup.nepal.2025';
$whatsapp_number = '9851272353';

// Try to get settings from database if $pdo is available
if (isset($pdo) && $pdo !== null) {
    try {
        $settings_stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
        $settings_stmt->execute();
        $settings = $settings_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($settings) {
            $site_phone = $settings['phone'] ?? $site_phone;
            $site_email = $settings['email'] ?? $site_email;
            $site_address = $settings['address'] ?? $site_address;
            $facebook_url = $settings['facebook'] ?? $facebook_url;
            $whatsapp_number = $settings['whatsapp'] ?? $whatsapp_number;
        }
    } catch (Exception $e) {
        // Use default values if database query fails
    }
}

// Simple logo path
$logo_path = 'assets/images/logo.png';
if(file_exists('uploads/logo.png')) {
    $logo_path = 'uploads/logo.png';
} elseif(file_exists('uploads/logo.jpg')) {
    $logo_path = 'uploads/logo.jpg';
} elseif(file_exists('assets/images/logo.png')) {
    $logo_path = 'assets/images/logo.png';
} elseif(file_exists('../uploads/logo.png')) {
    $logo_path = '../uploads/logo.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $site_name ?? 'SITHM - Skillup Institute of Tourism & Hospitality Management'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ============================================ -->
<!-- TOP HEADER BAR - Contact Info & Social Links -->
<!-- ============================================ -->
<div class="top-header-bar">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="top-header-info">
                    <span class="me-3">
                        <i class="fas fa-phone-alt text-gold"></i> 
                        <a href="tel:<?= $site_phone ?>"><?= $site_phone ?></a>
                    </span>
                    <span class="me-3">
                        <i class="fas fa-envelope text-gold"></i> 
                        <a href="mailto:<?= $site_email ?>"><?= $site_email ?></a>
                    </span>
                    <span>
                        <i class="fas fa-map-marker-alt text-gold"></i> 
                        <?= htmlspecialchars($site_address) ?>
                    </span>
                </div>
            </div>
            <div class="col-md-4 text-end">
                <div class="top-header-social">
                    <a href="<?= $facebook_url ?>" target="_blank" class="me-2"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://wa.me/<?= $whatsapp_number ?>" target="_blank" class="me-2"><i class="fab fa-whatsapp"></i></a>
                    <a href="#" target="_blank" class="me-2"><i class="fab fa-instagram"></i></a>
                    <a href="#" target="_blank"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================ -->
<!-- MAIN NAVIGATION BAR - Logo, Menu, CTA Button -->
<!-- ============================================ -->
<nav class="navbar navbar-expand-lg main-navbar sticky-top">
    <div class="container">
        <!-- Logo with FIXED SIZE -->
        <a class="navbar-brand" href="index.php">
            <?php if(file_exists($logo_path)): ?>
                <img src="<?= $logo_path ?>" alt="SITHM Logo" style="height: 50px; width: auto; max-width: 180px;">
            <?php else: ?>
                <div class="logo-text">
                    <span class="logo-main">SITHM</span>
                    <span class="logo-sub">Skillup Institute of Tourism & Hospitality</span>
                </div>
            <?php endif; ?>
        </a>
        
        <!-- Mobile Toggle Button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Navigation Menu -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : '' ?>" href="about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : '' ?>" href="courses.php">Courses</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'active' : '' ?>" href="gallery.php">Gallery</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'video-price-list.php' ? 'active' : '' ?>" href="video-price-list.php">
                        <i class="fas fa-video"></i> Video Price
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : '' ?>" href="contact.php">Contact</a>
                </li>
                
                <!-- Dynamic Login/User Links -->
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?= $_SESSION['user_name'] ?? 'Account' ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="user/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                            <li><a class="dropdown-item" href="user/profile.php"><i class="fas fa-user"></i> My Profile</a></li>
                            <li><a class="dropdown-item" href="user/applications.php"><i class="fas fa-clipboard-list"></i> Applications</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php elseif(isset($_SESSION['admin_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="admin/dashboard.php">
                            <i class="fas fa-shield-alt"></i> Admin Panel
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : '' ?>" href="login.php">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : '' ?>" href="register.php">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
                
                <!-- CTA Button -->
                <li class="nav-item ms-lg-3">
                    <a class="btn btn-gold btn-enroll rounded-pill" href="contact.php">
                        <i class="fas fa-graduation-cap"></i> Enroll Now
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Main Content Start -->
<main>