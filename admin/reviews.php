<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// DELETE REVIEW
if (isset($_GET['delete'])) {
    $review_id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM reviews WHERE review_id=$review_id")) {
        $success = "✅ Review deleted!";
    } else {
        $error = "❌ Error deleting review";
    }
}

// GET ALL REVIEWS
$reviews = $conn->query("
    SELECT r.*, u.name as client_name, a.name as artist_name, b.booking_id
    FROM reviews r
    JOIN users u ON r.client_id = u.user_id
    JOIN users a ON r.artist_id = a.user_id
    JOIN bookings b ON r.booking_id = b.booking_id
    ORDER BY r.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Reviews - Admin</title>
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
        .review-item { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3 style="margin-bottom: 30px;">🎨 MehndiMaster</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="reviews.php" class="active"><i class="bi bi-chat-left-text"></i> Reviews</a>
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="navbar">
                <h4>⭐ Manage Reviews</h4>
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
                    <h5 class="mb-0">All Reviews (<?php echo $reviews->num_rows; ?>)</h5>
                </div>
                <div class="card-body">
                    <?php while ($review = $reviews->fetch_assoc()): ?>
                        <div class="review-item">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6><?php echo $review['artist_name']; ?></h6>
                                            <small class="text-muted">By <?php echo $review['client_name']; ?></small>
                                        </div>
                                        <div style="color: #ffc107;">
                                            <?php echo str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']); ?>
                                        </div>
                                    </div>
                                    <p class="mt-2"><?php echo $review['comment']; ?></p>
                                    <small class="text-muted"><?php echo date('d M Y H:i', strtotime($review['created_at'])); ?></small>
                                </div>
                                <div class="col-md-4 text-end">
                                    <a href="reviews.php?delete=<?php echo $review['review_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?');">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>