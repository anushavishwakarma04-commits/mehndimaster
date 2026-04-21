<?php
require_once('../config/db.php');

if (!isClient()) redirect('../auth/login.php');

$error = '';
$success = '';


if (!isset($_GET['artist_id']) || !isset($_GET['package_id'])) {
    redirect('search-artists.php');
}

$artist_id = intval($_GET['artist_id']);
$package_id = intval($_GET['package_id']);

$stmt = $conn->prepare("
    SELECT a.*, u.name as artist_name, p.package_name, p.base_price 
    FROM artists a
    JOIN users u ON a.user_id = u.user_id 
    JOIN pricing p ON p.artist_id = a.artist_id
    WHERE a.artist_id = ? AND p.pricing_id = ?
");
$stmt->bind_param("ii", $artist_id, $package_id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    die("Artist or Package not found.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_date = sanitize($_POST['event_date']);
    $event_time = sanitize($_POST['event_time']);
    $people = intval($_POST['number_of_people']);
    $location = sanitize($_POST['venue_location']);
    $requirements = sanitize($_POST['special_requirements']);
    $client_id = $_SESSION['user_id'];

    if (strtotime($event_date) < time()) {
        $error = "Event date cannot be in the past.";
    } else {
        $insert_query = $conn->prepare("
        INSERT INTO bookings (client_id, artist_id, event_date, number_of_people, estimated_price, status) 
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");

        $insert_query->bind_param("iisid", $client_id, $artist_id, $event_date, $people, $total_price);
        
        $total_price = $data['base_price']; 
        
        $insert_query->bind_param("iiissisd", $client_id, $artist_id, $package_id, $event_date, $event_time, $people, $location, $total_price);

        if ($insert_query->execute()) {
            $booking_id = $conn->insert_id;
            header("Location: booking-details.php?id=" . $booking_id . "&success=1");
            exit();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Artist - <?php echo htmlspecialchars($data['artist_name']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fef1f1; padding-top: 50px; }
        .booking-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 30px; }
        .btn-book { background: #d63384; color: white; border: none; width: 100%; padding: 12px; font-weight: bold; }
        .btn-book:hover { background: #b82a6e; color: white; }
    </style>
</head>
<body>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="booking-card">
                <h3 class="text-center mb-4">Confirm Your Booking</h3>
                <a href="book-artist.php?artist_id=<?php echo $artist_id; ?>&package_id=<?php echo $package_id; ?>" 
                class="btn btn-primary">Book Now</a>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <div class="mb-3 p-3 bg-light rounded">
                    <p class="mb-1"><strong>Artist:</strong> <?php echo htmlspecialchars($data['artist_name']); ?></p>
                    <p class="mb-1"><strong>Package:</strong> <?php echo htmlspecialchars($data['package_name']); ?></p>
                    <p class="mb-0"><strong>Price:</strong> ₹<?php echo number_format($data['base_price']); ?></p>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label>Event Date</label>
                        <input type="date" name="event_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Event Time</label>
                        <input type="time" name="event_time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Number of People</label>
                        <input type="number" name="number_of_people" class="form-control" min="1" value="1" required>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>