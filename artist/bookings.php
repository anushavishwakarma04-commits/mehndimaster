<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('artist', '../auth/login.php');
$uid = $_SESSION['user_id'];
$artist = $conn->query("SELECT * FROM artists WHERE user_id=$uid")->fetch_assoc();
$aid = $artist['artist_id'];

// Handle status update
if ($_POST['action'] ?? '' === 'update_status') {
    $bid    = (int)$_POST['booking_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE bookings SET status='$status' WHERE booking_id=$bid AND artist_id=$aid");
    flash('success', 'Status updated.');
    header("Location: bookings.php"); exit;
}

$filter = $_GET['filter'] ?? 'all';
$where  = $filter !== 'all' ? "AND b.status='$filter'" : '';

$bookings = $conn->query("
    SELECT b.*, u.name AS client_name, u.phone AS client_phone, u.email AS client_email
    FROM bookings b
    JOIN users u ON b.client_id = u.user_id
    WHERE b.artist_id = $aid $where
    ORDER BY b.event_date ASC
");

renderHead('All Bookings');
renderNav();
?>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div class="px-4 py-2">
      <div style="background:rgba(192,82,42,0.15);border-radius:12px;padding:16px;margin-bottom:8px;">
        <div style="width:44px;height:44px;background:var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--espresso);font-weight:700;margin-bottom:8px;"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
        <div style="color:var(--ivory);font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div style="color:rgba(253,245,232,0.5);font-size:0.75rem;">Mehndi Artist</div>
      </div>
    </div>
    <div class="sidebar-section">Manage</div>
    <a href="dashboard.php" class="sidebar-link"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a href="bookings.php" class="sidebar-link active"><i class="bi bi-calendar-check"></i> All Bookings</a>
    <a href="portfolio.php" class="sidebar-link"><i class="bi bi-images"></i> Portfolio</a>
    <a href="packages.php" class="sidebar-link"><i class="bi bi-tag"></i> My Packages</a>
    <div class="sidebar-section">Account</div>
    <a href="profile.php" class="sidebar-link"><i class="bi bi-person"></i> Profile</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;">All Bookings</h1>
    </div>

    <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
      <?php foreach (['all','pending','confirmed','completed','cancelled'] as $f): ?>
      <a href="?filter=<?= $f ?>" style="padding:7px 18px;border-radius:20px;text-decoration:none;font-size:0.82rem;font-weight:600;background:<?= $filter===$f?'var(--terracotta)':'white' ?>;color:<?= $filter===$f?'white':'var(--text-muted)' ?>;border:1px solid <?= $filter===$f?'transparent':'var(--border)' ?>;">
        <?= ucfirst($f) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="mm-card">
      <div class="mm-card-body p-0">
        <?php if ($bookings && $bookings->num_rows > 0): ?>
        <table class="mm-table">
          <thead><tr>
            <th>Client</th><th>Event Date</th><th>Guests</th><th>Amount</th><th>Status</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php while ($b = $bookings->fetch_assoc()): ?>
          <tr>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($b['client_name']) ?></div>
              <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($b['client_phone'] ?? $b['client_email'] ?? '') ?></div>
            </td>
            <td>
              <div style="font-weight:600;"><?= date('d M Y', strtotime($b['event_date'])) ?></div>
              <div style="font-size:0.75rem;color:var(--text-muted);">Booked <?= date('d M', strtotime($b['created_at'])) ?></div>
            </td>
            <td><?= $b['number_of_people'] ?> guests</td>
            <td style="font-weight:600;color:var(--terracotta);">₹<?= number_format($b['estimated_price'], 0) ?></td>
            <td><span class="mm-badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
            <td>
              <form method="POST" style="display:flex;gap:6px;align-items:center;">
                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                <input type="hidden" name="action" value="update_status">
                <?php if ($b['status'] === 'pending'): ?>
                  <input type="hidden" name="status" value="confirmed">
                  <button type="submit" class="mm-btn-primary" style="padding:6px 14px;font-size:0.78rem;">✓ Confirm</button>
                <?php elseif ($b['status'] === 'confirmed'): ?>
                  <input type="hidden" name="status" value="completed">
                  <button type="submit" class="mm-btn-gold" style="padding:6px 14px;font-size:0.78rem;">Mark Done</button>
                <?php else: ?>
                  <span style="font-size:0.78rem;color:var(--text-muted);">—</span>
                <?php endif; ?>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">📅</div>
          <h4>No <?= $filter !== 'all' ? $filter : '' ?> bookings</h4>
          <p>Complete your profile to start receiving booking requests.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<?php renderFooter(); ?>
