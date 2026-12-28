<?php
include('config/db.php');
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error = ''; $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ① CSRF check
    csrf_verify();

    // ② Rate limiting — max 5 registrations per IP per 10 minutes
    if (!rate_limit_check($conn, 'register', 5, 600)) {
        $wait = rate_limit_wait($conn, 'register', 600);
        $error = "Too many registration attempts. Please wait " . ceil($wait/60) . " minute(s).";
    } else {
        // ③ Sanitize & validate inputs
        $name    = mb_substr(trim(strip_tags((string)($_POST['name'] ?? ''))), 0, 100); // escaped on output
        $email   = safe_email($_POST['email'] ?? '');
        $phone   = preg_replace('/[^0-9+\-\s]/', '', substr($_POST['phone'] ?? '', 0, 20));
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (!$name || !$email || !$password) {
            $error = "Please fill in all required fields.";
        } elseif (!$email) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = "Password must contain at least one uppercase letter and one number.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } else {
            // ④ Check uniqueness using prepared statement
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $error = "An account with this email already exists.";
                $stmt->close();
            } else {
                $stmt->close();
                // ⑤ Bcrypt hash — never MD5
                $hashed = hash_password($password);

                $stmt2 = $conn->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
                $stmt2->bind_param('ssss', $name, $email, $phone, $hashed);

                if ($stmt2->execute()) {
                    $new_id = $stmt2->insert_id;
                    $stmt2->close();
                    security_log_event($conn, 'register_success', $new_id, "email=$email");
                    // ⑥ Send welcome email
                    email_send_welcome($email, $name);
                    $success = "Account created! You can now login.";
                } else {
                    $error = "Registration failed. Please try again.";
                    $stmt2->close();
                }
            }
        }
        // Record attempt
        rate_limit_record($conn, 'register');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register — SwiftRide</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%;font-family:'DM Sans',sans-serif;overflow:hidden}
    .bg{position:fixed;inset:0;z-index:0;background:linear-gradient(180deg,#b8d4e8 0%,#7aaec8 18%,#4a80a8 35%,#2a5a8a 55%,#0e2d50 100%)}
    .orb{position:fixed;border-radius:50%;filter:blur(80px);opacity:.25;z-index:1;pointer-events:none;animation:drift 12s ease-in-out infinite alternate}
    .orb1{width:520px;height:520px;background:#5b9bd5;top:-120px;left:-100px}
    .orb2{width:380px;height:380px;background:#1e4d8c;bottom:-80px;right:10%;animation-delay:-5s}
    @keyframes drift{from{transform:translate(0,0) scale(1)}to{transform:translate(30px,20px) scale(1.05)}}
    .mountains{position:fixed;inset:0;z-index:1;pointer-events:none}
    .navbar{position:fixed;top:0;left:0;right:0;z-index:100;display:flex;align-items:center;justify-content:space-between;padding:18px 40px;background:rgba(255,255,255,.06);backdrop-filter:blur(12px);border-bottom:1px solid rgba(255,255,255,.14)}
    .nav-logo{display:flex;align-items:center;gap:10px;font-family:'Syne',sans-serif;font-size:20px;font-weight:800;color:#fff;text-decoration:none}
    .nav-logo .icon{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#1e40af);display:flex;align-items:center;justify-content:center;font-size:16px}
    .nav-links{display:flex;align-items:center;gap:28px}
    .nav-links a{color:rgba(255,255,255,.55);text-decoration:none;font-size:14px;transition:color .2s}
    .nav-links a:hover{color:#fff}
    .nav-join{padding:8px 22px;border:1.5px solid rgba(255,255,255,.45);border-radius:8px;color:#fff!important}
    .page{position:relative;z-index:10;height:100vh;display:flex;align-items:center;justify-content:center;padding:80px 24px 24px}
    .glass-card{width:100%;max-width:940px;display:grid;grid-template-columns:1fr 1fr;border-radius:24px;background:rgba(255,255,255,.10);backdrop-filter:blur(24px) saturate(1.4);border:1px solid rgba(255,255,255,.22);box-shadow:0 32px 80px rgba(0,0,0,.28),inset 0 1px 0 rgba(255,255,255,.15);overflow:hidden;animation:fadeUp .6s ease both}
    @keyframes fadeUp{from{opacity:0;transform:translateY(24px)}to{opacity:1;transform:translateY(0)}}
    .left-panel{padding:52px 40px;display:flex;flex-direction:column;justify-content:center;border-right:1px solid rgba(255,255,255,.14)}
    .tagline{font-family:'Syne',sans-serif;font-size:26px;font-weight:700;color:#fff;line-height:1.35;margin-bottom:14px}
    .tagline span{color:rgba(147,197,253,.9)}
    .tagline-sub{font-size:13px;line-height:1.7;color:rgba(255,255,255,.5)}
    .features{margin-top:32px;display:flex;flex-direction:column;gap:13px}
    .feature-item{display:flex;align-items:center;gap:12px;font-size:13px;color:rgba(255,255,255,.65)}
    .feature-dot{width:28px;height:28px;border-radius:8px;flex-shrink:0;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;font-size:14px}
    .right-panel{padding:44px;background:rgba(255,255,255,.07);display:flex;flex-direction:column;justify-content:center;overflow-y:auto;max-height:calc(100vh - 120px)}
    .form-title{font-family:'Syne',sans-serif;font-size:22px;font-weight:700;color:#fff;margin-bottom:22px}
    .error-box{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.35);border-radius:10px;padding:11px 16px;font-size:13px;color:#fca5a5;margin-bottom:16px}
    .success-box{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);border-radius:10px;padding:11px 16px;font-size:13px;color:#86efac;margin-bottom:16px}
    .field{margin-bottom:12px}
    .field input{width:100%;padding:12px 18px;background:rgba(255,255,255,.09);border:1px solid rgba(255,255,255,.18);border-radius:10px;font-size:14px;font-family:'DM Sans',sans-serif;color:#fff;outline:none;transition:border-color .2s,background .2s}
    .field input::placeholder{color:rgba(255,255,255,.35)}
    .field input:focus{border-color:rgba(147,197,253,.6);background:rgba(255,255,255,.13)}
    .btn-signup{width:100%;padding:13px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:15px;font-weight:600;font-family:'DM Sans',sans-serif;cursor:pointer;margin-top:4px;transition:transform .15s,box-shadow .15s;box-shadow:0 4px 20px rgba(37,99,235,.45)}
    .btn-signup:hover{transform:translateY(-1px);box-shadow:0 8px 28px rgba(37,99,235,.55)}
    .login-link{text-align:center;margin-top:14px;font-size:13px;color:rgba(255,255,255,.5)}
    .login-link a{color:rgba(147,197,253,.9);text-decoration:none;font-weight:500}
  </style>
</head>
<body>
  <div class="bg"></div>
  <div class="orb orb1"></div><div class="orb orb2"></div>

  <svg class="mountains" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
    <path d="M0 700 L180 480 L360 580 L540 400 L720 520 L900 380 L1080 500 L1260 430 L1440 560 L1440 900 L0 900Z" fill="rgba(30,60,100,0.55)"/>
    <path d="M0 750 L160 580 L320 650 L520 500 L680 600 L860 480 L1020 580 L1200 510 L1440 620 L1440 900 L0 900Z" fill="rgba(20,45,80,0.65)"/>
    <path d="M0 820 L200 660 L400 720 L600 600 L800 680 L1000 590 L1200 660 L1440 700 L1440 900 L0 900Z" fill="rgba(10,30,60,0.75)"/>
  </svg>

  <nav class="navbar">
    <a class="nav-logo" href="index.php"><div class="icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:18px;height:18px"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>SwiftRide</a>
    <div class="nav-links">
      <a href="index.php">Home</a><a href="search.php">Routes</a>
      <a href="login.php" class="nav-join">Login</a>
    </div>
  </nav>

  <div class="page">
    <div class="glass-card">
      <div class="left-panel">
        <p class="tagline">Join <span>SwiftRide</span><br>Book Smarter,<br>Travel Better</p>
        <p class="tagline-sub">Create a free account and start booking bus tickets across Kenya in minutes.</p>
        <div class="features">
          <div class="feature-item"><div class="feature-dot"></div><span>Free to join — no hidden fees</span></div>
          <div class="feature-item"><div class="feature-dot"></div><span>Choose your favourite seat every time</span></div>
          <div class="feature-item"><div class="feature-dot"></div><span>Track all your bookings in one place</span></div>
          <div class="feature-item"><div class="feature-dot"></div><span>Secure M-Pesa payment, always</span></div>
        </div>
      </div>
      <div class="right-panel">
        <h2 class="form-title">Create Account</h2>
        <?php if ($error): ?><div class="error-box">Warning:️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?>
          <div class="success-box">Done: <?= $success ?> <a href="login.php" style="color:#86efac;font-weight:600">Login →</a></div>
        <?php else: ?>
        <form method="POST">
          <?= csrf_field() ?>
          <div class="field"><input type="text" name="name" placeholder="Full Name" value="<?= htmlspecialchars($_POST['name']??'') ?>" required></div>
          <div class="field"><input type="email" name="email" placeholder="Email Address" value="<?= htmlspecialchars($_POST['email']??'') ?>" required></div>
          <div class="field"><input type="tel" name="phone" placeholder="Phone Number (07XX)" value="<?= htmlspecialchars($_POST['phone']??'') ?>"></div>
          <div class="field"><input type="password" name="password" placeholder="Password (min 8, one capital, one number)" required></div>
          <div class="field"><input type="password" name="confirm_password" placeholder="Confirm Password" required></div>
          <button type="submit" class="btn-signup">Create Account →</button>
        </form>
        <?php endif; ?>
        <p class="login-link">Already have an account? <a href="login.php">Sign in</a></p>
      </div>
    </div>
  </div>
</body>
</html>
