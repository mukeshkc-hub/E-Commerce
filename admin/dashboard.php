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

$totalCourses = $pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalApps = $pdo->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$pendingApps = $pdo->query("SELECT COUNT(*) FROM applications WHERE status = 'pending'")->fetchColumn();
$totalMessages = $pdo->query("SELECT COUNT(*) FROM contacts")->fetchColumn();

include 'includes/admin-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Dashboard</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <span class="text-muted">Welcome, <?= htmlspecialchars($_SESSION['admin_name']) ?>!</span>
                    </div>
                </div>
            </div>
            
            <div class="row mt-4">
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-primary h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Total Courses</h6>
                                    <h2 class="mb-0"><?= $totalCourses ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-book fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="courses.php" class="text-white text-decoration-none mt-2 d-block">
                                Manage Courses <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-success h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Total Students</h6>
                                    <h2 class="mb-0"><?= $totalUsers ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-users fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="users.php" class="text-white text-decoration-none mt-2 d-block">
                                View Students <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-warning h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Applications</h6>
                                    <h2 class="mb-0"><?= $totalApps ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-clipboard-list fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="admissions.php" class="text-white text-decoration-none mt-2 d-block">
                                View Applications <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3 mb-3">
                    <div class="card text-white bg-danger h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="card-title">Pending Apps</h6>
                                    <h2 class="mb-0"><?= $pendingApps ?></h2>
                                </div>
                                <div>
                                    <i class="fas fa-hourglass-half fa-3x opacity-50"></i>
                                </div>
                            </div>
                            <a href="admissions.php?status=pending" class="text-white text-decoration-none mt-2 d-block">
                                Review Now <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mt-3">
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Recent Applications</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $recentApps = $pdo->query("SELECT a.*, u.full_name, c.title FROM applications a JOIN users u ON a.user_id = u.id JOIN courses c ON a.course_id = c.id ORDER BY a.id DESC LIMIT 5")->fetchAll();
                            ?>
                            <?php if(count($recentApps) > 0): ?>
                            <div class="list-group">
                                <?php foreach($recentApps as $app): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars($app['full_name']) ?></strong><br>
                                            <small><?= htmlspecialchars($app['title']) ?></small>
                                        </div>
                                        <div>
                                            <span class="badge bg-<?= $app['status'] == 'pending' ? 'warning' : ($app['status'] == 'approved' ? 'success' : 'danger') ?>">
                                                <?= ucfirst($app['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="text-muted">No applications yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h5 class="mb-0">Contact Messages</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $recentMessages = $pdo->query("SELECT * FROM contacts ORDER BY id DESC LIMIT 5")->fetchAll();
                            ?>
                            <?php if(count($recentMessages) > 0): ?>
                            <div class="list-group">
                                <?php foreach($recentMessages as $msg): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong><?= htmlspecialchars($msg['name']) ?></strong><br>
                                            <small><?= htmlspecialchars($msg['subject']) ?></small>
                                        </div>
                                        <small class="text-muted"><?= date('d M', strtotime($msg['created_at'])) ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="text-muted">No messages yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<?php include 'includes/admin-footer.php'; ?>