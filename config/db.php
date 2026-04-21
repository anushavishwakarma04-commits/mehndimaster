<?php
// ========== ERROR REPORTING ==========
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ========== DATABASE CONFIG ==========
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'mehndimaster');

// Try port 3307 first, then 3306
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);

if ($conn->connect_error) {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);
}

if ($conn->connect_error) {
    die("Database Error: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

// ========== SESSION START ==========
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== HELPER FUNCTIONS ==========
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isClient() {
    return isLoggedIn() && $_SESSION['role'] === 'client';
}

function isArtist() {
    return isLoggedIn() && $_SESSION['role'] === 'artist';
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}


// ========== ARTIST HELPER FUNCTION ==========
function getArtistByUserId($user_id) {
    global $conn;
    $user_id = intval($user_id);
    $result = $conn->query("SELECT * FROM artists WHERE user_id = $user_id");
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

function getArtistById($artist_id) {
    global $conn;
    $artist_id = intval($artist_id);
    $result = $conn->query("
        SELECT a.*, u.name, u.email, u.phone
        FROM artists a
        JOIN users u ON a.user_id = u.user_id
        WHERE a.artist_id = $artist_id
    ");
    
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

require_once __DIR__ . '/functions.php';
?>