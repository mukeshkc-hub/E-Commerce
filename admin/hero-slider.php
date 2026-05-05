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

// Delete slide
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image to delete
    $stmt = $pdo->prepare("SELECT image FROM hero_slider WHERE id = ?");
    $stmt->execute([$id]);
    $slide = $stmt->fetch();
    
    if($slide && $slide['image']) {
        $file_path = '../assets/images/' . $slide['image'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM hero_slider WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: hero-slider.php?msg=deleted");
    exit;
}

// Toggle slide status
if(isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE hero_slider SET status = NOT status WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: hero-slider.php?msg=updated");
    exit;
}

// Add/Edit slide
$success = '';
$error = '';
$edit_slide = null;

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $title = sanitize($_POST['title'] ?? '');
    $subtitle = sanitize($_POST['subtitle'] ?? '');
    $button_text = sanitize($_POST['button_text'] ?? '');
    $button_link = sanitize($_POST['button_link'] ?? '');
    $order_position = (int)($_POST['order_position'] ?? 0);
    $status = isset($_POST['status']) ? 1 : 0;
    $slide_id = isset($_POST['slide_id']) ? (int)$_POST['slide_id'] : 0;
    
    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image = uploadFile($_FILES['image'], '../assets/images/');
        if(!$image) {
            $error = "Failed to upload image. Allowed formats: JPG, PNG, JPEG, WEBP";
        }
    }
    
    if(empty($error)) {
        try {
            if($slide_id > 0) {
                // Update existing slide
                if($image) {
                    // Delete old image
                    $stmt = $pdo->prepare("SELECT image FROM hero_slider WHERE id = ?");
                    $stmt->execute([$slide_id]);
                    $old = $stmt->fetch();
                    if($old && $old['image'] && file_exists('../assets/images/' . $old['image'])) {
                        unlink('../assets/images/' . $old['image']);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE hero_slider SET title=?, subtitle=?, image=?, button_text=?, button_link=?, order_position=?, status=? WHERE id=?");
                    $stmt->execute([$title, $subtitle, $image, $button_text, $button_link, $order_position, $status, $slide_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE hero_slider SET title=?, subtitle=?, button_text=?, button_link=?, order_position=?, status=? WHERE id=?");
                    $stmt->execute([$title, $subtitle, $button_text, $button_link, $order_position, $status, $slide_id]);
                }
                $success = "Slide updated successfully!";
            } else {
                // Insert new slide
                if(!$image) {
                    $error = "Please select an image for new slide!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO hero_slider (title, subtitle, image, button_text, button_link, order_position, status) VALUES (?,?,?,?,?,?,?)");
                    $stmt->execute([$title, $subtitle, $image, $button_text, $button_link, $order_position, $status]);
                    $success = "Slide added successfully!";
                }
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get slide for editing
if(isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM hero_slider WHERE id = ?");
    $stmt->execute([$id]);
    $edit_slide = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all slides
$stmt = $pdo->prepare("SELECT * FROM hero_slider ORDER BY order_position ASC");
$stmt->execute();
$slides = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/admin-header.php';
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Hero Slider Management</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#slideModal" onclick="resetForm()">
        <i class="fas fa-plus"></i> Add New Slide
    </button>
</div>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> Slide deleted successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle"></i> Slide status updated!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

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

<div class="table-responsive mt-4">
    <table class="table table-bordered table-hover">
        <thead class="table-primary">
            <tr>
                <th width="50">Order</th>
                <th width="150">Image</th>
                <th>Title</th>
                <th>Subtitle</th>
                <th>Button</th>
                <th width="100">Status</th>
                <th width="150">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($slides) > 0): ?>
                <?php foreach($slides as $slide): ?>
                <tr>
                    <td class="text-center"><?= $slide['order_position'] ?></td>
                    <td class="text-center">
                        <?php if(!empty($slide['image']) && file_exists('../assets/images/' . $slide['image'])): ?>
                            <img src="../assets/images/<?= $slide['image'] ?>" width="80" height="50" style="object-fit:cover; border-radius:5px;">
                        <?php else: ?>
                            <div class="bg-secondary text-white text-center" style="width:80px; height:50px; line-height:50px;">
                                <i class="fas fa-image"></i>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($slide['title']) ?></strong></td>
                    <td><?= substr(htmlspecialchars($slide['subtitle']), 0, 60) ?>...</td>
                    <td>
                        <?= htmlspecialchars($slide['button_text']) ?><br>
                        <small class="text-muted">→ <?= $slide['button_link'] ?></small>
                    </td>
                    <td class="text-center">
                        <a href="?toggle=<?= $slide['id'] ?>" class="btn btn-sm <?= $slide['status'] ? 'btn-success' : 'btn-secondary' ?>">
                            <?= $slide['status'] ? 'Active' : 'Inactive' ?>
                        </a>
                    </td>
                    <td class="text-center">
                        <a href="?edit=<?= $slide['id'] ?>" class="btn btn-sm btn-warning" onclick="editSlide(<?= htmlspecialchars(json_encode($slide)) ?>)">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <a href="?delete=<?= $slide['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this slide?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No slides found. Click "Add New Slide" to create one.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Slide Modal -->
<div class="modal fade" id="slideModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1D4D; color: white;">
                <h5 class="modal-title"><i class="fas fa-image"></i> Add/Edit Slide</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="slide_id" id="slide_id" value="0">
                    
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subtitle</label>
                        <textarea name="subtitle" id="subtitle" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Button Text</label>
                                <input type="text" name="button_text" id="button_text" class="form-control" placeholder="e.g., Learn More">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Button Link</label>
                                <input type="text" name="button_link" id="button_link" class="form-control" placeholder="e.g., courses.php">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Order Position</label>
                                <input type="number" name="order_position" id="order_position" class="form-control" value="0">
                                <small class="text-muted">Lower number appears first</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Status</label>
                                <select name="status" id="status" class="form-control">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Slide Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this)">
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img id="preview" src="#" alt="Preview" style="max-height: 150px; border-radius: 5px;">
                        </div>
                        <small class="text-muted">Recommended size: 1920x1080px. Leave empty to keep current image.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Slide</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('slide_id').value = '0';
    document.getElementById('title').value = '';
    document.getElementById('subtitle').value = '';
    document.getElementById('button_text').value = '';
    document.getElementById('button_link').value = '';
    document.getElementById('order_position').value = '0';
    document.getElementById('status').value = '1';
    document.getElementById('imagePreview').style.display = 'none';
}

function editSlide(slide) {
    document.getElementById('slide_id').value = slide.id;
    document.getElementById('title').value = slide.title;
    document.getElementById('subtitle').value = slide.subtitle || '';
    document.getElementById('button_text').value = slide.button_text || '';
    document.getElementById('button_link').value = slide.button_link || '';
    document.getElementById('order_position').value = slide.order_position;
    document.getElementById('status').value = slide.status;
    document.getElementById('imagePreview').style.display = 'none';
    
    var modal = new bootstrap.Modal(document.getElementById('slideModal'));
    modal.show();
}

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

<?php if($edit_slide): ?>
    document.addEventListener('DOMContentLoaded', function() {
        editSlide(<?= json_encode($edit_slide) ?>);
    });
<?php endif; ?>
</script>

<?php include 'includes/admin-footer.php'; ?>