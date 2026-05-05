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

// Update application status
if(isset($_POST['update_status'])) {
    $app_id = $_POST['app_id'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
    $stmt->execute([$status, $app_id]);
    redirect('admissions.php');
}

$applications = $pdo->query("SELECT a.*, u.full_name, u.email, u.phone, c.title as course_title FROM applications a JOIN users u ON a.user_id = u.id JOIN courses c ON a.course_id = c.id ORDER BY a.id DESC")->fetchAll();

include 'includes/admin-header.php';
?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <h2 class="pt-3">Admission Applications</h2>
            
            <div class="table-responsive mt-4">
                <table class="table table-bordered">
                    <thead class="table-primary">
                        <tr><th>ID</th><th>Student</th><th>Course</th><th>Message</th><th>Status</th><th>Applied Date</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach($applications as $app): ?>
                        <tr>
                            <td><?= $app['id'] ?></td>
                            <td>
                                <?= htmlspecialchars($app['full_name']) ?><br>
                                <small><?= $app['email'] ?> | <?= $app['phone'] ?></small>
                            </td>
                            <td><?= htmlspecialchars($app['course_title']) ?></td>
                            <td><?= substr(htmlspecialchars($app['message']), 0, 50) ?></td>
                            <td>
                                <span class="badge bg-<?= $app['status'] == 'pending' ? 'warning' : ($app['status'] == 'approved' ? 'success' : 'danger') ?>">
                                    <?= ucfirst($app['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d M Y', strtotime($app['created_at'])) ?></td>
                            <td>
                                <form method="POST" style="display:inline">
                                    <input type="hidden" name="app_id" value="<?= $app['id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width:120px; display:inline-block">
                                        <option value="pending" <?= $app['status']=='pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="approved" <?= $app['status']=='approved' ? 'selected' : '' ?>>Approve</option>
                                        <option value="rejected" <?= $app['status']=='rejected' ? 'selected' : '' ?>>Reject</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-sm btn-primary">Update</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
<?php include 'includes/admin-footer.php'; ?>