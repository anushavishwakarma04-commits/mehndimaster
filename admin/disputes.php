<?php
require_once('../config/db.php');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$message = '';
$message_type = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $dispute_id = intval($_POST['dispute_id']);
    $action = htmlspecialchars($_POST['action']);
    
    if ($action === 'resolve') {
        $resolution = $conn->real_escape_string($_POST['resolution']);
        
        $sql = "UPDATE disputes SET status = 'resolved', resolution = '$resolution', resolved_at = NOW() 
                WHERE dispute_id = '$dispute_id'";
        
        if ($conn->query($sql)) {
            $message = '✅ Dispute resolved successfully!';
            $message_type = 'success';
        } else {
            $message = '❌ Error: ' . $conn->error;
            $message_type = 'danger';
        }
    } elseif ($action === 'reject') {
        $sql = "UPDATE disputes SET status = 'rejected', resolved_at = NOW() 
                WHERE dispute_id = '$dispute_id'";
        
        if ($conn->query($sql)) {
            $message = '✅ Dispute rejected!';
            $message_type = 'success';
        } else {
            $message = '❌ Error: ' . $conn->error;
            $message_type = 'danger';
        }
    } elseif ($action === 'in_progress') {
        $sql = "UPDATE disputes SET status = 'in_progress' 
                WHERE dispute_id = '$dispute_id'";
        
        if ($conn->query($sql)) {
            $message = '✅ Dispute marked as in progress!';
            $message_type = 'success';
        } else {
            $message = '❌ Error: ' . $conn->error;
            $message_type = 'danger';
        }
    }
}

// Get all disputes with proper JOINs - FULLY FIXED SCHEMA AND AMBIGUITY
$sql = "SELECT 
    d.dispute_id,
    d.booking_id,
    d.raised_by as client_id,
    b.artist_id,
    'Booking Dispute' as issue_title,
    d.description as issue_description,
    d.status,
    d.created_at,
    d.resolved_at,
    d.resolution,
    c.name as client_name,
    c.email as client_email,
    a.name as artist_name,
    a.email as artist_email,
    b.event_date,
    COALESCE(b.final_price, b.estimated_price) as total_price
FROM disputes d
JOIN users c ON d.raised_by = c.user_id
LEFT JOIN bookings b ON d.booking_id = b.booking_id
LEFT JOIN artist_profiles ap ON b.artist_id = ap.artist_id
LEFT JOIN users a ON ap.user_id = a.user_id
ORDER BY d.created_at DESC";

$disputes_result = $conn->query($sql);

if (!$disputes_result) {
    die("Query Error: " . $conn->error);
}

$disputes = [];
while ($row = $disputes_result->fetch_assoc()) {
    $disputes[] = $row;
}

// Count disputes by status
$open_count = count(array_filter($disputes, fn($d) => $d['status'] === 'open'));
$in_progress_count = count(array_filter($disputes, fn($d) => $d['status'] === 'in_progress'));
$resolved_count = count(array_filter($disputes, fn($d) => $d['status'] === 'resolved'));
$rejected_count = count(array_filter($disputes, fn($d) => $d['status'] === 'rejected'));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Disputes Management - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; padding-top: 80px; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); box-shadow: 0 4px 15px rgba(0,0,0,0.15); position: fixed; width: 100%; top: 0; z-index: 1000; }
        .navbar-brand { font-weight: 700; font-size: 1.5rem; color: white !important; }
        .nav-link { color: rgba(255,255,255,0.85) !important; margin-left: 15px; transition: all 0.3s ease; border-radius: 5px; padding: 8px 12px !important; }
        .nav-link:hover { background: rgba(255,255,255,0.2); color: white !important; }
        .sidebar { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); position: fixed; left: 20px; top: 100px; width: 250px; height: calc(100vh - 120px); overflow-y: auto; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li { margin-bottom: 8px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: #333; text-decoration: none; border-radius: 8px; transition: all 0.3s ease; font-weight: 500; }
        .sidebar-menu a:hover { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; transform: translateX(5px); }
        .sidebar-menu a.active { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .main-content { margin-left: 310px; padding: 30px 20px; }
        .page-header { background: white; padding: 30px; border-radius: 12px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid #667eea; }
        .page-header h1 { color: #333; font-weight: 700; margin-bottom: 10px; }
        .page-header p { color: #666; margin: 0; }
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-top: 4px solid #667eea; transition: all 0.3s ease; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: #667eea; }
        .stat-label { color: #666; font-size: 0.9rem; margin-top: 8px; font-weight: 500; }
        .dispute-card { background: white; border-radius: 12px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-left: 4px solid #667eea; transition: all 0.3s ease; }
        .dispute-card:hover { box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .dispute-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; gap: 20px; flex-wrap: wrap; }
        .dispute-id { font-weight: 700; font-size: 1.1rem; color: #667eea; }
        .badge-status { padding: 8px 16px; border-radius: 20px; font-weight: 600; font-size: 0.85rem; display: inline-block; }
        .badge-open { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
        .badge-in-progress { background: #cfe2ff; color: #084298; border: 1px solid #b6d4fe; }
        .badge-resolved { background: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
        .badge-rejected { background: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
        .dispute-title { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 15px; }
        .dispute-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .info-item { padding: 15px; background: #f8f9fa; border-radius: 8px; border-left: 3px solid #667eea; }
        .info-label { font-weight: 600; color: #666; font-size: 0.85rem; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { color: #333; font-size: 1rem; word-break: break-word; }
        .dispute-description { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; color: #555; line-height: 1.8; border-left: 3px solid #667eea; }
        .dispute-description strong { color: #333; font-size: 1rem; }
        .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; }
        .btn-resolve, .btn-progress, .btn-reject { border: none; padding: 10px 20px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 8px; font-size: 0.9rem; }
        .btn-resolve { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
        .btn-resolve:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(40, 167, 69, 0.4); }
        .btn-progress { background: linear-gradient(135deg, #0dcaf0 0%, #17a2b8 100%); color: white; }
        .btn-progress:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(13, 202, 240, 0.4); }
        .btn-reject { background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); color: white; }
        .btn-reject:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(220, 53, 69, 0.4); }
        .resolution-box { background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(32, 201, 151, 0.1) 100%); border-left: 4px solid #28a745; padding: 15px; border-radius: 8px; margin-bottom: 20px; color: #155724; }
        .resolution-box strong { display: block; margin-bottom: 10px; color: #0c5460; font-size: 1rem; }
        .modal-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; }
        .modal-title { font-weight: 700; }
        .btn-close-white { filter: brightness(0) invert(1); }
        .form-label { font-weight: 600; color: #333; }
        .form-control, .form-select { border: 2px solid #e0e0e0; border-radius: 8px; padding: 10px 15px; }
        .form-control:focus, .form-select:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25); }
        .empty-state { text-align: center; padding: 60px 20px; background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .empty-state-icon { font-size: 4rem; color: #ddd; margin-bottom: 20px; }
        .empty-state-text { color: #999; font-size: 1.1rem; }
        .alert { border-radius: 8px; border: none; margin-bottom: 30px; animation: slideIn 0.4s ease; }
        @keyframes slideIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        @media (max-width: 768px) {
            .sidebar { position: relative; width: 100%; left: 0; top: 0; height: auto; margin-bottom: 20px; overflow-y: visible; }
            .main-content { margin-left: 0; padding: 20px 10px; }
            .dispute-info { grid-template-columns: 1fr; }
            .stats-row { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
            .btn-resolve, .btn-progress, .btn-reject { width: 100%; justify-content: center; }
            .dispute-header { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-palette-fill"></i> MehndiMaster Admin
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="bi bi-people"></i> Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="disputes.php">
                            <i class="bi bi-exclamation-triangle"></i> Disputes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../auth/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="sidebar">
        <h5 style="margin-bottom: 20px; color: #333; font-weight: 700;">
            <i class="bi bi-gear"></i> Admin Menu
        </h5>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
            <li><a href="users.php"><i class="bi bi-people"></i> Manage Users</a></li>
            <li><a href="artists.php"><i class="bi bi-palette"></i> Manage Artists</a></li>
            <li><a href="bookings.php"><i class="bi bi-calendar-check"></i> Bookings</a></li>
            <li><a href="disputes.php" class="active"><i class="bi bi-exclamation-circle"></i> Disputes</a></li>
            <li><a href="payments.php"><i class="bi bi-credit-card"></i> Payments</a></li>
            <li><a href="reviews.php"><i class="bi bi-star"></i> Reviews</a></li>
            <li><a href="../index.php"><i class="bi bi-house"></i> Go to Home</a></li>
        </ul>
    </div>

    <div class="main-content">
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h1><i class="bi bi-exclamation-triangle"></i> Disputes Management</h1>
            <p>Manage and resolve booking disputes between clients and artists</p>
        </div>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number"><?php echo $open_count; ?></div>
                <div class="stat-label">Open Disputes</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $in_progress_count; ?></div>
                <div class="stat-label">In Progress</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $resolved_count; ?></div>
                <div class="stat-label">Resolved</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $rejected_count; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>

        <?php if (count($disputes) > 0): ?>
            <?php foreach ($disputes as $dispute): ?>
                <div class="dispute-card">
                    <div class="dispute-header">
                        <div>
                            <div class="dispute-id">Dispute #<?php echo htmlspecialchars($dispute['dispute_id']); ?></div>
                            <small style="color: #999;">Created: <?php echo date('M d, Y H:i', strtotime($dispute['created_at'])); ?></small>
                        </div>
                        <span class="badge-status badge-<?php echo htmlspecialchars($dispute['status']); ?>">
                            <i class="bi bi-circle-fill"></i>
                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($dispute['status']))); ?>
                        </span>
                    </div>

                    <div class="dispute-title">
                        <?php echo htmlspecialchars($dispute['issue_title']); ?>
                    </div>

                    <div class="dispute-info">
                        <div class="info-item">
                            <div class="info-label">Client Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($dispute['client_name']); ?></div>
                            <small style="color: #666; margin-top: 5px; display: block;"><?php echo htmlspecialchars($dispute['client_email']); ?></small>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Artist Name</div>
                            <div class="info-value"><?php echo htmlspecialchars($dispute['artist_name'] ?? 'N/A'); ?></div>
                            <small style="color: #666; margin-top: 5px; display: block;"><?php echo htmlspecialchars($dispute['artist_email'] ?? 'N/A'); ?></small>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Booking ID</div>
                            <div class="info-value">#<?php echo htmlspecialchars($dispute['booking_id']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Event Date</div>
                            <div class="info-value"><?php echo $dispute['event_date'] ? date('M d, Y', strtotime($dispute['event_date'])) : 'N/A'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Booking Amount</div>
                            <div class="info-value">₹<?php echo $dispute['total_price'] ? number_format($dispute['total_price'], 2) : 'N/A'; ?></div>
                        </div>
                    </div>

                    <div class="dispute-description">
                        <strong><i class="bi bi-chat-left-text"></i> Issue Description:</strong><br><br>
                        <?php echo nl2br(htmlspecialchars($dispute['issue_description'])); ?>
                    </div>

                    <?php if (!empty($dispute['resolution'])): ?>
                        <div class="resolution-box">
                            <strong><i class="bi bi-check-circle"></i> Resolution</strong>
                            <?php echo nl2br(htmlspecialchars($dispute['resolution'])); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($dispute['status'] === 'open'): ?>
                        <div class="action-buttons">
                            <button class="btn-progress" data-bs-toggle="modal" data-bs-target="#progressModal<?php echo $dispute['dispute_id']; ?>">
                                <i class="bi bi-hourglass-split"></i> Mark In Progress
                            </button>
                            <button class="btn-resolve" data-bs-toggle="modal" data-bs-target="#resolveModal<?php echo $dispute['dispute_id']; ?>">
                                <i class="bi bi-check-circle"></i> Resolve Dispute
                            </button>
                            <button class="btn-reject" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $dispute['dispute_id']; ?>">
                                <i class="bi bi-x-circle"></i> Reject
                            </button>
                        </div>

                        <div class="modal fade" id="progressModal<?php echo $dispute['dispute_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Mark In Progress - Dispute #<?php echo $dispute['dispute_id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <p>You are about to mark this dispute as <strong>In Progress</strong>.</p>
                                            <p class="text-muted">This indicates that you are actively investigating the dispute.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">
                                            <input type="hidden" name="action" value="in_progress">
                                            <button type="submit" class="btn-progress">Mark In Progress</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="resolveModal<?php echo $dispute['dispute_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Resolve Dispute #<?php echo $dispute['dispute_id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Resolution Details <span style="color: red;">*</span></label>
                                                <textarea class="form-control" name="resolution" rows="5" placeholder="Describe the resolution, actions taken, and outcome..." required></textarea>
                                                <small class="text-muted">Explain how the dispute was resolved.</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">
                                            <input type="hidden" name="action" value="resolve">
                                            <button type="submit" class="btn-resolve">
                                                <i class="bi bi-check-circle"></i> Resolve Dispute
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="rejectModal<?php echo $dispute['dispute_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reject Dispute #<?php echo $dispute['dispute_id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <p><strong>Are you sure you want to reject this dispute?</strong></p>
                                            <p class="text-muted">This action will mark the dispute as rejected. The client will be notified.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn-reject">
                                                <i class="bi bi-x-circle"></i> Reject Dispute
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($dispute['status'] === 'in_progress'): ?>
                        <div class="action-buttons">
                            <button class="btn-resolve" data-bs-toggle="modal" data-bs-target="#resolveModal<?php echo $dispute['dispute_id']; ?>">
                                <i class="bi bi-check-circle"></i> Resolve Dispute
                            </button>
                            <button class="btn-reject" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $dispute['dispute_id']; ?>">
                                <i class="bi bi-x-circle"></i> Reject
                            </button>
                        </div>

                        <div class="modal fade" id="resolveModal<?php echo $dispute['dispute_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Resolve Dispute #<?php echo $dispute['dispute_id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Resolution Details <span style="color: red;">*</span></label>
                                                <textarea class="form-control" name="resolution" rows="5" placeholder="Describe the resolution..." required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">
                                            <input type="hidden" name="action" value="resolve">
                                            <button type="submit" class="btn-resolve">
                                                <i class="bi bi-check-circle"></i> Resolve
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="rejectModal<?php echo $dispute['dispute_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Reject Dispute #<?php echo $dispute['dispute_id']; ?></h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST" action="">
                                        <div class="modal-body">
                                            <p><strong>Reject this dispute?</strong></p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn-reject">
                                                <i class="bi bi-x-circle"></i> Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-inbox"></i>
                </div>
                <div class="empty-state-text">No disputes found</div>
                <p style="color: #ccc; margin-top: 10px;">All disputes have been resolved or there are no disputes yet.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>