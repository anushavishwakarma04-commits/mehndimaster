<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// UPDATE ARTIST STATUS (Approve/Reject)
if (isset($_POST['update_status'])) {
    $artist_id = intval($_POST['artist_id']);
    $status = sanitize($_POST['status']);

    if ($conn->query("UPDATE artist_profiles SET status='$status' WHERE artist_id=$artist_id")) {
        $success = "✅ Artist status updated!";
    } else {
        $error = "❌ Error updating artist";
    }
}

// DELETE ARTIST
if (isset($_GET['delete'])) {
    $artist_id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM artist_profiles WHERE artist_id=$artist_id")) {
        $success = "✅ Artist deleted!";
    } else {
        $error = "❌ Error deleting artist";
    }
}

// SEARCH & FILTER
$search = sanitize($_GET['search'] ?? '');
$status_filter = sanitize($_GET['status'] ?? '');

$query = "SELECT ap.*, u.name, u.email, u.phone 
          FROM artist_profiles ap
          JOIN users u ON ap.user_id = u.user_id
          WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (u.name LIKE '%$search%' OR ap.city LIKE '%$search%')";
}

if (!empty($status_filter)) {
    $query .= " AND ap.status = '$status_filter'";
}

$query .= " ORDER BY ap.created_at DESC";

$artists = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Artists - Admin</title>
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
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3 style="margin-bottom: 30px;">🎨 MehndiMaster</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="artists.php" class="active"><i class="bi bi-person-check"></i> Artists</a>
            <a href="bookings.php"><i class="bi bi-calendar-check"></i> Bookings</a>
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="navbar">
                <h4>🎨 Manage Artists</h4>
                <a href="../auth/logout.php" class="btn btn-sm btn-danger">Logout</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-white border-bottom">
                    <h5 class="mb-3">🔍 Search & Filter</h5>
                    <form method="GET" class="row g-2">
                        <div class="col-md-6">
                            <input type="text" class="form-control" name="search" placeholder="Search by name or city..." value="<?php echo $search; ?>">
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" name="status">
                                <option value="">All Status</option>
                                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary w-100">Search</button>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>City</th>
                                    <th>Experience</th>
                                    <th>Rating</th>
                                    <th>Bookings</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($artist = $artists->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong>#<?php echo $artist['artist_id']; ?></strong></td>
                                        <td><?php echo $artist['name']; ?></td>
                                        <td><?php echo $artist['city']; ?></td>
                                        <td><?php echo $artist['experience_years']; ?> yrs</td>
                                        <td>⭐ <?php echo $artist['rating']; ?>/5</td>
                                        <td><?php echo $artist['total_bookings']; ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="artist_id" value="<?php echo $artist['artist_id']; ?>">
                                                <select class="form-select form-select-sm" name="status" onchange="this.form.submit()">
                                                    <option value="pending" <?php echo $artist['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="approved" <?php echo $artist['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                    <option value="rejected" <?php echo $artist['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                </select>
                                                <input type="hidden" name="update_status">
                                            </form>
                                        </td>
                                        <td>
                                            <a href="artists.php?delete=<?php echo $artist['artist_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?');">Delete</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted mt-3">Total Artists: <strong><?php echo $artists->num_rows; ?></strong></p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>