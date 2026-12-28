<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

// ── Sanitize GET inputs
$route_id = safe_int($_GET['route'] ?? 0, 1);
$seat_num = safe_int($_GET['seat']  ?? 0, 1, 65);
$date     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');

// ── Load route via prepared statement (no raw interpolation)
$stmt = $conn->prepare("SELECT r.*, b.bus_name, b.bus_number, b.bus_type, b.total_seats FROM routes r JOIN buses b ON r.bus_id = b.id WHERE r.id = ? LIMIT 1");
$stmt->bind_param('i', $route_id);
$stmt->execute();
$route = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$route || !$seat_num || $seat_num > (int)$route['total_seats']) {
    header("Location: search.php"); exit;
}

// ── Check seat availability (prepared)
$stmt2 = $conn->prepare("SELECT id FROM bookings WHERE route_id = ? AND seat_number = ? AND status != 'cancelled' LIMIT 1");
$stmt2->bind_param('ii', $route_id, $seat_num);
$stmt2->execute();
$stmt2->store_result();
if ($stmt2->num_rows > 0) {
    $stmt2->close();
    header("Location: seats.php?route=$route_id&date=$date&error=seat_taken"); exit;
}
$stmt2->close();

$dep = date('H:i', strtotime($route['departure_time']));
$arr = date('H:i', strtotime($route['arrival_time']));

// ── Process booking on POST
$booking_id = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    csrf_verify();

    $user_id = (int)$_SESSION['user_id'];
    $price   = (float)$route['price'];

    // Lock the route, then double-check the seat, so two people cannot take the same one
    $conn->begin_transaction();
    $conn->query("SELECT id FROM routes WHERE id=$route_id FOR UPDATE");
    $taken = $conn->query("SELECT id FROM bookings WHERE route_id=$route_id AND seat_number=$seat_num AND status != 'cancelled' LIMIT 1");
    if (!$taken || $taken->num_rows > 0) {
        $conn->rollback();
        header("Location: seats.php?route=$route_id&date=$date&error=seat_taken"); exit;
    }

    $stmt3 = $conn->prepare("INSERT INTO bookings (user_id, route_id, seat_number, total_price, status) VALUES (?, ?, ?, ?, 'pending')");
    $stmt3->bind_param('iiid', $user_id, $route_id, $seat_num, $price);
    if ($stmt3->execute()) {
        $booking_id = $stmt3->insert_id;
        $stmt3->close();
        $conn->commit();
        security_log_event($conn, 'booking_created', $user_id, "route=$route_id seat=$seat_num");
        header("Location: payment.php?booking=$booking_id"); exit;
    }
    $stmt3->close();
    $conn->rollback();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Confirm Booking - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide <span>Bus</span>Pesa</a>
  <div class="nav-links">
    <span style="color:rgba(255,255,255,0.6);font-size:13px">Hi, <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8', false) ?></span>
    <a href="logout.php" class="btn-nav">Logout</a>
  </div>
</nav>

<div class="container" style="max-width:680px">
  <!-- Progress Steps -->
  <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:40px">
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--success);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">&#10003;</div>
      <span style="font-size:12px;color:var(--success);font-weight:600">Select</span>
    </div>
    <div style="height:2px;width:80px;background:var(--success)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700">2</div>
      <span style="font-size:12px;color:var(--primary);font-weight:600">Confirm</span>
    </div>
    <div style="height:2px;width:80px;background:var(--border)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:#e0e0e0;color:var(--muted);display:flex;align-items:center;justify-content:center;font-weight:700">3</div>
      <span style="font-size:12px;color:var(--muted)">Pay</span>
    </div>
    <div style="height:2px;width:80px;background:var(--border)"></div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
      <div style="width:36px;height:36px;border-radius:50%;background:#e0e0e0;color:var(--muted);display:flex;align-items:center;justify-content:center;font-weight:700">4</div>
      <span style="font-size:12px;color:var(--muted)">Ticket</span>
    </div>
  </div>

  <h2 class="page-title">Confirm Your Booking</h2>
  <p class="page-subtitle">Please review your trip details before proceeding to payment</p>

  <!-- Trip Details -->
  <div class="card mb-4">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
      <div>
        <h3 style="font-size:20px;color:var(--primary)"><?= $route['bus_name'] ?></h3>
        <p style="color:var(--muted);font-size:14px"><?= $route['bus_number'] ?> &bull; <?= $route['bus_type'] ?></p>
      </div>
      <span class="badge badge-success">Seat <?= $seat_num ?></span>
    </div>

    <div style="display:flex;align-items:center;justify-content:space-between;padding:20px;background:#f8f9ff;border-radius:12px;margin-bottom:20px">
      <div style="text-align:center">
        <div style="font-size:28px;font-weight:800;color:var(--dark)"><?= $dep ?></div>
        <div style="font-size:16px;font-weight:600;color:var(--primary);margin-top:4px"><?= $route['origin'] ?></div>
        <div style="font-size:13px;color:var(--muted)"><?= date('d M Y', strtotime($date)) ?></div>
      </div>
      <div style="text-align:center;color:var(--muted)">
        <div style="font-size:24px">→</div>
        <div style="font-size:12px">Direct</div>
      </div>
      <div style="text-align:center">
        <div style="font-size:28px;font-weight:800;color:var(--dark)"><?= $arr ?></div>
        <div style="font-size:16px;font-weight:600;color:var(--primary);margin-top:4px"><?= $route['destination'] ?></div>
        <div style="font-size:13px;color:var(--muted)">Estimated arrival</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
      <div>
        <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Passenger</div>
        <div style="font-weight:600;margin-top:4px"><?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8', false) ?></div>
      </div>
      <div>
        <div style="font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:1px">Seat Number</div>
        <div style="font-weight:600;margin-top:4px">Seat <?= $seat_num ?></div>
      </div>
    </div>
  </div>

  <!-- Price Summary -->
  <div class="booking-summary mb-4">
    <h3>Payment Summary</h3>
    <div class="summary-row">
      <span>Base Fare</span>
      <span>KES <?= number_format($route['price']) ?></span>
    </div>
    <div class="summary-row">
      <span>Service Fee</span>
      <span>KES 0</span>
    </div>
    <div class="summary-row total">
      <span>Total Amount</span>
      <span>KES <?= number_format($route['price']) ?></span>
    </div>
  </div>

  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="confirm" value="1">
    <button type="submit" class="btn btn-primary btn-full btn-lg">Proceed to M-Pesa Payment →</button>
  </form>

  <div style="text-align:center;margin-top:16px">
    <a href="seats.php?route=<?= $route_id ?>&date=<?= $date ?>" style="color:var(--muted);font-size:14px;text-decoration:none">← Go back & change seat</a>
  </div>
</div>
</body>
</html>
