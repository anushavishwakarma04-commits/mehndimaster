<?php
require_once('../config/db.php');

if (!isAdmin()) redirect('../auth/login.php');

$admin = $conn->query("SELECT * FROM users WHERE user_id = " . $_SESSION['user_id'])->fetch_assoc();
$error = '';
$success = '';

// Get all artists
$artists_result = $conn->query("
    SELECT a.artist_id, u.name, u.email 
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    ORDER BY u.name
");

// Handle add package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $artist_id = intval($_POST['artist_id'] ?? 0);
    $package_name = sanitize($_POST['package_name'] ?? '');
    $package_type = sanitize($_POST['package_type'] ?? '');
    $base_price = floatval($_POST['base_price'] ?? 0);
    $price_per_person = floatval($_POST['price_per_person'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');

    if ($artist_id <= 0 || empty($package_name) || $base_price <= 0 || $price_per_person <= 0) {
        $error = "⚠️ All fields required!";
    } else {
        $sql = "INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description)
                VALUES ($artist_id, '$package_name', '$package_type', $base_price, $price_per_person, '$description')";
        if ($conn->query($sql)) {
            $success = "✅ Package added!";
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    }
}

// Handle delete package
if (isset($_GET['delete'])) {
    $pricing_id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM pricing WHERE pricing_id = $pricing_id")) {
        $success = "✅ Package deleted!";
    }
}

// Get all packages
$packages = $conn->query("
    SELECT p.*, a.artist_id, u.name as artist_name 
    FROM pricing p
    JOIN artists a ON p.artist_id = a.artist_id
    JOIN users u ON a.user_id = u.user_id
    ORDER BY u.name, p.base_price ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - MehndiMaster Admin</title>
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
        .form-label { font-weight: 600; }
        table thead th { background: #f8f9fa; font-weight: 600; border: none; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand"><i class="bi bi-palette-fill"></i> MehndiMaster</div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="manage-users.php"><i class="bi bi-people"></i> Manage Users</a>
            <a href="manage-artists.php"><i class="bi bi-person-badge"></i> Manage Artists</a>
            <a href="manage-packages.php" class="active"><i class="bi bi-tag"></i> Manage Packages</a>
            <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="../auth/logout.php" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar">
            <h3><i class="bi bi-tag"></i> Manage Packages</h3>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <!-- Add Package Form -->
            <div class="col-lg-4 mb-4">
                <div class="card p-4">
                    <h5 class="mb-4"><i class="bi bi-plus-circle"></i> Add New Package</h5>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">

                        <div class="mb-3">
                            <label class="form-label">Select Artist *</label>
                            <select class="form-select" name="artist_id" required>
                                <option value="">-- Choose Artist --</option>
                                <?php 
                                $artists_result->data_seek(0);
                                while ($artist = $artists_result->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $artist['artist_id']; ?>">
                                        <?php echo htmlspecialchars($artist['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Package Name *</label>
                            <input type="text" class="form-control" name="package_name" placeholder="e.g., Bridal Mehndi" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Package Type *</label>
                            <select class="form-select" name="package_type" required>
                                <option value="">Select Type</option>
                                <option value="simple">🌟 Simple</option>
                                <option value="bridal">💕 Bridal</option>
                                <option value="heavy">👑 Heavy</option>
                                <option value="custom">✨ Custom</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Base Price (₹) *</label>
                            <input type="number" class="form-control" name="base_price" placeholder="5000" step="100" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Price Per Person (₹) *</label>
                            <input type="number" class="form-control" name="price_per_person" placeholder="500" step="50" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus"></i> Add Package</button>
                    </form>
                </div>
            </div>

            <!-- Packages List -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">All Packages (<?php echo $packages->num_rows; ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Artist</th>
                                        <th>Package</th>
                                        <th>Type</th>
                                        <th>Base</th>
                                        <th>Per Person</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($pkg = $packages->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($pkg['artist_name']); ?></td>
                                            <td><?php echo htmlspecialchars($pkg['package_name']); ?></td>
                                            <td><span class="badge bg-info"><?php echo ucfirst($pkg['package_type']); ?></span></td>
                                            <td>₹<?php echo number_format($pkg['base_price']); ?></td>
                                            <td>₹<?php echo number_format($pkg['price_per_person']); ?></td>
                                            <td>
                                                <a href="?delete=<?php echo $pkg['pricing_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>