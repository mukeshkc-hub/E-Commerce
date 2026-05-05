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

$app_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($app_id == 0) {
    die("Invalid application ID.");
}

// Get application details
$stmt = $pdo->prepare("
    SELECT a.*, 
           c.title as course_title, 
           c.duration, 
           c.fees,
           u.full_name, 
           u.email, 
           u.phone
    FROM applications a 
    JOIN courses c ON a.course_id = c.id 
    JOIN users u ON a.user_id = u.id 
    WHERE a.id = ? AND a.user_id = ? AND a.status = 'approved'
");
$stmt->execute([$app_id, $_SESSION['user_id']]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$app) {
    die("No approved application found or you don't have permission to view this receipt.");
}

// Set headers to force download as HTML (can be converted to PDF)
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="receipt_sithm_' . $app_id . '.html"');
header('Pragma: no-cache');
?>
<!-- Same HTML receipt content as above -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - SITHM</title>
    <style>
        /* Same styles as above */
        body {
            font-family: Arial, sans-serif;
            padding: 40px;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            border: 1px solid #ddd;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #C8A74E;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .status-approved {
            color: green;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
    </style>
</head>
<body>
<div class="receipt-container">
    <div class="header">
        <h2>SITHM - Skillup Institute of Tourism & Hospitality Management</h2>
        <p>Mitranagar-26, Kathmandu, Nepal | 01-5918239</p>
    </div>
    
    <h3 style="text-align:center">Application Receipt</h3>
    <p style="text-align:center">Receipt No: SITHM/<?= date('Y') ?>/<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></p>
    
    <table>
        <tr><td width="30%"><strong>Student Name:</strong></td><td><?= htmlspecialchars($app['full_name']) ?></td></tr>
        <tr><td><strong>Email:</strong></td><td><?= htmlspecialchars($app['email']) ?></td></tr>
        <tr><td><strong>Phone:</strong></td><td><?= htmlspecialchars($app['phone']) ?></td></tr>
        <tr><td><strong>Course:</strong></td><td><?= htmlspecialchars($app['course_title']) ?></td></tr>
        <tr><td><strong>Duration:</strong></td><td><?= htmlspecialchars($app['duration']) ?></td></tr>
        <tr><td><strong>Fees:</strong></td><td>Rs. <?= number_format($app['fees'], 2) ?></td></tr>
        <tr><td><strong>Application Date:</strong></td><td><?= date('F d, Y', strtotime($app['created_at'])) ?></td></tr>
        <tr><td><strong>Status:</strong></td><td><span class="status-approved">APPROVED</span></td></tr>
    </table>
    
    <div class="footer">
        <p>This is a computer generated receipt. Valid with approval from SITHM.</p>
        <p>For queries: 01-5918239 | WhatsApp: 9851272353</p>
    </div>
</div>
</body>
</html>