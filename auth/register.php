<?php
require_once('../config/db.php');

if (isLoggedIn()) {
    redirect('../index.php');
}

$error = '';
$success = '';
$role = sanitize($_GET['role'] ?? 'client');

if (!in_array($role, ['client', 'artist'])) {
    $role = 'client';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = sanitize($_POST['role'] ?? 'client');

    if (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "⚠️ All fields are required!";
    } elseif (strlen($password) < 6) {
        $error = "⚠️ Password must be at least 6 characters!";
    } elseif ($password !== $confirm_password) {
        $error = "⚠️ Passwords do not match!";
    } else {
        // Check if email exists
        $check = $conn->query("SELECT * FROM users WHERE email = '$email'");
        if ($check->num_rows > 0) {
            $error = "❌ Email already registered!";
        } else {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            
            $sql = "INSERT INTO users (name, email, phone, password, role) 
                    VALUES ('$name', '$email', '$phone', '$password_hash', '$role')";
            
            if ($conn->query($sql)) {
                $user_id = $conn->insert_id;
                
                // If artist, create profile
                if ($role === 'artist') {
                    $conn->query("INSERT INTO artists (user_id, experience_years, price_per_person, rating) 
                                 VALUES ($user_id, 0, 500, 0)");
                }
                
                $success = "✅ Registration successful! Please login.";
                echo "<script>setTimeout(() => window.location.href = 'login.php', 2000);</script>";
            } else {
                $error = "❌ Registration failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .register-container { background: white; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 100%; max-width: 500px; padding: 40px; }
        .register-header { text-align: center; margin-bottom: 30px; }
        .register-header h1 { font-size: 2rem; color: #667eea; font-weight: 700; }
        .form-control { border: 2px solid #e0e0e0; border-radius: 8px; padding: 12px 15px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25); }
        .btn-register { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px; font-weight: 600; border-radius: 8px; width: 100%; }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <h1>🎨 MehndiMaster</h1>
            <p>Create New Account</p>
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

        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-person"></i> Full Name</label>
                <input type="text" class="form-control" name="name" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
                <input type="email" class="form-control" name="email" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-telephone"></i> Phone</label>
                <input type="text" class="form-control" name="phone" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-briefcase"></i> I am a:</label>
                <select class="form-select" name="role">
                    <option value="client">👥 Client (Want to book artists)</option>
                    <option value="artist">🎨 Artist (Want to offer services)</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock"></i> Password</label>
                <input type="password" class="form-control" name="password" required>
            </div>

            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock-fill"></i> Confirm Password</label>
                <input type="password" class="form-control" name="confirm_password" required>
            </div>

            <button type="submit" class="btn-register"><i class="bi bi-person-plus"></i> Register</button>
        </form>

        <hr style="margin: 20px 0;">
        <p style="text-align: center;">Already have account? <a href="login.php" style="color: #667eea; font-weight: bold; text-decoration: none;">Login Here</a></p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>