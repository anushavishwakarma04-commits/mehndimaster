<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$artist_id = intval($_GET['id'] ?? 0);

// Get artist details
$artist = $conn->query("
    SELECT ap.*, u.name, u.email, u.phone
    FROM artist_profiles ap
    JOIN users u ON ap.user_id = u.user_id
    WHERE ap.artist_id = $artist_id AND ap.status = 'approved'
")->fetch_assoc();

if (!$artist) {
    redirect('search-artists.php');
}

// Get packages
$packages = $conn->query("SELECT * FROM packages WHERE artist_id = $artist_id");

// Get portfolio
$portfolio = $conn->query("SELECT * FROM portfolio WHERE artist_id = $artist_id LIMIT 6");

// Get reviews
$reviews = $conn->query("
    SELECT r.*, u.name as client_name
    FROM reviews r
    JOIN users u ON r.client_id = u.user_id
    WHERE r.artist_id = $artist_id
    ORDER BY r.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $artist['name']; ?> - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .hero-section { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px 0; margin-bottom: 30px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="search-artists.php" class="btn btn-outline-light">← Back</a>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <div style="text-align: center;">
                <div style="font-size: 4rem; margin-bottom: 20px;">👩‍🎨</div>
                <h1><?php echo $artist['name']; ?></h1>
                <p><?php echo $artist['experience_years']; ?> Years of Experience</p>
                <div style="font-size: 1.3rem; margin-top: 10px;">
                    <span style="color: #ffc107;">★★★★★</span> <?php echo $artist['rating']; ?>/5.0
                    <span style="font-size: 0.9rem;">(<?php echo $artist['total_reviews']; ?> reviews)</span>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="row">
            <!-- Main Content -->
            <div class="col-md-8">
                <!-- About -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-info-circle"></i> About</h5>
                    </div>
                    <div class="card-body">
                        <p><?php echo $artist['bio'] ?? 'Professional mehndi artist'; ?></p>
                        <p class="text-muted"><i class="bi bi-envelope"></i> <?php echo $artist['email']; ?></p>
                        <p class="text-muted"><i class="bi bi-telephone"></i> <?php echo $artist['phone']; ?></p>
                    </div>
                </div>

                <!-- Reviews -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-chat-left-text"></i> Customer Reviews</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($reviews && $reviews->num_rows > 0): ?>
                            <?php while ($review = $reviews->fetch_assoc()): ?>
                                <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                                    <div class="d-flex justify-content-between">
                                        <strong><?php echo $review['client_name']; ?></strong>
                                        <small class="text-muted"><?php echo date('d M Y', strtotime($review['created_at'])); ?></small>
                                    </div>
                                    <div style="color: #ffc107; margin: 5px 0;">
                                        <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                                    </div>
                                    <p class="mb-0"><?php echo $review['comment']; ?></p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="text-muted">No reviews yet</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-md-4">
                <!-- Packages -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Packages</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($packages && $packages->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($pkg = $packages->fetch_assoc()): ?>
                                    <div class="list-group-item">
                                        <h6 class="mb-2"><?php echo $pkg['package_name']; ?></h6>
                                        <p class="text-muted small mb-2"><?php echo $pkg['description'] ?? ''; ?></p>
                                        <p class="mb-0"><strong style="color: #667eea;">₹<?php echo number_format($pkg['base_price']); ?></strong></p>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No packages available</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CTA -->
                <div class="card">
                    <div class="card-body text-center">
                        <h5 class="mb-3">Ready to Book?</h5>
                        <a href="book-artist.php?artist_id=<?php echo $artist_id; ?>" class="btn btn-primary w-100">
                            <i class="bi bi-calendar-check"></i> Book Now
                        </a>
                    </div>
                </div>

                <!-- Stats -->
                <div class="card">
                    <div class="card-body">
                        <h6 class="mb-3">📊 Stats</h6>
                        <p class="mb-2"><small class="text-muted">Total Bookings</small><br><strong><?php echo $artist['total_bookings']; ?></strong></p>
                        <p class="mb-2"><small class="text-muted">Total Reviews</small><br><strong><?php echo $artist['total_reviews']; ?></strong></p>
                        <p class="mb-0"><small class="text-muted">Location</small><br><strong><?php echo $artist['city']; ?></strong></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>