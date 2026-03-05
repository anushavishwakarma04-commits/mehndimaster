<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// DELETE CLIENT
if (isset($_GET['delete'])) {
    $client_id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM users WHERE user_id=$client_id AND role='client'")) {
        $success = "✅ Client deleted!";
    } else {
        $error = "❌ Error deleting client";
    }
}

// SEARCH
$search = sanitize($_GET['search'] ?? '');

$query = "SELECT u.*, COUNT(b.booking_id) as total_bookings
          FROM users u
          LEFT JOIN bookings b ON u.user_id = b.client_id
          WHERE u.role = 'client'";

if (!empty($search)) {
    $query .= " AND (u.name LIKE '%$search%' OR u.email LIKE '%$search%')";
}

$query .= " GROUP BY u.user_id ORDER BY u.created_at DESC";

$clients = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Clients - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background-color: #f8f9fa; }
        .wrapper { display: flex; min-height: 100vh; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 250px; padding: 20px; color: white; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 12px 15px; margin-bottom: 5px; border-radius: 8px; }
        .sidebar a:hover, .sidebar a.active { background: rgba(255,255,255,0.2); }
        .main-content { margin-left: 250px; flex: 1; padding: 30px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3 style="margin-bottom: 30px;">🎨 MehndiMaster</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="clients.php" class="active"><i class="bi bi-person"></i> Clients</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="navbar">
                <h4>👥 Manage Clients</h4>
                <a href="../auth/logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-3">���� Search</h5>
                    <form method="GET">
                        <div class="row g-2">
                            <div class="col-md-8">
                                <input type="text" class="form-control" name="search" placeholder="Search by name or email..." value="<?php echo $search; ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">Search</button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Total Bookings</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($client = $clients->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $client['user_id']; ?></strong></td>
                                        <td><?php echo $client['name']; ?></td>
                                        <td><?php echo $client['email']; ?></td>
                                        <td><?php echo $client['phone']; ?></td>
                                        <td><span class="badge bg-info"><?php echo $client['total_bookings']; ?></span></td>
                                        <td><?php echo date('d M Y', strtotime($client['created_at'])); ?></td>
                                        <td>
                                            <a href="clients.php?delete=<?php echo $client['user_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted mt-3">Total Clients: <strong><?php echo $clients->num_rows; ?></strong></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>