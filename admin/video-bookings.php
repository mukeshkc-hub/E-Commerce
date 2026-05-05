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

// Update booking status
if(isset($_POST['update_status'])) {
    $id = (int)$_POST['booking_id'];
    $status = $_POST['status'];
    $payment_status = $_POST['payment_status'];
    $notes = sanitize($_POST['notes']);
    
    $stmt = $pdo->prepare("UPDATE video_bookings SET status = ?, payment_status = ?, notes = ? WHERE id = ?");
    $stmt->execute([$status, $payment_status, $notes, $id]);
    header("Location: video-bookings.php?msg=updated");
    exit;
}

// Delete booking
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM video_bookings WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: video-bookings.php?msg=deleted");
    exit;
}

// Get filter parameters
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT * FROM video_bookings WHERE 1=1";
$params = [];

if($status_filter != 'all') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

if(!empty($search)) {
    $query .= " AND (customer_name LIKE ? OR booking_no LIKE ? OR phone LIKE ? OR service_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$query .= " ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get statistics
$total_bookings = $pdo->query("SELECT COUNT(*) FROM video_bookings")->fetchColumn();
$pending_bookings = $pdo->query("SELECT COUNT(*) FROM video_bookings WHERE status = 'pending'")->fetchColumn();
$confirmed_bookings = $pdo->query("SELECT COUNT(*) FROM video_bookings WHERE status = 'confirmed'")->fetchColumn();
$completed_bookings = $pdo->query("SELECT COUNT(*) FROM video_bookings WHERE status = 'completed'")->fetchColumn();

include 'includes/admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Video Service Bookings</h1>
            </div>
            
            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card text-white bg-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Total Bookings</h6>
                                    <h2 class="mb-0"><?= $total_bookings ?></h2>
                                </div>
                                <i class="fas fa-calendar-alt fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Pending</h6>
                                    <h2 class="mb-0"><?= $pending_bookings ?></h2>
                                </div>
                                <i class="fas fa-clock fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Confirmed</h6>
                                    <h2 class="mb-0"><?= $confirmed_bookings ?></h2>
                                </div>
                                <i class="fas fa-check-circle fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h6 class="card-title">Completed</h6>
                                    <h2 class="mb-0"><?= $completed_bookings ?></h2>
                                </div>
                                <i class="fas fa-award fa-2x opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Search and Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <input type="text" name="search" class="form-control" placeholder="Search by name, booking no, phone" value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-control">
                                <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>All Status</option>
                                <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="confirmed" <?= $status_filter == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                <option value="completed" <?= $status_filter == 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                        <div class="col-md-3">
                            <a href="video-bookings.php" class="btn btn-secondary w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
            
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success">Booking status updated successfully!</div>
            <?php endif; ?>
            
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-success">Booking deleted successfully!</div>
            <?php endif; ?>
            
            <!-- Bookings Table -->
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>Booking No</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Contact</th>
                            <th>Preferred Date</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Booked On</th>
                            <th width="150">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($bookings) > 0): ?>
                            <?php foreach($bookings as $booking): ?>
                            <tr>
                                <td><?= $booking['id'] ?></td>
                                <td><strong><?= $booking['booking_no'] ?></strong></td>
                                <td><?= htmlspecialchars($booking['customer_name']) ?></td>
                                <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                <td>
                                    <?= htmlspecialchars($booking['phone']) ?><br>
                                    <small><?= htmlspecialchars($booking['email']) ?></small>
                                 </td>
                                <td><?= $booking['preferred_date'] ? date('d M Y', strtotime($booking['preferred_date'])) : 'Not set' ?></td>
                                <td>
                                    <?php
                                    $status_class = [
                                        'pending' => 'warning',
                                        'confirmed' => 'info',
                                        'completed' => 'success',
                                        'cancelled' => 'danger'
                                    ][$booking['status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $status_class ?>"><?= ucfirst($booking['status']) ?></span>
                                 </td>
                                <td>
                                    <?php
                                    $payment_class = [
                                        'unpaid' => 'danger',
                                        'partial' => 'warning',
                                        'paid' => 'success'
                                    ][$booking['payment_status']] ?? 'secondary';
                                    ?>
                                    <span class="badge bg-<?= $payment_class ?>"><?= ucfirst($booking['payment_status']) ?></span>
                                 </td>
                                <td><?= date('d M Y', strtotime($booking['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-primary" onclick="viewBooking(<?= htmlspecialchars(json_encode($booking)) ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <a href="?delete=<?= $booking['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this booking?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                 </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center">No bookings found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>

<!-- View Booking Modal -->
<div class="modal fade" id="viewBookingModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(135deg, #0A1D4D, #1e3a8a); color: white;">
                <h5 class="modal-title"><i class="fas fa-file-alt"></i> Booking Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="booking_id" id="booking_id">
                    <div class="row">
                        <div class="col-md-6">
                            <label><strong>Booking No:</strong></label>
                            <p id="display_booking_no" class="border-bottom pb-2"></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Customer Name:</strong></label>
                            <p id="display_customer_name" class="border-bottom pb-2"></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label><strong>Service:</strong></label>
                            <p id="display_service" class="border-bottom pb-2"></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Preferred Date:</strong></label>
                            <p id="display_date" class="border-bottom pb-2"></p>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label><strong>Email:</strong></label>
                            <p id="display_email" class="border-bottom pb-2"></p>
                        </div>
                        <div class="col-md-6">
                            <label><strong>Phone:</strong></label>
                            <p id="display_phone" class="border-bottom pb-2"></p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label><strong>Message:</strong></label>
                        <p id="display_message" class="border-bottom pb-2"></p>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <label>Status</label>
                            <select name="status" id="edit_status" class="form-control">
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Payment Status</label>
                            <select name="payment_status" id="edit_payment" class="form-control">
                                <option value="unpaid">Unpaid</option>
                                <option value="partial">Partial</option>
                                <option value="paid">Paid</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label>Total Amount (Rs.)</label>
                            <input type="number" name="total_amount" id="edit_amount" class="form-control">
                        </div>
                    </div>
                    <div class="mb-3 mt-3">
                        <label>Admin Notes</label>
                        <textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function viewBooking(booking) {
    document.getElementById('booking_id').value = booking.id;
    document.getElementById('display_booking_no').innerText = booking.booking_no;
    document.getElementById('display_customer_name').innerText = booking.customer_name;
    document.getElementById('display_service').innerText = booking.service_name;
    document.getElementById('display_date').innerText = booking.preferred_date || 'Not specified';
    document.getElementById('display_email').innerText = booking.email;
    document.getElementById('display_phone').innerText = booking.phone;
    document.getElementById('display_message').innerText = booking.message || 'No message';
    
    document.getElementById('edit_status').value = booking.status;
    document.getElementById('edit_payment').value = booking.payment_status;
    document.getElementById('edit_amount').value = booking.total_amount || '';
    document.getElementById('edit_notes').value = booking.notes || '';
    
    new bootstrap.Modal(document.getElementById('viewBookingModal')).show();
}
</script>

<?php include 'includes/admin-footer.php'; ?>