<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];

// Get statistics
$my_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE client_id = $client_id")->fetch_assoc();
$pending_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE client_id = $client_id AND status = 'pending'")->fetch_assoc();
$completed_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE client_id = $client_id AND status = 'completed'")->fetch_assoc();

// Get recent bookings
$recent_bookings = $conn->query("
    SELECT b.*, u.name as artist_name, a.rating
    FROM bookings b
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users u ON a.user_id = u.user_id
    WHERE b.client_id = $client_id
    ORDER BY b.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard - MehndiMaster</title>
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
        .stat-card p {
            color: #666;
            margin: 0;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            transform: translateY(-2px);
        }
        .booking-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        .status-confirmed {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        .status-completed {
            background-color: #d4edda;
            color: #155724;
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
                        <a class="nav-link" href="search-artists.php"><i class="bi bi-search"></i> Find Artists</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php"><i class="bi bi-calendar-check"></i> My Bookings</a>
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
                <h2><i class="bi bi-speedometer2"></i> Welcome, <?php echo $_SESSION['name']; ?>!</h2>
                <p class="text-muted">Manage your mehndi event bookings</p>
            </div>
            <div class="col-md-4 text-end">
                <a href="search-artists.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-plus-circle"></i> Book an Artist
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <h3><?php echo $my_bookings['count']; ?></h3>
                    <p>Total Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #ffc107;">
                    <h3 style="color: #ffc107;"><?php echo $pending_bookings['count']; ?></h3>
                    <p>Pending Bookings</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #28a745;">
                    <h3 style="color: #28a745;"><?php echo $completed_bookings['count']; ?></h3>
                    <p>Completed Events</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #17a2b8;">
                    <h3 style="color: #17a2b8;">⭐ 4.5</h3>
                    <p>Your Rating</p>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="card">
            <div class="card-header bg-white border-bottom">
                <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Recent Bookings</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Artist</th>
                                <th>Event Date</th>
                                <th>Location</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $recent_bookings->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo $booking['artist_name']; ?></strong><br><span class="text-muted">Rating: ⭐ <?php echo $booking['rating']; ?>/5</span></td>
                                    <td><?php echo date('d M Y', strtotime($booking['event_date'])); ?></td>
                                    <td>
                                    <?php
                                    $location = $booking['venue_location'] ?? 'Not specified';
                                    echo substr($location, 0, 20);
                                    if (strlen($location) > 20) echo '...';
                                    ?>
                                    </td>                                    
                                    <td><strong>₹<?php echo number_format($booking['estimated_price']); ?></strong></td>
                                    <td>
                                        <span class="booking-status status-<?php echo $booking['status']; ?>">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>