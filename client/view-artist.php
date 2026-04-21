<?php
require_once('../config/db.php');

// Ensure only admins can access
if (!isAdmin()) redirect('../auth/login.php');

// Check if ID is provided in the URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Artist ID is missing.");
}

$artist_id = intval($_GET['id']);

// Fetch Artist Profile and User details by joining tables
$query = "SELECT ap.*, u.name, u.email, u.phone 
          FROM artist_profiles ap 
          JOIN users u ON ap.user_id = u.user_id 
          WHERE ap.artist_id = $artist_id";

$result = $conn->query($query);
$artist = $result->fetch_assoc();

if (!$artist) {
    die("Artist not found.");
}

// Fetch Artist Portfolio
$portfolio_query = $conn->query("SELECT * FROM portfolio WHERE artist_id = $artist_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Artist - <?php echo htmlspecialchars($artist['name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f5f7fa; padding: 40px; }
        .profile-card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .portfolio-img { width: 100%; height: 200px; object-fit: cover; border-radius: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="mb-4">
            <a href="manage-artists.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back to List</a>
        </div>

        <div class="profile-card">
            <div class="row">
                <div class="col-md-8">
                    <h2>👩‍🎨 <?php echo htmlspecialchars($artist['name']); ?></h2>
                    <p class="text-muted">Rating: ⭐ <?php echo number_format($artist['rating'], 1); ?>/5</p>
                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Email:</strong> <?php echo htmlspecialchars($artist['email']); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($artist['phone']); ?></p>
                            <p><strong>Experience:</strong> <?php echo $artist['experience_years']; ?> Years</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Location:</strong> <?php echo htmlspecialchars($artist['location']); ?>, <?php echo htmlspecialchars($artist['city']); ?></p>
                            <p><strong>Price Range:</strong> <?php echo htmlspecialchars($artist['price_range']); ?></p>
                            <p><strong>Status:</strong> <span class="badge bg-success"><?php echo ucfirst($artist['status']); ?></span></p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <h5>Bio</h5>
                        <p><?php echo nl2br(htmlspecialchars($artist['bio'])); ?></p>
                    </div>
                </div>
            </div>

            <hr class="my-4">
            <h4>Portfolio Gallery</h4>
            <div class="row mt-3">
                <?php if ($portfolio_query->num_rows > 0): ?>
                    <?php while($item = $portfolio_query->fetch_assoc()): ?>
                        <div class="col-md-3">
                            <img src="../<?php echo htmlspecialchars($item['image_url']); ?>" class="portfolio-img" alt="Portfolio Image">
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted">No portfolio items found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>