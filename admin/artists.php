<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('admin', '../auth/login.php');

// Update rating
if ($_POST['action'] ?? '' === 'update_rating') {
    $aid    = (int)$_POST['artist_id'];
    $rating = min(5.0, max(0, (float)$_POST['rating']));
    $conn->query("UPDATE artists SET rating=$rating WHERE artist_id=$aid");
    flash('success', 'Rating updated.');
    header("Location: artists.php"); exit;
}

$artists = $conn->query("
    SELECT a.*, u.name, u.email, u.phone, u.created_at,
           (SELECT COUNT(*) FROM bookings b WHERE b.artist_id = a.artist_id) AS booking_count
    FROM artists a
    JOIN users u ON a.user_id = u.user_id
    ORDER BY a.rating DESC
");

renderHead('Artists');
renderNav();
?>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div class="px-4 py-3">
      <div style="background:rgba(192,82,42,0.2);border-radius:12px;padding:14px;">
        <div style="color:var(--ivory);font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div style="background:rgba(192,82,42,0.4);color:var(--terracotta-light);font-size:0.7rem;padding:2px 8px;border-radius:4px;display:inline-block;margin-top:4px;">Super Admin</div>
      </div>
    </div>
    <div class="sidebar-section">Overview</div>
    <a href="dashboard.php" class="sidebar-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <div class="sidebar-section">Manage</div>
    <a href="users.php" class="sidebar-link"><i class="bi bi-people"></i> All Users</a>
    <a href="bookings.php" class="sidebar-link"><i class="bi bi-calendar-check"></i> All Bookings</a>
    <a href="artists.php" class="sidebar-link active"><i class="bi bi-palette"></i> Artists</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <div class="mb-4">
      <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;">Artists</h1>
      <p style="color:var(--text-muted);font-size:0.9rem;">Manage all registered mehndi artists on the platform.</p>
    </div>

    <div class="row g-4">
      <?php
      $emojis = ['🌿','🌸','🤚','🌺','✨','🌼','🎨','🍂'];
      $i = 0;
      while ($a = $artists->fetch_assoc()):
        $emoji = $emojis[$i % count($emojis)]; $i++;
        $stars = str_repeat('★', round($a['rating'])) . str_repeat('☆', 5 - round($a['rating']));
      ?>
      <div class="col-md-6 col-xl-4">
        <div class="mm-card">
          <div style="height:100px;background:linear-gradient(135deg,var(--terracotta) 0%,var(--warm-dark) 100%);display:flex;align-items:center;justify-content:center;font-size:3rem;">
            <?= $emoji ?>
          </div>
          <div class="mm-card-body">
            <div style="font-family:'Playfair Display',serif;font-size:1.1rem;font-weight:700;"><?= htmlspecialchars($a['name']) ?></div>
            <div style="color:var(--terracotta);font-size:0.82rem;font-weight:600;text-transform:uppercase;margin-bottom:10px;"><?= htmlspecialchars($a['specialization'] ?? 'Mehndi Artist') ?></div>
            <div class="row g-2 mb-3">
              <div class="col-6">
                <div style="background:var(--ivory-deep);border-radius:8px;padding:8px 10px;text-align:center;">
                  <div style="font-weight:700;color:var(--gold);"><?= number_format($a['rating'],1) ?></div>
                  <div style="font-size:0.7rem;color:var(--text-muted);">Rating</div>
                  <div style="color:var(--gold);font-size:0.78rem;"><?= $stars ?></div>
                </div>
              </div>
              <div class="col-6">
                <div style="background:var(--ivory-deep);border-radius:8px;padding:8px 10px;text-align:center;">
                  <div style="font-weight:700;color:var(--terracotta);"><?= $a['booking_count'] ?></div>
                  <div style="font-size:0.7rem;color:var(--text-muted);">Bookings</div>
                </div>
              </div>
            </div>
            <div style="font-size:0.82rem;color:var(--text-muted);margin-bottom:12px;">
              <?= htmlspecialchars($a['email']) ?><br>
              <?= $a['experience_years'] ?> years experience
            </div>
            <!-- Update Rating -->
            <form method="POST" style="display:flex;gap:8px;align-items:center;">
              <input type="hidden" name="action" value="update_rating">
              <input type="hidden" name="artist_id" value="<?= $a['artist_id'] ?>">
              <input type="number" name="rating" step="0.1" min="0" max="5" value="<?= $a['rating'] ?>" class="mm-input" style="padding:6px 10px;">
              <button type="submit" class="mm-btn-secondary" style="padding:7px 14px;font-size:0.8rem;white-space:nowrap;">Update</button>
            </form>
          </div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
  </main>
</div>

<?php renderFooter(); ?>
