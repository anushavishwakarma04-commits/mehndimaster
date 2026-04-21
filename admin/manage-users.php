<?php
require_once('../config/db.php');
if (!isAdmin()) redirect('../auth/login.php');

$admin = $conn->query("SELECT * FROM users WHERE user_id = " . $_SESSION['user_id'])->fetch_assoc();
$error = '';
$success = '';

// Handle delete
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    if ($user_id != $_SESSION['user_id']) {
        if ($conn->query("DELETE FROM users WHERE user_id = $user_id")) {
            $success = "✅ User deleted!";
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    } else {
        $error = "❌ Cannot delete yourself!";
    }
}

// Handle ban
if (isset($_GET['ban'])) {
    $user_id = intval($_GET['ban']);
    if ($user_id != $_SESSION['user_id']) {
        if ($conn->query("UPDATE users SET status = 'banned' WHERE user_id = $user_id")) {
            $success = "✅ User banned!";
        }
    }
}

$search = sanitize($_GET['search'] ?? '');
$role_filter = sanitize($_GET['role'] ?? '');

$query = "SELECT * FROM users WHERE 1=1";
if (!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%')";
}
if (!empty($role_filter)) {
    $query .= " AND role = '$role_filter'";
}
$query .= " ORDER BY created_at DESC";

$users = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - MehndiMaster Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: #f5f7fa; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px 0; position: fixed; width: 250px; left: 0; top: 0; overflow-y: auto; }
        .sidebar-brand { color: white; font-size: 1.3rem; font-weight: 700; padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.2); margin-bottom: 20px; }
        .sidebar-menu a { color: rgba(255,255,255,0.8); display: block; padding: 12px 20px; text-decoration: none; margin-bottom: 5px; border-left: 3px solid transparent; transition: all 0.3s; }
        .sidebar-menu a:hover, .sidebar-menu a.active { color: white; background: rgba(255,255,255,0.1); border-left-color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 30px; padding: 15px 30px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
        .card { border: none; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .card-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 10px 10px 0 0; }
        table thead th { background: #f8f9fa; font-weight: 600; color: #333; border: none; }
        table tbody td { border: none; border-bottom: 1px solid #f0f0f0; padding: 15px; }
        .badge-admin { background: #667eea; }
        .badge-artist { background: #764ba2; }
        .badge-client { background: #17a2b8; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-brand"><i class="bi bi-palette-fill"></i> MehndiMaster</div>
        <div class="sidebar-menu">
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="manage-users.php" class="active"><i class="bi bi-people"></i> Manage Users</a>
            <a href="manage-artists.php"><i class="bi bi-person-badge"></i> Manage Artists</a>
            <a href="manage-packages.php"><i class="bi bi-tag"></i> Manage Packages</a>
            <a href="manage-bookings.php"><i class="bi bi-calendar-check"></i> Manage Bookings</a>
            <a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a>
            <a href="../auth/logout.php" style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="navbar">
            <h3><i class="bi bi-people"></i> Manage Users</h3>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-danger">Logout</a>
        </div>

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

        <!-- Filter Section -->
        <div class="card p-4 mb-4">
            <h5 class="mb-3">Filter Users</h5>
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <input type="text" class="form-control" name="search" placeholder="Search by name or email" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-4">
                    <select class="form-select" name="role">
                        <option value="">All Roles</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        <option value="artist" <?php echo $role_filter === 'artist' ? 'selected' : ''; ?>>Artist</option>
                        <option value="client" <?php echo $role_filter === 'client' ? 'selected' : ''; ?>>Client</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>
        </div>

        <!-- Users Table -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-table"></i> All Users (<?php echo $users->num_rows; ?>)</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Role</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $user['user_id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                    <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['user_id'] != $_SESSION['user_id']): ?>
                                            <a href="?delete=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this user?')">Delete</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>