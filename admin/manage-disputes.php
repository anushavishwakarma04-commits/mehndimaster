<?php
require_once('../config/db.php');

// Check if admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$success = '';
$error = '';

// Handle dispute resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dispute_id'])) {
    $dispute_id = intval($_POST['dispute_id']);
    $resolution = $conn->real_escape_string($_POST['resolution'] ?? '');
    $action = $conn->real_escape_string($_POST['action'] ?? '');

    if (empty($resolution)) {
        $error = "❌ Please provide a resolution!";
    } else {
        $new_status = ($action === 'resolve') ? 'resolved' : 'closed';
        $sql = "UPDATE disputes SET status = '$new_status', resolution = '$resolution', resolved_at = NOW() WHERE dispute_id = $dispute_id";

        if ($conn->query($sql)) {
            $success = "✅ Dispute has been " . ($action === 'resolve' ? 'resolved' : 'closed') . "!";
            header("Refresh:2");
        } else {
            $error = "❌ Error updating dispute: " . $conn->error;
        }
    }
}

// Handle new dispute creation (from issue form)
if (isset($_POST['raise_dispute'])) {
    $booking_id = intval($_POST['booking_id']);
    $client_id = intval($_POST['client_id']);
    $description = $conn->real_escape_string($_POST['description'] ?? '');

    if (empty($description)) {
        $error = "❌ Please describe the issue!";
    } else {
        $sql = "INSERT INTO disputes (booking_id, raised_by, description, status) 
                VALUES ($booking_id, $client_id, '$description', 'open')";

        if ($conn->query($sql)) {
            $success = "✅ Dispute has been raised!";
        } else {
            $error = "❌ Error raising dispute!";
        }
    }
}

$status_filter = isset($_GET['status']) ? $conn->real_escape_string($_GET['status']) : '';

// Get disputes
$query = "
    SELECT d.*, b.event_date, b.price as estimated_price, 
           c.name as client_name, c.email as client_email,
           a.name as artist_name, a.email as artist_email
    FROM disputes d
    JOIN bookings b ON d.booking_id = b.booking_id
    JOIN users c ON d.raised_by = c.user_id
    LEFT JOIN users a ON b.artist_id = a.user_id
    WHERE 1=1
";

if (!empty($status_filter)) {
    $query .= " AND d.status = '$status_filter'";
}

$query .= " ORDER BY d.created_at DESC";

$disputes = $conn->query($query);

if (!$disputes) {
    die("❌ Query Error: " . $conn->error);
}

// Get summary
$open = $conn->query("SELECT COUNT(*) as count FROM disputes WHERE status = 'open'")->fetch_assoc();
$in_progress = $conn->query("SELECT COUNT(*) as count FROM disputes WHERE status = 'in_progress'")->fetch_assoc();
$resolved = $conn->query("SELECT COUNT(*) as count FROM disputes WHERE status = 'resolved'")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Disputes - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .sidebar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .sidebar a {
            display: block;
            padding: 12px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: #667eea;
            color: white;
        }

        .main-content {
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .dispute-card {
            background: white;
            border-left: 4px solid #dc3545;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 1px 5px rgba(0,0,0,0.05);
        }

        .dispute-card.open {
            border-left-color: #dc3545;
            background: #fff8f8;
        }

        .dispute-card.in_progress {
            border-left-color: #ffc107;
            background: #fffbf0;
        }

        .dispute-card.resolved {
            border-left-color: #28a745;
            background: #f8fdf9;
        }

        .dispute-card.closed {
            border-left-color: #6c757d;
            background: #f8f9fa;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .status-open {
            background-color: #f8d7da;
            color: #721c24;
        }

        .status-in_progress {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-resolved {
            background-color: #d4edda;
            color: #155724;
        }

        .status-closed {
            background-color: #e2e3e5;
            color: #383d41;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
        }

        .summary-card h4 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0 0 10px 0;
        }

        .summary-card.open h4 {
            color: #dc3545;
        }

        .summary-card.in_progress h4 {
            color: #ffc107;
        }

        .summary-card.resolved h4 {
            color: #28a745;
        }

        .summary-card p {
            color: #666;
            margin: 0;
        }

        .filter-buttons {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filter-buttons a {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s;
            border: 2px solid #ddd;
            color: #666;
            font-weight: 500;
        }

        .filter-buttons a:hover {
            border-color: #667eea;
        }

        .filter-buttons a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .dispute-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .dispute-details {
            margin-bottom: 15px;
        }

        .dispute-details p {
            margin: 8px 0;
            color: #555;
        }

        .dispute-details strong {
            color: #333;
        }

        .issue-box {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 6px;
            margin: 10px 0;
            border-left: 3px solid #dc3545;
        }

        .resolution-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
        }

        .resolution-form textarea {
            margin-bottom: 10px;
        }

        .btn-group-action {
            display: flex;
            gap: 10px;
        }

        .btn-group-action button {
            flex: 1;
        }

        .no-disputes {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .no-disputes i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">🎨 MehndiMaster Admin</span>
            <a href="../auth/logout.php" class="btn btn-outline-light">Logout</a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2">
                <div class="sidebar">
                    <h6 style="color: #667eea; font-weight: 700; margin-bottom: 15px;">MENU</h6>
                    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a href="approve-artists.php"><i class="bi bi-person-check"></i> Approve Artists</a>
                    <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                    <a href="manage-disputes.php" class="active"><i class="bi bi-exclamation-circle"></i> Disputes</a>
                    <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 main-content">
                <h2 class="mb-4"><i class="bi bi-exclamation-circle"></i> Manage Disputes</h2>

                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Summary Cards -->
                <div class="summary-cards">
                    <div class="summary-card open">
                        <h4><?php echo $open['count'] ?? 0; ?></h4>
                        <p>Open Issues</p>
                    </div>
                    <div class="summary-card in_progress">
                        <h4><?php echo $in_progress['count'] ?? 0; ?></h4>
                        <p>In Progress</p>
                    </div>
                    <div class="summary-card resolved">
                        <h4><?php echo $resolved['count'] ?? 0; ?></h4>
                        <p>Resolved</p>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-buttons">
                    <a href="manage-disputes.php" class="<?php echo empty($status_filter) ? 'active' : ''; ?>">
                        <i class="bi bi-funnel"></i> All Disputes
                    </a>
                    <a href="?status=open" class="<?php echo $status_filter === 'open' ? 'active' : ''; ?>">
                        <i class="bi bi-exclamation-circle"></i> Open
                    </a>
                    <a href="?status=in_progress" class="<?php echo $status_filter === 'in_progress' ? 'active' : ''; ?>">
                        <i class="bi bi-hourglass-split"></i> In Progress
                    </a>
                    <a href="?status=resolved" class="<?php echo $status_filter === 'resolved' ? 'active' : ''; ?>">
                        <i class="bi bi-check-circle"></i> Resolved
                    </a>
                </div>

                <!-- Disputes List -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">
                            <i class="bi bi-list"></i> Disputes (<?php echo $disputes->num_rows; ?>)
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($disputes->num_rows > 0): ?>
                            <?php while ($dispute = $disputes->fetch_assoc()): ?>
                                <div class="dispute-card <?php echo $dispute['status']; ?>">
                                    <!-- Header -->
                                    <div class="dispute-header">
                                        <div>
                                            <h6 class="mb-2">
                                                Dispute #<?php echo htmlspecialchars($dispute['dispute_id']); ?>
                                                <span class="status-badge status-<?php echo $dispute['status']; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $dispute['status'])); ?>
                                                </span>
                                            </h6>
                                        </div>
                                    </div>

                                    <!-- Details -->
                                    <div class="dispute-details">
                                        <p>
                                            <strong>📅 Booking #<?php echo htmlspecialchars($dispute['booking_id']); ?></strong>
                                            | Event Date: <?php echo date('d M Y', strtotime($dispute['event_date'])); ?>
                                        </p>
                                        <p>
                                            <strong>👤 Client:</strong> <?php echo htmlspecialchars($dispute['client_name']); ?>
                                            <br>
                                            <span style="color: #999; font-size: 0.9rem;">📧 <?php echo htmlspecialchars($dispute['client_email']); ?></span>
                                        </p>
                                        <p>
                                            <strong>🎨 Artist:</strong> <?php echo htmlspecialchars($dispute['artist_name'] ?? 'Not Assigned'); ?>
                                            <?php if ($dispute['artist_email']): ?>
                                            <br>
                                            <span style="color: #999; font-size: 0.9rem;">📧 <?php echo htmlspecialchars($dispute['artist_email']); ?></span>
                                            <?php endif; ?>
                                        </p>
                                    </div>

                                    <!-- Issue Description -->
                                    <div class="issue-box">
                                        <strong>🔴 Issue Reported:</strong>
                                        <p class="mb-0" style="margin-top: 8px;">
                                            <?php echo htmlspecialchars($dispute['description']); ?>
                                        </p>
                                    </div>

                                    <!-- Resolution (if exists) -->
                                    <?php if ($dispute['resolution']): ?>
                                        <div class="issue-box" style="border-left-color: #28a745; background: #f0f9f5;">
                                            <strong style="color: #28a745;">✅ Admin Resolution:</strong>
                                            <p class="mb-0" style="margin-top: 8px; color: #155724;">
                                                <?php echo htmlspecialchars($dispute['resolution']); ?>
                                            </p>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Action Form -->
                                    <?php if ($dispute['status'] !== 'resolved' && $dispute['status'] !== 'closed'): ?>
                                        <div class="resolution-form">
                                            <form method="POST" onsubmit="return confirm('Are you sure?');">
                                                <input type="hidden" name="dispute_id" value="<?php echo $dispute['dispute_id']; ?>">

                                                <label class="form-label"><strong>Resolution:</strong></label>
                                                <textarea 
                                                    class="form-control" 
                                                    name="resolution" 
                                                    placeholder="Enter your resolution for this dispute..." 
                                                    rows="4" 
                                                    required
                                                ></textarea>

                                                <div class="btn-group-action mt-3">
                                                    <button 
                                                        type="submit" 
                                                        name="action" 
                                                        value="resolve" 
                                                        class="btn btn-success"
                                                    >
                                                        <i class="bi bi-check-circle"></i> Resolve Dispute
                                                    </button>
                                                    <button 
                                                        type="submit" 
                                                        name="action" 
                                                        value="close" 
                                                        class="btn btn-secondary"
                                                    >
                                                        <i class="bi bi-x-circle"></i> Close Issue
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-disputes">
                                <i class="bi bi-inbox"></i>
                                <h5>No Disputes Found</h5>
                                <p>Great! No disputes at this time.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>