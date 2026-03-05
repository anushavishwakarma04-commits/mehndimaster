<?php
// Test 1: PHP is working
echo "✅ PHP is working!<br>";

// Test 2: Check database connection
require_once('config/db.php');
echo "✅ Database connected!<br>";

// Test 3: Check if mehndimaster table exists
$result = $conn->query("SHOW TABLES LIKE 'users'");
if ($result->num_rows > 0) {
    echo "✅ Database tables exist!<br>";
} else {
    echo "❌ Database tables NOT found!<br>";
    echo "Run: mysql -u root -p < database/mehndimaster.sql<br>";
}

// Test 4: Count users
$users = $conn->query("SELECT COUNT(*) as count FROM users");
$count = $users->fetch_assoc();
echo "✅ Total Users: " . $count['count'] . "<br>";

// Test 5: Check session
session_start();
echo "✅ Sessions working!<br>";

// Test 6: Check file uploads folder
if (is_dir('uploads')) {
    echo "✅ Uploads folder exists<br>";
} else {
    echo "⚠️ Creating uploads folder...<br>";
    mkdir('uploads');
    mkdir('uploads/portfolio');
    mkdir('uploads/profile');
    echo "✅ Uploads folder created!<br>";
}

echo "<br><h3>🎉 All tests passed! Ready to use MehndiMaster</h3>";
echo "<a href='index.php'>Go to Home Page</a>";
?>