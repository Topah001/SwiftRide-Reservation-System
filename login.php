<?php
include('config/db.php');
if (isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ① CSRF
    csrf_verify();

    // ② Rate limit: 5 failed attempts per IP per 15 minutes
    if (!rate_limit_check($conn, 'user_login', 5, 900)) {
        $wait  = rate_limit_wait($conn, 'user_login', 900);
        $mins  = max(1, (int)ceil($wait / 60));
        $error = "Too many failed login attempts. Please try again in {$mins} minute(s).";
        security_log_event($conn, 'login_blocked', null, "ip=" . get_client_ip());
    } else {
        // ③ Validate & sanitize
        $email = safe_email($_POST['email'] ?? '');
        $plain = $_POST['password'] ?? '';

        if (!$email || !$plain) {
            $error = "Please enter your email and password.";
        } else {
            // ④ Prepared statement — no raw interpolation
            $stmt = $conn->prepare(
                "SELECT id, name, email, password, blocked FROM users WHERE email = ? LIMIT 1"
            );
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user   = $result->fetch_assoc();
            $stmt->close();

            if ($user && (int)$user['blocked'] === 1) {
                $error = "Your account has been suspended. Contact support.";
                security_log_event($conn, 'login_blocked_account', $user['id'], "email=$email");
            } elseif ($user && verify_password($conn, $plain, $user['password'], 'users', $user['id'])) {
                // ⑤ Successful login — regenerate session ID to prevent fixation
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['_created']   = time();
                security_log_event($conn, 'login_success', $user['id'], "email=$email");

                $redirect = filter_var($_GET['redirect'] ?? 'index.php', FILTER_SANITIZE_URL);
                // Only allow relative redirects
                if (!preg_match('/^(?!\/\/)[a-zA-Z0-9_\-\/\.?=&]+$/', $redirect)) {
                    $redirect = 'index.php';
                }
                header("Location: $redirect");
                exit;
            } else {
                // ⑥ Failed — record attempt
                rate_limit_record($conn, 'user_login', $email);
                security_log_event($conn, 'login_failed', null, "email=$email");
                // Constant-time delay to prevent timing attacks
                usleep(random_int(100000, 300000));
                $error = "Invalid email or password. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign In — SwiftRide</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; font-family: 'DM Sans', sans-serif; overflow: hidden; }

    /* ── KENYA FLAG TOP STRIPE ── */
    .ke-bar { position: fixed; top: 0; left: 0; right: 0; height: 3px; display: flex; z-index: 1000; }
    .ke-bar span { flex: 1; }
    .ke-bar .k { background: #000; }
    .ke-bar .r { background: #bb0000; }
    .ke-bar .g { background: #006600; }

    /* ── LAYOUT: Full-screen 2-column ── */
    .page { display: flex; height: 100vh; overflow: hidden; }

    /* ── LEFT: rotating Kenyan imagery ── */
    .left-panel {
      flex: 1; position: relative; overflow: hidden;
      display: flex; flex-direction: column;
    }

    .bg-slideshow {
      position: absolute; inset: 0;
      animation: kenSlide 24s ease-in-out infinite;
    }

    .bg-img {
      position: absolute; inset: 0;
      background-size: cover; background-position: center;
      opacity: 0; transition: opacity 1.5s ease;
      animation: imgCycle 24s ease-in-out infinite;
    }

    .bg-img:nth-child(1) { animation-delay: 0s;   background-image: url('https://images.unsplash.com/photo-1611348586804-61bf6c080437?w=1200&q=85'); }
    .bg-img:nth-child(2) { animation-delay: 6s;   background-image: url('https://images.unsplash.com/photo-1589825743521-2ce7d9cf9d96?w=1200&q=85'); }
    .bg-img:nth-child(3) { animation-delay: 12s;  background-image: url('https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1200&q=85'); }
    .bg-img:nth-child(4) { animation-delay: 18s;  background-image: url('https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=1200&q=85'); }

    @keyframes imgCycle {
      0%,100% { opacity: 0; transform: scale(1.05); }
      8%, 92%  { opacity: 1; transform: scale(1); }
    }

    .left-overlay {
      position: absolute; inset: 0; z-index: 2;
      background: linear-gradient(
        135deg,
        rgba(8,12,24,0.88) 0%,
        rgba(15,30,65,0.75) 50%,
        rgba(8,12,24,0.80) 100%
      );
    }

    .left-content {
      position: relative; z-index: 3;
      padding: 48px; flex: 1;
      display: flex; flex-direction: column;
      justify-content: space-between;
    }

    .left-logo {
      display: flex; align-items: center; gap: 12px;
      text-decoration: none;
    }

    .logo-icon-box {
      width: 42px; height: 42px; border-radius: 12px;
      background: linear-gradient(135deg, #3b82f6, #6366f1);
      display: flex; align-items: center; justify-content: center;
      font-size: 20px;
      box-shadow: 0 0 24px rgba(59,130,246,0.4);
    }

    .logo-wordmark {
      font-family: 'Poppins', sans-serif;
      font-size: 22px; font-weight: 800; color: #fff;
      letter-spacing: -0.3px;
    }
    .logo-wordmark span { color: #60a5fa; }

    .left-hero { margin-top: auto; }

    .left-tag {
      display: inline-flex; align-items: center; gap: 8px;
      padding: 6px 14px; border-radius: 50px;
      background: rgba(59,130,246,0.15);
      border: 1px solid rgba(59,130,246,0.3);
      font-size: 11px; font-weight: 600; color: #93c5fd;
      letter-spacing: 1.5px; text-transform: uppercase;
      margin-bottom: 20px;
    }

    .left-tag .dot {
      width: 7px; height: 7px; border-radius: 50%;
      background: #22c55e;
      box-shadow: 0 0 8px #22c55e;
      animation: blink 2s infinite;
    }
    @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

    .left-h1 {
      font-family: 'Poppins', sans-serif;
      font-size: clamp(32px, 3.5vw, 52px);
      font-weight: 800; color: #fff; line-height: 1.1;
      letter-spacing: -1px; margin-bottom: 16px;
    }
    .left-h1 em { color: #60a5fa; font-style: normal; }

    .left-sub {
      font-size: 15px; color: rgba(255,255,255,0.5);
      line-height: 1.7; max-width: 420px;
      margin-bottom: 32px;
    }

    .left-stats {
      display: flex; gap: 32px; flex-wrap: wrap;
    }

    .left-stat { border-left: 2px solid rgba(59,130,246,0.5); padding-left: 14px; }
    .left-stat-num {
      font-family: 'Poppins', sans-serif;
      font-size: 24px; font-weight: 800; color: #fff;
    }
    .left-stat-lbl { font-size: 11px; color: rgba(255,255,255,0.4); margin-top: 2px; }

    .left-caption {
      font-size: 12px; color: rgba(255,255,255,0.25);
      letter-spacing: 0.5px;
    }

    /* ── RIGHT: Login form ── */
    .right-panel {
      width: 480px; min-width: 480px;
      background: #fafbff;
      display: flex; flex-direction: column;
      justify-content: center;
      padding: 56px 52px;
      position: relative; overflow-y: auto;
    }

    /* Subtle top accent line */
    .right-panel::before {
      content: '';
      position: absolute; top: 0; left: 0; right: 0; height: 3px;
      background: linear-gradient(90deg, #3b82f6, #6366f1, #3b82f6);
    }

    .form-header { margin-bottom: 36px; }

    .form-greeting {
      font-size: 12px; font-weight: 700;
      text-transform: uppercase; letter-spacing: 2px;
      color: #3b82f6; margin-bottom: 8px;
    }

    .form-title {
      font-family: 'Poppins', sans-serif;
      font-size: 28px; font-weight: 800; color: #0f172a;
      line-height: 1.2; margin-bottom: 6px;
    }

    .form-sub { font-size: 14px; color: #64748b; }

    /* Error box */
    .err-box {
      background: #fff5f5;
      border: 1px solid #fecaca;
      border-left: 3px solid #ef4444;
      border-radius: 8px;
      padding: 12px 14px;
      font-size: 13px; color: #b91c1c;
      margin-bottom: 20px;
      display: flex; align-items: center; gap: 8px;
    }

    /* Inputs */
    .field { margin-bottom: 18px; }

    .field-label {
      display: block; font-size: 11px; font-weight: 700;
      text-transform: uppercase; letter-spacing: 1px;
      color: #64748b; margin-bottom: 7px;
    }

    .field-wrap { position: relative; }

    .field-icon {
      position: absolute; left: 14px; top: 50%; transform: translateY(-50%);
      color: #94a3b8; pointer-events: none;
      display: flex; align-items: center;
    }

    .field-input {
      width: 100%; padding: 13px 14px 13px 42px;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      font-size: 14px; color: #0f172a;
      font-family: 'DM Sans', sans-serif;
      background: #fff;
      outline: none;
      transition: all 0.22s ease;
    }

    .field-input:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 4px rgba(59,130,246,0.1);
    }
    .field-input:focus + .field-focus-line { width: 100%; }
    .field-input::placeholder { color: #cbd5e1; }

    /* Password toggle */
    .toggle-pw {
      position: absolute; right: 14px; top: 50%;
      transform: translateY(-50%);
      background: none; border: none; cursor: pointer;
      color: #94a3b8; padding: 4px;
      transition: color 0.2s;
    }
    .toggle-pw:hover { color: #3b82f6; }

    /* Remember me */
    .form-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .checkbox-wrap { display: flex; align-items: center; gap: 8px; }
    .checkbox-wrap input[type="checkbox"] { width: 15px; height: 15px; accent-color: #3b82f6; cursor: pointer; }
    .checkbox-wrap label { font-size: 13px; color: #64748b; cursor: pointer; }
    .forgot-link { font-size: 13px; color: #3b82f6; text-decoration: none; font-weight: 500; transition: color 0.2s; }
    .forgot-link:hover { color: #1d4ed8; }

    /* ── CTA BUTTON ── premium animated */
    .btn-signin {
      width: 100%;
      padding: 15px 24px;
      border-radius: 12px;
      border: none;
      font-family: 'Poppins', sans-serif;
      font-size: 15px; font-weight: 700;
      color: #fff; cursor: pointer;
      position: relative; overflow: hidden;
      background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
      box-shadow: 0 8px 24px rgba(37,99,235,0.4);
      transition: all 0.3s cubic-bezier(.4,0,.2,1);
      letter-spacing: 0.3px;
    }

    .btn-signin::before {
      content: '';
      position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
      transition: left 0.5s ease;
    }
    .btn-signin:hover { transform: translateY(-2px); box-shadow: 0 12px 32px rgba(37,99,235,0.5); }
    .btn-signin:hover::before { left: 100%; }
    .btn-signin:active { transform: translateY(0); box-shadow: 0 4px 12px rgba(37,99,235,0.3); }

    .btn-signin .btn-arrow {
      display: inline-flex; align-items: center; gap: 8px;
      transition: gap 0.2s;
    }
    .btn-signin:hover .btn-arrow { gap: 12px; }

    /* Divider */
    .or-divider {
      display: flex; align-items: center; gap: 12px;
      margin: 22px 0; font-size: 12px; color: #94a3b8; font-weight: 500;
    }
    .or-divider::before, .or-divider::after {
      content: ''; flex: 1; height: 1px; background: #e2e8f0;
    }

    /* Social buttons */
    .social-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 24px; }

    .btn-social {
      padding: 11px 16px; border-radius: 10px;
      border: 1.5px solid #e2e8f0;
      background: #fff; color: #334155;
      font-size: 13px; font-weight: 600;
      font-family: 'DM Sans', sans-serif;
      cursor: pointer; text-decoration: none;
      display: flex; align-items: center; justify-content: center; gap: 8px;
      transition: all 0.22s ease;
    }
    .btn-social:hover {
      border-color: #3b82f6;
      background: #f0f7ff;
      color: #1d4ed8;
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(59,130,246,0.15);
    }

    .btn-social svg { width: 18px; height: 18px; flex-shrink: 0; }

    /* Register link */
    .register-prompt {
      text-align: center; font-size: 13px; color: #64748b;
      padding-top: 18px; border-top: 1px solid #f1f5f9;
    }
    .register-prompt a {
      color: #3b82f6; font-weight: 600; text-decoration: none; transition: color 0.2s;
    }
    .register-prompt a:hover { color: #1d4ed8; }

    /* Mobile fallback */
    @media (max-width: 768px) {
      .left-panel { display: none; }
      .right-panel { width: 100%; min-width: unset; padding: 40px 28px; }
    }
  </style>
</head>
<body>

<div class="ke-bar"><span class="k"></span><span class="r"></span><span class="g"></span></div>

<div class="page">

  <!-- ══ LEFT PANEL: Kenyan imagery ══ -->
  <div class="left-panel">
    <!-- Rotating background images -->
    <div class="bg-img"></div><!-- uses :nth-child(1) bg -->
    <div class="bg-img" style="animation-delay:6s;  background-image:url('https://images.unsplash.com/photo-1589825743521-2ce7d9cf9d96?w=1200&q=85')"></div>
    <div class="bg-img" style="animation-delay:12s; background-image:url('https://images.unsplash.com/photo-1547471080-7cc2caa01a7e?w=1200&q=85')"></div>
    <div class="bg-img" style="animation-delay:18s; background-image:url('https://images.unsplash.com/photo-1516026672322-bc52d61a55d5?w=1200&q=85')"></div>
    <div class="left-overlay"></div>
    <div class="left-content">
      <!-- Logo -->
      <a href="index.php" class="left-logo">
        <div class="logo-icon-box"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:18px;height:18px"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
        <span class="logo-wordmark">Safiri<span>Kenya</span></span>
      </a>

      <!-- Hero copy -->
      <div class="left-hero">
        <div class="left-tag"><span class="dot"></span>LIVE BOOKING AVAILABLE</div>
        <h1 class="left-h1">Travel <em>Smarter</em><br>Across Kenya</h1>
        <p class="left-sub">
          Book your next trip from Nairobi to Mombasa, Kisumu, Embu and 40+ destinations. Interactive seat map. M-Pesa payment. Instant e-ticket.
        </p>
        <div class="left-stats">
          <div class="left-stat">
            <div class="left-stat-num">40+</div>
            <div class="left-stat-lbl">Routes</div>
          </div>
          <div class="left-stat">
            <div class="left-stat-num">500+</div>
            <div class="left-stat-lbl">Daily Passengers</div>
          </div>
          <div class="left-stat">
            <div class="left-stat-num">47</div>
            <div class="left-stat-lbl">Counties Served</div>
          </div>
        </div>
      </div>

      <p class="left-caption"> SwiftRide — by TechCentric Group, University of Embu</p>
    </div>
  </div>

  <!-- ══ RIGHT PANEL: Form ══ -->
  <div class="right-panel">

    <!-- Mobile logo (hidden on desktop) -->
    <div style="display:none;margin-bottom:32px;" class="mobile-logo">
      <a href="index.php" style="display:flex;align-items:center;gap:10px;text-decoration:none;">
        <div style="width:36px;height:36px;border-radius:10px;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;font-size:18px;">SwiftRide</div>
        <span style="font-family:'Poppins',sans-serif;font-size:20px;font-weight:800;color:#0f172a;">Safiri<span style="color:#3b82f6;">Kenya</span></span>
      </a>
    </div>

    <div class="form-header">
      <div class="form-greeting">Welcome back</div>
      <div class="form-title">Sign in to your account</div>
      <div class="form-sub">Continue your journey across Kenya</div>
    </div>

    <?php if ($error): ?>
    <div class="err-box">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <?= csrf_field() ?>
      <!-- Email -->
      <div class="field">
        <label class="field-label">Email Address</label>
        <div class="field-wrap">
          <span class="field-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          </span>
          <input class="field-input" type="email" name="email" placeholder="you@email.com"
            value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autocomplete="email">
        </div>
      </div>

      <!-- Password -->
      <div class="field">
        <label class="field-label">Password</label>
        <div class="field-wrap">
          <span class="field-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
          <input class="field-input" type="password" name="password" id="pwField"
            placeholder="Your password" required autocomplete="current-password">
          <button type="button" class="toggle-pw" onclick="togglePw()" title="Show/hide password">
            <svg id="eyeIcon" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <!-- Remember + forgot -->
      <div class="form-row">
        <div class="checkbox-wrap">
          <input type="checkbox" id="remember" name="remember">
          <label for="remember">Remember me</label>
        </div>
        <a href="#" class="forgot-link">Forgot password?</a>
      </div>

      <!-- Sign In button -->
      <button type="submit" class="btn-signin">
        <span class="btn-arrow">
          Sign In
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
        </span>
      </button>
    </form>

    <div class="or-divider">or continue with</div>

    <div class="social-row">
      <button class="btn-social" onclick="alert('Google login coming soon')">
        <svg viewBox="0 0 24 24" fill="none"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
        Google
      </button>
      <button class="btn-social" onclick="alert('Facebook login coming soon')">
        <svg viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
        Facebook
      </button>
    </div>

    <div class="register-prompt">
      Don't have an account? <a href="register.php">Create one free →</a>
    </div>
  </div>
</div>

<script>
function togglePw() {
  const f = document.getElementById('pwField');
  const icon = document.getElementById('eyeIcon');
  if (f.type === 'password') {
    f.type = 'text';
    icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';
  } else {
    f.type = 'password';
    icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
  }
}

// Button loading state
document.getElementById('loginForm').addEventListener('submit', function() {
  const btn = this.querySelector('.btn-signin');
  btn.innerHTML = '<span style="display:flex;align-items:center;gap:8px;justify-content:center"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="animation:spin .8s linear infinite"><line x1="12" y1="2" x2="12" y2="6"/><line x1="12" y1="18" x2="12" y2="22"/><line x1="4.93" y1="4.93" x2="7.76" y2="7.76"/><line x1="16.24" y1="16.24" x2="19.07" y2="19.07"/><line x1="2" y1="12" x2="6" y2="12"/><line x1="18" y1="12" x2="22" y2="12"/><line x1="4.93" y1="19.07" x2="7.76" y2="16.24"/><line x1="16.24" y1="7.76" x2="19.07" y2="4.93"/></svg> Signing in…</span>';
  btn.style.opacity = '0.85';
});
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
@media(max-width:768px){.mobile-logo{display:flex!important}}
</style>
</body>
</html>
