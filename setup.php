<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ========== DATABASE CONNECTION ==========
$conn = new mysqli('localhost', 'root', '', '', 3306);

// Try different ports if 3306 fails
if ($conn->connect_error) {
    $conn = new mysqli('localhost', 'root', '', '', 3307);
}

if ($conn->connect_error) {
    die("<h2>❌ Cannot connect to MySQL. Make sure XAMPP is running!</h2>");
}

echo "<h1>🔧 MehndiMaster Setup</h1>";

// ========== CREATE DATABASE ==========
echo "<h2>Step 1: Creating Database...</h2>";
if ($conn->query("CREATE DATABASE IF NOT EXISTS mehndimaster")) {
    echo "✅ Database created/exists<br>";
} else {
    echo "❌ Error: " . $conn->error . "<br>";
}

$conn->select_db("mehndimaster");

// ========== CREATE TABLES ==========
echo "<h2>Step 2: Creating Tables...</h2>";

$tables = [
    "CREATE TABLE IF NOT EXISTS `users` (
        `user_id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `email` varchar(100) NOT NULL UNIQUE,
        `phone` varchar(20),
        `password` varchar(255) NOT NULL,
        `role` enum('admin','artist','client') DEFAULT 'client',
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`user_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `artists` (
        `artist_id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL UNIQUE,
        `bio` text,
        `experience_years` int(11) DEFAULT 0,
        `specialization` varchar(100),
        `price_per_person` decimal(10,2),
        `rating` decimal(3,2) DEFAULT 0,
        PRIMARY KEY (`artist_id`),
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `pricing` (
        `pricing_id` int(11) NOT NULL AUTO_INCREMENT,
        `artist_id` int(11) NOT NULL,
        `package_name` varchar(100),
        `package_type` varchar(50),
        `base_price` decimal(10,2),
        `price_per_person` decimal(10,2),
        `description` text,
        PRIMARY KEY (`pricing_id`),
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `bookings` (
        `booking_id` int(11) NOT NULL AUTO_INCREMENT,
        `client_id` int(11) NOT NULL,
        `artist_id` int(11) NOT NULL,
        `event_date` date NOT NULL,
        `number_of_people` int(11) DEFAULT 1,
        `estimated_price` decimal(10,2),
        `status` varchar(50) DEFAULT 'pending',
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`booking_id`),
        FOREIGN KEY (`client_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `portfolio` (
        `portfolio_id` int(11) NOT NULL AUTO_INCREMENT,
        `artist_id` int(11) NOT NULL,
        `image_url` varchar(255),
        `design_type` varchar(50),
        `uploaded_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`portfolio_id`),
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS `reviews` (
        `review_id` int(11) NOT NULL AUTO_INCREMENT,
        `booking_id` int(11),
        `client_id` int(11) NOT NULL,
        `artist_id` int(11) NOT NULL,
        `rating` int(11),
        `comment` text,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`review_id`),
        FOREIGN KEY (`client_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
];

foreach ($tables as $table) {
    if ($conn->query($table)) {
        echo "✅ Table created/exists<br>";
    } else {
        echo "❌ Error: " . $conn->error . "<br>";
    }
}

// ========== CREATE DEMO ACCOUNTS ==========
echo "<h2>Step 3: Creating Demo Accounts...</h2>";

$conn->query("DELETE FROM users WHERE email IN ('admin@mehndimaster.com', 'meera@mehndimaster.com', 'priya@email.com')");
$conn->query("DELETE FROM artists WHERE user_id IN (SELECT user_id FROM users WHERE email = 'meera@mehndimaster.com')");

// Admin
$admin_pass = password_hash("password123", PASSWORD_BCRYPT);
$conn->query("INSERT INTO users (name, email, phone, password, role) VALUES ('Admin User', 'admin@mehndimaster.com', '9000000001', '$admin_pass', 'admin')");
echo "✅ Admin created: admin@mehndimaster.com / password123<br>";

// Artist
$artist_pass = password_hash("password123", PASSWORD_BCRYPT);
$result = $conn->query("INSERT INTO users (name, email, phone, password, role) VALUES ('Meera Sharma', 'meera@mehndimaster.com', '9876543210', '$artist_pass', 'artist')");
$artist_user_id = $conn->insert_id;
echo "✅ Artist created: meera@mehndimaster.com / password123<br>";

// Artist Profile
$conn->query("INSERT INTO artists (user_id, bio, experience_years, specialization, price_per_person, rating) 
    VALUES ($artist_user_id, 'Professional mehndi artist with 5 years experience', 5, 'Bridal & Traditional', 500, 4.5)");

// Client
$client_pass = password_hash("password123", PASSWORD_BCRYPT);
$conn->query("INSERT INTO users (name, email, phone, password, role) VALUES ('Priya Patel', 'priya@email.com', '9123456789', '$client_pass', 'client')");
echo "✅ Client created: priya@email.com / password123<br>";

// ========== ADD SAMPLE PACKAGES ==========
echo "<h2>Step 4: Adding Sample Packages...</h2>";

$conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
VALUES (1, '🌟 Simple Mehndi', 'simple', 2000, 300, 'Traditional simple mehndi designs')");

$conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
VALUES (1, '💕 Bridal Special', 'bridal', 5000, 500, 'Beautiful bridal mehndi with intricate patterns')");

$conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
VALUES (1, '👑 Premium Royal', 'heavy', 8000, 800, 'Luxury heavy bridal mehndi')");

echo "✅ Sample packages added<br>";

// ========== CREATE FOLDERS ==========
echo "<h2>Step 5: Creating Folders...</h2>";

$folders = ['uploads', 'uploads/portfolio', 'uploads/profile'];
foreach ($folders as $folder) {
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
        echo "✅ Folder created: $folder<br>";
    } else {
        echo "✅ Folder exists: $folder<br>";
    }
}

// ========== FINAL MESSAGE ==========
echo "<hr>";
echo "<h2>✅ SETUP COMPLETE!</h2>";
echo "<h3>Demo Login Accounts:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
echo "<tr><th>Role</th><th>Email</th><th>Password</th></tr>";
echo "<tr><td>Admin</td><td>admin@mehndimaster.com</td><td>password123</td></tr>";
echo "<tr><td>Artist</td><td>meera@mehndimaster.com</td><td>password123</td></tr>";
echo "<tr><td>Client</td><td>priya@email.com</td><td>password123</td></tr>";
echo "</table>";
echo "<br><br>";
echo "<a href='index.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px;'>👉 Go to Home Page</a>";

$conn->close();
?>