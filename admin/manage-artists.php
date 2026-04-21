<?php
require_once('../config/db.php');

if (!isAdmin()) redirect('../auth/login.php');

$admin = $conn->query("SELECT * FROM users WHERE user_id = " . $_SESSION['user_id'])->fetch_assoc();

$artists = $conn->query("
    SELECT a.*, u.name, u.email, u.phone, 
           COUNT(b.booking_id) as total_bookings,
           SUM(b.estimated_price) as total_revenue
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    LEFT JOIN bookings b ON a.artist_id = b.artist_id
    GROUP BY a.artist_id
    ORDER BY a.rating DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Artists - MehndiMaster Admin</title>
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
        .artist-card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 15px; border-left: 4px solid #667eea; }
        .artist-card h5 { color: #333; margin-bottom: 10px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand"><i class="bi bi-palette-fill"></i> MehndiMaster</div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="manage-users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a href="manage-artists.php" class="active"><i class="bi bi-person-badge"></i> Manage Artists</a>
            <a href="manage-packages.php"><i class="bi bi-tag"></i> Manage Packages</a>
            <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="../auth/logout.php" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar">
            <h3><i class="bi bi-person-badge"></i> Manage Artists</h3>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>

        <div class="row">
            <?php while ($artist = $artists->fetch_assoc()): ?>
                <div class="col-md-6">
                    <div class="artist-card">
                        <div style="display: flex; justify-content: space-between; align-items: start;">
                            <div>
                                <h5>👩‍🎨 <?php echo htmlspecialchars($artist['name']); ?></h5>
                                <p class="mb-1"><strong>Email:</strong> <?php echo htmlspecialchars($artist['email']); ?></p>
                                <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($artist['phone']); ?></p>
                                <p class="mb-1"><strong>Specialization:</strong> <?php echo htmlspecialchars($artist['specialization'] ?? 'N/A'); ?></p>
                                <p class="mb-1"><strong>Experience:</strong> <?php echo $artist['experience_years']; ?> years</p>
                                <p class="mb-1"><strong>Rating:</strong> ⭐ <?php echo number_format($artist['rating'], 1); ?>/5</p>
                                <p class="mb-1"><strong>Price/Person:</strong> ₹<?php echo number_format($artist['price_per_person']); ?></p>
                                <p class="mb-0"><strong>Total Bookings:</strong> <?php echo $artist['total_bookings'] ?? 0; ?> | <strong>Revenue:</strong> ₹<?php echo number_format($artist['total_revenue'] ?? 0); ?></p>
                            </div>
                            <div>
                                <a href="view-artist.php?id=<?php echo $artist['artist_id']; ?>" class="btn btn-sm btn-primary">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>