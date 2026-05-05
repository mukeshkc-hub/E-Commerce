<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to dashboard
if(isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$debug_info = '';

// Check if form was submitted
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $debug_info .= "Form submitted<br>";
    
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    
    $debug_info .= "Email: " . $email . "<br>";
    $debug_info .= "Password length: " . strlen($password) . "<br>";
    
    try {
        // Query admin
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($admin) {
            $debug_info .= "Admin found in database: " . $admin['name'] . "<br>";
            $debug_info .= "Stored password hash: " . $admin['password'] . "<br>";
            
            // Verify password
            if(password_verify($password, $admin['password'])) {
                $debug_info .= "Password verification: SUCCESS<br>";
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_role'] = $admin['role'];
                header("Location: dashboard.php");
                exit;
            } else {
                $debug_info .= "Password verification: FAILED<br>";
                $error = "Invalid password! Please check your password.";
            }
        } else {
            $debug_info .= "No admin found with email: " . $email . "<br>";
            $error = "Invalid email address!";
        }
    } catch (Exception $e) {
        $debug_info .= "Database error: " . $e->getMessage() . "<br>";
        $error = "Database error occurred. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SITHM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0A1D4D 0%, #1e3a8a 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            max-width: 450px;
            margin: 50px auto;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .card-header {
            background: linear-gradient(135deg, #0A1D4D, #1e3a8a);
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
            text-align: center;
        }
        .btn-login {
            background: linear-gradient(135deg, #0A1D4D, #1e3a8a);
            border: none;
            padding: 12px;
            font-weight: bold;
            transition: all 0.3s;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .logo {
            font-size: 48px;
            color: #C8A74E;
            margin-bottom: 10px;
        }
        .debug-info {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin-top: 10px;
            font-size: 12px;
            font-family: monospace;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card">
                <div class="card-header">
                    <div class="logo">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <h3 class="text-white mb-0">SITHM Admin Panel</h3>
                    <p class="text-white-50">Skillup Institute of Tourism & Hospitality</p>
                </div>
                <div class="card-body p-4">
                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if($debug_info && isset($_POST['email'])): ?>
                        <div class="debug-info" style="display: block; background: #f0f0f0; padding: 10px; margin-bottom: 15px; border-left: 3px solid #ff6b6b; font-size: 12px;">
                            <strong>Debug Info:</strong><br>
                            <?= nl2br($debug_info) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-envelope"></i> Email Address
                            </label>
                            <input type="email" name="email" class="form-control" required autofocus value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="fas fa-key"></i> Password
                            </label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-login w-100">
                            <i class="fas fa-sign-in-alt"></i> Login to Admin Panel
                        </button>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="text-center">
                        <a href="../index.php" class="text-decoration-none">
                            <i class="fas fa-arrow-left"></i> Back to Website
                        </a>
                    </div>
                    
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            Default: admin@sithm.com / Admin@123
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>