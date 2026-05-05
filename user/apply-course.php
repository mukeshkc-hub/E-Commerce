<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
if(!isLoggedIn()) redirect('../login.php');

$course_id = $_GET['id'] ?? 0;

// Get course details
$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? AND status = 1");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if(!$course) {
    $_SESSION['error'] = "Course not found!";
    redirect('../courses.php');
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = sanitize($_POST['message']);
    
    // Check if already applied
    $stmt = $pdo->prepare("SELECT id FROM applications WHERE user_id = ? AND course_id = ?");
    $stmt->execute([$_SESSION['user_id'], $course_id]);
    if($stmt->fetch()) {
        $error = "You have already applied for this course!";
    } else {
        $stmt = $pdo->prepare("INSERT INTO applications (user_id, course_id, message) VALUES (?,?,?)");
        if($stmt->execute([$_SESSION['user_id'], $course_id, $message])) {
            $success = "Application submitted successfully! We will contact you soon.";
        } else {
            $error = "Failed to submit application. Please try again.";
        }
    }
}

include 'includes/user-header.php';
?>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Apply for: <?= htmlspecialchars($course['title']) ?></h4>
                </div>
                <div class="card-body">
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                        <div class="mt-3">
                            <a href="applications.php" class="btn btn-primary">View My Applications</a>
                            <a href="../courses.php" class="btn btn-secondary">Browse More Courses</a>
                        </div>
                    <?php else: ?>
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <strong>Course Details:</strong><br>
                            Duration: <?= $course['duration'] ?><br>
                            Fees: Rs. <?= number_format($course['fees']) ?>
                        </div>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label>Additional Message (Optional)</label>
                                <textarea name="message" class="form-control" rows="4" placeholder="Any questions or comments?"></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit Application</button>
                            <a href="../courses.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/user-footer.php'; ?>