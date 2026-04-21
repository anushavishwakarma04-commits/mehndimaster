<?php
require_once('../config/db.php');

if (!isAdmin()) redirect('../auth/login.php');

$admin = $conn->query("SELECT * FROM users WHERE user_id = " . $_SESSION['user_id'])->fetch_assoc();

// Get daily revenue data
$daily_revenue = $conn->query("
    SELECT 
        DATE(created_at) as booking_date,
        COUNT(*) as total_bookings,
        SUM(estimated_price) as total_revenue
    FROM bookings
    WHERE status = 'completed'
    GROUP BY DATE(created_at)
    ORDER BY booking_date DESC
    LIMIT 30
");

// Get monthly revenue
$monthly_revenue = $conn->query("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as bookings,
        SUM(estimated_price) as revenue
    FROM bookings
    WHERE status = 'completed'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");

// Get top clients
$top_clients = $conn->query("
    SELECT 
        u.user_id, u.name, u.email,
        COUNT(b.booking_id) as total_bookings,
        SUM(b.estimated_price) as total_spent
    FROM users u
    LEFT JOIN bookings b ON u.user_id = b.client_id
    WHERE u.role = 'client'
    GROUP BY u.user_id
    ORDER BY total_bookings DESC
    LIMIT 10
");

// Get total stats
$total_stats = $conn->query("
    SELECT 
        SUM(estimated_price) as total_revenue,
        COUNT(*) as total_bookings
    FROM bookings 
    WHERE status = 'completed'
")->fetch_assoc();

$total_revenue = $total_stats['total_revenue'] ?? 0;
$completed_bookings = $total_stats['total_bookings'] ?? 0;

$all_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        .sidebar { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
            position: fixed;
            width: 250px;
            left: 0;
            top: 0;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: 700;
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 20px;
        }
        
        .sidebar-menu a {
            color: rgba(255,255,255,0.8);
            display: block;
            padding: 12px 20px;
            text-decoration: none;
            margin-bottom: 5px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: white;
        }
        
        .main-content {
            margin-left: 250px;
            padding: 30px;
        }
        
        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
            padding: 15px 30px;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h3 {
            margin: 0;
            color: #333;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 20px;
        }
        
        .card-body {
            padding: 20px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.95rem;
        }
        
        table thead th {
            background: #f8f9fa;
            font-weight: 600;
            border: none;
            color: #333;
            padding: 15px;
        }
        
        table tbody td {
            border: none;
            border-bottom: 1px solid #f0f0f0;
            padding: 15px;
        }
        
        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                min-height: auto;
                position: relative;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand">
            <i class="bi bi-palette-fill"></i> MehndiMaster
        </div>
        <div class="sidebar-menu">
            <a href="dashboard.php">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="manage-users.php">
                <i class="bi bi-people"></i> Manage Users
            </a>
            <a href="manage-artists.php">
                <i class="bi bi-person-badge"></i> Manage Artists
            </a>
            <a href="manage-packages.php">
                <i class="bi bi-tag"></i> Manage Packages
            </a>
            <a href="manage-bookings.php">
                <i class="bi bi-calendar-check"></i> Manage Bookings
            </a>
            <a href="reports.php" class="active">
                <i class="bi bi-bar-chart"></i> Reports
            </a>
            <a href="../auth/logout.php" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;">
                <i class="bi bi-box-arrow-left"></i> Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Navbar -->
        <div class="navbar">
            <h3><i class="bi bi-bar-chart"></i> Reports & Analytics</h3>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>

        <!-- Summary Statistics -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-number">₹<?php echo number_format($total_revenue); ?></div>
                    <div class="stat-label">Total Revenue (Completed)</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $completed_bookings; ?></div>
                    <div class="stat-label">Completed Bookings</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $all_bookings; ?></div>
                    <div class="stat-label">Total Bookings (All)</div>
                </div>
            </div>
        </div>

        <!-- Monthly Revenue Chart -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-month"></i> Monthly Revenue Report</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Bookings</th>
                                <th>Revenue</th>
                                <th>Average Per Booking</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $monthly_revenue->data_seek(0);
                            while ($row = $monthly_revenue->fetch_assoc()): 
                                $avg = $row['bookings'] > 0 ? ($row['revenue'] / $row['bookings']) : 0;
                            ?>
                                <tr>
                                    <td><strong><?php echo date('M Y', strtotime($row['month'] . '-01')); ?></strong></td>
                                    <td><?php echo $row['bookings']; ?></td>
                                    <td><strong style="color: #667eea;">₹<?php echo number_format($row['revenue'] ?? 0); ?></strong></td>
                                    <td>₹<?php echo number_format($avg); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Daily Revenue Report -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-day"></i> Daily Revenue Report (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bookings</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $daily_revenue->data_seek(0);
                            while ($row = $daily_revenue->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td><strong><?php echo date('d M Y', strtotime($row['booking_date'])); ?></strong></td>
                                    <td><?php echo $row['total_bookings']; ?></td>
                                    <td><strong style="color: #28a745;">₹<?php echo number_format($row['total_revenue'] ?? 0); ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Clients Report -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-people"></i> Top 10 Clients</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Client Name</th>
                                <th>Email</th>
                                <th>Bookings</th>
                                <th>Total Spent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $rank = 1;
                            $top_clients->data_seek(0);
                            while ($client = $top_clients->fetch_assoc()): 
                            ?>
                                <tr>
                                    <td>
                                        <?php if ($rank == 1): ?>
                                            <i class="bi bi-trophy-fill" style="color: #ffc107; font-size: 1.2rem;"></i>
                                        <?php elseif ($rank == 2): ?>
                                            <i class="bi bi-trophy-fill" style="color: #c0c0c0; font-size: 1.2rem;"></i>
                                        <?php elseif ($rank == 3): ?>
                                            <i class="bi bi-trophy-fill" style="color: #cd7f32; font-size: 1.2rem;"></i>
                                        <?php else: ?>
                                            <?php echo $rank; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($client['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($client['email']); ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?php echo $client['total_bookings'] ?? 0; ?></span>
                                    </td>
                                    <td><strong style="color: #667eea;">₹<?php echo number_format($client['total_spent'] ?? 0); ?></strong></td>
                                </tr>
                            <?php 
                                $rank++;
                                endwhile; 
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary Report -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Summary Report</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Total Revenue Generated:</strong> <span style="color: #667eea; font-size: 1.2rem; font-weight: 700;">₹<?php echo number_format($total_revenue); ?></span></p>
                        <p><strong>Total Bookings (Completed):</strong> <span style="color: #28a745; font-size: 1.2rem; font-weight: 700;"><?php echo $completed_bookings; ?></span></p>
                        <p><strong>Average Revenue Per Booking:</strong> <span style="color: #17a2b8; font-size: 1.2rem; font-weight: 700;">₹<?php echo number_format($completed_bookings > 0 ? ($total_revenue / $completed_bookings) : 0); ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Total Bookings (All Status):</strong> <span style="color: #ffc107; font-size: 1.2rem; font-weight: 700;"><?php echo $all_bookings; ?></span></p>
                        <p><strong>Completion Rate:</strong> <span style="color: #667eea; font-size: 1.2rem; font-weight: 700;"><?php echo number_format(($all_bookings > 0 ? ($completed_bookings / $all_bookings * 100) : 0), 1); ?>%</span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>