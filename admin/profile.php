<?php
require_once('../config/db.php');

if (!isAdmin()) {
    redirect('../auth/login.php');
}

$admin = getUser($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f8f9fa; }
        .wrapper { display: flex; }
        .sidebar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); width: 280px; height: 100vh; padding: 20px; color: white; position: fixed; overflow-y: auto; }
        .sidebar a { display: block; color: white; text-decoration: none; padding: 10px 15px; margin: 5px 0; border-radius: 5px; }
        .sidebar a:hover { background: rgba(255,255,255,0.2); }
        .main-content { margin-left: 280px; flex: 1; padding: 30px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="sidebar">
            <h3>🎨 MehndiMaster</h3>
            <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a href="users.php"><i class="bi bi-people"></i> Users</a>
            <a href="profile.php" class="active"><i class="bi bi-person-circle"></i> Profile</a>
            <hr style="background: rgba(255,255,255,0.2);">
            <a href="../auth/logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>

        <div class="main-content">
            <h2>👤 My Profile</h2>
            <div class="card" style="max-width: 600px; margin-top: 20px;">
                <div class="card-body">
                    <p><strong>Name:</strong> <?php echo $admin['name']; ?></p>
                    <p><strong>Email:</strong> <?php echo $admin['email']; ?></p>
                    <p><strong>Phone:</strong> <?php echo $admin['phone']; ?></p>
                    <p><strong>Role:</strong> <span class="badge bg-danger">Admin</span></p>
                    <p><strong>Member Since:</strong> <?php echo date('d M Y', strtotime($admin['created_at'])); ?></p>
                    <a href="../auth/logout.php" class="btn btn-danger mt-3">Logout</a>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>