<?php
include('config/db.php');

release_unpaid_seats($conn);
$origin       = plain_text($_GET['origin'] ?? '');
$destination  = plain_text($_GET['destination'] ?? '');
$date         = max(date('Y-m-d'), read_date($_GET['date'] ?? ''));
$sort         = in_array($_GET['sort'] ?? '', ['cheapest', 'earliest', 'latest'], true) ? $_GET['sort'] : 'earliest';
$bus_type     = preg_replace('/[^A-Za-z\s]/', '', substr($_GET['bus_type'] ?? '', 0, 50));
$max_price    = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (int)$_GET['max_price'] : 0;
$results      = [];
$bus_types    = [];
$price_steps  = [];

$type_query = mysqli_query($conn, "SELECT DISTINCT bus_type FROM buses WHERE bus_type IS NOT NULL AND bus_type != '' ORDER BY bus_type");
while ($type_row = mysqli_fetch_assoc($type_query)) {
    $bus_types[] = $type_row['bus_type'];
}

$price_query = mysqli_query($conn, "SELECT DISTINCT price FROM routes WHERE price > 0 ORDER BY price");
while ($price_row = mysqli_fetch_assoc($price_query)) {
    $price_steps[] = (int)$price_row['price'];
}

if ($origin && $destination) {
    $sql = "
        SELECT r.*, b.bus_name, b.bus_number, b.bus_type, b.total_seats,
               (SELECT COUNT(*) FROM bookings bk WHERE bk.route_id = r.id AND bk.travel_date = ? AND bk.status != 'cancelled') AS booked_seats
        FROM routes r
        JOIN buses b ON r.bus_id = b.id
        WHERE r.origin = ? AND r.destination = ? AND (r.travel_date IS NULL OR r.travel_date = ?)
    ";
    $types = 'ssss';
    $params = [$date, $origin, $destination, $date];

    if ($bus_type !== '') {
        $sql .= " AND b.bus_type = ?";
        $types .= 's';
        $params[] = $bus_type;
    }

    if ($max_price > 0) {
        $sql .= " AND r.price <= ?";
        $types .= 'i';
        $params[] = $max_price;
    }

    if ($sort === 'cheapest') {
        $sql .= " ORDER BY r.price ASC, r.departure_time ASC";
    } elseif ($sort === 'latest') {
        $sql .= " ORDER BY r.departure_time DESC, r.price ASC";
    } else {
        $sql .= " ORDER BY r.departure_time ASC, r.price ASC";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        if (trip_problem($row, $date) === '') $results[] = $row;
    }
    $stmt->close();
}

$active_filter_count = 0;
if ($bus_type !== '') { $active_filter_count++; }
if ($max_price > 0) { $active_filter_count++; }

$sort_labels = [
    'earliest' => 'Earliest departure',
    'latest' => 'Latest departure',
    'cheapest' => 'Cheapest fare'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Buses - SwiftRide</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav>
  <a class="nav-brand" href="index.php">SwiftRide</a>
  <div class="nav-links">
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="my_bookings.php">My Bookings</a>
      <span style="color:rgba(255,255,255,0.5);font-size:13px">Hi, <?= htmlspecialchars($_SESSION['user_name']) ?></span>
      <a href="logout.php" class="btn-nav">Logout</a>
    <?php else: ?>
      <a href="login.php">Login</a>
      <a href="register.php" class="btn-nav">Register</a>
    <?php endif; ?>
  </div>
</nav>

<div class="container">
  <div class="search-shell">
    <div class="search-hero-card card mb-4">
      <div class="search-hero-copy">
        <span class="search-kicker">Plan your trip</span>
        <h1>Find the best SwiftRide option for your route</h1>
        <p>Search by city and date, then narrow results by bus type, budget and departure preference.</p>
      </div>

      <form action="search.php" method="GET">
        <div class="search-grid">
          <div class="form-group">
            <label>From</label>
            <select name="origin" required>
              <option value="">Select Origin</option>
              <?php
              $origins = mysqli_query($conn, "SELECT DISTINCT origin FROM routes ORDER BY origin");
              while ($row = mysqli_fetch_assoc($origins)):
              ?>
              <option value="<?= e($row['origin']) ?>" <?= $origin == $row['origin'] ? 'selected' : '' ?>><?= e($row['origin']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label>To</label>
            <select name="destination" required>
              <option value="">Select Destination</option>
              <?php
              $dests = mysqli_query($conn, "SELECT DISTINCT destination FROM routes ORDER BY destination");
              while ($row = mysqli_fetch_assoc($dests)):
              ?>
              <option value="<?= e($row['destination']) ?>" <?= $destination == $row['destination'] ? 'selected' : '' ?>><?= e($row['destination']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group">
            <label>Date</label>
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= last_booking_date() ?>" required>
          </div>
          <button type="submit" class="btn btn-primary">Search</button>
        </div>

        <div class="search-filters-bar">
          <div class="form-group">
            <label>Sort by</label>
            <select name="sort">
              <option value="earliest" <?= $sort === 'earliest' ? 'selected' : '' ?>>Earliest departure</option>
              <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest departure</option>
              <option value="cheapest" <?= $sort === 'cheapest' ? 'selected' : '' ?>>Cheapest fare</option>
            </select>
          </div>

          <div class="form-group">
            <label>Bus type</label>
            <select name="bus_type">
              <option value="">All bus types</option>
              <?php foreach ($bus_types as $type): ?>
                <option value="<?= htmlspecialchars($type) ?>" <?= $bus_type === $type ? 'selected' : '' ?>><?= htmlspecialchars($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label>Max price</label>
            <select name="max_price">
              <option value="">Any budget</option>
              <?php foreach ($price_steps as $price): ?>
                <option value="<?= $price ?>" <?= $max_price === $price ? 'selected' : '' ?>>Up to KES <?= number_format($price) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="search-filter-actions">
            <button type="submit" class="btn btn-secondary">Apply filters</button>
            <a href="search.php?origin=<?= urlencode($origin) ?>&destination=<?= urlencode($destination) ?>&date=<?= urlencode($date) ?>" class="btn btn-outline">Reset</a>
          </div>
        </div>
      </form>
    </div>

    <?php if ($origin && $destination): ?>
    <div class="results-header">
      <div>
        <h2 class="page-title"><?= htmlspecialchars($origin) ?> → <?= htmlspecialchars($destination) ?></h2>
        <p class="page-subtitle"><?= date('l, d F Y', strtotime($date)) ?> &bull; <?= count($results) ?> bus<?= count($results) != 1 ? 'es' : '' ?> found &bull; Sorted by <?= strtolower($sort_labels[$sort]) ?></p>
      </div>
      <div class="results-summary-card">
        <span class="results-summary-label">Active filters</span>
        <strong><?= $active_filter_count ?></strong>
        <small><?= $active_filter_count ? 'Refined for your trip' : 'Showing all matching buses' ?></small>
      </div>
    </div>

    <?php if ($active_filter_count > 0): ?>
      <div class="active-filter-chips">
        <?php if ($bus_type !== ''): ?>
          <span class="filter-chip">Bus type: <?= htmlspecialchars($bus_type) ?></span>
        <?php endif; ?>
        <?php if ($max_price > 0): ?>
          <span class="filter-chip">Budget: Up to KES <?= number_format($max_price) ?></span>
        <?php endif; ?>
        <span class="filter-chip filter-chip-muted">Sort: <?= htmlspecialchars($sort_labels[$sort]) ?></span>
      </div>
    <?php endif; ?>

    <?php if (empty($results)): ?>
      <div class="card text-center search-empty-state">
        <h3 style="color:var(--primary);margin-bottom:8px">No buses found for this day</h3>
        <p style="color:var(--muted)">Buses that have already left today are not shown. Try another date, bus type or budget.</p>
      </div>
    <?php else: ?>
      <div class="results-stack">
        <?php foreach ($results as $route):
          $dep = date('H:i', strtotime($route['departure_time']));
          $arr = date('H:i', strtotime($route['arrival_time']));
          $mins = (int)((strtotime($route['arrival_time']) - strtotime($route['departure_time'])) / 60);
          if ($mins < 0) $mins += 24 * 60; // arrives the next day
          $trip_time = intdiv($mins, 60) . 'h' . ($mins % 60 ? ' ' . $mins % 60 . 'min' : '');
          $available = $route['total_seats'] - $route['booked_seats'];
        ?>
        <div class="bus-card bus-card-enhanced">
          <div class="bus-card-main">
            <div class="bus-info">
              <div class="bus-header-row">
                <div>
                  <h3><?= e($route['bus_name']) ?></h3>
                  <p><?= e($route['bus_number']) ?></p>
                </div>
                <span class="bus-type-pill"><?= e($route['bus_type']) ?></span>
              </div>
              <p style="margin-top:10px">
                <?php if ($available > 10): ?>
                  <span class="badge badge-success"><?= $available ?> seats available</span>
                <?php elseif ($available > 0): ?>
                  <span class="badge badge-warning">Only <?= $available ?> seats left</span>
                <?php else: ?>
                  <span class="badge badge-danger">Fully booked</span>
                <?php endif; ?>
              </p>
            </div>

            <div class="bus-time">
              <div class="time-block">
                <div class="time"><?= $dep ?></div>
                <div class="city"><?= e($route['origin']) ?></div>
              </div>
              <div class="duration">
                <span><?= $trip_time ?></span>
                <div class="duration-line"></div>
                <span>direct</span>
              </div>
              <div class="time-block">
                <div class="time"><?= $arr ?></div>
                <div class="city"><?= e($route['destination']) ?></div>
              </div>
            </div>
          </div>

          <div class="bus-card-side">
            <div class="bus-price">
              <div class="price">KES <?= number_format($route['price']) ?></div>
              <div class="label">per person</div>
            </div>

            <?php if ($available > 0): ?>
              <?php if (isset($_SESSION['user_id'])): ?>
                <a href="seats.php?route=<?= $route['id'] ?>&date=<?= urlencode($date) ?>" class="btn btn-primary">Select Seat</a>
              <?php else: ?>
                <a href="login.php?redirect=<?= urlencode('seats.php?route=' . $route['id'] . '&date=' . $date) ?>" class="btn btn-outline">Login to Book</a>
              <?php endif; ?>
            <?php else: ?>
              <button class="btn btn-outline" disabled>Fully Booked</button>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="card text-center search-empty-state">
      <h3 style="color:var(--primary)">Search for Buses Above</h3>
      <p style="color:var(--muted)">Select your origin, destination and date to find available buses and refine them with smart filters.</p>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
