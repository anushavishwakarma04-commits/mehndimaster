<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$artist = getArtistByUserId($user_id);
$artist_id = $artist['artist_id'];

$success = '';
$error = '';

// Handle availability update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $available_date = sanitize($_POST['available_date'] ?? '');
    $is_available = intval($_POST['is_available'] ?? 1);
    $max_slots = intval($_POST['max_slots'] ?? 3);

    if (empty($available_date)) {
        $error = "Please select a date!";
    } else {
        // Check if date already exists
        $check = $conn->query("SELECT * FROM availability WHERE artist_id = $artist_id AND available_date = '$available_date'");

        if ($check->num_rows > 0) {
            // Update
            $conn->query("UPDATE availability SET is_available = $is_available, max_slots = $max_slots WHERE artist_id = $artist_id AND available_date = '$available_date'");
        } else {
            // Insert
            $conn->query("INSERT INTO availability (artist_id, available_date, is_available, max_slots) VALUES ($artist_id, '$available_date', $is_available, $max_slots)");
        }

        $success = "Availability updated successfully!";
    }
}

// Get all availability records
$availability = $conn->query("SELECT * FROM availability WHERE artist_id = $artist_id ORDER BY available_date DESC");

// Get calendar data for next 3 months
$calendar_data = [];
$start_date = date('Y-m-01');
$end_date = date('Y-m-t', strtotime('+2 months'));

$bookings = $conn->query("
    SELECT event_date, COUNT(*) as count 
    FROM bookings 
    WHERE artist_id = $artist_id AND status IN ('pending', 'confirmed')
    GROUP BY event_date
");

$booking_counts = [];
while ($row = $bookings->fetch_assoc()) {
    $booking_counts[$row['event_date']] = $row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Availability Calendar - MehndiMaster</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .navbar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .calendar-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }
        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-top: 20px;
        }
        .calendar-day {
            aspect-ratio: 1;
            border: 1px solid #ddd;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
        }
        .calendar-day:hover {
            border-color: #667eea;
            background-color: #f0f4ff;
        }
        .calendar-day.available {
            background-color: #d4edda;
            border-color: #28a745;
            color: #155724;
            font-weight: 600;
        }
        .calendar-day.unavailable {
            background-color: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .calendar-day.booked {
            background-color: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }
        .day-number {
            font-size: 1.1rem;
        }
        .week-headers {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: 700;
            color: #667eea;
        }
        .week-header {
            text-align: center;
            padding: 10px;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">🎨 MehndiMaster</a>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="portfolio.php">Portfolio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="pricing.php">Pricing</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8">
                <h2 class="mb-4"><i class="bi bi-calendar"></i> Availability Management</h2>

                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Quick Update -->
                <div class="calendar-container">
                    <h5 class="mb-4">📅 Mark Your Availability</h5>
                    <form method="POST" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Select Date *</label>
                            <input type="date" class="form-control" name="available_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Available?</label>
                            <select class="form-select" name="is_available">
                                <option value="1">Available</option>
                                <option value="0">Not Available</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Max Bookings</label>
                            <input type="number" class="form-control" name="max_slots" value="3" min="1" max="10">
                        </div>

                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-calendar-check"></i> Update Availability
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Availability History -->
                <div class="calendar-container">
                    <h5 class="mb-4">📋 Availability Schedule</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Booked Slots</th>
                                    <th>Max Slots</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($av = $availability->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo date('d M Y', strtotime($av['available_date'])); ?></strong></td>
                                        <td>
                                            <?php if ($av['is_available']): ?>
                                                <span class="badge bg-success">Available</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Unavailable</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $av['booked_slots']; ?></td>
                                        <td><?php echo $av['max_slots']; ?></td>
                                        <td>
                                            <a href="?edit=<?php echo $av['availability_id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Summary -->
            <div class="col-md-4">
                <div class="calendar-container">
                    <h5 class="mb-3">📊 Summary</h5>
                    <div class="mb-3">
                        <p class="mb-2"><strong>Available Dates:</strong> <span class="badge bg-success"><?php echo $availability->num_rows; ?></span></p>
                        <p class="mb-2"><strong>Upcoming Bookings:</strong> <span class="badge bg-warning"><?php echo count(array_filter($booking_counts)); ?></span></p>
                    </div>

                    <hr>

                    <h6 class="mb-3">🎯 Best Practices</h6>
                    <ul class="small">
                        <li>Mark dates as unavailable if you're busy</li>
                        <li>Set maximum bookings per day to manage workflow</li>
                        <li>Update availability regularly</li>
                        <li>Yellow = Booked, Green = Available, Red = Unavailable</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>