<?php
require_once('../config/layout.php');
require_once('../config/db.php');
requireRole('artist', '../auth/login.php');
$uid = $_SESSION['user_id'];
$artist = $conn->query("SELECT * FROM artists WHERE user_id=$uid")->fetch_assoc();
$aid = $artist['artist_id'];

// Add/Edit package
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = sanitize($conn, $_POST['package_name'] ?? '');
    $type   = sanitize($conn, $_POST['package_type'] ?? 'simple');
    $base   = (float)($_POST['base_price'] ?? 0);
    $per    = (float)($_POST['price_per_person'] ?? 0);
    $desc   = sanitize($conn, $_POST['description'] ?? '');
    $pid    = (int)($_POST['pricing_id'] ?? 0);

    if ($pid) {
        $conn->query("UPDATE pricing SET package_name='$name',package_type='$type',base_price=$base,price_per_person=$per,description='$desc' WHERE pricing_id=$pid AND artist_id=$aid");
        flash('success', 'Package updated!');
    } else {
        $conn->query("INSERT INTO pricing (artist_id,package_name,package_type,base_price,price_per_person,description) VALUES ($aid,'$name','$type',$base,$per,'$desc')");
        flash('success', 'Package added!');
    }
    header("Location: packages.php"); exit;
}

if ($_GET['delete'] ?? '') {
    $pid = (int)$_GET['delete'];
    $conn->query("DELETE FROM pricing WHERE pricing_id=$pid AND artist_id=$aid");
    flash('success', 'Package deleted.');
    header("Location: packages.php"); exit;
}

$packages = $conn->query("SELECT * FROM pricing WHERE artist_id=$aid ORDER BY base_price ASC");

renderHead('My Packages');
renderNav();
?>

<div class="dashboard-layout">
  <aside class="sidebar">
    <div class="px-4 py-2">
      <div style="background:rgba(192,82,42,0.15);border-radius:12px;padding:16px;margin-bottom:8px;">
        <div style="width:44px;height:44px;background:var(--gold);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--espresso);font-weight:700;margin-bottom:8px;"><?= strtoupper(substr($_SESSION['name'],0,1)) ?></div>
        <div style="color:var(--ivory);font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($_SESSION['name']) ?></div>
      </div>
    </div>
    <div class="sidebar-section">Manage</div>
    <a href="dashboard.php" class="sidebar-link"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a href="bookings.php" class="sidebar-link"><i class="bi bi-calendar-check"></i> All Bookings</a>
    <a href="portfolio.php" class="sidebar-link"><i class="bi bi-images"></i> Portfolio</a>
    <a href="packages.php" class="sidebar-link active"><i class="bi bi-tag"></i> My Packages</a>
    <div class="sidebar-section">Account</div>
    <a href="profile.php" class="sidebar-link"><i class="bi bi-person"></i> Profile</a>
    <a href="../auth/logout.php" class="sidebar-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </aside>

  <main class="dash-main">
    <div class="d-flex align-items-center justify-content-between mb-4">
      <h1 style="font-family:'Playfair Display',serif;font-size:1.8rem;font-weight:900;">My Packages</h1>
      <button class="mm-btn-primary" onclick="document.getElementById('addModal').style.display='flex'">+ Add Package</button>
    </div>

    <div class="row g-4">
      <?php 
      $icons = ['simple'=>'🌿','bridal'=>'💕','heavy'=>'👑','arabic'=>'🌙','other'=>'✨'];
      $pi=0;
      while ($p = $packages->fetch_assoc()): $pi++; ?>
      <div class="col-md-6 col-lg-4">
        <div class="package-card h-100 d-flex flex-column" style="border-color:<?= $pi===2?'var(--gold)':'var(--border)' ?>">
          <?php if ($pi===2): ?><div class="package-featured-badge">Popular</div><?php endif; ?>
          <div style="font-size:2rem;margin-bottom:8px;"><?= $icons[$p['package_type']] ?? '🎨' ?></div>
          <div class="package-name"><?= htmlspecialchars($p['package_name']) ?></div>
          <div class="package-price">₹<?= number_format($p['base_price'],0) ?> <span>base + ₹<?= number_format($p['price_per_person'],0) ?>/person</span></div>
          <p style="font-size:0.82rem;color:var(--text-muted);margin:10px 0;line-height:1.5;flex:1;"><?= htmlspecialchars($p['description']) ?></p>
          <div style="display:flex;gap:8px;margin-top:auto;padding-top:12px;border-top:1px solid var(--border);">
            <button class="mm-btn-secondary" style="flex:1;padding:7px;font-size:0.8rem;justify-content:center;"
              onclick="editPackage(<?= htmlspecialchars(json_encode($p)) ?>)">Edit</button>
            <a href="?delete=<?= $p['pricing_id'] ?>" onclick="return confirm('Delete this package?')" style="flex:1;background:rgba(184,50,50,0.08);color:var(--danger);border:1px solid rgba(184,50,50,0.2);padding:7px;border-radius:50px;text-align:center;font-size:0.8rem;text-decoration:none;">Delete</a>
          </div>
        </div>
      </div>
      <?php endwhile; ?>

      <!-- Add New Card -->
      <div class="col-md-6 col-lg-4">
        <div onclick="document.getElementById('addModal').style.display='flex'" style="border:2px dashed var(--border);border-radius:var(--radius-lg);padding:40px;text-align:center;cursor:pointer;transition:all 0.3s;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:200px;"
          onmouseover="this.style.borderColor='var(--terracotta)'" onmouseout="this.style.borderColor='var(--border)'">
          <div style="font-size:2.5rem;margin-bottom:8px;opacity:0.4;">+</div>
          <div style="color:var(--text-muted);font-size:0.9rem;font-weight:500;">Add New Package</div>
        </div>
      </div>
    </div>
  </main>
</div>

<!-- Modal -->
<div id="addModal" style="display:none;position:fixed;inset:0;background:rgba(28,18,8,0.6);z-index:9999;align-items:center;justify-content:center;padding:20px;">
  <div style="background:var(--ivory);border-radius:20px;padding:36px;max-width:500px;width:100%;box-shadow:var(--shadow-lg);">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
      <h3 id="modalTitle" style="font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:700;">Add Package</h3>
      <button onclick="document.getElementById('addModal').style.display='none';resetForm()" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-muted);">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="pricing_id" id="pricingId" value="0">
      <div class="mm-form-group">
        <label class="mm-label">Package Name *</label>
        <input type="text" name="package_name" id="pName" class="mm-input" placeholder="e.g. 💕 Bridal Special" required>
      </div>
      <div class="row g-3">
        <div class="col-6">
          <label class="mm-label">Type</label>
          <select name="package_type" id="pType" class="mm-input">
            <option value="simple">Simple</option>
            <option value="bridal">Bridal</option>
            <option value="heavy">Heavy/Royal</option>
            <option value="arabic">Arabic</option>
            <option value="other">Other</option>
          </select>
        </div>
        <div class="col-6">
          <label class="mm-label">Base Price (₹)</label>
          <input type="number" name="base_price" id="pBase" class="mm-input" placeholder="2000" min="0" required>
        </div>
        <div class="col-6">
          <label class="mm-label">Per Person (₹)</label>
          <input type="number" name="price_per_person" id="pPer" class="mm-input" placeholder="300" min="0">
        </div>
      </div>
      <div class="mm-form-group mt-3">
        <label class="mm-label">Description</label>
        <textarea name="description" id="pDesc" class="mm-input" placeholder="What's included in this package?"></textarea>
      </div>
      <button type="submit" class="mm-btn-primary" style="width:100%;justify-content:center;padding:12px;">Save Package</button>
    </form>
  </div>
</div>

<script>
function editPackage(pkg) {
  document.getElementById('modalTitle').textContent = 'Edit Package';
  document.getElementById('pricingId').value = pkg.pricing_id;
  document.getElementById('pName').value = pkg.package_name;
  document.getElementById('pType').value = pkg.package_type;
  document.getElementById('pBase').value = pkg.base_price;
  document.getElementById('pPer').value = pkg.price_per_person;
  document.getElementById('pDesc').value = pkg.description;
  document.getElementById('addModal').style.display = 'flex';
}
function resetForm() {
  document.getElementById('pricingId').value = '0';
  document.getElementById('modalTitle').textContent = 'Add Package';
}
</script>

<?php renderFooter(); ?>
