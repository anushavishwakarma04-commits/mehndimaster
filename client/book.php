<?php
require_once('../config/db.php');
require_once('../config/layout.php');

requireRole('client', '../auth/login.php');

$artist_id = isset($_GET['artist_id']) ? intval($_GET['artist_id']) : 0;
if ($artist_id == 0) die("Invalid artist");

// Get artist
$artist = $conn->query("
    SELECT a.*, u.name as artist_name, u.phone
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    WHERE a.artist_id = $artist_id
")->fetch_assoc();

if (!$artist) {
    header("Location: search-artists.php");
    exit;
}

// Packages
$packages = $conn->query("SELECT * FROM pricing WHERE artist_id=$artist_id");
$pkg_list = [];
while ($p = $packages->fetch_assoc()) $pkg_list[] = $p;

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event_date = $_POST['event_date'];
    $num_people = (int)$_POST['number_of_people'];
    $package_id = (int)$_POST['package_id'];
    $client_id  = $_SESSION['user_id'];

    if (!$event_date || !$num_people) {
        $error = "Please fill all fields";
    } else {
        $price = $artist['price_per_person'] * $num_people;

        foreach ($pkg_list as $p) {
            if ($p['pricing_id'] == $package_id) {
                $price = $p['base_price'] + ($p['price_per_person'] * $num_people);
            }
        }

        $stmt = $conn->prepare("
            INSERT INTO bookings 
            (client_id, artist_id, event_date, number_of_people, estimated_price, status)
            VALUES (?,?,?,?,?,'pending')
        ");
        $stmt->bind_param("iisid", $client_id, $artist_id, $event_date, $num_people, $price);

        if ($stmt->execute()) {
            header("Location: my-bookings.php");
            exit;
        } else {
            $error = "Booking failed";
        }
    }
}

renderHead("Book Artist");
//renderNav();
?>

<div class="container mt-5 mb-5">

    <div class="row g-4">

        <!-- LEFT: FORM -->
        <div class="col-lg-8">

            <div class="card shadow-lg border-0 rounded-4 p-4">

                <h3 class="mb-3">
                    Book <span class="text-primary"><?= htmlspecialchars($artist['artist_name']) ?></span>
                </h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">

                    <!-- PACKAGE -->
                    <?php if (!empty($pkg_list)): ?>
                        <h5 class="mb-3">Choose Package</h5>

                        <?php foreach ($pkg_list as $i => $pkg): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio"
                                       name="package_id"
                                       value="<?= $pkg['pricing_id'] ?>"
                                       <?= $i == 0 ? 'checked' : '' ?>>

                                <label class="form-check-label">
                                    <strong><?= $pkg['package_name'] ?></strong>
                                    — ₹<?= $pkg['base_price'] ?> + ₹<?= $pkg['price_per_person'] ?>/person
                                </label>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <hr>

                    <!-- DATE -->
                    <div class="mb-3">
                        <label class="form-label">Event Date</label>
                        <input type="date" name="event_date" class="form-control" required>
                    </div>

                    <!-- PEOPLE -->
                    <div class="mb-3">
                    <select name="event_date" class="form-control" required>
                    <option value="">Select Available Date</option>

                    <?php
                    $available = $conn->query("
                    SELECT available_date 
                    FROM availability 
                    WHERE artist_id = $artist_id 
                    AND available_date >= CURDATE()
                ");

                    while ($d = $available->fetch_assoc()):
                ?>
                <option value="<?php echo $d['available_date']; ?>">
                <?php echo $d['available_date']; ?>
                </option>
        <?php endwhile; ?>
        </select>                        
                    <input type="number" name="number_of_people" class="form-control" value="5">
                    </div>

                    <button class="btn btn-primary w-100 mt-3">
                        📅 Submit Booking
                    </button>

                </form>
            </div>
        </div>

        <!-- RIGHT: ARTIST INFO -->
        <div class="col-lg-4">

            <div class="card shadow border-0 rounded-4 p-4">

                <h5><?= htmlspecialchars($artist['artist_name']) ?></h5>

                <p class="text-muted mb-2">
                    <?= htmlspecialchars($artist['specialization'] ?? '') ?>
                </p>

                <hr>

                <p><strong>Rating:</strong> ⭐ <?= $artist['rating'] ?></p>
                <p><strong>Experience:</strong> <?= $artist['experience_years'] ?> years</p>
                <p><strong>Phone:</strong> <?= $artist['phone'] ?></p>
                <p><strong>Base Price:</strong> ₹<?= $artist['price_per_person'] ?>/person</p>

                <div class="mt-3 text-muted" style="font-size:14px;">
                    ✔ Artist confirms within 24h<br>
                    ✔ No advance payment required<br>
                    ✔ Secure booking
                </div>

            </div>
        </div>

    </div>
</div>

<?php renderFooter(); ?>