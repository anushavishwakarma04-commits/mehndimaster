<?php
// ========== CHECK ADMIN SESSION ==========
require_once('../config/db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

echo "<h2>📅 Bookings Management</h2>";

// Handle delete booking
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_sql = "DELETE FROM bookings WHERE booking_id = $delete_id";
    
    if ($conn->query($delete_sql)) {
        echo "<div style='color: green; padding: 10px; background: #e8f5e9; margin-bottom: 20px; border-radius: 5px;'>✅ Booking deleted successfully!</div>";
    } else {
        echo "<div style='color: red; padding: 10px; background: #ffebee; margin-bottom: 20px; border-radius: 5px;'>❌ Error deleting booking: " . $conn->error . "</div>";
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $booking_id = intval($_POST['booking_id']);
    $new_status = $conn->real_escape_string($_POST['status']);
    
    $update_sql = "UPDATE bookings SET status = '$new_status' WHERE booking_id = $booking_id";
    
    if ($conn->query($update_sql)) {
        echo "<div style='color: green; padding: 10px; background: #e8f5e9; margin-bottom: 20px; border-radius: 5px;'>✅ Booking status updated!</div>";
    } else {
        echo "<div style='color: red; padding: 10px; background: #ffebee; margin-bottom: 20px; border-radius: 5px;'>❌ Error updating status: " . $conn->error . "</div>";
    }
}

// ========== FETCH ALL BOOKINGS ==========
// Modified to work with the actual bookings table structure
$sql = "SELECT b.*, u1.name as client_name, u1.email as client_email, u2.name as artist_name, u2.email as artist_email
        FROM bookings b
        LEFT JOIN users u1 ON b.client_id = u1.user_id
        LEFT JOIN users u2 ON b.artist_id = u2.user_id
        ORDER BY b.booking_id DESC";

$result = $conn->query($sql);

if (!$result) {
    echo "❌ Error: " . $conn->error;
    exit;
}

$total_bookings = $result->num_rows;

// Count bookings by status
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        .container {
            margin-top: 30px;
            max-width: 1200px;
        }

        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h3 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #667eea;
            margin: 0;
        }

        .stat-card p {
            color: #666;
            margin: 5px 0 0 0;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        table {
            margin-bottom: 0;
        }

        th {
            background: #f8f9fa;
            border-top: none;
            font-weight: 600;
            color: #333;
        }

        td {
            vertical-align: middle;
            padding: 12px;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }

        .badge-confirmed {
            background: #d4edda;
            color: #155724;
        }

        .badge-completed {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.85rem;
        }

        .btn-edit {
            background: #667eea;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #5568d3;
            color: white;
        }

        .btn-delete {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .btn-delete:hover {
            background: #c0392b;
            color: white;
        }

        .status-select {
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            min-width: 120px;
        }

        .no-bookings {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-bookings i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .back-btn {
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back Button -->
        <div class="back-btn">
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>

        <!-- Page Header -->
        <div class="page-header">
            <h1>📅 Bookings Management</h1>
        </div>

        <!-- Statistics -->
        <div class="stats-container">
            <div class="stat-card">
                <h3><?php echo $total_bookings; ?></h3>
                <p>Total Bookings</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $pending['count']; ?></h3>
                <p>Pending</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $confirmed['count']; ?></h3>
                <p>Confirmed</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $completed['count']; ?></h3>
                <p>Completed</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $cancelled['count']; ?></h3>
                <p>Cancelled</p>
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="table-container">
            <?php if ($total_bookings > 0): ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Client</th>
                            <th>Artist</th>
                            <th>Event Details</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $row['booking_id']; ?></strong></td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($row['client_name'] ?? 'Unknown'); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['client_email'] ?? 'N/A'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($row['artist_name'] ?? 'Not Assigned'); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['artist_email'] ?? 'N/A'); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <small><strong>Date:</strong> <?php echo htmlspecialchars($row['event_date'] ?? 'N/A'); ?></small><br>
                                        <small><strong>Location:</strong> <?php echo htmlspecialchars($row['event_location'] ?? 'N/A'); ?></small>
                                    </div>
                                </td>
                                <td><strong>₹<?php echo number_format($row['price'], 2); ?></strong></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                        <input type="hidden" name="update_status" value="1">
                                        <select name="status" class="status-select" onchange="this.form.submit()">
                                            <option value="pending" <?php echo ($row['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                            <option value="confirmed" <?php echo ($row['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="completed" <?php echo ($row['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo ($row['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="booking-details.php?id=<?php echo $row['booking_id']; ?>" class="btn btn-sm btn-edit" title="View Details">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                        <a href="?delete_id=<?php echo $row['booking_id']; ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure?')" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-bookings">
                    <i class="bi bi-inbox"></i>
                    <h3>No Bookings Found</h3>
                    <p>There are no bookings yet. Bookings will appear here once clients start making appointments.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 