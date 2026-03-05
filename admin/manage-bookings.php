<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// Handle booking status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = intval($_POST['booking_id']);
    $action = sanitize($_POST['action']);

    if ($action === 'resolve') {
        $new_status = 'confirmed';
    } elseif ($action === 'cancel') {
        $new_status = 'cancelled';
    } else {
        $new_status = $action;
    }

    if ($conn->query("UPDATE bookings SET status = '$new_status' WHERE booking_id = $booking_id")) {
        $success = "Booking status updated!";
    } else {
        $error = "Error updating booking!";
    }
}

$status_filter = sanitize($_GET['status'] ?? '');

// Get all bookings
$query = "
    SELECT b.*, u.name as client_name, u.phone as client_phone, 
           a.name as artist_name, ap.rating
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    JOIN artist_profiles ap ON b.artist_id = ap.artist_id
    JOIN users a ON ap.user_id = a.user_id
    WHERE 1=1
";

if (!empty($status_filter)) {
    $query .= " AND b.status = '$status_filter'";
}

$query .= " ORDER BY b.created_at DESC";

$bookings = $conn->query($query);

// Get status summary
$pending = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'")->fetch_assoc();
$confirmed = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'confirmed'")->fetch_assoc();
$completed = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'completed'")->fetch_assoc();
$cancelled = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'cancelled'")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            height: fit-content;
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
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        .status-confirmed {
            background-color: #17a2b8;
            color: white;
        }
        .status-completed {
            background-color: #28a745;
            color: white;
        }
        .status-cancelled {
            background-color: #dc3545;
            color: white;
        }
        .filter-button {
            margin-right: 10px;
            margin-bottom: 10px;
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
            <div class="col-md-2">
                <div class="sidebar">
                    <h6 style="color: #667eea; font-weight: 700; margin-bottom: 15px;">MENU</h6>
                    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a href="approve-artists.php"><i class="bi bi-person-check"></i> Approve Artists</a>
                    <a href="manage-bookings.php" class="active"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                    <a href="manage-disputes.php"><i class="bi bi-exclamation-circle"></i> Disputes</a>
                    <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <h2 class="mb-4"><i class="bi bi-calendar-check"></i> Manage Bookings</h2>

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

                <!-- Status Summary -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h4 style="color: #ffc107;"><?php echo $pending['count']; ?></h4>
                                <p class="text-muted">Pending</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h4 style="color: #17a2b8;"><?php echo $confirmed['count']; ?></h4>
                                <p class="text-muted">Confirmed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h4 style="color: #28a745;"><?php echo $completed['count']; ?></h4>
                                <p class="text-muted">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h4 style="color: #dc3545;"><?php echo $cancelled['count']; ?></h4>
                                <p class="text-muted">Cancelled</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="mb-4">
                    <a href="manage-bookings.php" class="btn btn-outline-secondary filter-button <?php echo empty($status_filter) ? 'active' : ''; ?>">All</a>
                    <a href="?status=pending" class="btn btn-outline-warning filter-button <?php echo $status_filter === 'pending' ? 'active' : ''; ?>">Pending</a>
                    <a href="?status=confirmed" class="btn btn-outline-info filter-button <?php echo $status_filter === 'confirmed' ? 'active' : ''; ?>">Confirmed</a>
                    <a href="?status=completed" class="btn btn-outline-success filter-button <?php echo $status_filter === 'completed' ? 'active' : ''; ?>">Completed</a>
                    <a href="?status=cancelled" class="btn btn-outline-danger filter-button <?php echo $status_filter === 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
                </div>

                <!-- Bookings Table -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">All Bookings (<?php echo $bookings->num_rows; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Client</th>
                                        <th>Artist</th>
                                        <th>Event Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong>#<?php echo $booking['booking_id']; ?></strong></td>
                                            <td>
                                                <?php echo $booking['client_name']; ?>
                                                <br>
                                                <small class="text-muted"><?php echo $booking['client_phone']; ?></small>
                                            </td>
                                            <td>
                                                <?php echo $booking['artist_name']; ?>
                                                <br>
                                                <small class="text-muted">⭐ <?php echo $booking['rating']; ?>/5</small>
                                            </td>
                                            <td><?php echo date('d M Y', strtotime($booking['event_date'])); ?></td>
                                            <td>₹<?php echo number_format($booking['estimated_price']); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo $booking['status']; ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="booking-details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>