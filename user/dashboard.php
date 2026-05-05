<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if(!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if(!$user) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Get total applications
$stmt = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_applications = $stmt->fetchColumn();

// Get recent applications
$stmt = $pdo->prepare("SELECT a.*, c.title as course_title FROM applications a JOIN courses c ON a.course_id = c.id WHERE a.user_id = ? ORDER BY a.id DESC LIMIT 5");
$stmt->execute([$user_id]);
$recent_applications = $stmt->fetchAll();

include 'includes/user-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/user-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2" style="color: #0A1D4D;">Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="text-muted">
                        Welcome back, <strong style="color: #C8A74E;"><?= htmlspecialchars($user['full_name']) ?></strong>!
                    </div>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="row mt-4">
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Total Applications</h6>
                                    <h2 class="mb-0"><?= $total_applications ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-clipboard-list fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="applications.php" class="text-white text-decoration-none mt-2 d-block">
                                View Details <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Profile Status</h6>
                                    <h2 class="mb-0"><?= $user['status'] ? 'Active' : 'Inactive' ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-user-check fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="profile.php" class="text-white text-decoration-none mt-2 d-block">
                                Update Profile <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Browse Courses</h6>
                                    <h2 class="mb-0">New Skills</h2>
                                </div>
                                <div>
                                    <i class="fas fa-graduation-cap fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="../courses.php" class="text-white text-decoration-none mt-2 d-block">
                                Explore Now <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Applications -->
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0" style="color: #0A1D4D;">
                        <i class="fas fa-history"></i> Recent Applications
                    </h5>
                </div>
                <div class="card-body">
                    <?php if(count($recent_applications) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Status</th>
                                        <th>Applied Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($recent_applications as $app): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($app['course_title']) ?></td>
                                            <td>
                                                <?php if($app['status'] == 'pending'): ?>
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-clock"></i> Pending
                                                    </span>
                                                <?php elseif($app['status'] == 'approved'): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check-circle"></i> Approved
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">
                                                        <i class="fas fa-times-circle"></i> Rejected
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= date('d M Y', strtotime($app['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No applications yet.</p>
                            <a href="../courses.php" class="btn btn-primary">
                                <i class="fas fa-book-open"></i> Browse Courses
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include 'includes/user-footer.php'; ?>