<?php
include('config/db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit;
}

$route_id = safe_int($_GET['route'] ?? 0, 1);
$date     = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');

// Prepared statement — no raw interpolation
$stmt = $conn->prepare("
    SELECT r.*, b.bus_name, b.bus_number, b.total_seats, b.bus_type
    FROM routes r JOIN buses b ON r.bus_id = b.id
    WHERE r.id = ? LIMIT 1
");
$stmt->bind_param('i', $route_id);
$stmt->execute();
$route = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$route) {
    header("Location: search.php"); exit;
}

// Get booked seats (prepared)
$booked_seats = [];
$stmt2 = $conn->prepare("SELECT seat_number FROM bookings WHERE route_id = ? AND status != 'cancelled'");
$stmt2->bind_param('i', $route_id);
$stmt2->execute();
$res = $stmt2->get_result();
while ($b = $res->fetch_assoc()) { $booked_seats[] = (int)$b['seat_number']; }
$stmt2->close();

$dep = date('H:i', strtotime($route['departure_time']));
$arr = date('H:i', strtotime($route['arrival_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Select Seat - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide <span>Bus</span>Pesa</a>
  <div class="nav-links">
    <a href="my_bookings.php">My Bookings</a>
    <a href="logout.php" class="btn-nav">Logout</a>
  </div>
</nav>

<div class="container">
  <a href="search.php" style="color:var(--primary);font-size:14px;text-decoration:none">← Back to results</a>
  <br><br>

  <div style="display:grid;grid-template-columns:1fr 360px;gap:32px;align-items:start">

    <!-- SEAT MAP -->
    <div>
      <h2 class="page-title">Choose Your Seat</h2>
      <p class="page-subtitle"><?= $route['origin'] ?> → <?= $route['destination'] ?> | <?= $dep ?> - <?= $arr ?> | <?= date('d M Y', strtotime($date)) ?></p>

      <div class="seat-map-container">
        <div class="bus-front">SwiftRide DRIVER &nbsp;&nbsp; FRONT</div>

        <div class="seat-legend">
          <div class="legend-item">
            <div class="seat-dot" style="background:#e8f5e9;border:2px solid #a5d6a7"></div> Available
          </div>
          <div class="legend-item">
            <div class="seat-dot" style="background:var(--primary)"></div> Selected
          </div>
          <div class="legend-item">
            <div class="seat-dot" style="background:#ffcdd2;border:2px solid #ef9a9a"></div> Booked
          </div>
        </div>

        <div class="seat-grid" id="seatGrid">
          <?php for ($i = 1; $i <= $route['total_seats']; $i++):
            $booked = in_array($i, $booked_seats);
            // Add aisle gap every 2 seats (seats 2 and 3 in each row of 4)
            $col = (($i - 1) % 4) + 1;
          ?>
          <?php if ($col == 3): ?>
          <div class="gap"></div>
          <?php endif; ?>
          <button
            class="seat-btn <?= $booked ? 'booked' : '' ?>"
            data-seat="<?= $i ?>"
            <?= $booked ? 'disabled' : '' ?>
            onclick="selectSeat(this, <?= $i ?>, <?= $route['price'] ?>)"
          ><?= $i ?></button>
          <?php endfor; ?>
        </div>

        <div style="text-align:center;margin-top:20px;color:var(--muted);font-size:13px">
          <?= $route['total_seats'] - count($booked_seats) ?> seats available out of <?= $route['total_seats'] ?>
        </div>
      </div>
    </div>

    <!-- BOOKING SUMMARY -->
    <div>
      <div class="booking-summary" id="summary" style="display:none">
        <h3>Booking Summary</h3>
        <div class="summary-row">
          <span>Route</span>
          <span><?= $route['origin'] ?> → <?= $route['destination'] ?></span>
        </div>
        <div class="summary-row">
          <span>Bus</span>
          <span><?= $route['bus_name'] ?></span>
        </div>
        <div class="summary-row">
          <span>Date</span>
          <span><?= date('d M Y', strtotime($date)) ?></span>
        </div>
        <div class="summary-row">
          <span>Departure</span>
          <span><?= $dep ?></span>
        </div>
        <div class="summary-row">
          <span>Selected Seat</span>
          <span id="selectedSeatDisplay">-</span>
        </div>
        <div class="summary-row total">
          <span>Total</span>
          <span id="totalPrice">KES 0</span>
        </div>
      </div>

      <div id="noSelection" class="card text-center" style="padding:40px">
        <div style="font-size:40px;margin-bottom:12px"></div>
        <p style="color:var(--muted)">Click a green seat to select it</p>
      </div>

      <div id="bookBtn" style="display:none;margin-top:16px">
        <a id="bookLink" href="#" class="btn btn-primary btn-full btn-lg">Confirm & Pay →</a>
      </div>
    </div>
  </div>
</div>

<script>
let selectedSeat = null;

function selectSeat(btn, seatNum, price) {
  // Deselect previous
  document.querySelectorAll('.seat-btn.selected').forEach(s => s.classList.remove('selected'));

  btn.classList.add('selected');
  selectedSeat = seatNum;

  document.getElementById('selectedSeatDisplay').textContent = 'Seat ' + seatNum;
  document.getElementById('totalPrice').textContent = 'KES ' + price.toLocaleString();

  document.getElementById('noSelection').style.display = 'none';
  document.getElementById('summary').style.display = 'block';
  document.getElementById('bookBtn').style.display = 'block';

  document.getElementById('bookLink').href = 'book.php?route=<?= $route_id ?>&seat=' + seatNum + '&date=<?= $date ?>';
}
</script>
</body>
</html>
