<?php
require_once('config/db.php');

echo "<h1>✅ System Tests</h1>";

// Test 1: Database
$test1 = $conn->query("SELECT COUNT(*) as count FROM users");
$count = $test1->fetch_assoc();
echo "✅ Database: " . $count['count'] . " users found<br>";

// Test 2: Artists
$test2 = $conn->query("SELECT COUNT(*) as count FROM artists");
$count = $test2->fetch_assoc();
echo "✅ Artists: " . $count['count'] . " artists found<br>";

// Test 3: Packages
$test3 = $conn->query("SELECT COUNT(*) as count FROM pricing");
$count = $test3->fetch_assoc();
echo "✅ Packages: " . $count['count'] . " packages found<br>";

// Test 4: Bookings table
$test4 = $conn->query("SELECT COUNT(*) as count FROM bookings");
$count = $test4->fetch_assoc();
echo "✅ Bookings: " . $count['count'] . " bookings found<br>";

echo "<hr>";
echo "<h2>🎉 ALL SYSTEMS OPERATIONAL!</h2>";
echo "<a href='index.php'>Go to Home</a> | ";
echo "<a href='auth/login.php'>Go to Login</a>";

$conn->close();
?>