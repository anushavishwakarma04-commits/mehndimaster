<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $artist_id = intval($_POST['artist_id']);
    $action = sanitize($_POST['action']);

    $status = ($action === 'approve') ? 'approved' : 'rejected';
    
    if ($conn->query("UPDATE artist_profiles SET status = '$status' WHERE artist_id = $artist_id")) {
        $success = "Artist has been " . ($action === 'approve' ? 'approved' : 'rejected') . "!";
    } else {
        $error = "Error updating artist status!";
    }
}

// Get pending artists
$pending = $conn->query("
    SELECT ap.*, u.name, u.email, u.phone
    FROM artist_profiles ap
    JOIN users u ON ap.user_id = u.user_id
    WHERE ap.status = 'pending'
    ORDER BY ap.created_at DESC
");

// Get approved artists
$approved = $conn->query("
    SELECT ap.*, u.name, u.email, u.phone
    FROM artist_profiles ap
    JOIN users u ON ap.user_id = u.user_id
    WHERE ap.status = 'approved'
    ORDER BY ap.rating DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Artists - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            height: fit-content;
        }
        .sidebar a {
            display: block;
            padding: 12px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 5px;
            transition: all 0.3s;
        }
        .sidebar a:hover,
        .sidebar a.active {
            background-color: #667eea;
            color: white;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .artist-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 15px;
        }
        .pending-badge {
            background-color: #ffc107;
            color: #000;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .approved-badge {
            background-color: #28a745;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-dark mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">🎨 MehndiMaster Admin</span>
            <a href="../auth/logout.php" class="btn btn-outline-light">Logout</a>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2">
                <div class="sidebar">
                    <h6 style="color: #667eea; font-weight: 700; margin-bottom: 15px;">MENU</h6>
                    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a href="approve-artists.php" class="active"><i class="bi bi-person-check"></i> Approve Artists</a>
                    <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
                    <a href="manage-disputes.php"><i class="bi bi-exclamation-circle"></i> Disputes</a>
                    <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-10">
                <h2 class="mb-4"><i class="bi bi-person-check"></i> Artist Approvals</h2>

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

                <!-- Pending Artists -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">
                            <span class="pending-badge"><?php echo $pending->num_rows; ?></span>
                            Pending Approvals
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($pending->num_rows > 0): ?>
                            <?php while ($artist = $pending->fetch_assoc()): ?>
                                <div class="artist-card">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h5><?php echo $artist['name']; ?></h5>
                                            <p class="text-muted mb-2">
                                                <i class="bi bi-envelope"></i> <?php echo $artist['email']; ?>
                                                | <i class="bi bi-telephone"></i> <?php echo $artist['phone']; ?>
                                            </p>
                                            <p class="mb-2">
                                                <strong>Experience:</strong> <?php echo $artist['experience_years']; ?> years
                                                <br>
                                                <strong>Location:</strong> <?php echo $artist['city']; ?>
                                            </p>
                                            <p class="text-muted small"><?php echo substr($artist['bio'] ?? 'No bio provided', 0, 100); ?>...</p>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="artist_id" value="<?php echo $artist['artist_id']; ?>">
                                                <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">
                                                    <i class="bi bi-check-circle"></i> Approve
                                                </button>
                                                <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm">
                                                    <i class="bi bi-x-circle"></i> Reject
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle"></i> No pending artists for approval
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Approved Artists -->
                <div class="card">
                    <div class="card-header bg-white border-bottom">
                        <h5 class="mb-0">
                            <span class="approved-badge"><?php echo $approved->num_rows; ?></span>
                            Approved Artists
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Location</th>
                                        <th>Rating</th>
                                        <th>Bookings</th>
                                        <th>Email</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($artist = $approved->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong><?php echo $artist['name']; ?></strong></td>
                                            <td><?php echo $artist['city']; ?></td>
                                            <td><span class="badge bg-warning">⭐ <?php echo $artist['rating']; ?></span></td>
                                            <td><?php echo $artist['total_bookings']; ?></td>
                                            <td><?php echo $artist['email']; ?></td>
                                            <td>
                                                <a href="view-artist.php?id=<?php echo $artist['artist_id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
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