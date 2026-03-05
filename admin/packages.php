<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// DELETE PACKAGE
if (isset($_GET['delete'])) {
    $package_id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM packages WHERE package_id=$package_id")) {
        $success = "✅ Package deleted!";
    } else {
        $error = "❌ Error deleting package";
    }
}

// GET ALL PACKAGES
$packages = $conn->query("
    SELECT p.*, u.name as artist_name
    FROM packages p
    JOIN artist_profiles ap ON p.artist_id = ap.artist_id
    JOIN users u ON ap.user_id = u.user_id
    ORDER BY p.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - Admin</title>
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
            <a href="packages.php" class="active"><i class="bi bi-box-seam"></i> Packages</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="navbar">
                <h4>📦 Manage Packages</h4>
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
                    <h5 class="mb-0">All Packages (<?php echo $packages->num_rows; ?>)</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Artist</th>
                                    <th>Package Name</th>
                                    <th>Design Type</th>
                                    <th>Price</th>
                                    <th>Duration</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($package = $packages->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $package['package_id']; ?></strong></td>
                                        <td><?php echo $package['artist_name']; ?></td>
                                        <td><?php echo $package['package_name']; ?></td>
                                        <td><span class="badge bg-info"><?php echo ucfirst($package['design_type']); ?></span></td>
                                        <td><strong>₹<?php echo number_format($package['base_price']); ?></strong></td>
                                        <td><?php echo $package['estimated_duration_hours']; ?> hrs</td>
                                        <td>
                                            <a href="packages.php?delete=<?php echo $package['package_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>