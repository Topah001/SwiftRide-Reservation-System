<?php
include('config/db.php');

$error = ''; $sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && email_is_on()) {
    csrf_verify();
    $email = safe_email($_POST['email'] ?? '');
    if (!$email) {
        $error = 'Please enter a valid email address.';
    } elseif (!rate_limit_check($conn, 'password_reset', 5, 3600)) {
        $error = 'Too many requests. Please try again in an hour.';
    } else {
        rate_limit_record($conn, 'password_reset');
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ? AND blocked = 0 LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($user) {
            // Only a hash is stored, so a copy of the database cannot be used to reset passwords
            $token = bin2hex(random_bytes(32));
            $hash  = hash('sha256', $token);
            $uid   = (int)$user['id'];
            $conn->query("DELETE FROM auth_tokens WHERE user_id = $uid AND token_type = 'password_reset'");
            $ins = $conn->prepare("INSERT INTO auth_tokens (user_id, token, token_type, expires_at) VALUES (?, ?, 'password_reset', DATE_ADD(NOW(), INTERVAL 1 HOUR))");
            $ins->bind_param('is', $uid, $hash);
            $ins->execute(); $ins->close();
            email_send_password_reset($email, $user['name'], $token);
            security_log_event($conn, 'password_reset_requested', $uid, '');
        }
        $sent = true; // same answer either way, so nobody can test which emails have accounts
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Forgot your password? - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide</a>
  <div class="nav-links"><a href="login.php">Login</a></div>
</nav>

<div class="container" style="max-width:520px">
  <h2 class="page-title">Forgot your password?</h2>

  <?php if (!email_is_on()): ?>
  <div class="card"><p>Password reset by email is not switched on for this site. Please write to <strong><?= e(setting($conn, 'contact_email', 'the site owner')) ?></strong>.</p></div>
  <?php elseif ($sent): ?>
  <div class="alert alert-success">If that email has an account, we have sent a link to it. The link works for 1 hour.</div>
  <?php else: ?>
  <?php if ($error): ?><div class="alert alert-error mb-4" role="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="card">
    <form method="POST" class="auth-form">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Your email</label>
        <input type="email" id="email" name="email" autocomplete="email" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Send reset link</button>
    </form>
  </div>
  <?php endif; ?>
</div>
</body>
</html>
