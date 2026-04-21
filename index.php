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
define('DB_PORT', 3307);  // CHANGE TO 3307 IF NEEDED

// ========== CREATE CONNECTION ==========
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// If port 3307 fails, try 3306
if ($conn->connect_error && DB_PORT == 3307) {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, 3307);
}

// ========== CHECK CONNECTION ==========
if ($conn->connect_error) {
    $show_install = true;
} else {
    $show_install = false;
}

$conn->set_charset("utf8mb4");

// ========== SESSION ==========
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== FUNCTIONS ==========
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MehndiMaster - Smart Mehndi Event Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 0; }
        
        .navbar { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        
        .hero { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 120px 0;
            text-align: center;
            min-height: 500px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .hero h1 { 
            font-weight: 700;
            font-size: 3rem;
            margin-bottom: 20px;
        }
        
        .hero p { 
            font-size: 1.3rem;
            margin-bottom: 40px;
        }
        
        .btn-primary { 
            background: white;
            color: #667eea;
            border: none;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 50px;
            font-size: 1rem;
            margin: 10px;
        }
        
        .btn-primary:hover { 
            background: #f0f0f0;
            color: #667eea;
        }
        
        .btn-secondary {
            background: transparent;
            color: white;
            border: 2px solid white;
            padding: 12px 30px;
            font-weight: 600;
            border-radius: 50px;
            font-size: 1rem;
            margin: 10px;
        }
        
        .btn-secondary:hover {
            background: white;
            color: #667eea;
        }
        
        .features { 
            padding: 80px 0;
            background: #f8f9fa;
        }
        
        .feature-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 15px;
        }
        
        .feature-card h4 {
            margin-bottom: 15px;
            color: #333;
            font-weight: 700;
        }
        
        .feature-card p {
            color: #666;
            margin: 0;
        }
        
        .cta {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        
        .cta h2 {
            font-weight: 700;
            margin-bottom: 30px;
            font-size: 2.5rem;
        }
        
        footer {
            background: #333;
            color: white;
            padding: 30px 0;
            text-align: center;
        }

        .setup-warning {
            background: #fff3cd;
            border: 2px solid #ffc107;
            color: #856404;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .setup-warning h3 {
            margin-top: 0;
        }

        .setup-warning a {
            background: #ffc107;
            color: #333;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
        }

        .setup-warning a:hover {
            background: #ffb300;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">🎨 MehndiMaster</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo $_SESSION['role']; ?>/dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="auth/logout.php">Logout (<?php echo $_SESSION['name']; ?>)</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="auth/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="auth/register.php">Register</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Setup Warning (if database not connected) -->
    <?php if ($show_install): ?>
        <div class="container mt-4">
            <div class="setup-warning">
                <h3>⚠️ Database Not Connected</h3>
                <p>The application needs to be set up first. Click the button below to initialize the database and create demo accounts.</p>
                <a href="install.php">🔧 Run Installation</a>
                <p style="margin-top: 15px; font-size: 0.9rem;">
                    <strong>Note:</strong> Make sure XAMPP MySQL is running on port 3307 (or 3306)
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <div class="hero">
        <div class="container">
            <h1>🎨 MehndiMaster</h1>
            <p>Find & Book Expert Mehndi Artists Online</p>
            
            <?php if (!$show_install): ?>
                <?php if (isLoggedIn()): ?>
                    <?php if (isClient()): ?>
                        <a href="client/search-artists.php" class="btn btn-primary">Find Artists</a>
                        <a href="client/dashboard.php" class="btn btn-secondary">My Dashboard</a>
                    <?php elseif (isArtist()): ?>
                        <a href="artist/dashboard.php" class="btn btn-primary">My Dashboard</a>
                        <a href="artist/portfolio.php" class="btn btn-secondary">Manage Portfolio</a>
                    <?php elseif (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="btn btn-primary">Admin Panel</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="auth/register.php?role=client" class="btn btn-primary">Book an Artist</a>
                    <a href="auth/register.php?role=artist" class="btn btn-secondary">Become Artist</a>
                <?php endif; ?>
            <?php else: ?>
                <p style="font-size: 1.2rem; margin-top: 20px;">Please complete the setup to get started</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Features Section -->
    <div class="features">
        <div class="container">
            <h2 class="text-center mb-5" style="font-weight: 700; color: #333;">Why Choose MehndiMaster?</h2>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🔍</div>
                        <h4>Find Best Artists</h4>
                        <p>Search mehndi artists by location, rating, and experience</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">💰</div>
                        <h4>Smart Pricing</h4>
                        <p>Automatic price calculation based on your event requirements</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">📅</div>
                        <h4>Easy Booking</h4>
                        <p>Online booking with instant confirmation and calendar management</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">⭐</div>
                        <h4>Verified Reviews</h4>
                        <p>Read authentic reviews from past clients</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🎨</div>
                        <h4>Portfolio Gallery</h4>
                        <p>Artists showcase their designs and work samples</p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="feature-card">
                        <div class="feature-icon">🛡️</div>
                        <h4>Secure Platform</h4>
                        <p>Safe transactions and dispute resolution system</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="cta">
        <div class="container">
            <h2>Ready to Find Your Perfect Mehndi Artist?</h2>
            <p style="font-size: 1.2rem; margin-bottom: 30px;">Join thousands of happy clients and artists on MehndiMaster</p>
            
            <?php if (!$show_install): ?>
                <?php if (!isLoggedIn()): ?>
                    <a href="auth/register.php?role=client" class="btn btn-primary">Get Started</a>
                <?php else: ?>
                    <a href="client/search-artists.php" class="btn btn-primary">Browse Artists</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <p>&copy; 2026 MehndiMaster. All rights reserved.</p>
            <p>Smart Mehndi Event Booking & Artist Management System</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>