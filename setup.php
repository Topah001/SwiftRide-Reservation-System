<?php
/**
 * SwiftRide — Quick Setup
 * Visit this page ONCE after uploading to configure your database.
 * DELETE this file immediately after setup is complete.
 *
 * On a live server, first upload an empty file named config/allow_setup.txt.
 * It proves you own the site, and is removed again when setup succeeds.
 */

// Only allow localhost, or an owner who can upload files
$config_path = __DIR__ . '/config/db.php';
$allow_file  = __DIR__ . '/config/allow_setup.txt';
$setup_done  = false;

if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && !file_exists($allow_file)) {
    http_response_code(403);
    die('Setup is locked. Upload an empty file named config/allow_setup.txt, then reload this page.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    $host = trim($_POST['db_host']);
    $name = trim($_POST['db_name']);
    $user = trim($_POST['db_user']);
    $pass = trim($_POST['db_pass']);

    // Test connection
    mysqli_report(MYSQLI_REPORT_OFF);
    $test = @new mysqli($host, $user, $pass, $name);
    if ($test->connect_error) {
        $error = "Connection failed: " . $test->connect_error;
    } else {
        $test->close();

        // Quote the values so they are always plain strings in the config file
        $q_host = var_export($host, true);
        $q_user = var_export($user, true);
        $q_pass = var_export($pass, true);
        $q_name = var_export($name, true);

        // Write config
        $config = <<<PHP
<?php
ini_set('display_errors', '0');
ini_set('log_errors',     '1');
error_reporting(E_ALL);
mb_internal_encoding('UTF-8');
date_default_timezone_set('Africa/Nairobi');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime',  '7200');
    ini_set('session.name', 'SAFIRI_SID');
    if (PHP_VERSION_ID >= 70300) { ini_set('session.cookie_samesite', 'Lax'); }
    if (!empty(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] !== 'off') { ini_set('session.cookie_secure', '1'); }
    session_start();
}
if (!empty(\$_SESSION['_created']) && time() - \$_SESSION['_created'] > 1800) { session_regenerate_id(true); \$_SESSION['_created'] = time(); }
elseif (empty(\$_SESSION['_created'])) { \$_SESSION['_created'] = time(); }

mysqli_report(MYSQLI_REPORT_OFF);
\$conn = @new mysqli($q_host, $q_user, $q_pass, $q_name);
if (\$conn->connect_error) { http_response_code(503); error_log('[SwiftRide] DB: '.\$conn->connect_error); die('<p style="font-family:sans-serif;padding:40px">Service unavailable. Please try again shortly.</p>'); }
\$conn->set_charset('utf8mb4');
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/mailer.php';
if (!headers_sent() && php_sapi_name() !== 'cli') { send_security_headers(); }
PHP;
        if (file_put_contents($config_path, $config) === false) {
            $error = "Could not write config/db.php. Check the folder permissions.";
        } else {
            if (file_exists($allow_file)) @unlink($allow_file);
            $setup_done = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>SwiftRide — Quick Setup</title>
  <style>
    *{box-sizing:border-box;margin:0;padding:0}
    body{font-family:'Segoe UI',sans-serif;min-height:100vh;background:linear-gradient(135deg,#0f172a,#1e1b4b);display:flex;align-items:center;justify-content:center;padding:24px}
    .card{background:#fff;border-radius:16px;padding:40px;width:100%;max-width:480px;box-shadow:0 32px 80px rgba(0,0,0,.5)}
    .logo{font-size:22px;font-weight:800;color:#0f172a;margin-bottom:6px}
    .logo span{color:#3b82f6}
    h2{font-size:18px;color:#0f172a;margin-bottom:4px}
    .sub{font-size:13px;color:#64748b;margin-bottom:28px}
    label{display:block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#64748b;margin-bottom:6px}
    input{width:100%;padding:12px 14px;border:1.5px solid #e2e8f0;border-radius:9px;font-size:14px;outline:none;margin-bottom:16px;font-family:inherit;color:#0f172a;transition:border-color .2s}
    input:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.1)}
    .btn{width:100%;padding:14px;background:linear-gradient(135deg,#2563eb,#4f46e5);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;transition:all .2s}
    .btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(37,99,235,.4)}
    .error{background:#fff5f5;border:1px solid #fecaca;border-radius:8px;padding:12px 14px;font-size:13px;color:#b91c1c;margin-bottom:18px}
    .success{background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:20px;font-size:14px;color:#166534}
    .success h3{font-size:17px;margin-bottom:8px}
    .success ol{margin:12px 0 0 18px;line-height:2.2}
    .hint{font-size:11px;color:#94a3b8;margin-top:-10px;margin-bottom:16px}
    .divider{height:1px;background:#f1f5f9;margin:20px 0}
  </style>
</head>
<body>
<div class="card">
  <?php if ($setup_done): ?>
    <div class="logo">Safiri<span>Kenya</span></div>
    <div class="success">
      <h3>Done: Database Connected!</h3>
      <p>Your SwiftRide site is now configured. Next steps:</p>
      <ol>
        <li>Import <code>database/bus_system.sql</code> in phpMyAdmin<br><small>On shared hosting, first remove its <code>CREATE DATABASE</code> and <code>USE</code> lines</small></li>
        <li><a href="index.php" style="color:#3b82f6">Visit your live site →</a></li>
        <li>Login at <a href="admin/login.php" style="color:#3b82f6">admin/login.php</a><br><small>user: <b>admin</b> &nbsp; pass: <b>admin123</b></small></li>
        <li><strong>Delete this file (setup.php) immediately!</strong></li>
      </ol>
    </div>
  <?php else: ?>
    <div class="logo">Safiri<span>Kenya</span></div>
    <h2>Database Setup</h2>
    <p class="sub">Enter your InfinityFree MySQL details from cPanel → MySQL Databases</p>

    <?php if (!empty($error)): ?>
    <div class="error">Warning:️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label>MySQL Host</label>
      <input type="text" name="db_host" placeholder="sql200.byetcluster.com" value="<?= htmlspecialchars($_POST['db_host'] ?? '') ?>" required>

      <label>Database Name</label>
      <input type="text" name="db_name" placeholder="epiz_12345678_bus_system" value="<?= htmlspecialchars($_POST['db_name'] ?? '') ?>" required>
      <p class="hint">Warning:️ Include the full name with epiz_ prefix</p>

      <label>Username</label>
      <input type="text" name="db_user" placeholder="epiz_12345678" value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required>

      <label>Password</label>
      <input type="password" name="db_pass" placeholder="Your database password" required>

      <div class="divider"></div>
      <button type="submit" name="setup" class="btn">Connect & Save →</button>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
