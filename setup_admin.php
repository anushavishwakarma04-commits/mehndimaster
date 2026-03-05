<?php
require_once('config/db.php');

echo "<h2>🔧 Admin Setup</h2>";

// Check if admin exists
$check = $conn->query("SELECT * FROM users WHERE email = 'admin@mehndimaster.com'");

if ($check->num_rows > 0) {
    echo "✅ Admin user already exists!<br>";
    $admin = $check->fetch_assoc();
    echo "User ID: " . $admin['user_id'] . "<br>";
    echo "Email: " . $admin['email'] . "<br>";
    echo "Role: " . $admin['role'] . "<br>";
} else {
    echo "➕ Creating admin user...<br>";
    
    $name = "Admin User";
    $email = "admin@mehndimaster.com";
    $phone = "9000000001";
    $password = password_hash("password123", PASSWORD_BCRYPT);
    $role = "admin";

    $sql = "INSERT INTO users (name, email, phone, password, role) 
            VALUES ('$name', '$email', '$phone', '$password', '$role')";

    if ($conn->query($sql)) {
        echo "✅ <strong>Admin user created successfully!</strong><br><br>";
        echo "<h4>Login Credentials:</h4>";
        echo "<p><strong>Email:</strong> admin@mehndimaster.com</p>";
        echo "<p><strong>Password:</strong> password123</p>";
        echo "<br><a href='auth/login.php' class='btn btn-primary btn-lg'>Go to Login</a>";
    } else {
        echo "❌ Error: " . $conn->error;
    }
}

// Also check other demo accounts
echo "<hr>";
echo "<h3>📋 All Demo Accounts Status:</h3>";

$accounts = [
    ['email' => 'admin@mehndimaster.com', 'role' => 'admin', 'password' => 'password123'],
    ['email' => 'meera@mehndimaster.com', 'role' => 'artist', 'password' => 'password123'],
    ['email' => 'priya@email.com', 'role' => 'client', 'password' => 'password123']
];

echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
echo "<tr><th>Role</th><th>Email</th><th>Password</th><th>Status</th></tr>";

foreach ($accounts as $account) {
    $result = $conn->query("SELECT * FROM users WHERE email = '{$account['email']}'");
    $status = ($result->num_rows > 0) ? "✅ EXISTS" : "❌ MISSING";
    
    echo "<tr>";
    echo "<td><strong>" . ucfirst($account['role']) . "</strong></td>";
    echo "<td>" . $account['email'] . "</td>";
    echo "<td>" . $account['password'] . "</td>";
    echo "<td>" . $status . "</td>";
    echo "</tr>";
}

echo "</table>";

echo "<br><br>";
echo "<a href='auth/login.php' class='btn btn-success btn-lg'>👉 Go to Login Page</a>";
?>