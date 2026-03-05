<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc();
$total_clients = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'client'")->fetch_assoc();
$total_artists = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'artist'")->fetch_assoc();
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc();
$pending_artists = $conn->query("SELECT COUNT(*) as count FROM artist_profiles WHERE status = 'pending'")->fetch_assoc();
$total_reviews = $conn->query("SELECT COUNT(*) as count FROM reviews")->fetch_assoc();

// Recent bookings
$recent = $conn->query("
    SELECT b.*, u.name as client, a.name as artist
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    JOIN users a ON b.artist_id = a.user_id
    ORDER BY b.created_at DESC LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        .wrapper { display: flex; min-height: 100vh; }
        
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 280px;
            padding: 20px;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .sidebar h3 {
            margin-bottom: 30px;
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .sidebar-section {
            margin-bottom: 25px;
        }
        
        .sidebar-label {
            font-size: 0.85rem;
            color: rgba(255,255,255,0.7);
            font-weight: 700;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px 15px;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: all 0.3s;
            font-size: 0.95rem;
        }
        
        .sidebar a:hover {
            background: rgba(255,255,255,0.2);
            transform: translateX(5px);
        }
        
        .sidebar a.active {
            background: rgba(255,255,255,0.3);
            font-weight: 600;
            border-left: 3px solid white;
            padding-left: 12px;
        }
        
        .sidebar hr {
            background: rgba(255,255,255,0.2);
            margin: 20px 0;
        }
        
        .main-content {
            margin-left: 280px;
            flex: 1;
            padding: 30px;
        }
        
        .navbar-top {
            background: white;
            padding: 20px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-radius: 12px;
        }
        
        .navbar-top h3 {
            margin: 0;
            font-weight: 700;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            border-left: 5px solid #667eea;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }
        
        .stat-card h4 {
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 2rem;
        }
        
        .stat-card p {
            color: #666;
            margin: 0;
            font-size: 0.95rem;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            padding: 20px;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 6px 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- SIDEBAR -->
        <div class="sidebar">
            <h3>🎨 MehndiMaster</h3>
            <p style="color: rgba(255,255,255,0.8); font-size: 0.9rem; margin-bottom: 20px;">Admin Control Panel</p>
            
            <!-- Main Menu -->
            <div class="sidebar-section">
                <a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
            </div>
            
            <hr>
            
            <!-- User Management -->
            <div class="sidebar-section">
                <div class="sidebar-label"><i class="bi bi-people"></i> User Management</div>
                <a href="users.php"><i class="bi bi-people-fill"></i> All Users</a>
                <a href="clients.php"><i class="bi bi-person"></i> Clients</a>
                <a href="artists.php"><i class="bi bi-person-check"></i> Artists</a>
            </div>
            
            <hr>
            
            <!-- Booking Management -->
            <div class="sidebar-section">
                <div class="sidebar-label"><i class="bi bi-calendar-check"></i> Bookings</div>
                <a href="bookings.php"><i class="bi bi-calendar-check"></i> All Bookings</a>
                <a href="packages.php"><i class="bi bi-box-seam"></i> Packages</a>
            </div>
            
            <hr>
            
            <!-- Reviews & Support -->
            <div class="sidebar-section">
                <div class="sidebar-label"><i class="bi bi-chat"></i> Support</div>
                <a href="reviews.php"><i class="bi bi-chat-left-text"></i> Reviews</a>
                <a href="disputes.php"><i class="bi bi-exclamation-circle"></i> Disputes</a>
                <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            </div>
            
            <hr>
            
            <!-- Settings -->
            <div class="sidebar-section">
                <div class="sidebar-label"><i class="bi bi-gear"></i> Settings</div>
                <a href="profile.php"><i class="bi bi-person-circle"></i> My Profile</a>
                <a href="../auth/logout.php" style="color: #ffcccc;"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <!-- TOP NAVBAR -->
            <div class="navbar-top">
                <h3>📊 Dashboard</h3>
                <div>
                    <span style="margin-right: 20px;">Welcome, <strong><?php echo $_SESSION['name']; ?></strong></span>
                    <a href="../auth/logout.php" class="btn btn-sm btn-danger">Logout</a>
                </div>
            </div>

            <!-- STATISTICS CARDS -->
            <h4 class="mb-4">📈 Platform Statistics</h4>
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #667eea;">
                        <h4><?php echo $total_users['count']; ?></h4>
                        <p>Total Users</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #28a745;">
                        <h4><?php echo $total_clients['count']; ?></h4>
                        <p>Total Clients</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #ffc107;">
                        <h4><?php echo $total_artists['count']; ?></h4>
                        <p>Total Artists</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #dc3545;">
                        <h4><?php echo $pending_artists['count']; ?></h4>
                        <p>Pending Approvals</p>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-6">
                    <div class="stat-card" style="border-left-color: #17a2b8;">
                        <h4><?php echo $total_bookings['count']; ?></h4>
                        <p>Total Bookings</p>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="stat-card" style="border-left-color: #6f42c1;">
                        <h4><?php echo $total_reviews['count']; ?></h4>
                        <p>Total Reviews</p>
                    </div>
                </div>
            </div>

            <!-- RECENT ACTIVITY -->
            <h4 class="mt-5 mb-3">⏰ Recent Bookings</h4>
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Latest Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Client</th>
                                    <th>Artist</th>
                                    <th>Event Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $recent->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $row['booking_id']; ?></strong></td>
                                        <td><?php echo $row['client']; ?></td>
                                        <td><?php echo $row['artist']; ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['event_date'])); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $row['status'] === 'completed' ? 'success' : ($row['status'] === 'pending' ? 'warning' : 'info'); ?>">
                                                <?php echo ucfirst($row['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="bookings.php?id=<?php echo $row['booking_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- QUICK LINKS -->
            <h4 class="mt-5 mb-3">🔗 Quick Actions</h4>
            <div class="row">
                <div class="col-md-3 mb-3">
                    <a href="users.php" class="btn btn-primary w-100">
                        <i class="bi bi-people-fill"></i> Manage Users
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="artists.php" class="btn btn-warning w-100">
                        <i class="bi bi-person-check"></i> Approve Artists
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="bookings.php" class="btn btn-info w-100">
                        <i class="bi bi-calendar-check"></i> View Bookings
                    </a>
                </div>
                <div class="col-md-3 mb-3">
                    <a href="reports.php" class="btn btn-success w-100">
                        <i class="bi bi-bar-chart"></i> Reports
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>