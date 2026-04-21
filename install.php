<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<html><head><style>
body { font-family: Arial; margin: 20px; background: #f5f5f5; }
.success { color: green; font-weight: bold; }
.error { color: red; font-weight: bold; }
.warning { color: orange; }
.container { background: white; padding: 30px; border-radius: 10px; max-width: 900px; margin: 0 auto; }
table { border-collapse: collapse; width: 100%; margin-top: 20px; }
table, th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
th { background: #667eea; color: white; }
</style></head><body>";

echo "<div class='container'>";
echo "<h1>🔧 MehndiMaster Installation</h1>";

// ========== TRY CONNECTION ==========
echo "<h2>Step 1: Connecting to MySQL...</h2>";

$conn = @new mysqli('localhost', 'root', '', '', 3307);

if ($conn->connect_error) {
    $conn = @new mysqli('localhost', 'root', '', '', 3307);
}

if ($conn->connect_error) {
    echo "<p class='error'>❌ Cannot connect to MySQL</p>";
    echo "<p>Make sure XAMPP MySQL is running!</p>";
    die();
}

echo "<p class='success'>✅ MySQL Connection Successful</p>";

// ========== CREATE DATABASE ==========
echo "<h2>Step 2: Creating Database...</h2>";

if ($conn->query("DROP DATABASE IF EXISTS mehndimaster")) {
    echo "<p class='warning'>⚠️ Dropped old database</p>";
}

if ($conn->query("CREATE DATABASE mehndimaster")) {
    echo "<p class='success'>✅ Database created</p>";
} else {
    echo "<p class='error'>❌ Error: " . $conn->error . "</p>";
}

$conn->select_db("mehndimaster");

// ========== CREATE ALL TABLES ==========
echo "<h2>Step 3: Creating Tables...</h2>";

$tables = [
    "users" => "CREATE TABLE `users` (
        `user_id` INT PRIMARY KEY AUTO_INCREMENT,
        `name` VARCHAR(100) NOT NULL,
        `email` VARCHAR(100) UNIQUE NOT NULL,
        `phone` VARCHAR(20),
        `password` VARCHAR(255) NOT NULL,
        `role` ENUM('admin', 'artist', 'client') DEFAULT 'client',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",

    "artists" => "CREATE TABLE `artists` (
        `artist_id` INT PRIMARY KEY AUTO_INCREMENT,
        `user_id` INT UNIQUE NOT NULL,
        `bio` TEXT,
        `experience_years` INT DEFAULT 0,
        `specialization` VARCHAR(100),
        `price_per_person` DECIMAL(10,2),
        `rating` DECIMAL(3,2) DEFAULT 0,
        FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE
    )",

    "pricing" => "CREATE TABLE `pricing` (
        `pricing_id` INT PRIMARY KEY AUTO_INCREMENT,
        `artist_id` INT NOT NULL,
        `package_name` VARCHAR(100),
        `package_type` VARCHAR(50),
        `base_price` DECIMAL(10,2),
        `price_per_person` DECIMAL(10,2),
        `description` TEXT,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    )",

    "bookings" => "CREATE TABLE `bookings` (
        `booking_id` INT PRIMARY KEY AUTO_INCREMENT,
        `client_id` INT NOT NULL,
        `artist_id` INT NOT NULL,
        `event_date` DATE NOT NULL,
        `number_of_people` INT DEFAULT 1,
        `estimated_price` DECIMAL(10,2),
        `status` VARCHAR(50) DEFAULT 'pending',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`client_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    )",

    "portfolio" => "CREATE TABLE `portfolio` (
        `portfolio_id` INT PRIMARY KEY AUTO_INCREMENT,
        `artist_id` INT NOT NULL,
        `image_url` VARCHAR(255),
        `design_type` VARCHAR(50),
        `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    )",

    "reviews" => "CREATE TABLE `reviews` (
        `review_id` INT PRIMARY KEY AUTO_INCREMENT,
        `booking_id` INT,
        `client_id` INT NOT NULL,
        `artist_id` INT NOT NULL,
        `rating` INT,
        `comment` TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`client_id`) REFERENCES `users`(`user_id`) ON DELETE CASCADE,
        FOREIGN KEY (`artist_id`) REFERENCES `artists`(`artist_id`) ON DELETE CASCADE
    )"
];

foreach ($tables as $name => $sql) {
    if ($conn->query($sql)) {
        echo "<p class='success'>✅ Table '$name' created</p>";
    } else {
        echo "<p class='error'>❌ Error creating '$name': " . $conn->error . "</p>";
    }
}

// ========== INSERT DEMO DATA ==========
echo "<h2>Step 4: Creating Demo Accounts...</h2>";

$admin_pass = password_hash("password123", PASSWORD_BCRYPT);
$artist_pass = password_hash("password123", PASSWORD_BCRYPT);
$client_pass = password_hash("password123", PASSWORD_BCRYPT);

// Insert Admin
if ($conn->query("INSERT INTO users (name, email, phone, password, role) VALUES 
    ('Admin User', 'admin@mehndimaster.com', '9000000001', '$admin_pass', 'admin')")) {
    echo "<p class='success'>✅ Admin created</p>";
}

// Insert Artist
$result = $conn->query("INSERT INTO users (name, email, phone, password, role) VALUES 
    ('Meera Sharma', 'meera@mehndimaster.com', '9876543210', '$artist_pass', 'artist')");

if ($result) {
    $artist_user_id = $conn->insert_id;
    echo "<p class='success'>✅ Artist created</p>";
    
    // Create artist profile
    $conn->query("INSERT INTO artists (user_id, bio, experience_years, specialization, price_per_person, rating) 
        VALUES ($artist_user_id, 'Professional mehndi artist with 5 years experience', 5, 'Bridal & Traditional', 500, 4.5)");
    
    $artist_id = $conn->insert_id;
    
    // Add packages
    $conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
        VALUES ($artist_id, '🌟 Simple Mehndi', 'simple', 2000, 300, 'Traditional simple mehndi designs')");
    
    $conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
        VALUES ($artist_id, '💕 Bridal Special', 'bridal', 5000, 500, 'Beautiful bridal mehndi with intricate patterns')");
    
    $conn->query("INSERT INTO pricing (artist_id, package_name, package_type, base_price, price_per_person, description) 
        VALUES ($artist_id, '👑 Premium Royal', 'heavy', 8000, 800, 'Luxury heavy bridal mehndi')");
    
    echo "<p class='success'>✅ Packages added</p>";
}

// Insert Client
if ($conn->query("INSERT INTO users (name, email, phone, password, role) VALUES 
    ('Priya Patel', 'priya@email.com', '9123456789', '$client_pass', 'client')")) {
    echo "<p class='success'>✅ Client created</p>";
}

// ========== CREATE FOLDERS ==========
echo "<h2>Step 5: Creating Folders...</h2>";

$folders = ['uploads', 'uploads/portfolio', 'uploads/profile'];
foreach ($folders as $folder) {
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
        echo "<p class='success'>✅ Folder created: $folder</p>";
    }
}

// ========== FINAL SUMMARY ==========
echo "<h2>✅ Installation Complete!</h2>";

echo "<h3>Demo Accounts:</h3>";
echo "<table>";
echo "<tr><th>Role</th><th>Email</th><th>Password</th></tr>";
echo "<tr><td>Admin</td><td>admin@mehndimaster.com</td><td>password123</td></tr>";
echo "<tr><td>Artist</td><td>meera@mehndimaster.com</td><td>password123</td></tr>";
echo "<tr><td>Client</td><td>priya@email.com</td><td>password123</td></tr>";
echo "</table>";

echo "<h3>Database Info:</h3>";
echo "<table>";
echo "<tr><th>Item</th><th>Value</th></tr>";

$users_count = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc();
$artists_count = $conn->query("SELECT COUNT(*) as c FROM artists")->fetch_assoc();
$packages_count = $conn->query("SELECT COUNT(*) as c FROM pricing")->fetch_assoc();

echo "<tr><td>Total Users</td><td>" . $users_count['c'] . "</td></tr>";
echo "<tr><td>Total Artists</td><td>" . $artists_count['c'] . "</td></tr>";
echo "<tr><td>Total Packages</td><td>" . $packages_count['c'] . "</td></tr>";
echo "</table>";

echo "<br><br>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li><a href='index.php' style='color: #667eea; font-weight: bold;'>🏠 Go to Home Page</a></li>";
echo "<li><a href='auth/login.php' style='color: #667eea; font-weight: bold;'>🔐 Go to Login</a></li>";
echo "<li>Login with: priya@email.com / password123</li>";
echo "<li>Click 'Find Artists' to test booking</li>";
echo "</ol>";

echo "</div>";
echo "</body></html>";

$conn->close();
?>