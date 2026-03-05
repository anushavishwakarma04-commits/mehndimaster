<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mehndimaster');
define('DB_PORT', 3307);

// Create Connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Check Connection
if ($conn->connect_error) {
    die("Connection Failed: " . $conn->connect_error);
}

// Set Charset to UTF-8
$conn->set_charset("utf8mb4");

// Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper Functions
function sanitize($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

function getUser($user_id) {
    global $conn;
    $user_id = intval($user_id);
    $result = $conn->query("SELECT * FROM users WHERE user_id = $user_id");
    return $result->fetch_assoc();
}

function getUserByEmail($email) {
    global $conn;
    $email = sanitize($email);
    $result = $conn->query("SELECT * FROM users WHERE email = '$email'");
    return $result->fetch_assoc();
}

function getArtistProfile($artist_id) {
    global $conn;
    $artist_id = intval($artist_id);
    $result = $conn->query("SELECT * FROM artist_profiles WHERE artist_id = $artist_id");
    return $result->fetch_assoc();
}

function getArtistByUserId($user_id) {
    global $conn;
    $user_id = intval($user_id);
    $result = $conn->query("SELECT * FROM artist_profiles WHERE user_id = $user_id");
    return $result->fetch_assoc();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isArtist() {
    return isLoggedIn() && $_SESSION['role'] === 'artist';
}

function isClient() {
    return isLoggedIn() && $_SESSION['role'] === 'client';
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function redirect($location) {
    header("Location: $location");
    exit;
}

function showAlert($message, $type = 'info') {
    echo "<div class='alert alert-$type alert-dismissible fade show' role='alert'>
            $message
            <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
          </div>";
}
?>