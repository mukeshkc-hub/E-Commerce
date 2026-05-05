<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
if(!isLoggedIn()) redirect('../login.php');

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if(!password_verify($current, $user['password'])) {
        $error = "Current password is incorrect!";
    } elseif(strlen($new) < 8 || !preg_match('/[A-Z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $error = "New password must be at least 8 characters with uppercase and number!";
    } elseif($new !== $confirm) {
        $error = "New passwords do not match!";
    } else {
        $hashed = password_hash($new, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if($stmt->execute([$hashed, $_SESSION['user_id']])) {
            $success = "Password changed successfully! Please login again.";
            session_destroy();
            echo "<script>setTimeout(function(){ window.location.href='../login.php'; }, 2000);</script>";
        } else {
            $error = "Failed to change password.";
        }
    }
}

include 'includes/user-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/user-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="card mt-4" style="max-width:500px">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Change Password</h4>
                </div>
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= $success ?><br>Redirecting to login...</div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if(!$success): ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label>Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>New Password</label>
                            <input type="password" name="new_password" class="form-control" required>
                            <small class="text-muted">Min 8 characters, 1 uppercase, 1 number</small>
                        </div>
                        <div class="mb-3">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Change Password</button>
                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include 'includes/user-footer.php'; ?>