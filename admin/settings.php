<?php
include('../config/db.php');
$page_title = 'Settings';
$page_sub   = 'System configuration and administration';
$active_nav = 'settings';

// Assert admin is authenticated
assert_admin($conn);

// Create settings table if needed
$conn->query("CREATE TABLE IF NOT EXISTS system_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Seed defaults if empty
$defaults = [
    'site_name'       => 'SwiftRide',
    'site_tagline'    => "Kenya's Premier Bus Booking Platform",
    'mpesa_paybill'   => '123456',
    'contact_email'   => 'hello@SwiftRide.co.ke',
    'contact_phone'   => '+254 700 123 456',
    'booking_fee'     => '0',
    'cancellation_hrs'=> '2',
    'maintenance_mode'=> '0',
];
foreach ($defaults as $k => $v) {
    $stmt = $conn->prepare("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->bind_param('ss', $k, $v);
    $stmt->execute();
    $stmt->close();
}

$msg = ''; $err = '';

// Save general settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    csrf_verify();
    $allowed = ['site_name','site_tagline','mpesa_paybill','contact_email','contact_phone','booking_fee','cancellation_hrs'];
    foreach ($allowed as $f) {
        if (isset($_POST[$f])) {
            $val = safe_str($_POST[$f], 255);
            $stmt = $conn->prepare("INSERT INTO system_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
            $stmt->bind_param('sss', $f, $val, $val);
            $stmt->execute(); $stmt->close();
        }
    }
    $maint = isset($_POST['maintenance_mode']) ? '1' : '0';
    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?");
    $key = 'maintenance_mode';
    $stmt->bind_param('sss', $key, $maint, $maint);
    $stmt->execute(); $stmt->close();
    security_log_event($conn, 'admin_settings_saved', (int)$_SESSION['admin_id'], '');
    $msg = "Settings saved successfully.";
}

// Change admin password — bcrypt, prepared, CSRF
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_pass'])) {
    csrf_verify();
    $cur  = $_POST['current_password'] ?? '';
    $new  = $_POST['new_password']     ?? '';
    $conf = $_POST['confirm_password'] ?? '';
    $aid  = (int)$_SESSION['admin_id'];

    $stmt = $conn->prepare("SELECT id, password FROM admin WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $aid);
    $stmt->execute();
    $admin_row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$admin_row || !verify_password($conn, $cur, $admin_row['password'], 'admin', $aid)) {
        $err = "Current password is incorrect.";
    } elseif (strlen($new) < 8) {
        $err = "New password must be at least 8 characters.";
    } elseif (!preg_match('/[A-Z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $err = "Password must contain at least one uppercase letter and one number.";
    } elseif ($new !== $conf) {
        $err = "New passwords do not match.";
    } else {
        $hashed = hash_password($new);
        $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
        $stmt->bind_param('si', $hashed, $aid);
        $stmt->execute(); $stmt->close();
        security_log_event($conn, 'admin_password_changed', $aid, '');
        $msg = "Password changed successfully.";
    }
}

// Load settings
$settings = [];
$sr = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($s = $sr->fetch_assoc()) $settings[$s['setting_key']] = $s['setting_value'];

// DB stats
$db_tables = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM information_schema.tables WHERE table_schema='bus_system'"))['v'];
$db_size   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT ROUND(SUM(data_length+index_length)/1024,1) v FROM information_schema.tables WHERE table_schema='bus_system'"))['v'];

include('_layout.php');
?>

<?php if($msg): ?><div class="alert alert-success">OK: <?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-error">Warning: <?=htmlspecialchars($err)?></div><?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">System Settings</div>
    <div class="page-sub">Configure platform preferences and admin credentials</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">

  <!-- General Settings -->
  <div style="display:flex;flex-direction:column;gap:var(--s3)">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">General Settings</div></div>
      <div class="panel-body">
        <form method="POST" class="form-section">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Site Name</label>
            <input class="form-input" type="text" name="site_name" value="<?=htmlspecialchars($settings['site_name']??'SwiftRide')?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Site Tagline</label>
            <input class="form-input" type="text" name="site_tagline" value="<?=htmlspecialchars($settings['site_tagline']??'')?>">
          </div>
          <div class="form-group">
            <label class="form-label">M-Pesa Paybill Number</label>
            <input class="form-input mono" type="text" name="mpesa_paybill" value="<?=htmlspecialchars($settings['mpesa_paybill']??'123456')?>">
          </div>
          <div class="form-row form-row-2">
            <div class="form-group">
              <label class="form-label">Contact Email</label>
              <input class="form-input" type="email" name="contact_email" value="<?=htmlspecialchars($settings['contact_email']??'')?>">
            </div>
            <div class="form-group">
              <label class="form-label">Contact Phone</label>
              <input class="form-input mono" type="text" name="contact_phone" value="<?=htmlspecialchars($settings['contact_phone']??'')?>">
            </div>
            <div class="form-group">
              <label class="form-label">Booking Service Fee (KES)</label>
              <input class="form-input mono" type="number" name="booking_fee" value="<?=htmlspecialchars($settings['booking_fee']??'0')?>" min="0">
            </div>
            <div class="form-group">
              <label class="form-label">Free Cancellation Window (hrs)</label>
              <input class="form-input mono" type="number" name="cancellation_hrs" value="<?=htmlspecialchars($settings['cancellation_hrs']??'2')?>" min="0">
            </div>
          </div>
          <div class="form-group">
            <div class="toggle-wrap">
              <label class="toggle">
                <input type="checkbox" name="maintenance_mode" <?=($settings['maintenance_mode']??'0')==='1'?'checked':''?>>
                <div class="toggle-slider"></div>
              </label>
              <div>
                <div class="form-label" style="text-transform:none;font-size:13px;font-family:inherit">Maintenance Mode</div>
                <div class="text-dim text-xs">Temporarily disable public booking access</div>
              </div>
            </div>
          </div>
          <button type="submit" name="save_settings" class="btn btn-primary btn-full mt-4">Save Save Settings</button>
        </form>
      </div>
    </div>

    <!-- Password Change -->
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Change Admin Password</div></div>
      <div class="panel-body">
        <form method="POST" class="form-section">
          <?= csrf_field() ?>
          <div class="form-group">
            <label class="form-label">Current Password</label>
            <input class="form-input" type="password" name="current_password" placeholder="••••••••" required>
          </div>
          <div class="form-group">
            <label class="form-label">New Password</label>
            <input class="form-input" type="password" name="new_password" placeholder="Min. 8, one capital, one number" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm New Password</label>
            <input class="form-input" type="password" name="confirm_password" placeholder="Repeat new password" required>
          </div>
          <button type="submit" name="change_pass" class="btn btn-warning btn-full mt-4">Secure: Change Password</button>
        </form>
      </div>
    </div>
  </div>

  <!-- Right column: System Info -->
  <div style="display:flex;flex-direction:column;gap:var(--s3)">

    <!-- System Info -->
    <div class="panel">
      <div class="panel-head"><div class="panel-title">System Information</div></div>
      <div class="panel-body">
        <?php
        $info = [
          ['PHP Version',  PHP_VERSION],
          ['Database',     'MySQL - bus_system'],
          ['DB Tables',    "$db_tables tables"],
          ['DB Size',      "{$db_size} KB"],
          ['Server',       $_SERVER['SERVER_SOFTWARE'] ?? 'Apache/XAMPP'],
          ['Server Date',  date('d M Y H:i:s') . ' EAT'],
          ['Environment',  'Development / XAMPP'],
          ['App Version',  'SwiftRide v1.0'],
        ];
        foreach($info as [$label, $val]):
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-bottom:1px solid var(--border)">
          <span class="text-dim text-sm"><?= htmlspecialchars($label) ?></span>
          <span class="mono text-xs fw-600"><?= htmlspecialchars($val) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Quick DB stats -->
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Database Overview</div></div>
      <div class="panel-body">
        <?php
        $tables = ['users','buses','routes','seats','bookings','payments'];
        foreach($tables as $tbl):
          $cnt = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM $tbl"))['v'];
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--border)">
          <span class="mono text-sm text-dim"><?=$tbl?></span>
          <span class="badge bb"><?=number_format($cnt)?> rows</span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Danger zone -->
    <div class="panel" style="border-color:rgba(239,68,68,0.2)">
      <div class="panel-head" style="border-bottom-color:rgba(239,68,68,0.15)">
        <div>
          <div class="panel-title text-red">Danger Zone</div>
          <div class="panel-sub">Irreversible actions</div>
        </div>
      </div>
      <div class="panel-body" style="display:flex;flex-direction:column;gap:10px">
        <a href="../index.php" target="_blank" class="btn btn-ghost btn-full btn-sm">View Live Site</a>
        <a href="view_bookings.php?export=csv" class="btn btn-ghost btn-full btn-sm">Export All Bookings</a>
        <a href="payments.php?export=1" class="btn btn-ghost btn-full btn-sm">Export All Payments</a>
        <a href="logout.php" class="btn btn-danger btn-full btn-sm">Logout Admin</a>
      </div>
    </div>
  </div>

</div>

<?php include('_footer.php'); ?>
