<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$booking_id = safe_int($_GET['booking'] ?? 0, 1);
$uid        = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT bk.*, r.origin, r.destination, r.departure_time, r.arrival_time, r.price,
           b.bus_name, b.bus_number, b.bus_type,
           u.name as user_name, u.email, u.phone as user_phone,
           p.mpesa_code, p.phone_number as mpesa_phone, p.payment_date
    FROM bookings bk
    JOIN routes r  ON bk.route_id = r.id
    JOIN buses b   ON r.bus_id    = b.id
    JOIN users u   ON bk.user_id  = u.id
    LEFT JOIN payments p ON p.booking_id = bk.id
    WHERE bk.id = ? AND bk.user_id = ? AND bk.status IN ('confirmed', 'rescheduled', 'cancelled')
    ORDER BY p.id DESC
    LIMIT 1
");
$stmt->bind_param('ii', $booking_id, $uid);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    security_log_event($conn, 'idor_attempt', $uid, "confirmation booking_id=$booking_id");
    header("Location: my_bookings.php"); exit;
}

$dep = date('H:i', strtotime($booking['departure_time']));
$arr = date('H:i', strtotime($booking['arrival_time']));
$ticket_code = ticket_code($booking_id, $booking['user_id']);
$status = strtolower($booking['status'] ?? 'confirmed');
$why_not = change_problem($conn, $booking);
$has_left = departs_at($booking['travel_date'], $booking['departure_time']) <= time();
$can_manage = $status === 'confirmed' && !$has_left;
$travel_date = date('d M Y', strtotime($booking['travel_date']));
$route_query = http_build_query([
    'origin' => $booking['origin'],
    'destination' => $booking['destination'],
    'date' => max(date('Y-m-d'), $booking['travel_date'])
]);
$rebook_url = 'search.php?' . $route_query;

$status_copy = [
    'confirmed' => ['label' => 'Confirmed', 'class' => 'badge-success', 'message' => 'Your ticket is active and ready for boarding.'],
    'rescheduled' => ['label' => 'Rescheduled', 'class' => 'badge-warning', 'message' => 'This trip has been changed. Review the updated travel details below.'],
    'cancelled' => ['label' => 'Cancelled', 'class' => 'badge-danger', 'message' => 'This booking is no longer valid for travel. You can rebook your route anytime.']
];
$current_status = $status_copy[$status] ?? $status_copy['confirmed'];

$machine_rows = [
    strtoupper($booking['origin']) . '>' . strtoupper($booking['destination']),
    strtoupper(str_replace(' ', '', $travel_date . $dep)),
    strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', $ticket_code), 0, 18)),
    'SEAT' . str_pad((string)$booking['seat_number'], 2, '0', STR_PAD_LEFT) . 'BUS' . substr(preg_replace('/[^A-Z0-9]/', '', strtoupper($booking['bus_number'])), 0, 8)
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking Details - SwiftRide</title>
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

<div class="container" style="max-width:760px">
  <div class="confirmation-hero">
    <div class="confirmation-icon"><?= $status === 'cancelled' ? '!' : '&#10003;' ?></div>
    <div class="confirmation-copy">
      <div class="badge <?= $current_status['class'] ?>"><?= $current_status['label'] ?></div>
      <h1><?= $status === 'cancelled' ? 'Booking Update' : 'Your SwiftRide Ticket' ?></h1>
      <p><?= $current_status['message'] ?></p>
    </div>
  </div>

  <?php if ($status === 'cancelled'): ?>
  <div class="alert alert-info mb-4">This ticket is preserved for your records, but it cannot be used to board.</div>
  <?php elseif ($status === 'rescheduled'): ?>
  <div class="alert alert-info mb-4">Your booking remains active. Please arrive early and use the updated ticket details below.</div>
  <?php endif; ?>

  <div class="ticket ticket-modern">
    <div class="ticket-header">
      <h2>SwiftRide E-Ticket</h2>
      <p>Show this pass during boarding and keep the ticket code handy.</p>
    </div>

    <div class="ticket-body">
      <div class="ticket-topbar">
        <div class="ticket-ref">
          <div class="ticket-label">Ticket Code</div>
          <div class="ref-code"><?= htmlspecialchars($ticket_code) ?></div>
        </div>
        <div class="ticket-status-pill <?= $status === 'cancelled' ? 'is-cancelled' : ($status === 'rescheduled' ? 'is-rescheduled' : '') ?>">
          <?= htmlspecialchars($current_status['label']) ?>
        </div>
      </div>

      <div class="journey-strip">
        <div class="journey-stop">
          <span class="journey-time"><?= $dep ?></span>
          <span class="journey-city"><?= e($booking['origin']) ?></span>
        </div>
        <div class="journey-arrow">
          <span>&rarr;</span>
          <small><?= htmlspecialchars($booking['bus_type'] ?: 'Standard service') ?></small>
        </div>
        <div class="journey-stop">
          <span class="journey-time"><?= $arr ?></span>
          <span class="journey-city"><?= e($booking['destination']) ?></span>
        </div>
      </div>

      <div class="ticket-grid">
        <div class="ticket-item">
          <label>Passenger</label>
          <p><?= htmlspecialchars($booking['user_name']) ?></p>
        </div>
        <div class="ticket-item">
          <label>Travel Date</label>
          <p><?= $travel_date ?></p>
        </div>
        <div class="ticket-item">
          <label>Seat Number</label>
          <p>Seat <?= (int)$booking['seat_number'] ?></p>
        </div>
        <div class="ticket-item">
          <label>Bus</label>
          <p><?= e($booking['bus_name']) ?></p>
        </div>
        <div class="ticket-item">
          <label>Bus Number</label>
          <p><?= e($booking['bus_number']) ?></p>
        </div>
        <div class="ticket-item">
          <label>Amount Paid</label>
          <p style="color:var(--accent)">KES <?= number_format($booking['total_price']) ?></p>
        </div>
        <div class="ticket-item">
          <label>M-Pesa Code</label>
          <p style="font-family:monospace"><?= htmlspecialchars($booking['mpesa_code'] ?: 'N/A') ?></p>
        </div>
        <div class="ticket-item">
          <label>Contact</label>
          <p><?= htmlspecialchars($booking['user_phone'] ?: $booking['mpesa_phone']) ?></p>
        </div>
      </div>

      <div class="ticket-qr-panel">
        <div class="ticket-qr-copy">
          <span class="ticket-label">Machine-readable boarding block</span>
          <h3>Boarding Pass</h3>
          <p>Scanning staff can verify this ticket using your code, seat and route details below.</p>
        </div>
        <div class="pseudo-qr" aria-label="Machine-readable ticket code">
          <?php foreach ($machine_rows as $row): ?>
          <div class="pseudo-qr-row"><?= htmlspecialchars($row) ?></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="ticket-footer">
      <p>Arrive at least 15 minutes before departure and present this ticket to the conductor.</p>
      <p>SwiftRide · University of Embu Bus Reservation System</p>
    </div>
  </div>

  <div class="booking-actions-panel">
    <button type="button" class="btn btn-outline" onclick="window.print()">Print ticket</button>
    <a href="my_bookings.php" class="btn btn-outline">View All Bookings</a>
    <a href="<?= htmlspecialchars($rebook_url) ?>" class="btn btn-secondary">Rebook This Route</a>
    <a href="index.php" class="btn btn-primary">Book Another Trip</a>
  </div>

  <?php if ($can_manage): ?>
  <div class="card mt-8">
    <div class="section-heading">
      <div>
        <h3>Need to change your trip?</h3>
        <p>Use the options below only if your plans have changed. These actions are available for active bookings.</p>
      </div>
    </div>

    <?php if ($why_not): ?>
    <p><?= e($why_not) ?></p>
    <?php else: ?>
    <div class="manage-grid">
      <div class="manage-card">
        <h4>Move to another date</h4>
        <p>Keep this route and pick a new date and seat. It costs nothing extra.</p>
        <a href="reschedule.php?booking=<?= $booking_id ?>" class="btn btn-secondary btn-full">Change date</a>
      </div>
      <div class="manage-card">
        <h4>Cancel Booking</h4>
        <p>Only cancel if you are sure you will not travel with this ticket.</p>
        <form method="POST" action="my_bookings.php" onsubmit="return confirm('Cancel this booking? This cannot be undone.');">
          <?= csrf_field() ?>
          <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
          <input type="hidden" name="booking_action" value="cancel">
          <button type="submit" class="btn btn-outline btn-full">Cancel This Ticket</button>
        </form>
        <small>Cancelled tickets stay in your booking history.</small>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if ($has_left && $status === 'confirmed'): ?>
  <div class="review-cta">
    <div class="review-cta-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
    <h3>How was your trip?</h3>
    <p>Your feedback helps improve SwiftRide for future travellers.</p>
    <div class="review-cta-actions">
      <a href="review.php?booking=<?= $booking_id ?>" class="btn btn-primary">Leave a Review</a>
      <a href="index.php" class="btn btn-outline">Maybe Later</a>
    </div>
  </div>
  <?php endif; ?>
</div>
</body>
</html>