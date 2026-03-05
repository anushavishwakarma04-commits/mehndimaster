<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

// Get statistics for reports
$total_revenue = $conn->query("SELECT SUM(final_price) as total FROM bookings WHERE status = 'completed'")->fetch_assoc();
$monthly_revenue = $conn->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(final_price) as total 
    FROM bookings 
    WHERE status = 'completed'
    GROUP BY month
    ORDER BY month DESC
    LIMIT 12
");

$booking_stats = $conn->query("
    SELECT status, COUNT(*) as count 
    FROM bookings 
    GROUP BY status
");

$top_artists = $conn->query("
    SELECT u.name, ap.rating, ap.total_bookings, ap.total_reviews,
           SUM(b.final_price) as revenue
    FROM artist_profiles ap
    JOIN users u ON ap.user_id = u.user_id
    LEFT JOIN bookings b ON ap.artist_id = b.artist_id AND b.status = 'completed'
    GROUP BY ap.artist_id
    ORDER BY ap.total_bookings DESC
    LIMIT 10
");

$monthly_data = [];
while ($row = $monthly_revenue->fetch_assoc()) {
    $monthly_data[] = $row;
}

$booking_summary = [];
$booking_stats->data_seek(0);
while ($row = $booking_stats->fetch_assoc()) {
    $booking_summary[$row['status']] = $row['count'];
}

$user_stats = $conn->query("
    SELECT role, COUNT(*) as count 
    FROM users 
    GROUP BY role
")->fetch_all(MYSQLI_ASSOC);

$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc();
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            height: fit-content;
        }
        .sidebar a {
            display: block;
            padding: 12px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #667eea;
            color: white;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .stat-card {
            text-align: center;
            padding: 30px;
        }
        .chart-container {
            position: relative;
            height: 400px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">🎨 MehndiMaster Admin</span>
            <a href="../auth/logout.php" class="btn btn-outline-light">Logout</a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2">
                <div class="sidebar">
                    <h6 style="color: #667eea; font-weight: 700; margin-bottom: 15px;">MENU</h6>
                    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a href="approve-artists.php"><i class="bi bi-person-check"></i> Approve Artists</a>
                    <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                    <a href="manage-disputes.php"><i class="bi bi-exclamation-circle"></i> Disputes</a>
                    <a href="reports.php" class="active"><i class="bi bi-bar-chart"></i> Reports</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <h2 class="mb-4"><i class="bi bi-bar-chart"></i> Reports & Analytics</h2>

                <!-- Key Metrics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <h4 style="color: #667eea;">₹<?php echo number_format($total_revenue['total'] ?? 0); ?></h4>
                            <p class="text-muted">Total Revenue</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <h4 style="color: #28a745;"><?php echo $total_users['count']; ?></h4>
                            <p class="text-muted">Total Users</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <h4 style="color: #17a2b8;"><?php echo $total_bookings['count']; ?></h4>
                            <p class="text-muted">Total Bookings</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stat-card">
                            <h4 style="color: #ffc107;">
                                <?php 
                                $avg_rating = $conn->query("SELECT AVG(rating) as avg FROM artist_profiles")->fetch_assoc();
                                echo round($avg_rating['avg'], 2);
                                ?>
                            </h4>
                            <p class="text-muted">Avg Artist Rating</p>
                        </div>
                    </div>
                </div>

                <!-- Charts -->
                <div class="row">
                    <!-- Booking Status Distribution -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-white border-bottom">
                                <h5 class="mb-0">Booking Status Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="bookingStatusChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Distribution -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-white border-bottom">
                                <h5 class="mb-0">User Distribution by Role</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="userDistributionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Revenue -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">Monthly Revenue</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="monthlyRevenueChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top Artists -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">Top 10 Artists</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Artist Name</th>
                                        <th>Rating</th>
                                        <th>Bookings</th>
                                        <th>Reviews</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($artist = $top_artists->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo $artist['name']; ?></strong></td>
                                            <td>
                                                <span class="badge bg-warning">⭐ <?php echo $artist['rating']; ?></span>
                                            </td>
                                            <td><?php echo $artist['total_bookings']; ?></td>
                                            <td><?php echo $artist['total_reviews']; ?></td>
                                            <td><strong>₹<?php echo number_format($artist['revenue'] ?? 0); ?></strong></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Booking Status Chart
        const bookingStatusCtx = document.getElementById('bookingStatusChart').getContext('2d');
        new Chart(bookingStatusCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($booking_summary)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($booking_summary)); ?>,
                    backgroundColor: [
                        '#ffc107',
                        '#17a2b8',
                        '#28a745',
                        '#dc3545'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // User Distribution Chart
        const userDistributionCtx = document.getElementById('userDistributionChart').getContext('2d');
        new Chart(userDistributionCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_map(fn($u) => ucfirst($u['role']), $user_stats)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_map(fn($u) => $u['count'], $user_stats)); ?>,
                    backgroundColor: [
                        '#667eea',
                        '#764ba2',
                        '#ffc107'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Monthly Revenue Chart
        const monthlyRevenueCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
        new Chart(monthlyRevenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_map(fn($m) => $m['month'], $monthly_data)); ?>,
                datasets: [{
                    label: 'Revenue (₹)',
                    data: <?php echo json_encode(array_map(fn($m) => $m['total'], $monthly_data)); ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#667eea',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    }
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>