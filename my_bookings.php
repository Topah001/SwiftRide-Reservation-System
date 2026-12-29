<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

// ── IDOR: only fetch this user's own bookings (prepared)
$uid = (int)$_SESSION['user_id'];

// ── Cancel a ticket (form on confirmation.php)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['booking_action'] ?? '') === 'cancel') {
    csrf_verify();
    $cancel_id = safe_int($_POST['booking_id'] ?? 0, 1);
    assert_booking_owner($conn, $cancel_id);
    $bk = $conn->query("SELECT b.*, r.origin, r.destination, r.departure_time FROM bookings b JOIN routes r ON b.route_id = r.id WHERE b.id = $cancel_id")->fetch_assoc();
    if (change_problem($conn, $bk)) { header("Location: my_bookings.php?msg=too_late"); exit; }
    $cs = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    $cs->bind_param('ii', $cancel_id, $uid);
    $cs->execute();
    $cs->close();
    security_log_event($conn, 'booking_cancelled', $uid, "booking_id=$cancel_id");
    email_send_cancellation($_SESSION['user_email'], $_SESSION['user_name'], $bk['origin'], $bk['destination'], ticket_code($cancel_id, $uid));
    header("Location: my_bookings.php?msg=cancelled"); exit;
}

release_unpaid_seats($conn);
$messages = [
    'cancelled' => ['success', 'Your booking is cancelled.'],
    'too_late'  => ['error', 'It is too late to change that booking.'],
    'left'      => ['error', 'That bus has already left, so the booking was closed.'],
    'moved'     => ['success', 'Your trip has been moved. Your ticket shows the new date and seat.'],
];
$note = $messages[$_GET['msg'] ?? ''] ?? null;

$stmt = $conn->prepare("
    SELECT bk.*, r.origin, r.destination, r.departure_time, r.price, b.bus_name, b.bus_number
    FROM bookings bk
    JOIN routes r ON bk.route_id = r.id
    JOIN buses b  ON r.bus_id    = b.id
    WHERE bk.user_id = ?
    ORDER BY bk.travel_date DESC, bk.id DESC
");
$stmt->bind_param('i', $uid);
$stmt->execute();
$bookings = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Bookings - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide</a>
  <div class="nav-links">
    <a href="search.php">Search Buses</a>
    <span style="color:rgba(255,255,255,0.5);font-size:13px">Hi, <?= htmlspecialchars($_SESSION['user_name'], ENT_QUOTES, 'UTF-8', false) ?></span>
    <a href="logout.php" class="btn-nav">Logout</a>
  </div>
</nav>

<div class="container">
  <h2 class="page-title">My Bookings</h2>
  <p class="page-subtitle">All your bus ticket bookings in one place</p>

  <?php if ($note): ?>
  <div class="alert alert-<?= $note[0] ?> mb-4"><?= $note[1] ?></div>
  <?php endif; ?>

  <?php if (mysqli_num_rows($bookings) === 0): ?>
  <div class="card text-center" style="padding:60px">
    <div style="font-size:48px;margin-bottom:16px"></div>
    <h3 style="color:var(--primary);margin-bottom:8px">No Bookings Yet</h3>
    <p style="color:var(--muted);margin-bottom:24px">You haven't booked any trips yet. Start exploring routes!</p>
    <a href="search.php" class="btn btn-primary">Search Buses →</a>
  </div>
  <?php else: ?>

  <table class="stack-table">
    <thead>
      <tr>
        <th>#</th>
        <th>Route</th>
        <th>Bus</th>
        <th>Seat</th>
        <th>Travel date</th>
        <th>Departure</th>
        <th>Amount</th>
        <th>Status</th>
        <th>Action</th>
      </tr>
    </thead>
    <tbody>
    <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
    <tr>
      <td>#<?= $b['id'] ?></td>
      <td data-label="Route"><strong><?= e($b['origin']) ?> → <?= e($b['destination']) ?></strong></td>
      <td data-label="Bus"><?= e($b['bus_name']) ?></td>
      <td data-label="Seat">Seat <?= $b['seat_number'] ?></td>
      <td data-label="Travel date"><?= date('d M Y', strtotime($b['travel_date'])) ?></td>
      <td data-label="Departure"><?= date('H:i', strtotime($b['departure_time'])) ?></td>
      <td data-label="Amount"><strong>KES <?= number_format($b['total_price']) ?></strong></td>
      <td>
        <?php if ($b['status'] === 'confirmed'): ?>
          <span class="badge badge-success">Confirmed</span>
        <?php elseif ($b['status'] === 'pending'): ?>
          <span class="badge badge-warning">Pending Payment</span>
        <?php else: ?>
          <span class="badge badge-danger">Cancelled</span>
        <?php endif; ?>
      </td>
      <td>
        <?php if ($b['status'] === 'confirmed'): ?>
          <a href="confirmation.php?booking=<?= $b['id'] ?>" class="btn btn-secondary" style="padding:6px 14px;font-size:12px">View Ticket</a>
        <?php elseif ($b['status'] === 'pending'): ?>
          <a href="payment.php?booking=<?= $b['id'] ?>" class="btn btn-primary" style="padding:6px 14px;font-size:12px">Pay Now</a>
          <form method="POST" style="display:inline" onsubmit="return confirm('Cancel this booking?')">
            <?= csrf_field() ?>
            <input type="hidden" name="booking_action" value="cancel">
            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
            <button type="submit" class="btn btn-secondary" style="padding:6px 14px;font-size:12px">Cancel</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>

  <?php endif; ?>
</div>
</body>
</html>
