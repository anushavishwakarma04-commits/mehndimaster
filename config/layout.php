<?php
// Shared functions and session management
if (session_status() === PHP_SESSION_NONE) session_start();

function requireLogin($redirect = '../auth/login.php') {
    if (!isLoggedIn()) { header("Location: $redirect"); exit; }
}
function requireRole($role, $redirect = '../auth/login.php') {
    if (!isLoggedIn() || $_SESSION['role'] !== $role) { header("Location: $redirect"); exit; }
}

function flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Page header renderer
function renderHead($title = 'MehndiMaster', $extraCss = '') {
    $base = str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 1);
    echo "<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title>$title — MehndiMaster</title>
<link rel='preconnect' href='https://fonts.googleapis.com'>
<link href='https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500;600&display=swap' rel='stylesheet'>
<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
<link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css'>
<link rel='stylesheet' href='{$base}assets/css/main.css'>
$extraCss
</head>
<body>";
}

function renderNav($activePage = '') {
    $base = str_repeat('../', substr_count($_SERVER['PHP_SELF'], '/') - 1);
    $flash = getFlash();
    echo "<nav class='mm-nav'>
        <div class='container-fluid px-4'>
            <a class='mm-brand' href='{$base}index.php'>
                <span class='brand-icon'>🌿</span>
                <span>MehndiMaster</span>
            </a>
            <div class='mm-nav-links'>";

    if (isLoggedIn()) {
        $dashLink = "{$base}{$_SESSION['role']}/dashboard.php";
        echo "<a href='$dashLink' class='nav-link-item " . ($activePage==='dashboard'?'active':'') . "'>Dashboard</a>";
        if (isClient()) echo "<a href='{$base}client/search-artists.php' class='nav-link-item " . ($activePage==='search'?'active':'') . "'>Find Artists</a>";
        if (isArtist()) echo "<a href='{$base}artist/portfolio.php' class='nav-link-item " . ($activePage==='portfolio'?'active':'') . "'>Portfolio</a>";
        if (isAdmin()) echo "<a href='{$base}admin/users.php' class='nav-link-item'>Users</a>";
        echo "<div class='nav-user'>
                <span class='user-avatar'>" . strtoupper(substr($_SESSION['name'],0,1)) . "</span>
                <span class='user-name'>" . htmlspecialchars($_SESSION['name']) . "</span>
                <a href='{$base}auth/logout.php' class='btn-logout'>Logout</a>
              </div>";
    } else {
        echo "<a href='{$base}auth/login.php' class='nav-link-item " . ($activePage==='login'?'active':'') . "'>Login</a>
              <a href='{$base}auth/register.php' class='mm-btn-primary'>Get Started</a>";
    }
    echo "</div></div></nav>";

    if ($flash) {
        $cls = $flash['type'] === 'success' ? 'flash-success' : 'flash-error';
        echo "<div class='flash-msg $cls'>{$flash['message']}<button onclick='this.parentElement.remove()'>×</button></div>";
    }
}

function renderFooter() {
    echo "<footer class='mm-footer'>
        <div class='container'>
            <div class='footer-grid'>
                <div>
                    <div class='footer-brand'>🌿 MehndiMaster</div>
                    <p class='footer-tagline'>Where tradition meets modern booking.</p>
                </div>
                <div>
                    <h6>Platform</h6>
                    <a href='../client/search-artists.php'>Find Artists</a>
                    <a href='../auth/register.php?role=artist'>Become an Artist</a>
                    <a href='../auth/register.php'>Register</a>
                </div>
                <div>
                    <h6>Support</h6>
                    <a href='#'>Help Center</a>
                    <a href='#'>Privacy Policy</a>
                    <a href='#'>Terms of Service</a>
                </div>
            </div>
            <div class='footer-bottom'>
                <p>© 2026 MehndiMaster. Crafted with ❤️ for mehndi artists everywhere.</p>
            </div>
        </div>
    </footer>
    <script src='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js'></script>
    </body></html>";
}
