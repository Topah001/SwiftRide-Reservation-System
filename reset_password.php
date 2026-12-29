<?php
include('config/db.php');
header('Referrer-Policy: no-referrer');

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$hash  = hash('sha256', $token);
$error = ''; $done = false;

$stmt = $conn->prepare("SELECT id, user_id FROM auth_tokens WHERE token = ? AND token_type = 'password_reset' AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
$stmt->bind_param('s', $hash);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $new = (string)($_POST['password'] ?? '');
    if (strlen($new) < 8 || !preg_match('/[A-Z]/', $new) || !preg_match('/[0-9]/', $new)) {
        $error = 'Use at least 8 characters, with a capital letter and a number.';
    } elseif ($new !== ($_POST['confirm_password'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        $tid = (int)$row['id'];
        $conn->query("UPDATE auth_tokens SET used_at = NOW() WHERE id = $tid AND used_at IS NULL");
        if ($conn->affected_rows === 1) {
            $hashed = hash_password($new);
            $up = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $up->bind_param('si', $hashed, $row['user_id']);
            $up->execute(); $up->close();
            security_log_event($conn, 'password_reset_done', (int)$row['user_id'], '');
            $done = true;
        } else {
            $row = null;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose a new password - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide</a>
  <div class="nav-links"><a href="login.php">Login</a></div>
</nav>

<div class="container" style="max-width:520px">
  <h2 class="page-title">Choose a new password</h2>

  <?php if ($done): ?>
  <div class="alert alert-success">Your password is changed. <a href="login.php">Sign in</a></div>
  <?php elseif (!$row): ?>
  <div class="alert alert-error">This link has expired or was already used. <a href="forgot_password.php">Get a new one</a></div>
  <?php else: ?>
  <?php if ($error): ?><div class="alert alert-error mb-4" role="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="card">
    <form method="POST" class="auth-form">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="password">New password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      </div>
      <div class="form-group">
        <label for="confirm_password">New password again</label>
        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" minlength="8" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Save new password</button>
    </form>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
