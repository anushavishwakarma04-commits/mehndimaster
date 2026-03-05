<?php
// ========== CHECK ADMIN SESSION ==========
require_once('../config/db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

// Get booking ID from URL
if (!isset($_GET['id'])) {
    header('Location: booking.php');
    exit;
}

$booking_id = intval($_GET['id']);

// Fetch booking details with related data
$sql = "SELECT b.*, 
        u1.name as client_name, u1.email as client_email, u1.phone as client_phone,
        u2.name as artist_name, u2.email as artist_email, u2.phone as artist_phone
        FROM bookings b
        LEFT JOIN users u1 ON b.client_id = u1.user_id
        LEFT JOIN users u2 ON b.artist_id = u2.user_id
        WHERE b.booking_id = $booking_id";

$result = $conn->query($sql);

if (!$result || $result->num_rows == 0) {
    echo "❌ Booking not found!";
    exit;
}

$booking = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: #f5f5f5;
            padding: 20px 0;
        }

        .container {
            max-width: 900px;
            margin-top: 30px;
        }

        .back-link {
            margin-bottom: 20px;
        }

        .detail-card {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .detail-header {
            border-bottom: 2px solid #667eea;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }

        .detail-header h2 {
            color: #667eea;
            font-weight: 700;
            margin: 0;
        }

        .detail-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            color: #666;
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .detail-value {
            color: #333;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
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

        .section-title {
            color: #333;
            font-weight: 700;
            margin-top: 30px;
            margin-bottom: 15px;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            padding: 10px 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="back-link">
            <a href="booking.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Back to Bookings
            </a>
        </div>

        <div class="detail-card">
            <div class="detail-header">
                <h2>Booking #<?php echo $booking['booking_id']; ?></h2>
            </div>

            <!-- Booking Status -->
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Status</span>
                    <span class="status-badge badge-<?php echo $booking['status']; ?>">
                        <?php echo ucfirst($booking['status']); ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Booking ID</span>
                    <span class="detail-value">#<?php echo $booking['booking_id']; ?></span>
                </div>
            </div>

            <!-- Event Details -->
            <h4 class="section-title">📅 Event Details</h4>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Event Date</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['event_date'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Event Time</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['event_time'] ?? 'N/A'); ?></span>
                </div>
            </div>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Event Location</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['event_location'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Number of Guests</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['num_guests'] ?? 'N/A'); ?></span>
                </div>
            </div>

            <!-- Client Information -->
            <h4 class="section-title">👤 Client Information</h4>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Name</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['client_name'] ?? 'N/A'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['client_email'] ?? 'N/A'); ?></span>
                </div>
            </div>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['client_phone'] ?? 'N/A'); ?></span>
                </div>
            </div>

            <!-- Artist Information -->
            <h4 class="section-title">🎨 Artist Information</h4>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Name</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['artist_name'] ?? 'Not Assigned'); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['artist_email'] ?? 'N/A'); ?></span>
                </div>
            </div>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['artist_phone'] ?? 'N/A'); ?></span>
                </div>
            </div>

            <!-- Pricing & Notes -->
            <h4 class="section-title">💰 Pricing & Notes</h4>
            <div class="detail-row">
                <div class="detail-item">
                    <span class="detail-label">Total Price</span>
                    <span class="detail-value" style="color: #667eea; font-size: 1.5rem;">₹<?php echo number_format($booking['price'], 2); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Notes</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['notes'] ?? 'No notes'); ?></span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="booking.php" class="btn btn-secondary">
                    <i class="bi bi-list"></i> View All Bookings
                </a>
                <a href="booking.php?delete_id=<?php echo $booking['booking_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this booking?');">
                    <i class="bi bi-trash"></i> Delete Booking
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>