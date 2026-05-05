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
           u.phone,
           u.photo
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

// Set headers for PDF/download
header('Content-Type: text/html');
header('Content-Disposition: inline; filename="receipt_' . $app_id . '.html"');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application Receipt - SITHM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 40px;
        }
        
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .receipt-header {
            background: linear-gradient(135deg, #0A1D4D 0%, #1e3a8a 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .receipt-header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .receipt-header p {
            opacity: 0.9;
            margin: 5px 0;
        }
        
        .receipt-body {
            padding: 30px;
        }
        
        .receipt-title {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #C8A74E;
        }
        
        .receipt-title h2 {
            color: #0A1D4D;
            font-size: 24px;
        }
        
        .receipt-title .receipt-no {
            color: #666;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .info-table {
            width: 100%;
            margin-bottom: 30px;
            border-collapse: collapse;
        }
        
        .info-table td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .info-table td:first-child {
            font-weight: bold;
            width: 35%;
            background-color: #f8f9fa;
        }
        
        .status-approved {
            display: inline-block;
            padding: 5px 15px;
            background-color: #28a745;
            color: white;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            border-top: 1px solid #dee2e6;
        }
        
        .footer p {
            margin: 5px 0;
            font-size: 12px;
            color: #666;
        }
        
        .print-btn {
            display: block;
            width: 200px;
            margin: 20px auto 0;
            padding: 12px 20px;
            background: #0A1D4D;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
            border: none;
            font-size: 16px;
        }
        
        .print-btn:hover {
            background: #C8A74E;
            color: #0A1D4D;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            .print-btn {
                display: none;
            }
            .receipt-container {
                box-shadow: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
<div class="receipt-container">
    <div class="receipt-header">
        <h1>Skillup Institute of Tourism & Hospitality Management</h1>
        <p>SITHM</p>
        <p>Mitranagar-26, Kathmandu, Nepal</p>
        <p>Tel: 01-5918239 | Email: info@sithm.edu.np</p>
    </div>
    
    <div class="receipt-body">
        <div class="receipt-title">
            <h2>Application Receipt</h2>
            <div class="receipt-no">Receipt No: SITHM/<?= date('Y') ?>/<?= str_pad($app['id'], 5, '0', STR_PAD_LEFT) ?></div>
        </div>
        
        <table class="info-table">
            <tr>
                <td>Student Name:</td>
                <td><strong><?= htmlspecialchars($app['full_name']) ?></strong></td>
            </tr>
            <tr>
                <td>Email Address:</td>
                <td><?= htmlspecialchars($app['email']) ?></td>
            </tr>
            <tr>
                <td>Phone Number:</td>
                <td><?= htmlspecialchars($app['phone']) ?></td>
            </tr>
            <tr>
                <td>Course Applied:</td>
                <td><strong><?= htmlspecialchars($app['course_title']) ?></strong></td>
            </tr>
            <tr>
                <td>Course Duration:</td>
                <td><?= htmlspecialchars($app['duration']) ?></td>
            </tr>
            <tr>
                <td>Course Fees:</td>
                <td><strong>Rs. <?= number_format($app['fees'], 2) ?></strong></td>
            </tr>
            <tr>
                <td>Application Date:</td>
                <td><?= date('F d, Y', strtotime($app['created_at'])) ?></td>
            </tr>
            <tr>
                <td>Status:</td>
                <td><span class="status-approved">✓ APPROVED</span></td>
            </tr>
            <?php if(!empty($app['message'])): ?>
            <tr>
                <td>Additional Message:</td>
                <td><?= nl2br(htmlspecialchars($app['message'])) ?></td>
            </tr>
            <?php endif; ?>
        </table>
        
        <div style="margin-top: 30px; padding: 15px; background: #e8f5e9; border-left: 4px solid #28a745; border-radius: 5px;">
            <p style="margin: 0; color: #155724;">
                <strong>✓ Application Approved!</strong><br>
                Your application has been approved. Please contact the institute for further admission process and fee payment.
            </p>
        </div>
        
        <div style="margin-top: 20px; text-align: center;">
            <p>This is a computer generated receipt. No signature required.</p>
            <p>For any queries, please contact: 01-5918239 or 9851272353 (WhatsApp)</p>
        </div>
    </div>
    
    <div class="footer">
        <p>Skillup Institute of Tourism & Hospitality Management Pvt. Ltd.</p>
        <p>Mitranagar-26, Kathmandu, Nepal | www.sithm.edu.np</p>
    </div>
</div>

<button class="print-btn" onclick="window.print()">
    <i class="fas fa-print"></i> Print Receipt
</button>

<script>
// Add Font Awesome for print button icon
var link = document.createElement('link');
link.rel = 'stylesheet';
link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css';
document.head.appendChild(link);
</script>

</body>
</html>