<?php
require_once('../config/db.php');
require_once('../includes/price_calculator.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];
$artist_id = intval($_GET['artist_id'] ?? 0);

// Get artist details
$artist = $conn->query("SELECT ap.*, u.name FROM artist_profiles ap JOIN users u ON ap.user_id = u.user_id WHERE ap.artist_id = $artist_id AND ap.status = 'approved'")->fetch_assoc();

if (!$artist) {
    redirect('search-artists.php');
}

// Get packages
$packages = $conn->query("SELECT * FROM packages WHERE artist_id = $artist_id");

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $package_id = intval($_POST['package_id'] ?? 0);
    $event_date = sanitize($_POST['event_date'] ?? '');
    $event_time = sanitize($_POST['event_time'] ?? '');
    $number_of_people = intval($_POST['number_of_people'] ?? 0);
    $venue_location = sanitize($_POST['venue_location'] ?? '');
    $special_requirements = sanitize($_POST['special_requirements'] ?? '');

    // Validation
    if (empty($package_id) || empty($event_date) || empty($number_of_people) || empty($venue_location)) {
        $error = "All required fields must be filled!";
    } elseif (strtotime($event_date) < strtotime('today')) {
        $error = "Cannot book past dates!";
    } else {
        // Get package details
        $package = $conn->query("SELECT * FROM packages WHERE package_id = $package_id AND artist_id = $artist_id")->fetch_assoc();

        if (!$package) {
            $error = "Invalid package selected!";
        } else {
            // Simple price calculation
            $base_price = $package['base_price'];
            $people_charge = $number_of_people * 200;
            $duration = $package['estimated_duration_hours'] ?? 3;
            $duration_charge = $duration * 500;
            
            $design_charges = [
                'simple' => 1000,
                'bridal' => 3000,
                'heavy' => 5000,
                'custom' => 4000
            ];
            $design_complexity = $design_charges[$package['design_type']] ?? 2000;
            
            $subtotal = $base_price + $people_charge + $duration_charge + $design_complexity;
            $discount = ($subtotal * 10) / 100;
            $estimated_price = $subtotal - $discount;

            // Create booking
            $sql = "INSERT INTO bookings (client_id, artist_id, package_id, event_date, event_time, number_of_people, venue_location, estimated_price, special_requirements, status) 
                    VALUES ($client_id, $artist_id, $package_id, '$event_date', '$event_time', $number_of_people, '$venue_location', $estimated_price, '$special_requirements', 'pending')";

            if ($conn->query($sql)) {
                $booking_id = $conn->insert_id;

                // Update availability
                $check = $conn->query("SELECT * FROM availability WHERE artist_id = $artist_id AND available_date = '$event_date'");
                if ($check->num_rows > 0) {
                    $conn->query("UPDATE availability SET booked_slots = booked_slots + 1 WHERE artist_id = $artist_id AND available_date = '$event_date'");
                } else {
                    $conn->query("INSERT INTO availability (artist_id, available_date, booked_slots) VALUES ($artist_id, '$event_date', 1)");
                }

                $success = "✅ Booking request sent! Waiting for artist confirmation.";
                header("Refresh: 2; URL=my-bookings.php");
            } else {
                $error = "❌ Booking failed: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo $artist['name']; ?> - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .artist-info { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .booking-form { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .btn-primary:hover { background: linear-gradient(135deg, #764ba2 0%, #667eea 100%); }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="../index.php">🎨 MehndiMaster</a>
            <a href="search-artists.php" class="btn btn-outline-light">← Back</a>
        </div>
    </nav>

    <div class="container">
        <div class="row">
            <!-- Artist Info -->
            <div class="col-md-4">
                <div class="artist-info">
                    <div class="text-center mb-3">
                        <div style="font-size: 3rem;">👩‍🎨</div>
                        <h4><?php echo $artist['name']; ?></h4>
                        <p class="text-muted"><?php echo $artist['experience_years']; ?> years experience</p>
                    </div>

                    <div class="mb-3">
                        <p><strong>⭐ Rating:</strong> <?php echo $artist['rating']; ?>/5</p>
                        <p><strong>📊 Bookings:</strong> <?php echo $artist['total_bookings']; ?></p>
                        <p><strong>📍 Location:</strong> <?php echo $artist['city']; ?></p>
                    </div>

                    <hr>

                    <h6 class="mb-3">Available Packages:</h6>
                    <div class="list-group">
                        <?php 
                        $packages->data_seek(0);
                        while ($pkg = $packages->fetch_assoc()): 
                        ?>
                            <a href="#" class="list-group-item list-group-item-action">
                                <strong><?php echo $pkg['package_name']; ?></strong>
                                <br>
                                <small class="text-muted">₹<?php echo number_format($pkg['base_price']); ?></small>
                            </a>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <!-- Booking Form -->
            <div class="col-md-8">
                <div class="booking-form">
                    <h4 class="mb-4">📅 Complete Your Booking</h4>

                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success" role="alert">
                            <?php echo $success; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Select Package *</label>
                                <select class="form-select" name="package_id" required>
                                    <option value="">Choose a package</option>
                                    <?php 
                                    $packages->data_seek(0);
                                    while ($pkg = $packages->fetch_assoc()): 
                                    ?>
                                        <option value="<?php echo $pkg['package_id']; ?>">
                                            <?php echo $pkg['package_name']; ?> - ₹<?php echo number_format($pkg['base_price']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Event Date *</label>
                                <input type="date" class="form-control" name="event_date" min="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Event Time *</label>
                                <input type="time" class="form-control" name="event_time" required>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label">Number of Guests *</label>
                                <input type="number" class="form-control" name="number_of_people" min="1" max="500" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Venue Location *</label>
                            <input type="text" class="form-control" name="venue_location" placeholder="Enter event venue" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Special Requirements / Notes</label>
                            <textarea class="form-control" name="special_requirements" rows="3" placeholder="Any special requests or requirements..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            <i class="bi bi-calendar-check"></i> Confirm Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>