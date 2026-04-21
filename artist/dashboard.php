<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$artist_user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $artist_user_id")->fetch_assoc();

// Get artist profile
$artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();

if (!$artist) {
    // Create artist profile if doesn't exist
    $conn->query("INSERT INTO artists (user_id, experience_years, price_per_person, rating) 
                 VALUES ($artist_user_id, 0, 500, 0)");
    $artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();
}

$artist_id = $artist['artist_id'];

// Get statistics
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id")->fetch_assoc()['count'];
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id AND status = 'pending'")->fetch_assoc()['count'];
$confirmed_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id AND status = 'confirmed'")->fetch_assoc()['count'];
$completed_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id AND status = 'completed'")->fetch_assoc()['count'];

// Get recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, u.name as client_name, u.email as client_email, u.phone as client_phone
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $artist_id
    ORDER BY b.created_at DESC
    LIMIT 5
");

// Get total packages
$total_packages = $conn->query("SELECT COUNT(*) as count FROM pricing WHERE artist_id = $artist_id")->fetch_assoc()['count'];

// Calculate total earnings
$total_earnings = $conn->query("
    SELECT SUM(estimated_price) as total FROM bookings 
    WHERE artist_id = $artist_id AND status = 'completed'
")->fetch_assoc()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Dashboard - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .stat-card { text-align: center; padding: 20px; }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: #667eea; }
        .stat-label { color: #666; font-size: 0.9rem; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .booking-row { background: white; padding: 15px; border-radius: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .status-pending { background: #fff3cd; color: #856404; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
        .status-completed { background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 5px; font-weight: 600; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <div class="ms-auto">
                <span class="text-white me-3">👤 <?php echo htmlspecialchars($user['name']); ?></span>
                <a href="../auth/logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 pb-5">
        <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Artist Dashboard</h2>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="stat-number"><?php echo $total_bookings; ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="stat-number" style="color: #ffc107;"><?php echo $pending_bookings; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="stat-number" style="color: #17a2b8;"><?php echo $confirmed_bookings; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card">
                    <div class="stat-number" style="color: #28a745;">₹<?php echo number_format($total_earnings); ?></div>
                    <div class="stat-label">Total Earnings</div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="row">
            <!-- Recent Bookings -->
            <div class="col-md-8">
                <div class="card p-4">
                    <h5 class="mb-4"><i class="bi bi-calendar-check"></i> Recent Bookings</h5>
                    <?php if ($recent_bookings->num_rows > 0): ?>
                        <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                            <div class="booking-row">
                                <div>
                                    <h6 class="mb-1">👤 <?php echo htmlspecialchars($booking['client_name']); ?></h6>
                                    <small class="text-muted">
                                        📅 <?php echo date('d M Y', strtotime($booking['event_date'])); ?> | 
                                        👥 <?php echo $booking['number_of_people']; ?> guests | 
                                        💰 ₹<?php echo number_format($booking['estimated_price']); ?>
                                    </small>
                                </div>
                                <div>
                                    <span class="status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No bookings yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <!-- Profile Card -->
                <div class="card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-person-circle"></i> Profile</h5>
                    <p class="mb-2"><strong>Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                    <p class="mb-2"><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p class="mb-2"><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
                    <p class="mb-3"><strong>Specialization:</strong> <?php echo htmlspecialchars($artist['specialization'] ?? 'Not set'); ?></p>
                    <a href="profile.php" class="btn btn-primary w-100">Edit Profile</a>
                </div>

                <!-- Package Info -->
                <div class="card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-bag"></i> Packages</h5>
                    <p class="mb-3"><strong>Total Packages:</strong> <span style="font-size: 1.5rem; color: #667eea; font-weight: 700;"><?php echo $total_packages; ?></span></p>
                    <a href="pricing.php" class="btn btn-primary w-100">Manage Packages</a>
                </div>

                <!-- Quick Links -->
                <div class="card p-4">
                    <h5 class="mb-3"><i class="bi bi-link-45deg"></i> Quick Links</h5>
                    <a href="profile.php" class="btn btn-outline-primary w-100 mb-2">👤 My Profile</a>
                    <a href="pricing.php" class="btn btn-outline-primary w-100 mb-2">💰 Manage Packages</a>
                    <a href="portfolio.php" class="btn btn-outline-primary w-100 mb-2">🎨 Portfolio</a>
                    <a href="availability.php" class="btn btn-outline-primary w-100">📅 Availability</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>