<?php
require_once('../config/db.php');

if (!isAdmin()) redirect('../auth/login.php');

$admin = $conn->query("SELECT * FROM users WHERE user_id = " . $_SESSION['user_id'])->fetch_assoc();
$error = '';
$success = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $status = sanitize($_POST['status']);
    
    if ($conn->query("UPDATE bookings SET status = '$status' WHERE booking_id = $booking_id")) {
        $success = "✅ Booking status updated!";
    } else {
        $error = "❌ Error: " . $conn->error;
    }
}

// Get all bookings - FIXED QUERY
$bookings = $conn->query("
    SELECT b.*, 
           cu.name as client_name, cu.email as client_email, cu.phone as client_phone,
           au.name as artist_name, au.email as artist_email, au.phone as artist_phone
    FROM bookings b
    JOIN users cu ON b.client_id = cu.user_id
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users au ON a.user_id = au.user_id
    ORDER BY b.created_at DESC
");

if (!$bookings) {
    die("Error: " . $conn->error);
}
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
        body { background: #f5f7fa; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px 0; position: fixed; width: 250px; left: 0; top: 0; overflow-y: auto; }
        .sidebar-brand { color: white; font-size: 1.3rem; font-weight: 700; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.2); margin-bottom: 20px; }
        .sidebar-menu a { color: rgba(255,255,255,0.8); display: block; padding: 12px 20px; text-decoration: none; margin-bottom: 5px; border-left: 3px solid transparent; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { color: white; background: rgba(255,255,255,0.1); border-left-color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 30px; padding: 15px 30px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .booking-card { background: white; padding: 15px; border-radius: 8px; margin-bottom: 12px; border-left: 4px solid #667eea; }
        .status-pending { background: #fff3cd; color: #856404; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        .status-completed { background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        .status-cancelled { background: #f8d7da; color: #721c24; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        table thead th { background: #f8f9fa; font-weight: 600; border: none; color: #333; }
        table tbody td { border: none; border-bottom: 1px solid #f0f0f0; padding: 12px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand"><i class="bi bi-palette-fill"></i> MehndiMaster</div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="manage-users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a href="manage-artists.php"><i class="bi bi-person-badge"></i> Manage Artists</a>
            <a href="manage-packages.php"><i class="bi bi-tag"></i> Manage Packages</a>
            <a href="manage-bookings.php" class="active"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="../auth/logout.php" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar">
            <h3><i class="bi bi-calendar-check"></i> Manage Bookings</h3>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">All Bookings (<?php echo $bookings->num_rows; ?>)</h5>
            </div>
            <div class="card-body">
                <?php if ($bookings->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Client</th>
                                    <th>Artist</th>
                                    <th>Event Date</th>
                                    <th>Guests</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($booking = $bookings->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?php echo $booking['booking_id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['client_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($booking['client_email']); ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($booking['artist_name']); ?></strong><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($booking['artist_email']); ?></small>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($booking['event_date'])); ?></td>
                                        <td><?php echo $booking['number_of_people']; ?></td>
                                        <td><strong>₹<?php echo number_format($booking['estimated_price']); ?></strong></td>
                                        <td>
                                            <span class="status-<?php echo $booking['status']; ?>">
                                                <?php echo ucfirst($booking['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" class="d-flex gap-1" style="flex-wrap: wrap;">
                                                <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                                <select name="status" class="form-select form-select-sm" style="max-width: 120px;">
                                                    <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4">No bookings found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>