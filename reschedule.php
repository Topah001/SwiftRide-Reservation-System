<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$booking_id = safe_int($_GET['booking'] ?? 0, 1);
$uid        = (int)$_SESSION['user_id'];
release_unpaid_seats($conn);

$stmt = $conn->prepare("
    SELECT bk.*, r.origin, r.destination, r.departure_time, r.travel_date AS only_date, b.bus_name, b.total_seats
    FROM bookings bk
    JOIN routes r ON bk.route_id = r.id
    JOIN buses b  ON r.bus_id    = b.id
    WHERE bk.id = ? AND bk.user_id = ? AND bk.status = 'confirmed' LIMIT 1
");
$stmt->bind_param('ii', $booking_id, $uid);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) { header("Location: my_bookings.php"); exit; }
if (change_problem($conn, $booking)) { header("Location: my_bookings.php?msg=too_late"); exit; }

$route    = ['travel_date' => $booking['only_date'], 'departure_time' => $booking['departure_time']];
$route_id = (int)$booking['route_id'];
$date     = read_date($_POST['date'] ?? $_GET['date'] ?? $booking['travel_date']);
$error    = trip_problem($route, $date);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $seat = safe_int($_POST['seat'] ?? 0);
    if (!$error) {
        // Same lock as book.php, so two people cannot take one seat
        $conn->begin_transaction();
        $conn->query("SELECT id FROM routes WHERE id = $route_id FOR UPDATE");
        if ($seat < 1 || $seat > (int)$booking['total_seats'] || in_array($seat, taken_seats($conn, $route_id, $date, $booking_id), true)) {
            $error = 'That seat is not free. Please choose another one.';
            $conn->rollback();
        } else {
            $up = $conn->prepare("UPDATE bookings SET travel_date = ?, seat_number = ? WHERE id = ? AND user_id = ? AND status = 'confirmed'");
            $up->bind_param('siii', $date, $seat, $booking_id, $uid);
            $up->execute(); $up->close();
            $conn->commit();
            security_log_event($conn, 'booking_moved', $uid, "booking=$booking_id date=$date seat=$seat");
            header("Location: my_bookings.php?msg=moved"); exit;
        }
    }
}

$taken = taken_seats($conn, $route_id, $date, $booking_id);
$free  = array_diff(range(1, (int)$booking['total_seats']), $taken);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Change Travel Date - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide</a>
  <div class="nav-links">
    <a href="my_bookings.php">My Bookings</a>
    <a href="logout.php" class="btn-nav">Logout</a>
  </div>
</nav>

<div class="container" style="max-width:680px">
  <h2 class="page-title">Change your travel date</h2>
  <p class="page-subtitle"><?= e($booking['origin']) ?> → <?= e($booking['destination']) ?>, now <?= date('d M Y', strtotime($booking['travel_date'])) ?>, seat <?= (int)$booking['seat_number'] ?></p>

  <?php if ($error): ?>
  <div class="alert alert-error mb-4" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <div class="card">
    <form method="GET" class="auth-form">
      <input type="hidden" name="booking" value="<?= $booking_id ?>">
      <div class="form-group">
        <label for="date">New date</label>
        <input type="date" id="date" name="date" value="<?= e($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= last_booking_date() ?>" onchange="this.form.submit()" required>
      </div>
      <noscript><button type="submit" class="btn btn-secondary">Show free seats</button></noscript>
    </form>

    <?php if (!trip_problem($route, $date)): ?>
    <form method="POST" class="auth-form" style="margin-top:20px">
      <?= csrf_field() ?>
      <input type="hidden" name="date" value="<?= e($date) ?>">
      <div class="form-group">
        <label for="seat">Seat (<?= count($free) ?> free)</label>
        <select id="seat" name="seat" required>
          <?php foreach ($free as $n): ?>
          <option value="<?= $n ?>" <?= $n === (int)$booking['seat_number'] ? 'selected' : '' ?>>Seat <?= $n ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-full btn-lg">Move my trip</button>
    </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
