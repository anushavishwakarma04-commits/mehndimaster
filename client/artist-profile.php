<?php

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'client') {
    header("Location: ../auth/login.php");
    exit;
}
require_once('../config/db.php');

if (!isClient()) redirect('../auth/login.php');

$client_id = $_SESSION['user_id'];
$artist_id = intval($_GET['id'] ?? 0);

if ($artist_id <= 0) redirect('search-artists.php');

// Get artist details
$artist = $conn->query("
    SELECT a.*, u.name, u.email, u.phone
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    WHERE a.artist_id = $artist_id
")->fetch_assoc();

if (!$artist) redirect('search-artists.php');

// Get packages
$packages = $conn->query("
    SELECT * FROM pricing 
    WHERE artist_id = $artist_id 
    ORDER BY base_price ASC
");

// Get portfolio images
$portfolio = $conn->query("
    SELECT * FROM portfolio 
    WHERE artist_id = $artist_id 
    ORDER BY uploaded_at DESC
    LIMIT 6
");

// Get reviews
$reviews = $conn->query("
    SELECT r.*, u.name as client_name
    FROM reviews r
    JOIN users u ON r.client_id = u.user_id
    WHERE r.artist_id = $artist_id
    ORDER BY r.created_at DESC
");

// Get booking count
$bookings_count = $conn->query("
    SELECT COUNT(*) as count FROM bookings 
    WHERE artist_id = $artist_id AND status = 'completed'
")->fetch_assoc()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($artist['name']); ?> - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .artist-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 40px; border-radius: 12px; text-align: center; margin-bottom: 30px; }
        .artist-avatar { font-size: 4rem; margin-bottom: 15px; }
        .btn-book { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; padding: 12px 30px; font-weight: 600; }
        .btn-book:hover { opacity: 0.9; }
        .info-item { padding: 15px; background: #f8f9fa; border-radius: 8px; margin-bottom: 10px; }
        .portfolio-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-top: 20px; }
        .portfolio-img { width: 100%; height: 200px; object-fit: cover; border-radius: 8px; cursor: pointer; transition: transform 0.3s; }
        .portfolio-img:hover { transform: scale(1.05); }
        .package-item { background: white; padding: 15px; border-radius: 8px; border-left: 4px solid #667eea; margin-bottom: 12px; }
        .review-item { background: white; padding: 15px; border-radius: 8px; margin-bottom: 12px; border-left: 4px solid #ffc107; }
        .rating-stars { color: #ffc107; font-size: 1.1rem; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="search-artists.php" class="btn btn-outline-light">← Back to Search</a>
        </div>
    </nav>

    <div class="container mt-4 pb-5">
        <!-- Artist Header -->
        <div class="artist-header">
            <div class="artist-avatar">👩‍🎨</div>
            <h2><?php echo htmlspecialchars($artist['name']); ?></h2>
            <p class="mb-3"><?php echo htmlspecialchars($artist['specialization'] ?? 'Mehndi Artist'); ?></p>
            <div class="rating-stars">
                ⭐ <?php echo number_format($artist['rating'] ?? 0, 1); ?>/5.0 
                (<?php echo $bookings_count; ?> completed events)
            </div>
        </div>

        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- About Section -->
                <div class="card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-info-circle"></i> About</h5>
                    <p><?php echo htmlspecialchars($artist['bio'] ?? 'Professional mehndi artist'); ?></p>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-item">
                                <strong><i class="bi bi-briefcase"></i> Experience:</strong><br>
                                <?php echo $artist['experience_years']; ?> years
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-item">
                                <strong><i class="bi bi-cash-coin"></i> Starting Price:</strong><br>
                                ₹<?php echo number_format($artist['price_per_person']); ?>/person
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Packages Section -->
                <div class="card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-bag"></i> Available Packages (<?php echo $packages->num_rows; ?>)</h5>
                    <?php if ($packages->num_rows > 0): ?>
                        <?php while ($pkg = $packages->fetch_assoc()): ?>
                            <div class="package-item">
                                <div style="display: flex; justify-content: space-between; align-items: start;">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($pkg['package_name']); ?></h6>
                                        <span class="badge bg-info mb-2"><?php echo ucfirst($pkg['package_type']); ?></span>
                                        <p class="mb-0 small text-muted"><?php echo htmlspecialchars($pkg['description']); ?></p>
                                    </div>
                                    <div class="text-end">
                                        <p class="mb-0"><strong>₹<?php echo number_format($pkg['base_price']); ?></strong> base</p>
                                        <small class="text-muted">+₹<?php echo number_format($pkg['price_per_person']); ?>/person</small>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No packages available yet</p>
                    <?php endif; ?>
                </div>

                <!-- Portfolio Section -->
                <?php if ($portfolio->num_rows > 0): ?>
                    <div class="card p-4 mb-4">
                        <h5 class="mb-3"><i class="bi bi-images"></i> Portfolio (<?php echo $portfolio->num_rows; ?>)</h5>
                        <div class="portfolio-grid">
                            <?php while ($item = $portfolio->fetch_assoc()): ?>
                                <div>
                                    <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="Portfolio" class="portfolio-img" data-bs-toggle="modal" data-bs-target="#imageModal<?php echo $item['portfolio_id']; ?>">
                                </div>
                                <!-- Modal -->
                                <div class="modal fade" id="imageModal<?php echo $item['portfolio_id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?php echo ucfirst($item['design_type']); ?> Design</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" alt="Portfolio" style="width: 100%; border-radius: 8px;">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Reviews Section -->
                <div class="card p-4">
                    <h5 class="mb-3"><i class="bi bi-star"></i> Reviews (<?php echo $reviews->num_rows; ?>)</h5>
                    <?php if ($reviews->num_rows > 0): ?>
                        <?php while ($review = $reviews->fetch_assoc()): ?>
                            <div class="review-item">
                                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;">
                                    <strong><?php echo htmlspecialchars($review['client_name']); ?></strong>
                                    <span class="rating-stars">⭐ <?php echo $review['rating']; ?>.0</span>
                                </div>
                                <p class="mb-0 small text-muted"><?php echo htmlspecialchars($review['comment']); ?></p>
                                <small class="text-muted">Reviewed: <?php echo date('d M Y', strtotime($review['created_at'])); ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No reviews yet</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Quick Info -->
                <div class="card p-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-person-circle"></i> Quick Info</h5>
                    <div class="info-item">
                        <strong><i class="bi bi-telephone"></i> Phone:</strong><br>
                        <?php echo htmlspecialchars($artist['phone']); ?>
                    </div>
                    <div class="info-item">
                        <strong><i class="bi bi-envelope"></i> Email:</strong><br>
                        <?php echo htmlspecialchars($artist['email']); ?>
                    </div>
                    <div class="info-item">
                        <strong><i class="bi bi-star"></i> Rating:</strong><br>
                        ⭐ <?php echo number_format($artist['rating'] ?? 0, 1); ?>/5.0
                    </div>
                    <div class="info-item">
                        <strong><i class="bi bi-calendar-check"></i> Events:</strong><br>
                        <?php echo $bookings_count; ?> completed
                    </div>
                </div>

                <!-- Book Now Button -->
                <div class="card p-4 mb-4" style="text-align: center;">
                    <a href="book-artist.php?artist_id=<?php echo $artist['artist_id']; ?>" class="btn btn-book btn-lg w-100">
                        <i class="bi bi-calendar-check"></i> Book Now
                    </a>
                </div>

                <!-- Share -->
                <div class="card p-4">
                    <h5 class="mb-3"><i class="bi bi-share"></i> Share</h5>
                    <div class="d-grid gap-2">
                        <button class="btn btn-outline-primary btn-sm" onclick="copyToClipboard()">
                            <i class="bi bi-link"></i> Copy Link
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function copyToClipboard() {
            navigator.clipboard.writeText(window.location.href);
            alert('Link copied!');
        }
    </script>
</body>
</html>