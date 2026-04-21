<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];
$booking_id = intval($_GET['id'] ?? 0);

// ✅ FIXED QUERY (matching your DB)
$stmt = $conn->prepare("
    SELECT b.*, u.name as artist_name, u.phone as artist_phone, u.email as artist_email,
           a.rating
    FROM bookings b
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users u ON a.user_id = u.user_id
    WHERE b.booking_id = ? AND b.client_id = ?
");
$stmt->bind_param("ii", $booking_id, $client_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    redirect('my-bookings.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Details - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .detail-card { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="my-bookings.php" class="btn btn-outline-light">← Back</a>
        </div>
    </nav>

    <div class="container">
        <h2 class="mb-4">📋 Booking Details</h2>

        <div class="row">
            <div class="col-md-8">
                <!-- Booking Info -->
                <div class="detail-card">
                    <h5 class="mb-3">Booking Information</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Booking ID:</strong> #<?php echo $booking['booking_id']; ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-info"><?php echo ucfirst($booking['status']); ?></span></p>
                            <p><strong>Package:</strong><p><strong>Package:</strong> Basic Package</p></p>
                            <p><strong>Design Type:</strong> <p><strong>Design Type:</strong> Standard</p></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Event Date:</strong> <?php echo date('d M Y', strtotime($booking['event_date'])); ?></p>
                            <p><strong>Event Time:</strong> <p><strong>Event Time:</strong> Not specified</p></p>
                            <p><strong>Number of Guests:</strong> <?php echo $booking['number_of_people']; ?></p>
                            <p><strong>Venue:</strong>Not specified</p></p>
                        </div>
                    </div>
                </div>

                <!-- Artist Info -->
                <div class="detail-card">
                    <h5 class="mb-3">Artist Information</h5>
                    <div class="row">
                        <div class="col-md-8">
                            <h6><?php echo $booking['artist_name']; ?></h6>
                            <p class="text-muted mb-2">
                                ⭐ Rating: <?php echo $booking['rating']; ?>/5
                            </p>
                            <p>
                                <i class="bi bi-telephone"></i> <?php echo $booking['artist_phone']; ?><br>
                                <i class="bi bi-envelope"></i> <?php echo $booking['artist_email']; ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Special Requirements -->
                <?php if (!empty($booking['special_requirements'])): ?>
                    <div class="detail-card">
                        <h5 class="mb-3">Special Requirements</h5>
                        <p><?php echo $booking['special_requirements']; ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Pricing Card -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">💰 Pricing Details</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">
                            <strong>Estimated Price:</strong><br>
                            <span style="font-size: 1.5rem; color: #667eea; font-weight: 700;">
                                ₹<?php echo number_format($booking['estimated_price']); ?>
                            </span>
                        </p>
                                <?php if (!empty($booking['final_price'])): ?>
                                <p class="mb-2">
                                <strong>Final Price:</strong><br>
                                <span style="font-size: 1.3rem; color: #28a745; font-weight: 700;">
                                    ₹<?php echo number_format($booking['final_price']); ?>
                                </span>
                            </p>
                        <?php endif; ?>
                        <p class="text-muted small">
                            <strong>Payment Status:</strong><br>
                            <?php echo ucfirst($booking['payment_status'] ?? 'pending'); ?>  
                            </p>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-body text-center">
                        <a href="artist-profile.php?id=<?php echo $booking['artist_id']; ?>" class="btn btn-primary w-100">
                            <i class="bi bi-eye"></i> View Artist Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>