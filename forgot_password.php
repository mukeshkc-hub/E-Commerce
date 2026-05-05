<?php
// forgot_password.php
require_once 'config/database.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $token = bin2hex(random_bytes(32));
        $pdo->prepare("UPDATE users SET reset_token = ? WHERE email = ?")->execute([$token, $email]);
        $message = "Password reset link sent to your email (demo: use reset link)";
    } else {
        $message = "Email not found";
    }
}
?>
<!DOCTYPE html>
<html><head><title>Forgot Password</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body><div class="container mt-5"><div class="card" style="max-width:400px;margin:auto"><div class="card-body"><h3>Reset Password</h3><?php if($message) echo "<div class='alert alert-info'>$message</div>"; ?><form method="POST"><input type="email" name="email" class="form-control mb-3" placeholder="Your Email" required><button type="submit" class="btn btn-primary w-100">Send Reset Link</button></form></div></div></div></body></html>