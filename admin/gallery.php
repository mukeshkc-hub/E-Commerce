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

// Delete image
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image filename first
    $stmt = $pdo->prepare("SELECT image FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $image = $stmt->fetch();
    
    if($image) {
        // Delete file from server
        $file_path = '../uploads/gallery/' . $image['image'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
        $stmt->execute([$id]);
    }
    header("Location: gallery.php");
    exit;
}

// Upload image
$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $title = sanitize($_POST['title']);
    
    if(empty($title)) {
        $error = "Please enter an image title!";
    } elseif(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image = uploadFile($_FILES['image'], '../uploads/gallery/');
        if($image) {
            $stmt = $pdo->prepare("INSERT INTO gallery (image, title) VALUES (?, ?)");
            if($stmt->execute([$image, $title])) {
                $success = "Image uploaded successfully!";
            } else {
                $error = "Failed to save to database!";
            }
        } else {
            $error = "Failed to upload image! Allowed formats: JPG, JPEG, PNG, GIF, WEBP";
        }
    } else {
        $error = "Please select an image to upload!";
    }
}

$gallery = $pdo->query("SELECT * FROM gallery ORDER BY id DESC")->fetchAll();

include 'includes/admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Gallery Management</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="fas fa-upload"></i> Upload New Image
                </button>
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
            
            <?php if(count($gallery) > 0): ?>
                <div class="row mt-4">
                    <?php foreach($gallery as $item): ?>
                        <div class="col-md-3 mb-4">
                            <div class="card h-100 shadow-sm">
                                <?php if(file_exists('../uploads/gallery/' . $item['image'])): ?>
                                    <img src="../uploads/gallery/<?= $item['image'] ?>" class="card-img-top" style="height: 200px; object-fit: cover;" alt="<?= htmlspecialchars($item['title']) ?>">
                                <?php else: ?>
                                    <div class="bg-secondary text-white text-center py-5">
                                        <i class="fas fa-image fa-3x"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="card-body">
                                    <h6 class="card-title"><?= htmlspecialchars($item['title']) ?></h6>
                                    <small class="text-muted">Uploaded: <?= date('d M Y', strtotime($item['created_at'])) ?></small>
                                </div>
                                <div class="card-footer bg-white">
                                    <a href="gallery.php?delete=<?= $item['id'] ?>" class="btn btn-danger btn-sm w-100" onclick="return confirm('Delete this image?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info text-center mt-4">
                    <i class="fas fa-info-circle fa-2x mb-2"></i>
                    <p>No images in gallery yet. Click "Upload New Image" to add photos.</p>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1D4D; color: white;">
                <h5 class="modal-title"><i class="fas fa-cloud-upload-alt"></i> Upload Image to Gallery</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" id="uploadForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Image Title *</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g., Campus View, Training Session, etc.">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Image *</label>
                        <input type="file" name="image" class="form-control" accept="image/*" required onchange="previewImage(this)">
                        <small class="text-muted">Allowed formats: JPG, JPEG, PNG, GIF, WEBP. Max size: 5MB</small>
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img id="preview" src="#" alt="Preview" style="max-width: 100%; max-height: 200px; border-radius: 5px;">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload Image</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewImage(input) {
    var preview = document.getElementById('imagePreview');
    var img = document.getElementById('preview');
    
    if(input.files && input.files[0]) {
        var reader = new FileReader();
        
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include 'includes/admin-footer.php'; ?>