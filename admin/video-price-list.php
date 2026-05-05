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

// Delete record
if(isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM video_price_list WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: video-price-list.php?msg=deleted");
    exit;
}

// Toggle status (Active/Inactive)
if(isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $stmt = $pdo->prepare("UPDATE video_price_list SET status = NOT status WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: video-price-list.php?msg=updated");
    exit;
}

// Add/Edit record
$success = '';
$error = '';
$edit_record = null;

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_record'])) {
    $service_name = sanitize($_POST['service_name']);
    $description = sanitize($_POST['description']);
    $standard_fee = (float)$_POST['standard_fee'];
    $corporate_fee = (float)$_POST['corporate_fee'];
    $remarks = sanitize($_POST['remarks']);
    $order_position = (int)$_POST['order_position'];
    $status = isset($_POST['status']) ? 1 : 0;
    $record_id = isset($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
    
    if(empty($service_name)) {
        $error = "Service name is required!";
    } elseif($standard_fee <= 0) {
        $error = "Standard fee must be greater than 0!";
    } elseif($corporate_fee <= 0) {
        $error = "Corporate fee must be greater than 0!";
    } else {
        try {
            if($record_id > 0) {
                // Update existing
                $stmt = $pdo->prepare("UPDATE video_price_list SET service_name=?, description=?, standard_fee=?, corporate_fee=?, remarks=?, order_position=?, status=? WHERE id=?");
                $stmt->execute([$service_name, $description, $standard_fee, $corporate_fee, $remarks, $order_position, $status, $record_id]);
                $success = "Record updated successfully!";
            } else {
                // Insert new
                $stmt = $pdo->prepare("INSERT INTO video_price_list (service_name, description, standard_fee, corporate_fee, remarks, order_position, status) VALUES (?,?,?,?,?,?,?)");
                $stmt->execute([$service_name, $description, $standard_fee, $corporate_fee, $remarks, $order_position, $status]);
                $success = "Record added successfully!";
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get record for editing
if(isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM video_price_list WHERE id = ?");
    $stmt->execute([$id]);
    $edit_record = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get all records
$stmt = $pdo->prepare("SELECT * FROM video_price_list ORDER BY order_position ASC");
$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

include 'includes/admin-header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include 'includes/admin-sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Video Price List Management</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#priceModal" onclick="resetForm()">
                    <i class="fas fa-plus"></i> Add New Service
                </button>
            </div>
            
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Record deleted successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle"></i> Status updated successfully!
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
                            <th>Service Name</th>
                            <th>Description</th>
                            <th>Standard Fee (Rs.)</th>
                            <th>Corporate Fee (Rs.)</th>
                            <th>Remarks</th>
                            <th width="80">Status</th>
                            <th width="120">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($records) > 0): ?>
                            <?php foreach($records as $record): ?>
                            <tr>
                                <td class="text-center"><?= $record['order_position'] ?></td>
                                <td><strong><?= htmlspecialchars($record['service_name']) ?></strong></td>
                                <td><?= htmlspecialchars($record['description']) ?></td>
                                <td class="text-end">Rs. <?= number_format($record['standard_fee'], 2) ?></td>
                                <td class="text-end">Rs. <?= number_format($record['corporate_fee'], 2) ?></td>
                                <td><?= htmlspecialchars($record['remarks']) ?></td>
                                <td class="text-center">
                                    <a href="?toggle=<?= $record['id'] ?>" class="btn btn-sm <?= $record['status'] ? 'btn-success' : 'btn-secondary' ?>">
                                        <?= $record['status'] ? 'Active' : 'Inactive' ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <a href="?edit=<?= $record['id'] ?>" class="btn btn-sm btn-warning" onclick="editRecord(<?= htmlspecialchars(json_encode($record)) ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?delete=<?= $record['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this service?')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No records found. Click "Add New Service" to create one.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Institute Information Card -->
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Institute Information (Displayed on Public Page)</h5>
                </div>
                <div class="card-body">
                    <form action="settings.php" method="POST">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Institute Name</label>
                                    <input type="text" class="form-control" value="SKILLUP INSTITUTE OF TOURISM AND HOSPITALITY MANAGEMENT PVT.LTD." readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label>Address</label>
                                    <input type="text" class="form-control" value="ABR Complex, Gate No. 1, Gongabu nayabuspark, Mitranagar-26, Kathmandu" readonly>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="mb-3">
                                    <label>Contact Numbers</label>
                                    <input type="text" class="form-control" value="01-5918239, +977-9801833756, 977-9851272353" readonly>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="priceModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background-color: #0A1D4D; color: white;">
                <h5 class="modal-title"><i class="fas fa-money-bill-wave"></i> Add/Edit Video Service</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="record_id" id="record_id" value="0">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Service Name *</label>
                                <input type="text" name="service_name" id="service_name" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="mb-3">
                                <label class="form-label">Order Position</label>
                                <input type="number" name="order_position" id="order_position" class="form-control" value="0">
                            </div>
                        </div>
                        <div class="col-md-3">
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
                        <label class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Standard Fee (Rs.) *</label>
                                <input type="number" step="0.01" name="standard_fee" id="standard_fee" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Corporate Fee (Rs.) *</label>
                                <input type="number" step="0.01" name="corporate_fee" id="corporate_fee" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Remarks (e.g., Popular, Recommended, Best Value)</label>
                        <input type="text" name="remarks" id="remarks" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="save_record" class="btn btn-primary">Save Service</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('record_id').value = '0';
    document.getElementById('service_name').value = '';
    document.getElementById('description').value = '';
    document.getElementById('standard_fee').value = '';
    document.getElementById('corporate_fee').value = '';
    document.getElementById('remarks').value = '';
    document.getElementById('order_position').value = '0';
    document.getElementById('status').value = '1';
}

function editRecord(record) {
    document.getElementById('record_id').value = record.id;
    document.getElementById('service_name').value = record.service_name;
    document.getElementById('description').value = record.description || '';
    document.getElementById('standard_fee').value = record.standard_fee;
    document.getElementById('corporate_fee').value = record.corporate_fee;
    document.getElementById('remarks').value = record.remarks || '';
    document.getElementById('order_position').value = record.order_position;
    document.getElementById('status').value = record.status;
    
    var modal = new bootstrap.Modal(document.getElementById('priceModal'));
    modal.show();
}

<?php if($edit_record): ?>
    document.addEventListener('DOMContentLoaded', function() {
        editRecord(<?= json_encode($edit_record) ?>);
    });
<?php endif; ?>
</script>

<?php include 'includes/admin-footer.php'; ?>