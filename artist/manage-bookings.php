<?php
require_once('../config/db.php');

if (!isArtist()) redirect('../auth/login.php');

$artist_user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $artist_user_id")->fetch_assoc();
$artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();

if (!$artist) redirect('dashboard.php');

$artist_id = $artist['artist_id'];

// Get all bookings
$bookings = $conn->query("
    SELECT b.*, u.name as client_name, u.email, u.phone
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $artist_id
    ORDER BY b.event_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - MehndiMaster Artist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        table thead th { background: #f8f9fa; font-weight: 600; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="dashboard.php" class="btn btn-outline-light">Dashboard</a>
        </div>
    </nav>

    <div class="container mt-4 pb-5">
        <h2 class="mb-4"><i class="bi bi-calendar-check"></i> My Bookings</h2>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">Total Bookings: <?php echo $bookings->num_rows; ?></h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Client</th>
                                <th>Email</th>
                                <th>Event Date</th>
                                <th>Guests</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($booking = $bookings->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $booking['booking_id']; ?></td>
                                    <td><?php echo htmlspecialchars($booking['client_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['email']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($booking['event_date'])); ?></td>
                                    <td><?php echo $booking['number_of_people']; ?></td>
                                    <td><strong>₹<?php echo number_format($booking['estimated_price']); ?></strong></td>
                                    <td>
                                        <span class="badge bg-<?php echo $booking['status'] === 'pending' ? 'warning' : ($booking['status'] === 'confirmed' ? 'info' : 'success'); ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <a href="dashboard.php" class="btn btn-outline-primary mt-3">← Back</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>