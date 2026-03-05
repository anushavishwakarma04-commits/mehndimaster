<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h2>🔍 Error Check</h2>";
echo "<p>✅ PHP is working</p>";

// Check if config file exists
if (file_exists('config/db.php')) {
    echo "<p>✅ config/db.php exists</p>";
    
    // Try to include it
    try {
        require_once('config/db.php');
        echo "<p>✅ config/db.php loaded successfully</p>";
    } catch (Exception $e) {
        echo "<p>❌ Error in config/db.php: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>❌ config/db.php NOT FOUND</p>";
}

// Check database connection
if (isset($conn)) {
    if ($conn->connect_error) {
        echo "<p>❌ Database Error: " . $conn->connect_error . "</p>";
    } else {
        echo "<p>✅ Database Connected</p>";
    }
}

// Check if uploads folder exists
if (is_dir('uploads')) {
    echo "<p>✅ uploads folder exists</p>";
} else {
    echo "<p>⚠️ uploads folder missing - creating it...</p>";
    mkdir('uploads', 0755);
    mkdir('uploads/portfolio', 0755);
    mkdir('uploads/profile', 0755);
    echo "<p>✅ uploads folder created</p>";
}

echo "<hr>";
echo "<h3>📍 File Locations:</h3>";
echo "<p>Current: " . __FILE__ . "</p>";
echo "<p>Current Dir: " . __DIR__ . "</p>";
?>