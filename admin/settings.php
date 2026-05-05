<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if(!isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

// Get settings
$stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
$stmt->execute();
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

// If no settings exist, create default
if(!$settings) {
    $stmt = $pdo->prepare("INSERT INTO settings (id, site_name, email, phone, address, whatsapp, facebook, meta_description) VALUES (1, 'SITHM', 'info@sithm.edu.np', '01-5918239', 'Mitranagar-26, Kathmandu, Nepal', '9851272353', 'https://www.facebook.com/skillup.nepal.2025', 'Skillup Institute of Tourism & Hospitality Management - Best training institute in Nepal')");
    $stmt->execute();
    
    // Fetch again
    $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
    $stmt->execute();
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site_name = sanitize($_POST['site_name'] ?? 'SITHM');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $facebook = sanitize($_POST['facebook'] ?? '');
    $whatsapp = sanitize($_POST['whatsapp'] ?? '');
    $meta_description = sanitize($_POST['meta_description'] ?? '');
    
    $logo = $settings['logo'] ?? '';
    if(isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $uploaded_logo = uploadFile($_FILES['logo'], '../uploads/');
        if($uploaded_logo) {
            $logo = $uploaded_logo;
        }
    }
    
    $stmt = $pdo->prepare("UPDATE settings SET site_name=?, email=?, phone=?, address=?, facebook=?, whatsapp=?, meta_description=?, logo=? WHERE id=1");
    if($stmt->execute([$site_name, $email, $phone, $address, $facebook, $whatsapp, $meta_description, $logo])) {
        $success = "Settings updated successfully!";
        
        // Refresh settings
        $stmt = $pdo->prepare("SELECT * FROM settings WHERE id = 1");
        $stmt->execute();
        $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "Failed to update settings!";
    }
}

include 'includes/admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Website Settings</h1>
            </div>
            
            <?php if($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> <?= $success ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">General Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Site Name</label>
                                    <input type="text" name="site_name" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? 'SITHM') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($settings['email'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($settings['phone'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">WhatsApp Number</label>
                                    <input type="text" name="whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp'] ?? '') ?>">
                                    <small class="text-muted">For WhatsApp chat button</small>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Facebook URL</label>
                                    <input type="url" name="facebook" class="form-control" value="<?= htmlspecialchars($settings['facebook'] ?? '') ?>">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control" rows="3"><?= htmlspecialchars($settings['address'] ?? '') ?></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Meta Description (SEO)</label>
                                    <textarea name="meta_description" class="form-control" rows="3"><?= htmlspecialchars($settings['meta_description'] ?? '') ?></textarea>
                                    <small class="text-muted">This appears in search engine results</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Logo Image</label>
                                    <?php if(!empty($settings['logo']) && file_exists('../uploads/' . $settings['logo'])): ?>
                                        <div class="mb-2">
                                            <img src="../uploads/<?= $settings['logo'] ?>" alt="Current Logo" style="height: 60px; width: auto; border: 1px solid #ddd; padding: 5px;">
                                            <br>
                                            <small class="text-muted">Current Logo</small>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" name="logo" class="form-control" accept="image/*">
                                    <small class="text-muted">Upload your logo (PNG, JPG, JPEG). Recommended size: 200x60px</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/admin-footer.php'; ?>