<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
if(!isLoggedIn()) redirect('../login.php');

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    
    if(!validateName($full_name)) {
        $error = "Invalid name format.";
    } elseif(!validateNepalPhone($phone)) {
        $error = "Invalid phone number.";
    } else {
        // Check duplicate phone
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? AND id != ?");
        $stmt->execute([$phone, $user_id]);
        if($stmt->fetch()) {
            $error = "Phone number already registered with another account.";
        } else {
            // Handle photo upload
            $photo = $user['photo'];
            if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
                $uploaded = uploadFile($_FILES['photo'], '../uploads/users/');
                if($uploaded) $photo = $uploaded;
            }
            
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, photo = ? WHERE id = ?");
            if($stmt->execute([$full_name, $phone, $photo, $user_id])) {
                $_SESSION['user_name'] = $full_name;
                $success = "Profile updated successfully!";
                // Refresh user data
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            } else {
                $error = "Failed to update profile.";
            }
        }
    }
}

include 'includes/user-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/user-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <h2 class="pt-3">Edit Profile</h2>
            
            <div class="card mt-4">
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label>Profile Photo</label>
                            <?php if($user['photo'] && $user['photo'] != 'default.png'): ?>
                                <div class="mb-2">
                                    <img src="../uploads/users/<?= $user['photo'] ?>" width="100" height="100" class="rounded-circle">
                                </div>
                            <?php endif; ?>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                        </div>
                        <div class="mb-3">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required pattern="[A-Za-z\s]+">
                        </div>
                        <div class="mb-3">
                            <label>Email (Cannot be changed)</label>
                            <input type="email" class="form-control" value="<?= $user['email'] ?>" disabled>
                        </div>
                        <div class="mb-3">
                            <label>Phone Number *</label>
                            <input type="tel" name="phone" class="form-control" value="<?= $user['phone'] ?>" required pattern="98[0-9]{8}|97[0-9]{8}|96[0-9]{8}">
                            <small class="text-muted">Format: 98XXXXXXXX, 97XXXXXXXX, or 96XXXXXXXX</small>
                        </div>
                        <button type="submit" class="btn btn-primary">Update Profile</button>
                        <a href="change-password.php" class="btn btn-secondary">Change Password</a>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include 'includes/user-footer.php'; ?>