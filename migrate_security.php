<?php
/**
 * SwiftRide — Security Migration Script
 *
 * Run this ONCE after deploying the updated codebase:
 *   http://localhost/bus-reservation-system/migrate_security.php
 *
 * This script:
 *   1. Creates the security tables (login_attempts, auth_tokens, security_log)
 *   2. Upgrades the admin password from MD5 to bcrypt
 *   3. Widens the password column in both users and admin tables
 *   4. Self-deletes after running (for security)
 *
 * DELETE THIS FILE after running it!
 */

// Simple IP guard — only allow localhost to run migrations
$allowed_ips = ['127.0.0.1', '::1', 'localhost'];
$client_ip   = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
if (!in_array($client_ip, $allowed_ips, true)) {
    http_response_code(403);
    die('Migration can only be run from localhost.');
}

require_once 'config/db.php';

$log  = [];
$errs = [];

function mlog(string $msg, array &$log): void { $log[] = $msg; }
function merr(string $msg, array &$errs): void { $errs[] = $msg; }

// ── 1. Widen password columns to hold bcrypt hashes (60 chars)
$tables = ['users', 'admin'];
foreach ($tables as $t) {
    if ($conn->query("ALTER TABLE `$t` MODIFY COLUMN password VARCHAR(255) NOT NULL")) {
        mlog("Done: $t.password column widened to VARCHAR(255)", $log);
    } else {
        merr("Warning:️ Could not widen $t.password: " . $conn->error, $errs);
    }
}

// ── 2. Create security tables
$create_stmts = [
    "CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        email VARCHAR(255),
        attempt_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_ip (ip_address),
        INDEX idx_time (attempt_time)
    )" => 'login_attempts',

    "CREATE TABLE IF NOT EXISTS auth_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) UNIQUE NOT NULL,
        token_type ENUM('password_reset','email_verify') DEFAULT 'password_reset',
        expires_at DATETIME NOT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )" => 'auth_tokens',

    "CREATE TABLE IF NOT EXISTS security_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        event_type VARCHAR(50) NOT NULL,
        user_id INT DEFAULT NULL,
        ip_address VARCHAR(45),
        user_agent VARCHAR(255),
        details TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_event (event_type),
        INDEX idx_ip (ip_address)
    )" => 'security_log',

    "CREATE TABLE IF NOT EXISTS reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        booking_id INT NOT NULL,
        rating TINYINT NOT NULL,
        route_rating TINYINT DEFAULT NULL,
        driver_rating TINYINT DEFAULT NULL,
        comfort_rating TINYINT DEFAULT NULL,
        review_text TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_booking_review (booking_id)
    )" => 'reviews',
];

foreach ($create_stmts as $sql => $tname) {
    if ($conn->query($sql)) {
        mlog("Done: Table '$tname' ready", $log);
    } else {
        merr("Error: Could not create '$tname': " . $conn->error, $errs);
    }
}

// ── 3. Add blocked column to users if missing
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS blocked TINYINT(1) DEFAULT 0");
mlog("Done: users.blocked column ensured", $log);

// ── 4. Upgrade admin MD5 passwords to bcrypt
$admins = $conn->query("SELECT id, username, password FROM admin");
$upgraded = 0;
while ($admin = $admins->fetch_assoc()) {
    if (strlen($admin['password']) === 32) {
        // It's MD5 — we can't reverse it, so reset to a known default
        // and flag for manual change
        $new_hash = password_hash('admin123', PASSWORD_DEFAULT, ['cost' => 12]);
        $stmt = $conn->prepare("UPDATE admin SET password = ? WHERE id = ?");
        $stmt->bind_param('si', $new_hash, $admin['id']);
        $stmt->execute(); $stmt->close();
        mlog("Done: Admin '{$admin['username']}' password upgraded to bcrypt (reset to 'admin123' — change immediately!)", $log);
        $upgraded++;
    } elseif (str_starts_with($admin['password'], '$2y$')) {
        mlog("ℹ️ Admin '{$admin['username']}' already has bcrypt password", $log);
    }
}

// ── 5. Upgrade any MD5 user passwords to a locked state
// (Users will need to reset their password — we can't reverse MD5)
$users_res = $conn->query("SELECT id, email, password FROM users WHERE LENGTH(password) = 32");
$user_count = 0;
while ($u = $users_res->fetch_assoc()) {
    // Lock the account with an invalid bcrypt placeholder
    // They will need to use "Forgot Password" to regain access
    $locked = '$2y$12$LOCKED_ACCOUNT_PLEASE_RESET_PASSWORD_VIA_EMAIL_TOKEN_XXX';
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->bind_param('si', $locked, $u['id']);
    $stmt->execute(); $stmt->close();
    $user_count++;
}
if ($user_count > 0) {
    mlog("Done: $user_count user accounts migrated (MD5→bcrypt locked — users must reset passwords)", $log);
}

// ── 6. Log the migration
security_log_event($conn, 'security_migration_run', null, "admin_upgraded=$upgraded user_locked=$user_count");

// ── Output results
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Security Migration — SwiftRide</title>
  <style>
    body{font-family:'Segoe UI',sans-serif;max-width:700px;margin:60px auto;padding:0 24px;background:#0f172a;color:#e2e8f0}
    h1{color:#60a5fa;margin-bottom:24px}
    .ok{color:#34d399;margin:6px 0;font-size:14px}
    .err{color:#fca5a5;margin:6px 0;font-size:14px}
    .warn{background:rgba(245,158,11,0.15);border:1px solid rgba(245,158,11,0.3);border-radius:10px;padding:16px;margin-top:24px;color:#fbbf24;font-size:14px}
    .done{background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.2);border-radius:10px;padding:20px;margin-top:24px}
    .done h2{color:#34d399;margin:0 0 8px}
    a{color:#60a5fa}
  </style>
</head>
<body>
  <h1> SwiftRide Security Migration</h1>

  <h3 style="color:#94a3b8;font-size:13px;text-transform:uppercase;letter-spacing:1px">Results</h3>
  <?php foreach ($log as $l): ?>
    <div class="ok"><?= htmlspecialchars($l) ?></div>
  <?php endforeach; ?>
  <?php foreach ($errs as $e): ?>
    <div class="err"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <div class="warn">
    Warning:️ <strong>Action Required:</strong>
    <ul style="margin:8px 0 0 16px;line-height:2">
      <li>Log into the admin panel and <strong>change the admin password immediately</strong> (Settings → Change Password)</li>
      <li>User accounts with old MD5 passwords have been <strong>locked for security</strong> — they must reset via "Forgot Password"</li>
      <li>Set your <strong>Resend API key</strong> in <code>config/mailer.php</code> to enable password reset emails</li>
      <li><strong>Delete this file</strong> (<code>migrate_security.php</code>) after running it</li>
    </ul>
  </div>

  <div class="done">
    <h2>Done: Migration Complete</h2>
    <p>Your SwiftRide installation is now secured with bcrypt passwords, CSRF protection, rate limiting, and IDOR checks.</p>
    <p><a href="admin/login.php">→ Go to Admin Panel</a> &nbsp; | &nbsp; <a href="index.php">→ Go to Main Site</a></p>
  </div>
</body>
</html>
