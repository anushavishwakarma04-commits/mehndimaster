<?php
require_once('../config/db.php');

if (!isArtist()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];

// Get artist data
$artist = $conn->query("
    SELECT a.*, u.name, u.phone, u.email
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    WHERE u.user_id = $user_id
")->fetch_assoc();

// Update profile
if (isset($_POST['update'])) {

    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $specialization = $_POST['specialization'];
    $experience = $_POST['experience_years'];
    $price = $_POST['price_per_person'];

    // Update users table
    $conn->query("
        UPDATE users 
        SET name='$name', phone='$phone'
        WHERE user_id=$user_id
    ");

    // Update artists table
    $conn->query("
        UPDATE artists 
        SET specialization='$specialization',
            experience_years='$experience',
            price_per_person='$price'
        WHERE user_id=$user_id
    ");

    echo "<script>alert('Profile Updated'); window.location='profile.php';</script>";
}
?>

<!DOCTYPE html>

<html>
<head>
<title>Edit Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {background:#f5f6fa;}
.card {border-radius:12px;}
</style>
</head>

<body>

<div class="container mt-5">

<div class="card p-4 shadow-sm">

<h3>Edit Profile</h3>

<form method="POST">

<div class="mb-3">
<label>Name</label>
<input type="text" name="name" class="form-control"
value="<?php echo htmlspecialchars($artist['name']); ?>" required>
</div>

<div class="mb-3">
<label>Phone</label>
<input type="text" name="phone" class="form-control"
value="<?php echo htmlspecialchars($artist['phone']); ?>" required>
</div>

<div class="mb-3">
<label>Specialization</label>
<input type="text" name="specialization" class="form-control"
value="<?php echo htmlspecialchars($artist['specialization'] ?? ''); ?>">
</div>

<div class="mb-3">
<label>Experience (years)</label>
<input type="number" name="experience_years" class="form-control"
value="<?php echo $artist['experience_years']; ?>">
</div>

<div class="mb-3">
<label>Price Per Person</label>
<input type="number" name="price_per_person" class="form-control"
value="<?php echo $artist['price_per_person']; ?>">
</div>

<button name="update" class="btn btn-primary w-100">
Update Profile
</button>

</form>

</div>

</div>

</body>
</html>
