<?php
require_once('config/db.php');

// Check if admin already exists
$check = $conn->query("SELECT * FROM users WHERE email = 'admin@mehndimaster.com'");

if ($check->num_rows > 0) {
    echo "✅ Admin user already exists!<br>";
    echo "Email: admin@mehndimaster.com<br>";
    echo "Password: password123<br>";
} else {
    // Create new admin
    $name = "Admin User";
    $email = "admin@mehndimaster.com";
    $phone = "9000000001";
    $password = password_hash("password123", PASSWORD_BCRYPT);
    $role = "admin";

    $sql = "INSERT INTO users (name, email, phone, password, role) 
            VALUES ('$name', '$email', '$phone', '$password', '$role')";

    if ($conn->query($sql)) {
        echo "✅ Admin user created successfully!<br>";
        echo "Email: admin@mehndimaster.com<br>";
        echo "Password: password123<br>";
        echo "<br><a href='auth/login.php'>Go to Login</a>";
    } else {
        echo "❌ Error: " . $conn->error;
    }
}
?>