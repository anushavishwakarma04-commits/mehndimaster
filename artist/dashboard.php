<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$artist = getArtistByUserId($user_id);
$artist_id = $artist['artist_id'];

// Get statistics
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id")->fetch_assoc();
$pending_requests = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id AND status = 'pending'")->fetch_assoc();
$completed_events = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE artist_id = $artist_id AND status = 'completed'")->fetch_assoc();

// Revenue calculation
$revenue = $conn->query("SELECT SUM(final_price) as total FROM bookings WHERE artist_id = $artist_id AND status = 'completed'")->fetch_assoc();
$total_revenue = $revenue['total'] ?? 0;

// Get pending bookings
$pending = $conn->query("
    SELECT b.*, u.name as client_name, u.phone
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $artist_id AND b.status = 'pending'
    ORDER BY b.created_at DESC
    LIMIT 5
");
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
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .stat-card {
            border-left: 4px solid #667eea;
            padding: 20px;
            background: white;
        }
        .stat-card h3 {
            color: #667eea;
            font-weight: 700;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-success {
            background: #28a745;
            border: none;
        }
        .btn-danger {
            background: #dc3545;
            border: none;
        }
        .badge-pending {
            background-color: #ffc107;
            color: #000;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="portfolio.php"><i class="bi bi-images"></i> Portfolio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pricing.php"><i class="bi bi-tag"></i> Pricing</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="availability.php"><i class="bi bi-calendar"></i> Availability</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo $_SESSION['name']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="../auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-md-8">
                <h2><i class="bi bi-speedometer2"></i> Artist Dashboard</h2>
                <p class="text-muted">Manage your mehndi bookings and services</p>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <h3><?php echo $total_bookings['count']; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #ffc107;">
                    <h3 style="color: #ffc107;"><?php echo $pending_requests['count']; ?></h3>
                    <p>Pending Requests</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #28a745;">
                    <h3 style="color: #28a745;">₹<?php echo number_format($total_revenue); ?></h3>
                    <p>Total Revenue</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #17a2b8;">
                    <h3 style="color: #17a2b8;">⭐ <?php echo $artist['rating']; ?>/5</h3>
                    <p>Your Rating</p>
                </div>
            </div>
        </div>

        <!-- Pending Booking Requests -->
        <div class="card">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Pending Booking Requests</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Event Date</th>
                                <th>Guests</th>
                                <th>Amount</th>
                                <th>Requested</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $pending->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $booking['client_name']; ?></strong><br><span class="text-muted"><?php echo $booking['phone']; ?></span></td>
                                    <td><?php echo date('d M Y', strtotime($booking['event_date'])); ?></td>
                                    <td><?php echo $booking['number_of_people']; ?> people</td>
                                    <td><strong>₹<?php echo number_format($booking['estimated_price']); ?></strong></td>
                                    <td><?php echo date('d M Y H:i', strtotime($booking['created_at'])); ?></td>
                                    <td>
                                        <a href="manage-bookings.php?id=<?php echo $booking['booking_id']; ?>&action=view" class="btn btn-sm btn-outline-primary">View</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>