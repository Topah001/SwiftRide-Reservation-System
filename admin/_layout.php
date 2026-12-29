<?php
// Auth guard
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Pending bookings count for notification badge
$_pending_count = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) c FROM bookings WHERE status='pending'")
)['c'];

$_admin_name = $_SESSION['admin_name'] ?? 'Admin';
$_page_title = $page_title ?? 'Dashboard';
$_page_sub   = $page_sub   ?? '';
$_active     = $active_nav ?? 'dashboard';

// SVG icon helper
function icon($d, $extra='') {
    return '<svg '.$extra.' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'.$d.'"/></svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($_page_title) ?> — SwiftRide Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admin.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="ambient-right"></div>

<!-- ═══════════════════ SIDEBAR ═══════════════════ -->
<aside class="sidebar">
  <a class="sidebar-brand" href="../index.php" title="View Live Site">
    <div class="brand-logo"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:20px;height:20px;color:#fff"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
    <span class="brand-text">Swift<em>Ride</em></span>
    <span class="brand-tag">ADMIN</span>
  </a>

  <div class="sidebar-scroll">

    <div class="nav-section">
      <div class="nav-section-title">Overview</div>

      <a class="nav-item <?= $_active==='dashboard'?'active':'' ?>" href="dashboard.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        <span class="nav-label">Dashboard</span>
      </a>

      <a class="nav-item <?= $_active==='reports'?'active':'' ?>" href="reports.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        <span class="nav-label">Reports & Analytics</span>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Operations</div>

      <a class="nav-item <?= $_active==='bookings'?'active':'' ?>" href="view_bookings.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <span class="nav-label">Bookings</span>
        <?php if ($_pending_count > 0): ?>
        <span class="nav-count"><?= $_pending_count ?></span>
        <?php endif; ?>
      </a>

      <a class="nav-item <?= $_active==='payments'?'active':'' ?>" href="payments.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        <span class="nav-label">Payments</span>
      </a>

      <a class="nav-item <?= $_active==='trips'?'active':'' ?>" href="trip_management.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        <span class="nav-label">Trip Management</span>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Fleet & Network</div>

      <a class="nav-item <?= $_active==='buses'?'active':'' ?>" href="manage_buses.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg>
        <span class="nav-label">Buses</span>
      </a>

      <a class="nav-item <?= $_active==='routes'?'active':'' ?>" href="manage_routes.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
        <span class="nav-label">Routes & Schedules</span>
      </a>

      <a class="nav-item <?= $_active==='seats'?'active':'' ?>" href="seat_manager.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 000-7.78z"/></svg>
        <span class="nav-label">Seat Manager</span>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Users & Marketing</div>

      <a class="nav-item <?= $_active==='users'?'active':'' ?>" href="manage_users.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
        <span class="nav-label">User Management</span>
      </a>

      <a class="nav-item <?= $_active==='promos'?'active':'' ?>" href="promo_codes.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
        <span class="nav-label">Promo Codes</span>
      </a>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">System</div>

      <a class="nav-item <?= $_active==='logs'?'active':'' ?>" href="audit_logs.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        <span class="nav-label">Audit Logs</span>
      </a>

      <a class="nav-item <?= $_active==='settings'?'active':'' ?>" href="settings.php">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 012.83-2.83l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
        <span class="nav-label">Settings</span>
      </a>

      <a class="nav-item" href="../index.php" target="_blank">
        <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 13v6a2 2 0 01-2 2H5a2 2 0 01-2-2V8a2 2 0 012-2h6M15 3h6v6M10 14L21 3"/></svg>
        <span class="nav-label">View Live Site</span>
      </a>
    </div>

  </div><!-- /sidebar-scroll -->

  <div class="sidebar-footer">
    <div class="admin-profile">
      <div class="admin-avatar"><?= strtoupper(substr($_admin_name,0,1)) ?></div>
      <div style="flex:1;min-width:0">
        <div class="admin-name"><?= htmlspecialchars($_admin_name) ?></div>
        <div class="admin-role">SUPER ADMIN</div>
      </div>
      <a href="logout.php" title="Logout" style="color:var(--text3);text-decoration:none;font-size:16px;transition:color .18s;flex-shrink:0" onmouseover="this.style.color='#fca5a5'" onmouseout="this.style.color='var(--text3)'"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></a>
    </div>
  </div>
</aside>

<!-- ═══════════════════ TOPBAR ═══════════════════ -->
<header class="topbar">
  <button type="button" class="menu-btn" aria-label="Menu" aria-expanded="false" onclick="this.setAttribute('aria-expanded', document.body.classList.toggle('menu-open'))">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="20" height="20"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
  </button>
  <div class="topbar-breadcrumb">
    <div>
      <div class="topbar-title"><?= htmlspecialchars($_page_title) ?></div>
      <?php if ($_page_sub): ?>
      <div class="topbar-sub"><?= htmlspecialchars($_page_sub) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="topbar-right">
    <!-- Live clock -->
    <div class="topbar-pill">
      <span class="status-dot online"></span>
      <span class="mono" id="liveClock" style="font-size:11px"></span>
    </div>

    <!-- Pending alerts -->
    <?php if ($_pending_count > 0): ?>
    <a href="view_bookings.php?filter=pending" class="topbar-icon-btn" title="<?= $_pending_count ?> pending payments">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      <span class="notif-badge"><?= $_pending_count ?></span>
    </a>
    <?php endif; ?>

    <!-- Quick export -->
    <a href="view_bookings.php?export=csv" class="topbar-icon-btn" title="Export Bookings CSV">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px"><path d="M12 3v12m-5-5 5 5 5-5M4 21h16"/></svg>
    </a>

    <!-- Admin avatar -->
    <div class="admin-avatar avatar-sm" style="cursor:pointer" title="<?= htmlspecialchars($_admin_name) ?>"><?= strtoupper(substr($_admin_name,0,1)) ?></div>
  </div>
</header>

<!-- ═══════════════════ MAIN ═══════════════════ -->
<div class="main">
<div class="main-inner">
<?php if (!empty($_SESSION['default_password'])): ?>
<a class="password-warning" href="settings.php">You are using the default admin password, which anyone can look up. Change it in Settings before putting the site online.</a>
<?php endif; ?>

<script>
// Live clock
(function tick(){
  const d=new Date();
  const t=d.toLocaleTimeString('en-KE',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
  const el=document.getElementById('liveClock');
  if(el)el.textContent=t;
  setTimeout(tick,1000);
})();
</script>
