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


// Delete testimonial
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->execute([$id]);
    redirect('testimonials.php');
}

// Add/Edit testimonial
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_testimonial'])) {
    $name = sanitize($_POST['name']);
    $review = sanitize($_POST['review']);
    $rating = $_POST['rating'];
    
    $photo = '';
    if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $photo = uploadFile($_FILES['photo'], '../uploads/testimonials/');
    }
    
    if($_POST['testimonial_id']) {
        if($photo) {
            $stmt = $pdo->prepare("UPDATE testimonials SET name=?, review=?, rating=?, photo=? WHERE id=?");
            $stmt->execute([$name, $review, $rating, $photo, $_POST['testimonial_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE testimonials SET name=?, review=?, rating=? WHERE id=?");
            $stmt->execute([$name, $review, $rating, $_POST['testimonial_id']]);
        }
    } else {
        $stmt = $pdo->prepare("INSERT INTO testimonials (name, review, rating, photo) VALUES (?,?,?,?)");
        $stmt->execute([$name, $review, $rating, $photo]);
    }
    redirect('testimonials.php');
}

$testimonials = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC")->fetchAll();

include 'includes/admin-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between pt-3">
                <h2>Student Testimonials</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#testimonialModal" onclick="resetTestimonialForm()">+ Add Testimonial</button>
            </div>
            
            <div class="row mt-4">
                <?php foreach($testimonials as $t): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <?php if($t['photo']): ?>
                                    <img src="../uploads/testimonials/<?= $t['photo'] ?>" class="rounded-circle me-3" width="50" height="50">
                                <?php endif; ?>
                                <div>
                                    <h6 class="mb-0"><?= htmlspecialchars($t['name']) ?></h6>
                                    <div class="text-warning"><?= str_repeat('★', $t['rating']) ?></div>
                                </div>
                            </div>
                            <p><?= nl2br(htmlspecialchars($t['review'])) ?></p>
                            <div class="mt-2">
                                <button class="btn btn-sm btn-warning" onclick="editTestimonial(<?= htmlspecialchars(json_encode($t)) ?>)">Edit</button>
                                <a href="testimonials.php?delete=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this testimonial?')">Delete</a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<!-- Testimonial Modal -->
<div class="modal fade" id="testimonialModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Add/Edit Testimonial</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="testimonial_id" id="testimonial_id" value="0">
                    <div class="mb-3">
                        <label>Student Name</label>
                        <input type="text" name="name" id="testimonial_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Rating (1-5)</label>
                        <select name="rating" id="testimonial_rating" class="form-control">
                            <option value="5">★★★★★ (5)</option>
                            <option value="4">★★★★☆ (4)</option>
                            <option value="3">★★★☆☆ (3)</option>
                            <option value="2">★★☆☆☆ (2)</option>
                            <option value="1">★☆☆☆☆ (1)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Review</label>
                        <textarea name="review" id="testimonial_review" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label>Photo (Optional)</label>
                        <input type="file" name="photo" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="save_testimonial" class="btn btn-primary">Save Testimonial</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetTestimonialForm() {
    document.getElementById('testimonial_id').value = '0';
    document.getElementById('testimonial_name').value = '';
    document.getElementById('testimonial_rating').value = '5';
    document.getElementById('testimonial_review').value = '';
}

function editTestimonial(t) {
    document.getElementById('testimonial_id').value = t.id;
    document.getElementById('testimonial_name').value = t.name;
    document.getElementById('testimonial_rating').value = t.rating;
    document.getElementById('testimonial_review').value = t.review;
    var modal = new bootstrap.Modal(document.getElementById('testimonialModal'));
    modal.show();
}
</script>

<?php include 'includes/admin-footer.php'; ?>