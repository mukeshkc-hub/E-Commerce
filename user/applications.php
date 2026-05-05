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

// Get applications
$stmt = $pdo->prepare("
    SELECT a.*, c.title as course_title, c.duration, c.fees 
    FROM applications a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.user_id = ? 
    ORDER BY a.id DESC
");
$stmt->execute([$user_id]);
$applications = $stmt->fetchAll();

include 'includes/user-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/user-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <h2 class="pt-3">My Applications</h2>
            
            <?php if(count($applications) > 0): ?>
                <div class="table-responsive mt-4">
                    <table class="table table-bordered table-hover">
                        <thead class="table-primary">
                            <tr>
                                <th>Course</th>
                                <th>Duration</th>
                                <th>Fees</th>
                                <th>Status</th>
                                <th>Applied Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($applications as $app): ?>
                            <tr>
                                <td><?= htmlspecialchars($app['course_title']) ?></td>
                                <td><?= htmlspecialchars($app['duration']) ?></td>
                                <td>Rs. <?= number_format($app['fees']) ?></td>
                                <td>
                                    <?php if($app['status'] == 'pending'): ?>
                                        <span class="badge bg-warning">Pending</span>
                                    <?php elseif($app['status'] == 'approved'): ?>
                                        <span class="badge bg-success">Approved</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d M Y', strtotime($app['created_at'])) ?></td>
                                <td>
                                    <?php if($app['status'] == 'approved'): ?>
                                        <a href="download-receipt.php?id=<?= $app['id'] ?>" class="btn btn-sm btn-success" target="_blank">
                                            <i class="fas fa-download"></i> Receipt
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info mt-4">
                    <p>You haven't applied for any courses yet.</p>
                    <a href="../courses.php" class="btn btn-primary">Browse Courses</a>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>
<?php include 'includes/user-footer.php'; ?>