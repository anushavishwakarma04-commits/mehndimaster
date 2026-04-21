<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('admin', '../auth/login.php');

// Delete user
if ($_GET['delete'] ?? '') {
    $id = (int)$_GET['delete'];
    if ($id != $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE user_id=$id");
        flash('success', 'User deleted.');
    }
    header("Location: users.php"); exit;
}

// Toggle role
if ($_POST['action'] ?? '' === 'change_role') {
    $id   = (int)$_POST['user_id'];
    $role = sanitize($conn, $_POST['role']);
    $conn->query("UPDATE users SET role='$role' WHERE user_id=$id");
    flash('success', 'Role updated.');
    header("Location: users.php"); exit;
}

$filter = $_GET['role'] ?? 'all';
$where  = $filter !== 'all' ? "WHERE role='$filter'" : '';
$users  = $conn->query("SELECT * FROM users $where ORDER BY created_at DESC");

renderHead('Manage Users');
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
    <a href="users.php" class="sidebar-link active"><i class="bi bi-people"></i> All Users</a>
    <a href="bookings.php" class="sidebar-link"><i class="bi bi-calendar-check"></i> All Bookings</a>
    <a href="artists.php" class="sidebar-link"><i class="bi bi-palette"></i> Artists</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;">Manage Users</h1>
    </div>

    <!-- Filter -->
    <div style="display:flex;gap:8px;margin-bottom:20px;">
      <?php foreach (['all','admin','artist','client'] as $r): ?>
      <a href="?role=<?= $r ?>" style="padding:7px 18px;border-radius:20px;text-decoration:none;font-size:0.82rem;font-weight:600;background:<?= $filter===$r?'var(--terracotta)':'white' ?>;color:<?= $filter===$r?'white':'var(--text-muted)' ?>;border:1px solid <?= $filter===$r?'transparent':'var(--border)' ?>;">
        <?= ucfirst($r) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="mm-card">
      <div class="mm-card-body p-0">
        <table class="mm-table">
          <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
          <tbody>
          <?php while ($u = $users->fetch_assoc()): ?>
          <tr>
            <td style="color:var(--text-muted);"><?= $u['user_id'] ?></td>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;background:var(--terracotta);border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:0.8rem;flex-shrink:0;"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                <span style="font-weight:600;"><?= htmlspecialchars($u['name']) ?></span>
              </div>
            </td>
            <td style="font-size:0.85rem;"><?= htmlspecialchars($u['email']) ?></td>
            <td style="font-size:0.85rem;"><?= htmlspecialchars($u['phone'] ?? '—') ?></td>
            <td>
              <form method="POST" style="display:inline;">
                <input type="hidden" name="action" value="change_role">
                <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                <select name="role" onchange="this.form.submit()" style="border:1px solid var(--border);border-radius:6px;padding:4px 8px;font-size:0.78rem;background:white;cursor:pointer;">
                  <option value="client"  <?= $u['role']==='client'?'selected':'' ?>>Client</option>
                  <option value="artist"  <?= $u['role']==='artist'?'selected':'' ?>>Artist</option>
                  <option value="admin"   <?= $u['role']==='admin'?'selected':'' ?>>Admin</option>
                </select>
              </form>
            </td>
            <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['user_id'] != $_SESSION['user_id']): ?>
              <a href="?delete=<?= $u['user_id'] ?>" onclick="return confirm('Delete this user?')" style="background:rgba(184,50,50,0.1);color:var(--danger);border:1px solid rgba(184,50,50,0.2);padding:5px 12px;border-radius:6px;font-size:0.78rem;text-decoration:none;">Delete</a>
              <?php else: ?>
              <span style="font-size:0.78rem;color:var(--text-muted);">You</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>

<?php renderFooter(); ?>
