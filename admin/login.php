<?php
include('../config/db.php');
if (isset($_SESSION['admin_id'])) { header("Location: dashboard.php"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (!rate_limit_check($conn, 'admin_login', 5, 900)) {
        $wait  = rate_limit_wait($conn, 'admin_login', 900);
        $error = "Too many attempts. Try again in " . max(1, (int)ceil($wait/60)) . " min.";
        security_log_event($conn, 'admin_login_blocked', null, "ip=" . get_client_ip());
    } else {
        $username = safe_str($_POST['username'] ?? '', 50);
        $plain    = $_POST['password'] ?? '';

        if (!$username || !$plain) {
            $error = "Please enter username and password.";
        } else {
            $stmt = $conn->prepare("SELECT id, username, password FROM admin WHERE username = ? LIMIT 1");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($admin && verify_password($conn, $plain, $admin['password'], 'admin', $admin['id'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id']   = $admin['id'];
                $_SESSION['default_password'] = ($_POST['password'] ?? '') === 'admin123';
                $_SESSION['admin_name'] = $admin['username'];
                $_SESSION['_created']   = time();
                security_log_event($conn, 'admin_login_success', $admin['id'], "user=$username");
                header("Location: dashboard.php"); exit;
            } else {
                rate_limit_record($conn, 'admin_login', $username);
                security_log_event($conn, 'admin_login_failed', null, "user=$username");
                usleep(random_int(200000, 500000));
                $error = "Invalid username or password.";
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
  <title>Admin Login — SwiftRide</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%;font-family:'Plus Jakarta Sans',sans-serif;background:#080d14;color:#e2e8f0;display:flex;align-items:center;justify-content:center;min-height:100vh;overflow:hidden}

    /* Dot grid */
    body::before{content:'';position:fixed;inset:0;background-image:radial-gradient(rgba(255,255,255,0.04) 1px,transparent 1px);background-size:28px 28px;pointer-events:none}

    /* Animated glow blobs */
    .blob{position:fixed;border-radius:50%;pointer-events:none;filter:blur(80px)}
    .b1{width:600px;height:600px;background:radial-gradient(circle,rgba(37,99,235,.12) 0%,transparent 70%);top:-200px;left:-200px;animation:float 14s ease-in-out infinite alternate}
    .b2{width:500px;height:500px;background:radial-gradient(circle,rgba(99,102,241,.10) 0%,transparent 70%);bottom:-100px;right:-100px;animation:float 10s ease-in-out infinite alternate-reverse}
    @keyframes float{from{transform:translate(0,0)}to{transform:translate(40px,30px)}}

    /* Kenya stripe at top */
    .ke-stripe{position:fixed;top:0;left:0;right:0;height:3px;display:flex;z-index:100}
    .ke-stripe span{flex:1}
    .ks1{background:#000}.ks2{background:#bb0000}.ks3{background:#006600}

    .card{
      position:relative;z-index:10;width:100%;max-width:430px;
      background:#0d1117;
      border:1px solid rgba(255,255,255,0.07);
      border-radius:20px;padding:48px;
      box-shadow:0 32px 80px rgba(0,0,0,0.6);
      animation:up .5s cubic-bezier(.22,.68,0,1.2) both
    }
    @keyframes up{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:translateY(0)}}

    .logo{display:flex;align-items:center;gap:12px;margin-bottom:36px}
    .logo-icon{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#6366f1);display:flex;align-items:center;justify-content:center;font-size:22px;box-shadow:0 0 20px rgba(59,130,246,.25)}
    .logo-text{font-size:22px;font-weight:800;color:#fff}
    .logo-text span{color:#60a5fa}
    .logo-badge{margin-left:auto;font-family:'JetBrains Mono',monospace;font-size:9px;padding:3px 9px;border-radius:20px;background:rgba(59,130,246,.12);border:1px solid rgba(59,130,246,.2);color:#93c5fd;letter-spacing:1.5px}

    h2{font-size:22px;font-weight:800;color:#fff;margin-bottom:6px}
    .subtitle{font-size:13px;color:#64748b;margin-bottom:28px}

    .error{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.25);border-radius:10px;padding:12px 16px;font-size:13px;color:#fca5a5;margin-bottom:20px;display:flex;align-items:center;gap:8px}

    .field{margin-bottom:16px}
    .field label{display:block;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:8px;font-family:'JetBrains Mono',monospace}
    .field input{width:100%;padding:12px 15px;background:#111827;border:1px solid rgba(255,255,255,.09);border-radius:10px;font-size:14px;color:#e2e8f0;font-family:'Plus Jakarta Sans',sans-serif;outline:none;transition:all .2s}
    .field input:focus{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.1)}
    .field input::placeholder{color:#334155}

    .btn{width:100%;padding:14px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;font-family:'Plus Jakarta Sans',sans-serif;cursor:pointer;transition:all .2s;box-shadow:0 4px 16px rgba(37,99,235,.35);margin-top:4px;letter-spacing:.3px}
    .btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(37,99,235,.45)}
    .btn:active{transform:translateY(0)}

    .help{text-align:center;margin-top:22px;font-size:12px;color:#334155}
    .help code{background:#1a2235;padding:2px 8px;border-radius:5px;font-family:'JetBrains Mono',monospace;color:#64748b}

    .back-link{display:flex;align-items:center;justify-content:center;gap:6px;margin-top:18px;font-size:13px;color:#334155;text-decoration:none;transition:color .2s}
    .back-link:hover{color:#64748b}
  </style>
</head>
<body>
  <div class="ke-stripe"><span class="ks1"></span><span class="ks2"></span><span class="ks3"></span></div>
  <div class="blob b1"></div>
  <div class="blob b2"></div>

  <div class="card">
    <div class="logo">
      <div class="logo-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px;color:#fff"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
      <span class="logo-text">Swift<span>Ride</span></span>
      <span class="logo-badge">ADMIN</span>
    </div>

    <h2>Welcome back</h2>
    <p class="subtitle">Sign in to the administration panel</p>

    <?php if ($error): ?>
    <div class="error">Warning: <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <?= csrf_field() ?>
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" placeholder="Username" autocomplete="username" required>
      </div>
      <div class="field">
        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn">Sign In to Dashboard →</button>
    </form>

    <a href="../index.php" class="back-link">← Back to main site</a>
  </div>
</body>
</html>
