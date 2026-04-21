<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('admin', '../auth/login.php');

// Update status
if ($_POST['action'] ?? '' === 'update_status') {
    $bid    = (int)$_POST['booking_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE bookings SET status='$status' WHERE booking_id=$bid");
    flash('success', 'Booking status updated.');
    header("Location: bookings.php"); exit;
}

$filter = $_GET['filter'] ?? 'all';
$where  = $filter !== 'all' ? "AND b.status='$filter'" : '';

$bookings = $conn->query("
    SELECT b.*, uc.name AS client_name, ua.name AS artist_name
    FROM bookings b
    JOIN users uc ON b.client_id = uc.user_id
    JOIN artists a ON b.artist_id = a.artist_id
    JOIN users ua ON a.user_id = ua.user_id
    WHERE 1=1 $where
    ORDER BY b.created_at DESC
");

renderHead('All Bookings');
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
    <a href="bookings.php" class="sidebar-link active"><i class="bi bi-calendar-check"></i> All Bookings</a>
    <a href="artists.php" class="sidebar-link"><i class="bi bi-palette"></i> Artists</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;">All Bookings</h1>
    </div>

    <!-- Filter tabs -->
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
            <th>#</th><th>Client</th><th>Artist</th><th>Event Date</th><th>Guests</th><th>Amount</th><th>Status</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php while ($b = $bookings->fetch_assoc()): ?>
          <tr>
            <td style="color:var(--text-muted);font-size:0.82rem;"><?= $b['booking_id'] ?></td>
            <td style="font-weight:600;"><?= htmlspecialchars($b['client_name']) ?></td>
            <td><?= htmlspecialchars($b['artist_name']) ?></td>
            <td><?= date('d M Y', strtotime($b['event_date'])) ?></td>
            <td><?= $b['number_of_people'] ?></td>
            <td style="font-weight:600;">₹<?= number_format($b['estimated_price'], 0) ?></td>
            <td><span class="mm-badge badge-<?= $b['status'] ?>"><?= ucfirst($b['status']) ?></span></td>
            <td>
              <form method="POST">
                <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
                <input type="hidden" name="action" value="update_status">
                <select name="status" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:6px;padding:5px 8px;font-size:0.78rem;background:white;cursor:pointer;">
                  <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                  <option value="<?= $s ?>" <?= $b['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
          <div class="empty-state-icon">📅</div>
          <h4>No bookings found</h4>
          <p>No <?= $filter !== 'all' ? $filter : '' ?> bookings in the system.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<?php renderFooter(); ?>
