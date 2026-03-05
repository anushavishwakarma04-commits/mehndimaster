<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];

// Get all client bookings
$bookings = $conn->query("
    SELECT b.*, u.name as artist_name, ap.rating,
           p.package_name, p.design_type
    FROM bookings b
    JOIN artist_profiles ap ON b.artist_id = ap.artist_id
    JOIN users u ON ap.user_id = u.user_id
    JOIN packages p ON b.package_id = p.package_id
    WHERE b.client_id = $client_id
    ORDER BY b.event_date DESC
");

// Check if already reviewed
$review_check = function($booking_id) {
    global $conn;
    $result = $conn->query("SELECT * FROM reviews WHERE booking_id = $booking_id");
    return $result->num_rows > 0;
};
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .booking-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            overflow: hidden;
            border-left: 4px solid #667eea;
        }
        .booking-card.pending {
            border-left-color: #ffc107;
        }
        .booking-card.confirmed {
            border-left-color: #17a2b8;
        }
        .booking-card.completed {
            border-left-color: #28a745;
        }
        .booking-card.cancelled {
            border-left-color: #dc3545;
        }
        .booking-header {
            padding: 20px;
            background: linear-gradient(135deg, rgba(102,126,234,0.05) 0%, rgba(118,75,162,0.05) 100%);
            border-bottom: 1px solid #eee;
        }
        .booking-body {
            padding: 20px;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background-color: #cfe2ff;
            color: #084298;
        }
        .status-completed {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        .status-cancelled {
            background-color: #f8d7da;
            color: #842029;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
        }
        .artist-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #ddd;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 15px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -35px;
            top: 0;
            width: 12px;
            height: 12px;
            background: #667eea;
            border-radius: 50%;
            border: 3px solid white;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎨 MehndiMaster</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="search-artists.php"><i class="bi bi-search"></i> Find Artists</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4"><i class="bi bi-calendar-check"></i> My Bookings</h2>

        <?php if ($bookings->num_rows > 0): ?>
            <div class="row">
                <div class="col-md-8">
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <div class="booking-card <?php echo $booking['status']; ?>">
                            <div class="booking-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-2"><?php echo $booking['artist_name']; ?></h5>
                                        <p class="text-muted mb-0">
                                            <small>Booking ID: #<?php echo $booking['booking_id']; ?> | Event Date: <?php echo date('d M Y', strtotime($booking['event_date'])); ?></small>
                                        </p>
                                    </div>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                            </div>

                            <div class="booking-body">
                                <!-- Artist Info -->
                                <div class="artist-info">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-2">
                                                <strong><i class="bi bi-box-seam"></i> Package:</strong> 
                                                <?php echo $booking['package_name']; ?>
                                            </p>
                                            <p class="mb-2">
                                                <strong><i class="bi bi-people"></i> Guests:</strong> 
                                                <?php echo $booking['number_of_people']; ?> people
                                            </p>
                                            <p class="mb-0">
                                                <strong><i class="bi bi-geo-alt"></i> Venue:</strong> 
                                                <?php echo $booking['venue_location']; ?>
                                            </p>
                                        </div>
                                        <div class="col-md-6 text-end">
                                            <p class="mb-2">
                                                <strong>⭐ Rating: <?php echo $booking['rating']; ?>/5</strong>
                                            </p>
                                            <p class="mb-2">
                                                <strong style="color: #667eea; font-size: 1.3rem;">
                                                    ₹<?php echo number_format($booking['estimated_price']); ?>
                                                </strong>
                                            </p>
                                            <small class="text-muted">
                                                Booked on: <?php echo date('d M Y H:i', strtotime($booking['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Special Requirements -->
                                <?php if (!empty($booking['special_requirements'])): ?>
                                    <p class="mb-3">
                                        <strong>Special Requirements:</strong>
                                        <br>
                                        <small class="text-muted"><?php echo $booking['special_requirements']; ?></small>
                                    </p>
                                <?php endif; ?>

                                <!-- Actions -->
                                <div class="d-flex gap-2">
                                    <a href="booking-details.php?id=<?php echo $booking['booking_id']; ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>

                                    <?php if ($booking['status'] === 'completed' && !$review_check($booking['booking_id'])): ?>
                                        <a href="give-review.php?booking_id=<?php echo $booking['booking_id']; ?>" class="btn btn-outline-warning btn-sm">
                                            <i class="bi bi-chat-left-text"></i> Write Review
                                        </a>
                                    <?php elseif ($booking['status'] === 'completed' && $review_check($booking['booking_id'])): ?>
                                        <span class="badge bg-success">
                                            <i class="bi bi-check-circle"></i> Review Submitted
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($booking['status'] === 'pending'): ?>
                                        <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal" onclick="document.getElementById('cancelBookingId').value = <?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-x-circle"></i> Cancel
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Sidebar -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0"><i class="bi bi-info-circle"></i> Booking Tips</h5>
                        </div>
                        <div class="card-body">
                            <ul class="small">
                                <li>Confirm your booking details with the artist</li>
                                <li>Save the artist's contact information</li>
                                <li>Provide special requirements in advance</li>
                                <li>Share venue details clearly</li>
                                <li>Be ready to give feedback after the event</li>
                            </ul>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0"><i class="bi bi-question-circle"></i> Need Help?</h5>
                        </div>
                        <div class="card-body">
                            <p class="small">If you face any issues with your booking, you can:</p>
                            <a href="contact-support.php" class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-envelope"></i> Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info" role="alert">
                <i class="bi bi-info-circle"></i> You haven't made any bookings yet.
                <a href="search-artists.php" class="btn btn-primary btn-sm ms-2">
                    <i class="bi bi-search"></i> Find Artists
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Cancel Booking Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel Booking</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to cancel this booking?</p>
                    <p class="text-muted">This action cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                    <button type="button" class="btn btn-danger">Cancel Booking</button>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="cancelBookingId" value="">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>