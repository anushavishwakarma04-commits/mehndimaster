<?php
require_once('../config/db.php');

if (!isClient()) redirect('../auth/login.php');

$client_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $client_id")->fetch_assoc();

// Get all bookings
$bookings = $conn->query("
    SELECT b.*, u.name as artist_name, u.phone as artist_phone, u.email as artist_email
    FROM bookings b
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users u ON a.user_id = u.user_id
    WHERE b.client_id = $client_id
    ORDER BY b.event_date DESC
");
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
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .booking-card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #667eea; }
        .status-pending { background: #fff3cd; color: #856404; padding: 8px 12px; border-radius: 5px; font-weight: 600; display: inline-block; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; padding: 8px 12px; border-radius: 5px; font-weight: 600; display: inline-block; }
        .status-completed { background: #d4edda; color: #155724; padding: 8px 12px; border-radius: 5px; font-weight: 600; display: inline-block; }
        .status-cancelled { background: #f8d7da; color: #721c24; padding: 8px 12px; border-radius: 5px; font-weight: 600; display: inline-block; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="dashboard.php" class="btn btn-outline-light">Dashboard</a>
        </div>
    </nav>

    <div class="container mt-4 pb-5">
        <h2 class="mb-4"><i class="bi bi-calendar-check"></i> My Bookings</h2>

        <div class="row">
            <div class="col-lg-8">
                <?php if ($bookings->num_rows > 0): ?>
                    <?php while ($booking = $bookings->fetch_assoc()): ?>
                        <div class="booking-card">
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="mb-2">👩‍🎨 <?php echo htmlspecialchars($booking['artist_name']); ?></h5>
                                    <p class="mb-1"><strong>📅 Event Date:</strong> <?php echo date('d M Y', strtotime($booking['event_date'])); ?></p>
                                    <p class="mb-1"><strong>👥 Guests:</strong> <?php echo $booking['number_of_people']; ?></p>
                                    <p class="mb-1"><strong>💰 Cost:</strong> ₹<?php echo number_format($booking['estimated_price']); ?></p>
                                    <p class="mb-0"><strong>📱 Phone:</strong> <?php echo htmlspecialchars($booking['artist_phone']); ?></p>
                                </div>
                                <div class="col-md-4">
                                    <div class="status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </div>
                                    <p class="mt-2 small text-muted">Booked: <?php echo date('d M Y, h:i A', strtotime($booking['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card p-5 text-center">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc; margin-bottom: 15px;"></i>
                        <h5>No Bookings Yet</h5>
                        <p class="text-muted">Start by searching and booking a mehndi artist!</p>
                        <a href="search-artists.php" class="btn btn-primary">Browse Artists</a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar Stats -->
            <div class="col-lg-4">
                <div class="card p-4">
                    <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Booking Stats</h5>
                    <?php
                    $total = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id")->fetch_assoc()['c'];
                    $pending = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND status = 'pending'")->fetch_assoc()['c'];
                    $confirmed = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND status = 'confirmed'")->fetch_assoc()['c'];
                    $completed = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE client_id = $client_id AND status = 'completed'")->fetch_assoc()['c'];
                    ?>
                    <p class="mb-2"><strong>Total Bookings:</strong> <span style="color: #667eea; font-weight: 700; font-size: 1.2rem;"><?php echo $total; ?></span></p>
                    <p class="mb-2"><strong>Pending:</strong> <span style="color: #ffc107; font-weight: 700;"><?php echo $pending; ?></span></p>
                    <p class="mb-2"><strong>Confirmed:</strong> <span style="color: #17a2b8; font-weight: 700;"><?php echo $confirmed; ?></span></p>
                    <p class="mb-0"><strong>Completed:</strong> <span style="color: #28a745; font-weight: 700;"><?php echo $completed; ?></span></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>