<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('client', '../auth/login.php');
$uid = $_SESSION['user_id'];

$reviews = $conn->query("
    SELECT r.*, u.name AS artist_name
    FROM reviews r
    JOIN users u ON r.artist_id = (SELECT artist_id FROM artists WHERE user_id = u.user_id LIMIT 1)
    WHERE r.client_id = $uid
    ORDER BY r.created_at DESC
");

renderHead('My Reviews');
renderNav();
?>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div class="px-4 py-2">
      <div style="background:rgba(192,82,42,0.15);border-radius:12px;padding:16px;margin-bottom:8px;">
        <div style="width:44px;height:44px;background:var(--terracotta);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;margin-bottom:8px;"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
        <div style="color:var(--ivory);font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div style="color:rgba(253,245,232,0.5);font-size:0.75rem;">Client Account</div>
      </div>
    </div>
    <div class="sidebar-section">Main</div>
    <a href="dashboard.php" class="sidebar-link"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a href="search-artists.php" class="sidebar-link"><i class="bi bi-search"></i> Find Artists</a>
    <a href="my-bookings.php" class="sidebar-link"><i class="bi bi-calendar-check"></i> My Bookings</a>
    <a href="my-reviews.php" class="sidebar-link active"><i class="bi bi-star"></i> My Reviews</a>
    <div class="sidebar-section">Account</div>
    <a href="profile.php" class="sidebar-link"><i class="bi bi-person"></i> Profile</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;margin-bottom:24px;">My Reviews</h1>

    <?php if ($reviews && $reviews->num_rows > 0): ?>
      <?php while ($r = $reviews->fetch_assoc()): ?>
      <div class="review-card">
        <div class="review-header">
          <div class="reviewer-avatar">🎨</div>
          <div>
            <div class="reviewer-name"><?= htmlspecialchars($r['artist_name'] ?? 'Artist') ?></div>
            <div style="color:var(--gold);font-size:0.9rem;"><?= str_repeat('★',$r['rating']) ?><?= str_repeat('☆',5-$r['rating']) ?></div>
          </div>
          <div class="review-date ms-auto"><?= date('d M Y',strtotime($r['created_at'])) ?></div>
        </div>
        <p class="review-text"><?= htmlspecialchars($r['comment']) ?></p>
      </div>
      <?php endwhile; ?>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-state-icon">⭐</div>
      <h4>No reviews yet</h4>
      <p>After completing a booking, you can leave a review for the artist.</p>
      <a href="my-bookings.php" class="mm-btn-primary mt-3">My Bookings</a>
    </div>
    <?php endif; ?>
  </main>
</div>

<?php renderFooter(); ?>
