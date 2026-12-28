<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

// ── IDOR check: booking must belong to logged-in user
$booking_id = safe_int($_GET['booking'] ?? 0, 1);
$uid        = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT bk.*, r.origin, r.destination, r.departure_time, r.arrival_time, r.price,
           b.bus_name, b.bus_number, u.name user_name, u.email user_email
    FROM bookings bk
    JOIN routes r ON bk.route_id = r.id
    JOIN buses b  ON r.bus_id    = b.id
    JOIN users u  ON bk.user_id  = u.id
    WHERE bk.id = ? AND bk.user_id = ? LIMIT 1
");
$stmt->bind_param('ii', $booking_id, $uid);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    security_log_event($conn, 'idor_attempt', $uid, "payment booking_id=$booking_id");
    header("Location: my_bookings.php"); exit;
}

// Only a pending booking can be paid (not a cancelled or already paid one)
if ($booking['status'] !== 'pending') {
    header("Location: " . ($booking['status'] === 'confirmed' ? "confirmation.php?booking=$booking_id" : "my_bookings.php")); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // ── Rate limit: 10 payment attempts per IP per hour
    if (!rate_limit_check($conn, 'payment', 10, 3600)) {
        $error = "Too many payment attempts. Please try again later.";
    } else {
        $phone      = trim($_POST['phone'] ?? '');
        $mpesa_code = strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim($_POST['mpesa_code'] ?? '')));

        if (!$phone || !$mpesa_code) {
            $error = "Please enter both phone number and M-Pesa code.";
        } elseif (!preg_match('/^(07|01)\d{8}$/', $phone)) {
            $error = "Invalid phone number. Enter a valid Kenyan number (07XX or 01XX).";
        } elseif (strlen($mpesa_code) < 8 || strlen($mpesa_code) > 15) {
            $error = "Invalid M-Pesa code. Codes are 8–15 characters.";
        } else {
            $amount = (float)$booking['price'];

            // Save payment (prepared)
            $stmt2 = $conn->prepare("INSERT INTO payments (booking_id, amount, phone_number, mpesa_code, payment_status) VALUES (?, ?, ?, ?, 'completed')");
            $stmt2->bind_param('idss', $booking_id, $amount, $phone, $mpesa_code);
            $stmt2->execute();
            $stmt2->close();

            // Confirm booking (prepared)
            $stmt3 = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND user_id = ?");
            $stmt3->bind_param('ii', $booking_id, $uid);
            $stmt3->execute();
            $stmt3->close();

            rate_limit_record($conn, 'payment');
            security_log_event($conn, 'payment_completed', $uid, "booking=$booking_id amount=$amount mpesa=$mpesa_code");

            // ── Send booking confirmation email
            $ref = 'SK' . strtoupper(substr(md5($booking_id . $uid), 0, 8));
            email_send_booking_confirmation(
                $booking['user_email'],
                $booking['user_name'],
                $booking['origin'],
                $booking['destination'],
                date('H:i', strtotime($booking['departure_time'])),
                $booking['bus_name'],
                $booking['bus_number'],
                (int)$booking['seat_number'],
                $ref,
                $amount,
                $mpesa_code,
                date('d M Y', strtotime($booking['booking_date']))
            );

            header("Location: confirmation.php?booking=$booking_id"); exit;
        }
    }
}

$dep = date('H:i', strtotime($booking['departure_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide <span>Bus</span>Pesa</a>
  <div class="nav-links">
    <a href="logout.php" class="btn-nav">Logout</a>
  </div>
</nav>

<div class="container" style="max-width:680px">
  <!-- Progress Steps -->
  <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:40px">
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">&#10003;</div>
      <span style="font-size:12px;color:var(--success)">Select</span>
    </div>
    <div style="height:2px;width:80px;background:var(--success)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">&#10003;</div>
      <span style="font-size:12px;color:var(--success)">Confirm</span>
    </div>
    <div style="height:2px;width:80px;background:var(--success)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">3</div>
      <span style="font-size:12px;color:var(--primary);font-weight:600">Pay</span>
    </div>
    <div style="height:2px;width:80px;background:var(--border)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:#e0e0e0;color:var(--muted);display:flex;align-items:center;justify-content:center;font-weight:700">4</div>
      <span style="font-size:12px;color:var(--muted)">Ticket</span>
    </div>
  </div>

  <h2 class="page-title">M-Pesa Payment</h2>
  <p class="page-subtitle">Complete your payment to receive your ticket</p>

  <?php if ($error): ?>
  <div class="alert alert-error mb-4">Warning:️ <?= $error ?></div>
  <?php endif; ?>

  <!-- M-Pesa Instructions -->
  <div class="mpesa-card mb-4">
    <div class="mpesa-logo">M-PESA</div>
    <p style="color:var(--muted);font-size:14px;margin-bottom:16px">Send payment to the following Paybill:</p>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;text-align:center">
      <div>
        <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Paybill Number</div>
        <div class="mpesa-number">123456</div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Account Number</div>
        <div class="mpesa-number">BK<?= str_pad($booking_id, 5, '0', STR_PAD_LEFT) ?></div>
      </div>
    </div>
    <div style="margin-top:20px;padding:16px;background:white;border-radius:10px">
      <div style="font-size:13px;color:var(--muted)">Amount to Pay</div>
      <div style="font-size:32px;font-weight:800;color:#00a651">KES <?= number_format($booking['price']) ?></div>
    </div>

    <div style="text-align:left;margin-top:16px;font-size:13px;color:var(--muted)">
      <p style="margin-bottom:8px"><strong style="color:var(--dark)">How to Pay via M-Pesa:</strong></p>
      <p>1. Go to M-Pesa → Lipa na M-Pesa → Pay Bill</p>
      <p>2. Enter Business No: <strong style="color:#00a651">123456</strong></p>
      <p>3. Enter Account No: <strong style="color:#00a651">BK<?= str_pad($booking_id, 5, '0', STR_PAD_LEFT) ?></strong></p>
      <p>4. Enter Amount: <strong style="color:#00a651">KES <?= number_format($booking['price']) ?></strong></p>
      <p>5. Enter PIN and confirm</p>
      <p>6. You'll receive an SMS with a confirmation code</p>
    </div>
  </div>

  <!-- Payment Form -->
  <div class="card">
    <h3 style="color:var(--primary);margin-bottom:20px;font-size:18px">Enter Payment Confirmation</h3>
    <form method="POST" class="auth-form">
      <?= csrf_field() ?>
      <div class="form-group">
        <label>M-Pesa Phone Number</label>
        <input type="tel" name="phone" placeholder="0712345678" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label>M-Pesa Confirmation Code</label>
        <input type="text" name="mpesa_code" placeholder="e.g. QGH7JK3LP2" value="<?= htmlspecialchars($_POST['mpesa_code'] ?? '') ?>" style="text-transform:uppercase" required>
        <small style="color:var(--muted);font-size:12px">The code from your M-Pesa SMS confirmation message</small>
      </div>

      <!-- Booking Summary -->
      <div style="background:#f8f9ff;border-radius:10px;padding:16px;font-size:14px">
        <div style="display:flex;justify-content:space-between;margin-bottom:8px">
          <span style="color:var(--muted)">Route</span>
          <span style="font-weight:600"><?= $booking['origin'] ?> → <?= $booking['destination'] ?></span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:8px">
          <span style="color:var(--muted)">Seat</span>
          <span style="font-weight:600">Seat <?= $booking['seat_number'] ?></span>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span style="color:var(--muted)">Amount</span>
          <span style="font-weight:700;color:var(--accent)">KES <?= number_format($booking['price']) ?></span>
        </div>
      </div>

      <button type="submit" class="btn btn-success btn-full btn-lg">Done: Confirm Payment</button>
    </form>
  </div>
</div>
</body>
</html>
