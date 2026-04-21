<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('client', '../auth/login.php');
$uid = $_SESSION['user_id'];

$booking_id = (int)($_GET['booking_id'] ?? 0);
$booking = $conn->query("
    SELECT b.*, u.name AS artist_name, a.artist_id
    FROM bookings b
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users u ON a.user_id = u.user_id
    WHERE b.booking_id=$booking_id AND b.client_id=$uid AND b.status='completed'
")->fetch_assoc();

if (!$booking) {
    flash('error', 'Booking not found or not eligible for review.');
    header("Location: my-bookings.php"); exit;
}

// Check if already reviewed
$existing = $conn->query("SELECT * FROM reviews WHERE booking_id=$booking_id AND client_id=$uid")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existing) {
    $rating  = (int)($_POST['rating'] ?? 5);
    $comment = sanitize($conn, $_POST['comment'] ?? '');
    $rating  = max(1, min(5, $rating));
    $aid     = $booking['artist_id'];

    $conn->query("INSERT INTO reviews (booking_id, client_id, artist_id, rating, comment) VALUES ($booking_id, $uid, $aid, $rating, '$comment')");

    // Update artist avg rating
    $avg = $conn->query("SELECT AVG(rating) as avg FROM reviews WHERE artist_id=$aid")->fetch_assoc()['avg'];
    $conn->query("UPDATE artists SET rating=ROUND($avg,1) WHERE artist_id=$aid");

    flash('success', 'Review submitted! Thank you. ⭐');
    header("Location: my-bookings.php"); exit;
}

renderHead('Write Review');
renderNav();
?>

<div class="page-header">
  <div class="container" style="position:relative;z-index:2">
    <h1 class="page-header-title">Write a Review</h1>
    <p class="page-header-sub">Share your experience with <?= htmlspecialchars($booking['artist_name']) ?></p>
  </div>
</div>

<section style="padding:40px 0;background:var(--ivory);">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6">
        <?php if ($existing): ?>
        <div class="mm-card" style="text-align:center;padding:40px;">
          <div style="font-size:3rem;margin-bottom:12px;">✅</div>
          <h3 style="font-family:'Playfair Display',serif;">Already Reviewed</h3>
          <p style="color:var(--text-muted);">You've already submitted a review for this booking.</p>
          <a href="my-bookings.php" class="mm-btn-primary mt-3">Back to Bookings</a>
        </div>
        <?php else: ?>
        <div class="mm-card">
          <div class="mm-card-header"><span class="mm-card-title">Your Review</span></div>
          <div class="mm-card-body">
            <div style="background:var(--ivory-deep);border-radius:var(--radius);padding:14px;margin-bottom:24px;">
              <div style="font-weight:600;"><?= htmlspecialchars($booking['artist_name']) ?></div>
              <div style="font-size:0.82rem;color:var(--text-muted);">Event on <?= date('d M Y', strtotime($booking['event_date'])) ?></div>
            </div>

            <form method="POST">
              <div class="mm-form-group">
                <label class="mm-label">Rating</label>
                <div style="display:flex;gap:8px;margin-bottom:4px;" id="starContainer">
                  <?php for ($i=1; $i<=5; $i++): ?>
                  <button type="button" class="star-btn" data-val="<?= $i ?>"
                    style="background:none;border:none;font-size:2rem;cursor:pointer;color:var(--ivory-deep);transition:all 0.15s;padding:0;">★</button>
                  <?php endfor; ?>
                </div>
                <input type="hidden" name="rating" id="ratingInput" value="5">
              </div>
              <div class="mm-form-group">
                <label class="mm-label">Your Experience</label>
                <textarea name="comment" class="mm-input" rows="5" placeholder="How was the artist's work, punctuality, and communication?" required></textarea>
              </div>
              <button type="submit" class="mm-btn-primary" style="width:100%;justify-content:center;padding:13px;">Submit Review ⭐</button>
            </form>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<script>
const stars = document.querySelectorAll('.star-btn');
let selected = 5;

function setStars(n) {
  stars.forEach((s, i) => {
    s.style.color = i < n ? 'var(--gold)' : 'var(--ivory-deep)';
  });
  document.getElementById('ratingInput').value = n;
  selected = n;
}

setStars(5);
stars.forEach((s, i) => {
  s.addEventListener('mouseover', () => setStars(i+1));
  s.addEventListener('click', () => { selected = i+1; setStars(i+1); });
  s.addEventListener('mouseout', () => setStars(selected));
});
</script>

<?php renderFooter(); ?>
