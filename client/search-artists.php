<?php
require_once('../config/db.php');

if (!isClient()) {
    redirect('../auth/login.php');
}

$client_id = $_SESSION['user_id'];

// Filters
$search = $_GET['search'] ?? '';
$specialization = $_GET['specialization'] ?? '';
$sort = $_GET['sort'] ?? 'rating';
$price_range = $_GET['price_range'] ?? '';

// Query
$query = "
SELECT a.*, u.name, u.phone,
COUNT(b.booking_id) as total_bookings,
COUNT(CASE WHEN b.status='completed' THEN 1 END) as completed_bookings
FROM artists a
JOIN users u ON a.user_id = u.user_id
JOIN availability av ON a.artist_id = av.artist_id
LEFT JOIN bookings b ON a.artist_id = b.artist_id
WHERE av.available_date >= CURDATE()
";

// Filters
if ($search) {
    $query .= " AND (u.name LIKE '%$search%' OR a.specialization LIKE '%$search%')";
}
if ($specialization) {
    $query .= " AND a.specialization LIKE '%$specialization%'";
}
if ($price_range == 'under_500') $query .= " AND a.price_per_person < 500";
if ($price_range == '500_1000') $query .= " AND a.price_per_person BETWEEN 500 AND 1000";
if ($price_range == '1000_2000') $query .= " AND a.price_per_person BETWEEN 1000 AND 2000";
if ($price_range == 'above_2000') $query .= " AND a.price_per_person > 2000";

$query .= " GROUP BY a.artist_id";

// Sorting
if ($sort == 'name') $query .= " ORDER BY u.name ASC";
elseif ($sort == 'price_low') $query .= " ORDER BY a.price_per_person ASC";
elseif ($sort == 'price_high') $query .= " ORDER BY a.price_per_person DESC";
else $query .= " ORDER BY a.rating DESC";

$artists = $conn->query($query);
?>

<!DOCTYPE html>

<html>
<head>
<title>Search Artists</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {background:#f5f6fa;}
.artist-card {border-radius:12px;}
</style>
</head>

<body>

<div class="container mt-4">

<h2 class="mb-4">🎨 Find Artists</h2>

<!-- Artists -->

<?php if ($artists && $artists->num_rows > 0): ?>

<?php while ($artist = $artists->fetch_assoc()): ?>

<?php
$dates = $conn->query("
SELECT available_date 
FROM availability 
WHERE artist_id={$artist['artist_id']} 
AND available_date >= CURDATE()
LIMIT 2
");
?>

<div class="card p-3 mb-3 shadow-sm artist-card">

<h5><?php echo htmlspecialchars($artist['name'] ?? 'N/A'); ?></h5>

<p>🎨 <?php echo htmlspecialchars($artist['specialization'] ?? 'Artist'); ?></p>

<p>⭐ Rating: <?php echo number_format($artist['rating'] ?? 0,1); ?></p>

<p>💼 Experience: <?php echo $artist['experience_years'] ?? 0; ?> years</p>

<p>💰 Price: ₹<?php echo number_format($artist['price_per_person'] ?? 0); ?></p>

<p>📞 Phone: <?php echo htmlspecialchars($artist['phone'] ?? 'N/A'); ?></p>

<p>📅 Available:
<?php 
if ($dates && $dates->num_rows > 0) {
    while($d = $dates->fetch_assoc()){
        echo $d['available_date']." ";
    }
} else {
    echo "Not available";
}
?>
</p>

<a href="book.php?artist_id=<?php echo $artist['artist_id']; ?>" class="btn btn-success btn-sm">
    Book Now
</a>

</div>

<?php endwhile; ?>

<?php else: ?>

<p>No artists found</p>

<?php endif; ?>

</div>

</body>
</html>
