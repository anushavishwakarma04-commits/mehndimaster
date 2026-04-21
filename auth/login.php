<?php
require_once('../config/db.php');

if (isLoggedIn()) {
    if (isAdmin()) redirect('../admin/dashboard.php');
    elseif (isArtist()) redirect('../artist/dashboard.php');
    else redirect('../client/dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "⚠️ Please enter email and password!";
    } else {
        $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                
                if ($user['role'] === 'admin') {
                    redirect('../admin/dashboard.php');
                } elseif ($user['role'] === 'artist') {
                    redirect('../artist/dashboard.php');
                } else {
                    redirect('../client/dashboard.php');
                }
            } else {
                $error = "❌ Incorrect password!";
            }
        } else {
            $error = "❌ Email not found!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-container { background: white; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 100%; max-width: 450px; padding: 40px; }
        .login-header { text-align: center; margin-bottom: 30px; }
        .login-header h1 { font-size: 2.5rem; color: #667eea; margin-bottom: 10px; font-weight: 700; }
        .form-control { border: 2px solid #e0e0e0; border-radius: 8px; padding: 12px 15px; }
        .form-control:focus { border-color: #667eea; box-shadow: 0 0 0 0.2rem rgba(102,126,234,0.25); }
        .btn-login { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 12px; font-weight: 600; border-radius: 8px; width: 100%; margin-top: 15px; }
        .btn-login:hover { opacity: 0.9; }
        .demo-box { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 0.85rem; }
        .demo-box h6 { color: #333; font-weight: 600; margin-bottom: 8px; }
        .demo-item { background: white; padding: 8px 12px; border-radius: 5px; margin-bottom: 5px; border-left: 3px solid #667eea; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h1>🎨 MehndiMaster</h1>
            <p>Login to Your Account</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-envelope"></i> Email</label>
                <input type="email" class="form-control" name="email" placeholder="Enter email" required>
            </div>
            <div class="mb-3">
                <label class="form-label"><i class="bi bi-lock"></i> Password</label>
                <input type="password" class="form-control" name="password" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn-login"><i class="bi bi-box-arrow-in-right"></i> Login</button>
        </form>

        <hr style="margin: 20px 0;">
        <p style="text-align: center; margin: 0;">
            Don't have account? <a href="register.php" style="color: #667eea; font-weight: bold; text-decoration: none;">Register Here</a>
        </p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>