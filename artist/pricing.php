<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$artist_user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $artist_user_id")->fetch_assoc();
$artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();

if (!$artist) {
    redirect('dashboard.php');
}

$artist_id = $artist['artist_id'];
$error = '';
$success = '';

// Handle add package
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $package_name = sanitize($_POST['package_name'] ?? '');
    $package_type = sanitize($_POST['package_type'] ?? '');
    $base_price = floatval($_POST['base_price'] ?? 0);
    $price_per_person = floatval($_POST['price_per_person'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');

    if (empty($package_name) || $base_price <= 0 || $price_per_person <= 0) {
        $error = "⚠️ All fields are required and prices must be greater than 0!";
    } else {
        $sql = "INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description)
                VALUES ($artist_id, '$package_name', '$package_type', $base_price, $price_per_person, '$description')";
        
        if ($conn->query($sql)) {
            $success = "✅ Package added successfully!";
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    }
}

// Handle delete package
if (isset($_GET['delete'])) {
    $pricing_id = intval($_GET['delete']);
    if ($conn->query("DELETE FROM pricing WHERE pricing_id = $pricing_id AND artist_id = $artist_id")) {
        $success = "✅ Package deleted!";
    } else {
        $error = "❌ Error deleting package!";
    }
}

// Get all packages for this artist - FIXED TABLE NAME
$packages = $conn->query("
    SELECT * FROM pricing 
    WHERE artist_id = $artist_id 
    ORDER BY base_price ASC
");

if (!$packages) {
    die("Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Packages - MehndiMaster Artist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .form-label { font-weight: 600; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .package-card { background: white; padding: 15px; border-radius: 8px; margin-bottom: 12px; border-left: 4px solid #667eea; display: flex; justify-content: space-between; align-items: center; }
        .badge-simple { background: #e7f3ff; color: #004085; }
        .badge-bridal { background: #fce4ec; color: #880e4f; }
        .badge-heavy { background: #fff3e0; color: #e65100; }
        .badge-custom { background: #f3e5f5; color: #4a148c; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <div class="ms-auto">
                <span class="text-white me-3">👤 <?php echo htmlspecialchars($user['name']); ?></span>
                <a href="dashboard.php" class="btn btn-outline-light">Dashboard</a>
                <a href="../auth/logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 pb-5">
        <h2 class="mb-4"><i class="bi bi-tag"></i> Manage My Packages</h2>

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
                            <label class="form-label">Package Name *</label>
                            <input type="text" class="form-control" name="package_name" placeholder="e.g., Bridal Mehndi" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Package Type *</label>
                            <select class="form-select" name="package_type" required>
                                <option value="">Select Type</option>
                                <option value="simple">🌟 Simple Design</option>
                                <option value="bridal">💕 Bridal Design</option>
                                <option value="heavy">👑 Heavy Design</option>
                                <option value="custom">✨ Custom Design</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Base Price (₹) *</label>
                            <input type="number" class="form-control" name="base_price" placeholder="5000" step="100" min="1" required>
                            <small class="text-muted">Minimum charge for this package</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Price Per Person (₹) *</label>
                            <input type="number" class="form-control" name="price_per_person" placeholder="500" step="50" min="1" required>
                            <small class="text-muted">Additional charge per guest</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="What's included in this package?"></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-plus"></i> Add Package
                        </button>
                    </form>
                </div>
            </div>

            <!-- All Packages List -->
            <div class="col-lg-8">
                <div class="card p-4">
                    <h5 class="mb-4">
                        <i class="bi bi-list-ul"></i> My Packages 
                        <span class="badge bg-primary"><?php echo $packages->num_rows; ?></span>
                    </h5>

                    <?php if ($packages->num_rows > 0): ?>
                        <?php while ($pkg = $packages->fetch_assoc()): ?>
                            <div class="package-card">
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($pkg['package_name']); ?></h6>
                                    <p class="mb-1" style="font-size: 0.9rem; color: #666;">
                                        <?php echo htmlspecialchars($pkg['description']); ?>
                                    </p>
                                    <div style="display: flex; gap: 15px; font-size: 0.9rem;">
                                        <span><strong>Type:</strong> <span class="badge badge-<?php echo $pkg['package_type']; ?>"><?php echo ucfirst($pkg['package_type']); ?></span></span>
                                        <span><strong>Base:</strong> ₹<?php echo number_format($pkg['base_price']); ?></span>
                                        <span><strong>Per Person:</strong> ₹<?php echo number_format($pkg['price_per_person']); ?></span>
                                    </div>
                                </div>
                                <div>
                                    <a href="?delete=<?php echo $pkg['pricing_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this package?')">
                                        <i class="bi bi-trash"></i> Delete
                                    </a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> You haven't created any packages yet. Add your first package!
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pricing Guide -->
                <div class="card p-4 mt-4">
                    <h5 class="mb-3"><i class="bi bi-lightbulb"></i> Pricing Tips</h5>
                    <ul class="small mb-0">
                        <li><strong>Base Price:</strong> Minimum charge regardless of guest count</li>
                        <li><strong>Per Person Price:</strong> Additional amount charged for each guest</li>
                        <li><strong>Example:</strong> Base ₹5000 + ₹500 × 50 guests = ₹30,000 total</li>
                        <li>Add multiple packages at different price points to attract more clients</li>
                        <li>Use clear descriptions to help clients understand the differences</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Navigation Links -->
        <div class="mt-4">
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>