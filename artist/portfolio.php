<?php
require_once('../config/db.php');

if (!isArtist()) redirect('../auth/login.php');

$artist_user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $artist_user_id")->fetch_assoc();
$artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();

if (!$artist) redirect('dashboard.php');

$artist_id = $artist['artist_id'];
$error = '';
$success = '';

// Create uploads folder if doesn't exist
if (!is_dir('../uploads/portfolio')) {
    mkdir('../uploads/portfolio', 0755, true);
}

// Handle image upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $design_type = sanitize($_POST['design_type'] ?? '');
    
    if (empty($design_type)) {
        $error = "⚠️ Please select design type!";
    } else if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "⚠️ Please select an image!";
    } else {
        $file = $_FILES['image'];
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed)) {
            $error = "❌ Only JPG, PNG, GIF allowed!";
        } else if ($file['size'] > 5242880) { // 5MB
            $error = "❌ Image size must be less than 5MB!";
        } else {
            $filename = 'portfolio_' . $artist_id . '_' . time() . '.' . $ext;
            $filepath = '../uploads/portfolio/' . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $image_url = 'uploads/portfolio/' . $filename;
                
                $sql = "INSERT INTO portfolio (artist_id, image_url, design_type) 
                        VALUES ($artist_id, '$image_url', '$design_type')";
                
                if ($conn->query($sql)) {
                    $success = "✅ Image uploaded successfully!";
                } else {
                    $error = "❌ Database error: " . $conn->error;
                    unlink($filepath);
                }
            } else {
                $error = "❌ Failed to upload image!";
            }
        }
    }
}

// Handle delete image
if (isset($_GET['delete'])) {
    $portfolio_id = intval($_GET['delete']);
    $img = $conn->query("SELECT image_url FROM portfolio WHERE portfolio_id = $portfolio_id AND artist_id = $artist_id")->fetch_assoc();
    
    if ($img) {
        if (file_exists('../' . $img['image_url'])) {
            unlink('../' . $img['image_url']);
        }
        $conn->query("DELETE FROM portfolio WHERE portfolio_id = $portfolio_id");
        $success = "✅ Image deleted!";
    }
}

// Get all portfolio images
$portfolio = $conn->query("
    SELECT * FROM portfolio 
    WHERE artist_id = $artist_id 
    ORDER BY uploaded_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Portfolio - MehndiMaster Artist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .form-label { font-weight: 600; }
        .portfolio-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin-top: 20px; }
        .portfolio-item { border-radius: 10px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); transition: transform 0.3s; }
        .portfolio-item:hover { transform: translateY(-5px); }
        .portfolio-img { width: 100%; height: 200px; object-fit: cover; background: #f0f0f0; }
        .portfolio-info { padding: 15px; background: white; }
        .portfolio-type { display: inline-block; padding: 5px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 600; margin-bottom: 10px; }
        .type-simple { background: #e7f3ff; color: #004085; }
        .type-bridal { background: #fce4ec; color: #880e4f; }
        .type-heavy { background: #fff3e0; color: #e65100; }
        .type-custom { background: #f3e5f5; color: #4a148c; }
        .upload-area { border: 2px dashed #667eea; border-radius: 10px; padding: 40px; text-align: center; cursor: pointer; transition: all 0.3s; }
        .upload-area:hover { background: #f8f9fa; border-color: #764ba2; }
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
        <h2 class="mb-4"><i class="bi bi-images"></i> My Portfolio</h2>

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
            <!-- Upload Section -->
            <div class="col-lg-4 mb-4">
                <div class="card p-4">
                    <h5 class="mb-4"><i class="bi bi-cloud-upload"></i> Upload Design</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Select Design Type *</label>
                            <select class="form-select" name="design_type" required>
                                <option value="">-- Choose Type --</option>
                                <option value="simple">🌟 Simple Design</option>
                                <option value="bridal">💕 Bridal Design</option>
                                <option value="heavy">👑 Heavy Design</option>
                                <option value="custom">✨ Custom Design</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Upload Image *</label>
                            <input type="file" class="form-control" name="image" accept="image/*" required>
                            <small class="text-muted">JPG, PNG, GIF (Max 5MB)</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload"></i> Upload Image
                        </button>
                    </form>
                </div>

                <!-- Stats -->
                <div class="card p-4 mt-4">
                    <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Stats</h5>
                    <p class="mb-0"><strong>Total Images:</strong> <span style="color: #667eea; font-size: 1.3rem; font-weight: 700;"><?php echo $portfolio->num_rows; ?></span></p>
                </div>
            </div>

            <!-- Portfolio Gallery -->
            <div class="col-lg-8">
                <div class="card p-4">
                    <h5 class="mb-4">
                        <i class="bi bi-grid-3x3-gap"></i> My Designs 
                        <span class="badge bg-primary"><?php echo $portfolio->num_rows; ?></span>
                    </h5>

                    <?php if ($portfolio->num_rows > 0): ?>
                        <div class="portfolio-grid">
                            <?php while ($item = $portfolio->fetch_assoc()): ?>
                                <div class="portfolio-item">
                                    <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="Portfolio" class="portfolio-img">
                                    <div class="portfolio-info">
                                        <div class="portfolio-type type-<?php echo $item['design_type']; ?>">
                                            <?php echo ucfirst($item['design_type']); ?>
                                        </div>
                                        <p class="mb-2 text-muted" style="font-size: 0.85rem;">
                                            Uploaded: <?php echo date('d M Y', strtotime($item['uploaded_at'])); ?>
                                        </p>
                                        <a href="?delete=<?php echo $item['portfolio_id']; ?>" class="btn btn-sm btn-danger w-100" onclick="return confirm('Delete this image?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info text-center py-5">
                            <i class="bi bi-info-circle" style="font-size: 2rem; display: block; margin-bottom: 15px;"></i>
                            <p>No portfolio images yet. Upload your first design!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="mt-4">
            <a href="dashboard.php" class="btn btn-outline-primary">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>