<?php
require_once('../config/db.php');
require_once('../includes/price_calculator.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$search_results = [];
$city_filter = sanitize($_GET['city'] ?? '');
$price_min = intval($_GET['price_min'] ?? 0);
$price_max = intval($_GET['price_max'] ?? 50000);
$search_term = sanitize($_GET['search'] ?? '');

// Build query
$query = "SELECT ap.*, u.name, u.email, u.phone 
          FROM artist_profiles ap
          JOIN users u ON ap.user_id = u.user_id
          WHERE ap.status = 'approved'";

if (!empty($city_filter)) {
    $query .= " AND ap.city LIKE '%$city_filter%'";
}

if (!empty($search_term)) {
    $query .= " AND (u.name LIKE '%$search_term%' OR ap.bio LIKE '%$search_term%')";
}

$query .= " ORDER BY ap.rating DESC, ap.total_bookings DESC";

$search_results = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Mehndi Artists - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .filter-card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .artist-card { background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: transform 0.3s; margin-bottom: 20px; }
        .artist-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
        .artist-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
        .artist-avatar { width: 80px; height: 80px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; margin: 0 auto 10px; }
        .artist-body { padding: 20px; }
        .rating-badge { display: inline-block; background: #ffc107; color: #000; padding: 5px 12px; border-radius: 20px; font-weight: 600; margin: 5px 0; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #764ba2 0%, #667eea 100%); }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-bookings.php">My Bookings</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Filters -->
            <div class="col-md-3">
                <div class="filter-card">
                    <h5 class="mb-4"><i class="bi bi-funnel"></i> Filters</h5>
                    <form method="GET">
                        <div class="mb-3">
                            <label class="form-label">Search</label>
                            <input type="text" class="form-control" name="search" placeholder="Artist name" value="<?php echo $search_term; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">City</label>
                            <input type="text" class="form-control" name="city" placeholder="Enter city" value="<?php echo $city_filter; ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Price Range</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="number" class="form-control" name="price_min" placeholder="Min" value="<?php echo $price_min; ?>">
                                </div>
                                <div class="col-6">
                                    <input type="number" class="form-control" name="price_max" placeholder="Max" value="<?php echo $price_max; ?>">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Search</button>
                        <a href="search-artists.php" class="btn btn-outline-secondary w-100 mt-2">Reset</a>
                    </form>
                </div>
            </div>

            <!-- Results -->
            <div class="col-md-9">
                <h3 class="mb-4">Available Artists</h3>

                <?php if ($search_results && $search_results->num_rows > 0): ?>
                    <p class="text-muted mb-4">Found <?php echo $search_results->num_rows; ?> artists</p>

                    <div class="row">
                        <?php while ($artist = $search_results->fetch_assoc()): ?>
                            <?php $recommendation_score = PriceCalculator::getRecommendationScore($artist['artist_id']); ?>
                            <div class="col-md-6 mb-4">
                                <div class="artist-card">
                                    <div class="artist-header">
                                        <div class="artist-avatar">👩‍🎨</div>
                                        <h5 class="mb-0"><?php echo $artist['name']; ?></h5>
                                        <small><?php echo $artist['experience_years']; ?> years experience</small>
                                    </div>

                                    <div class="artist-body">
                                        <div class="mb-3">
                                            <p class="text-muted mb-2"><?php echo substr($artist['bio'] ?? 'Expert mehndi artist', 0, 60); ?>...</p>
                                            <p class="text-muted mb-2"><i class="bi bi-geo-alt"></i> <?php echo $artist['city']; ?></p>
                                        </div>

                                        <div class="mb-3">
                                            <div class="rating-badge">
                                                ⭐ <?php echo $artist['rating']; ?>/5
                                            </div>
                                            <div style="font-size: 0.9rem; color: #666;">
                                                📊 <?php echo $artist['total_bookings']; ?> bookings<br>
                                                💡 Score: <?php echo $recommendation_score; ?>%
                                            </div>
                                        </div>

                                        <div class="d-grid gap-2">
                                            <a href="book-artist.php?artist_id=<?php echo $artist['artist_id']; ?>" class="btn btn-primary">
                                                <i class="bi bi-calendar-check"></i> Book Now
                                            </a>
                                            <a href="artist-profile.php?id=<?php echo $artist['artist_id']; ?>" class="btn btn-outline-secondary">
                                                <i class="bi bi-eye"></i> View Profile
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> No artists found. Try adjusting your filters!
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>