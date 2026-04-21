<?php
require_once('../config/db.php');

if (!isArtist()) redirect('../auth/login.php');

$artist_user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE user_id = $artist_user_id")->fetch_assoc();
$artist = $conn->query("SELECT * FROM artists WHERE user_id = $artist_user_id")->fetch_assoc();

if (!$artist) redirect('dashboard.php');

$artist_id = $artist['artist_id'];
$error = '';
$success = '';

/* ================== ADD AVAILABILITY ================== */
if (isset($_POST['add_availability'])) {
    $date = $_POST['available_date'];

    $stmt = $conn->prepare("INSERT INTO availability (artist_id, available_date) VALUES (?, ?)");
    $stmt->bind_param("is", $artist_id, $date);

    if ($stmt->execute()) {
        $success = "✅ Availability added!";
    } else {
        $error = "❌ Error adding availability";
    }
}

/* ================== GET AVAILABILITY ================== */
$available_dates = $conn->query("
    SELECT * FROM availability 
    WHERE artist_id = $artist_id 
    ORDER BY available_date DESC
");

/* ================== BOOKINGS ================== */
$upcoming = $conn->query("
    SELECT b.*, u.name as client_name, u.phone as client_phone, u.email as client_email
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $artist_id AND b.event_date >= CURDATE()
    ORDER BY b.event_date ASC
");

$past = $conn->query("
    SELECT b.*, u.name as client_name, u.phone as client_phone
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $artist_id AND b.event_date < CURDATE()
    ORDER BY b.event_date DESC
");

/* ================== UPDATE STATUS ================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);
    $status = sanitize($_POST['status']);
    
    if ($conn->query("UPDATE bookings SET status = '$status' WHERE booking_id = $booking_id AND artist_id = $artist_id")) {
        $success = "✅ Status updated!";
    } else {
        $error = "❌ Error updating status";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Availability & Bookings</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

<h2>📅 My Availability & Bookings</h2>

<?php if ($success): ?>
<div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<!-- ================== AVAILABILITY ================== -->
<div class="card p-4 mb-4">
    <h5>Add Availability</h5>

    <form method="POST" class="row g-2">
        <div class="col-md-6">
            <input type="date" name="available_date" class="form-control" required>
        </div>
        <div class="col-md-4">
            <button name="add_availability" class="btn btn-success w-100">Add Date</button>
        </div>
    </form>
</div>

<div class="card p-4 mb-4">
    <h5>Your Available Dates</h5>

    <?php if ($available_dates->num_rows > 0): ?>
        <ul class="list-group">
            <?php while($d = $available_dates->fetch_assoc()): ?>
                <li class="list-group-item">
                    <?php echo $d['available_date']; ?>
                </li>
            <?php endwhile; ?>
        </ul>
    <?php else: ?>
        <p>No availability set yet.</p>
    <?php endif; ?>
</div>

<!-- ================== UPCOMING BOOKINGS ================== -->
<div class="card p-4 mb-4">
    <h5>Upcoming Bookings</h5>

    <?php if ($upcoming->num_rows > 0): ?>
        <?php while ($booking = $upcoming->fetch_assoc()): ?>
            <div class="border p-3 mb-2">
                <strong>Date:</strong> <?php echo $booking['event_date']; ?><br>
                <strong>Client:</strong> <?php echo $booking['client_name']; ?><br>

                <form method="POST">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                    <select name="status" class="form-select mb-2">
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                    <button class="btn btn-primary btn-sm">Update</button>
                </form>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No upcoming bookings</p>
    <?php endif; ?>
</div>

<!-- ================== PAST BOOKINGS ================== -->
<div class="card p-4">
    <h5>Past Bookings</h5>

    <?php if ($past->num_rows > 0): ?>
        <?php while ($booking = $past->fetch_assoc()): ?>
            <div class="border p-2 mb-2">
                <?php echo $booking['event_date']; ?> - <?php echo $booking['client_name']; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No past bookings</p>
    <?php endif; ?>
</div>

</div>

</body>
</html>