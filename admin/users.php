<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$success = '';
$error = '';

// ============ CREATE USER ============
if (isset($_POST['add_user'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $role = sanitize($_POST['role']);

    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "All fields are required!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO users (name, email, phone, password, role) VALUES ('$name', '$email', '$phone', '$hashed_password', '$role')";
        
        if ($conn->query($sql)) {
            $success = "✅ User added successfully!";
        } else {
            $error = "❌ Error: " . $conn->error;
        }
    }
}

// ============ UPDATE USER ============
if (isset($_POST['update_user'])) {
    $user_id = intval($_POST['user_id']);
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $role = sanitize($_POST['role']);

    $sql = "UPDATE users SET name='$name', email='$email', phone='$phone', role='$role' WHERE user_id=$user_id";
    
    if ($conn->query($sql)) {
        $success = "✅ User updated successfully!";
    } else {
        $error = "❌ Error: " . $conn->error;
    }
}

// ============ DELETE USER ============
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    
    if ($conn->query("DELETE FROM users WHERE user_id=$user_id")) {
        $success = "✅ User deleted!";
    } else {
        $error = "❌ Error deleting user";
    }
}

// ============ SEARCH & FILTER ============
$search = sanitize($_GET['search'] ?? '');
$role_filter = sanitize($_GET['role'] ?? '');

$query = "SELECT * FROM users WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR email LIKE '%$search%' OR phone LIKE '%$search%')";
}

if (!empty($role_filter)) {
    $query .= " AND role = '$role_filter'";
}

$query .= " ORDER BY created_at DESC";

$users = $conn->query($query);

// Get user for edit
$edit_user = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $edit_user = $conn->query("SELECT * FROM users WHERE user_id=$edit_id")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Admin</title>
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
        .navbar { background: white; padding: 15px 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <h3 style="margin-bottom: 30px;">🎨 MehndiMaster</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="users.php" class="active"><i class="bi bi-people"></i> Users</a>
            <a href="artists.php"><i class="bi bi-person-check"></i> Artists</a>
            <a href="bookings.php"><i class="bi bi-calendar-check"></i> Bookings</a>
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="navbar">
                <h4>👥 Manage Users</h4>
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

            <div class="row">
                <!-- Add/Edit Form -->
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-0"><?php echo $edit_user ? '✏️ Edit User' : '➕ Add New User'; ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <?php if ($edit_user): ?>
                                    <input type="hidden" name="user_id" value="<?php echo $edit_user['user_id']; ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Name *</label>
                                    <input type="text" class="form-control" name="name" value="<?php echo $edit_user['name'] ?? ''; ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" class="form-control" name="email" value="<?php echo $edit_user['email'] ?? ''; ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Phone *</label>
                                    <input type="text" class="form-control" name="phone" value="<?php echo $edit_user['phone'] ?? ''; ?>" required>
                                </div>

                                <?php if (!$edit_user): ?>
                                    <div class="mb-3">
                                        <label class="form-label">Password *</label>
                                        <input type="password" class="form-control" name="password" required>
                                    </div>
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Role *</label>
                                    <select class="form-select" name="role" required>
                                        <option value="client" <?php echo ($edit_user['role'] ?? '') === 'client' ? 'selected' : ''; ?>>Client</option>
                                        <option value="artist" <?php echo ($edit_user['role'] ?? '') === 'artist' ? 'selected' : ''; ?>>Artist</option>
                                        <option value="admin" <?php echo ($edit_user['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>

                                <button type="submit" name="<?php echo $edit_user ? 'update_user' : 'add_user'; ?>" class="btn btn-primary w-100">
                                    <?php echo $edit_user ? '💾 Update User' : '➕ Add User'; ?>
                                </button>

                                <?php if ($edit_user): ?>
                                    <a href="users.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Users List -->
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-white border-bottom">
                            <h5 class="mb-3">🔍 Search & Filter</h5>
                            <form method="GET" class="row g-2">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="search" placeholder="Search by name, email, phone..." value="<?php echo $search; ?>">
                                </div>
                                <div class="col-md-3">
                                    <select class="form-select" name="role">
                                        <option value="">All Roles</option>
                                        <option value="client" <?php echo $role_filter === 'client' ? 'selected' : ''; ?>>Client</option>
                                        <option value="artist" <?php echo $role_filter === 'artist' ? 'selected' : ''; ?>>Artist</option>
                                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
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
                                                <td><strong>#<?php echo $user['user_id']; ?></strong></td>
                                                <td><?php echo $user['name']; ?></td>
                                                <td><?php echo $user['email']; ?></td>
                                                <td><?php echo $user['phone']; ?></td>
                                                <td>
                                                    <span class="badge <?php echo $user['role'] === 'admin' ? 'bg-danger' : ($user['role'] === 'artist' ? 'bg-warning' : 'bg-info'); ?>">
                                                        <?php echo ucfirst($user['role']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d M Y', strtotime($user['created_at'])); ?></td>
                                                <td>
                                                    <a href="users.php?edit=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                    <a href="users.php?delete=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete?');">Delete</a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            <p class="text-muted mt-3">Total Users: <strong><?php echo $users->num_rows; ?></strong></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>