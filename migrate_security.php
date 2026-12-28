<?php
/**
 * SwiftRide — Security Migration Script
 *
 * Run this ONCE after deploying the updated codebase:
 *   http://localhost/bus-reservation-system/migrate_security.php
 *
 * This script:
 *   1. Creates the security tables (login_attempts, auth_tokens, security_log)
 *   2. Widens the password column in both users and admin tables
 *   3. Counts old MD5 passwords (each one becomes bcrypt at the next login)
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

// ── 4. Count old MD5 passwords
// They are left alone: verify_password() turns each one into bcrypt at the next login
$admin_count = (int)$conn->query("SELECT COUNT(*) c FROM admin WHERE LENGTH(password) = 32")->fetch_assoc()['c'];
$user_count  = (int)$conn->query("SELECT COUNT(*) c FROM users WHERE LENGTH(password) = 32")->fetch_assoc()['c'];
mlog("Done: $admin_count admin and $user_count user account(s) still have an MD5 password. Each is upgraded to bcrypt at its next login.", $log);

// ── 5. Log the migration
security_log_event($conn, 'security_migration_run', null, "admin_md5=$admin_count user_md5=$user_count");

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
      <li>Accounts with old MD5 passwords keep working and are upgraded to bcrypt at their next login</li>
      <li>Set your <strong>Resend API key</strong> in <code>config/mailer.php</code> to enable emails</li>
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
