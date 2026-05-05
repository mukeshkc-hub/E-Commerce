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

// Delete course
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get image to delete file
    $stmt = $pdo->prepare("SELECT image FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $course = $stmt->fetch();
    
    if($course && $course['image']) {
        $file_path = '../uploads/courses/' . $course['image'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: courses.php");
    exit;
}

// Add/Edit course
$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_course'])) {
    $title = sanitize($_POST['title']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $duration = sanitize($_POST['duration']);
    $fees = (float)$_POST['fees'];
    $description = sanitize($_POST['description']);
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $course_id = isset($_POST['course_id']) ? (int)$_POST['course_id'] : 0;
    
    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $image = uploadFile($_FILES['image'], '../uploads/courses/');
        if(!$image) {
            $error = "Failed to upload image. Allowed formats: JPG, PNG, JPEG, GIF";
        }
    }
    
    if(empty($error)) {
        try {
            if($course_id > 0) {
                // Update existing course
                if($image) {
                    // Delete old image
                    $stmt = $pdo->prepare("SELECT image FROM courses WHERE id = ?");
                    $stmt->execute([$course_id]);
                    $old = $stmt->fetch();
                    if($old && $old['image'] && file_exists('../uploads/courses/' . $old['image'])) {
                        unlink('../uploads/courses/' . $old['image']);
                    }
                    
                    $stmt = $pdo->prepare("UPDATE courses SET title=?, slug=?, duration=?, fees=?, description=?, status=?, image=? WHERE id=?");
                    $stmt->execute([$title, $slug, $duration, $fees, $description, $status, $image, $course_id]);
                } else {
                    $stmt = $pdo->prepare("UPDATE courses SET title=?, slug=?, duration=?, fees=?, description=?, status=? WHERE id=?");
                    $stmt->execute([$title, $slug, $duration, $fees, $description, $status, $course_id]);
                }
                $success = "Course updated successfully!";
            } else {
                // Insert new course
                $stmt = $pdo->prepare("INSERT INTO courses (title, slug, duration, fees, description, status, image) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$title, $slug, $duration, $fees, $description, $status, $image]);
                $success = "Course added successfully!";
            }
            
            // Clear any cached data
            if(function_exists('opcache_reset')) {
                opcache_reset();
            }
            
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get single course for editing
$edit_course = null;
if(isset($_GET['edit']) && !empty($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
    $stmt->execute([$id]);
    $edit_course = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all courses
$stmt = $pdo->prepare("SELECT * FROM courses ORDER BY id DESC");
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Manage Courses</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#courseModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add New Course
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
            
            <div class="table-responsive mt-4">
                <table class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Title</th>
                            <th>Duration</th>
                            <th>Fees (Rs.)</th>
                            <th>Status</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($courses) > 0): ?>
                            <?php foreach($courses as $course): ?>
                            <tr>
                                <td><?= $course['id'] ?></td>
                                <td>
                                    <?php if(!empty($course['image']) && file_exists('../uploads/courses/' . $course['image'])): ?>
                                        <img src="../uploads/courses/<?= $course['image'] ?>" width="50" height="50" style="object-fit:cover; border-radius:5px;">
                                    <?php else: ?>
                                        <div class="bg-secondary text-white text-center" style="width:50px; height:50px; line-height:50px; border-radius:5px;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($course['title']) ?></td>
                                <td><?= htmlspecialchars($course['duration']) ?></td>
                                <td>Rs. <?= number_format($course['fees']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $course['status'] ? 'success' : 'danger' ?>">
                                        <?= $course['status'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?= $course['id'] ?>" class="btn btn-sm btn-warning" onclick="editCourse(<?= htmlspecialchars(json_encode($course)) ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?= $course['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this course?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center">No courses found. Click "Add New Course" to create one.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- Course Modal -->
<div class="modal fade" id="courseModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1D4D; color: white;">
                <h5 class="modal-title"><i class="fas fa-book"></i> Add/Edit Course</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="course_id" id="course_id" value="0">
                    
                    <div class="mb-3">
                        <label class="form-label">Course Title *</label>
                        <input type="text" name="title" id="title" class="form-control" required>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Duration *</label>
                                <input type="text" name="duration" id="duration" class="form-control" required placeholder="e.g., 3 Months, 15 Days">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Fees (Rs.) *</label>
                                <input type="number" name="fees" id="fees" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="4"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Course Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*" onchange="previewImage(this)">
                        <div id="imagePreview" class="mt-2" style="display: none;">
                            <img id="preview" src="#" alt="Preview" style="max-height: 150px; border-radius: 5px;">
                        </div>
                        <small class="text-muted">Leave empty to keep current image. Recommended size: 400x300px</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="status" class="form-control">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_course" class="btn btn-primary">Save Course</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('course_id').value = '0';
    document.getElementById('title').value = '';
    document.getElementById('duration').value = '';
    document.getElementById('fees').value = '';
    document.getElementById('description').value = '';
    document.getElementById('status').value = '1';
    document.getElementById('imagePreview').style.display = 'none';
}

function editCourse(course) {
    document.getElementById('course_id').value = course.id;
    document.getElementById('title').value = course.title;
    document.getElementById('duration').value = course.duration;
    document.getElementById('fees').value = course.fees;
    document.getElementById('description').value = course.description;
    document.getElementById('status').value = course.status;
    document.getElementById('imagePreview').style.display = 'none';
    
    var modal = new bootstrap.Modal(document.getElementById('courseModal'));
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

<?php if($edit_course): ?>
    document.addEventListener('DOMContentLoaded', function() {
        editCourse(<?= json_encode($edit_course) ?>);
    });
<?php endif; ?>
</script>

<?php include 'includes/admin-footer.php'; ?>