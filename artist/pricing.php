<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$artist = getArtistByUserId($user_id);
$artist_id = $artist['artist_id'];

$success = '';
$error = '';

// Handle Adding a New Package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_package'])) {
    $package_name = sanitize($_POST['package_name']);
    $description = sanitize($_POST['description']);
    $base_price = floatval($_POST['base_price']);
    $design_type = sanitize($_POST['design_type']);
    $estimated_duration_hours = intval($_POST['estimated_duration_hours']);
    $max_people = intval($_POST['max_people']);

    if (empty($package_name) || empty($base_price) || empty($design_type)) {
        $error = "Package name, base price, and design type are required!";
    } else {
        $sql = "INSERT INTO packages (artist_id, package_name, description, base_price, design_type, estimated_duration_hours, max_people) 
                VALUES ($artist_id, '$package_name', '$description', $base_price, '$design_type', $estimated_duration_hours, $max_people)";
        
        if ($conn->query($sql)) {
            $success = "Package added successfully!";
        } else {
            $error = "Error adding package: " . $conn->error;
        }
    }
}

// Handle Package Deletion
if (isset($_GET['delete'])) {
    $package_id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM packages WHERE package_id = $package_id AND artist_id = $artist_id")) {
        $success = "Package deleted successfully!";
    } else {
        $error = "Error deleting package!";
    }
}

// Fetch Existing Packages
$packages = $conn->query("SELECT * FROM packages WHERE artist_id = $artist_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pricing & Packages - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #764ba2 0%, #667eea 100%); transform: translateY(-2px); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎨 MehndiMaster</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="portfolio.php">Portfolio</a></li>
                    <li class="nav-item"><a class="nav-link" href="availability.php">Availability</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4"><i class="bi bi-tag"></i> Manage Pricing Packages</h2>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Package</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Package Name *</label>
                                <input type="text" class="form-control" name="package_name" required placeholder="e.g. Bridal Deluxe">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Design Type *</label>
                                <select class="form-select" name="design_type" required>
                                    <option value="simple">Simple Design</option>
                                    <option value="bridal">Bridal Design</option>
                                    <option value="heavy">Heavy Design</option>
                                    <option value="custom">Custom Design</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Base Price (₹) *</label>
                                <input type="number" class="form-control" name="base_price" required min="0" step="50">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Est. Duration (Hours)</label>
                                <input type="number" class="form-control" name="estimated_duration_hours" min="1" value="2">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Max People Included</label>
                                <input type="number" class="form-control" name="max_people" min="1" value="1">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="3" placeholder="What's included in this package?"></textarea>
                            </div>
                            <button type="submit" name="add_package" class="btn btn-primary w-100">
                                <i class="bi bi-check-circle"></i> Create Package
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Your Current Packages</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($packages && $packages->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Package Name</th>
                                            <th>Type</th>
                                            <th>Price</th>
                                            <th>Duration</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($pkg = $packages->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $pkg['package_name']; ?></strong><br>
                                                    <small class="text-muted"><?php echo substr($pkg['description'] ?? '', 0, 50); ?>...</small>
                                                </td>
                                                <td><span class="badge bg-info"><?php echo ucfirst($pkg['design_type']); ?></span></td>
                                                <td><strong style="color: #667eea;">₹<?php echo number_format($pkg['base_price']); ?></strong></td>
                                                <td><?php echo $pkg['estimated_duration_hours']; ?> hrs</td>
                                                <td>
                                                    <a href="?delete=<?php echo $pkg['package_id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this package?');">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle"></i> You haven't created any packages yet. Clients need these to book your services!
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>