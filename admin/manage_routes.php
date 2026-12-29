<?php
include('../config/db.php');
$page_title = 'Routes & Schedules';
$page_sub   = 'Manage all bus routes and departure times';
$active_nav = 'routes';
assert_admin($conn);

$msg = ''; $err = '';

if (isset($_GET['del'])) {
    csrf_verify_link();
    $id = safe_int($_GET['del'], 1);
    $s = $conn->prepare("DELETE FROM routes WHERE id = ?");
    $s->bind_param('i', $id); $deleted = $s->execute(); $s->close();
    if ($deleted) {
        security_log_event($conn, 'route_deleted', (int)$_SESSION['admin_id'], "route_id=$id");
        header("Location: manage_routes.php?msg=deleted"); exit;
    }
    $err = "This route has bookings, so it cannot be deleted.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $origin  = plain_text($_POST['origin']      ?? '');
    $dest    = plain_text($_POST['destination'] ?? '');
    $dep     = preg_match('/^\d{2}:\d{2}$/', $_POST['departure_time'] ?? '') ? $_POST['departure_time'] : '';
    $arr     = preg_match('/^\d{2}:\d{2}$/', $_POST['arrival_time']   ?? '') ? $_POST['arrival_time']   : '';
    $price   = max(0, (float)($_POST['price']  ?? 0));
    $bus_id  = safe_int($_POST['bus_id']       ?? 0, 1);
    $date    = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['travel_date'] ?? '') ? $_POST['travel_date'] : null; // empty = runs every day

    if (!$origin || !$dest || !$dep || !$price || !$bus_id) {
        $err = "Please fill in all required fields.";
    } else {
        $stmt = $conn->prepare("INSERT INTO routes (origin, destination, departure_time, arrival_time, price, bus_id, travel_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssdis', $origin, $dest, $dep, $arr, $price, $bus_id, $date);
        $stmt->execute(); $stmt->close();
        security_log_event($conn, 'route_added', (int)$_SESSION['admin_id'], "route={$origin} → {$dest}");
        $msg = "Route '$origin → $dest' added!";
    }
}

$buses  = $conn->query("SELECT * FROM buses ORDER BY bus_name");
$routes = $conn->query("SELECT r.*,b.bus_name,b.bus_type,COUNT(bk.id) bookings FROM routes r JOIN buses b ON r.bus_id=b.id LEFT JOIN bookings bk ON bk.route_id=r.id AND bk.status='confirmed' GROUP BY r.id ORDER BY r.id DESC");

include('_layout.php');
?>

<?php if($msg): ?><div class="alert alert-success">OK: <?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-error">Warning: <?=htmlspecialchars($err)?></div><?php endif; ?>
<?php if(isset($_GET['msg'])): ?><div class="alert alert-warning">Deleted: Route deleted.</div><?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Routes & Schedules</div>
    <div class="page-sub">All active routes with booking stats</div>
  </div>
</div>

<div class="panel mb-6">
  <div class="panel-head"><div class="panel-title">Add New Route</div></div>
  <div class="panel-body">
    <form method="POST" class="form-section">
      <?= csrf_field() ?>
      <div class="form-row form-row-3">
        <div class="form-group">
          <label class="form-label">Origin City</label>
          <input class="form-input" name="origin" placeholder="e.g. Nairobi" required>
        </div>
        <div class="form-group">
          <label class="form-label">Destination City</label>
          <input class="form-input" name="destination" placeholder="e.g. Mombasa" required>
        </div>
        <div class="form-group">
          <label class="form-label">Assign Bus</label>
          <select class="form-select" name="bus_id" required>
            <option value="">-- Select Bus --</option>
            <?php $b2=mysqli_query($conn,"SELECT * FROM buses ORDER BY bus_name"); while($b=mysqli_fetch_assoc($b2)): ?>
            <option value="<?=$b['id']?>"><?= e($b['bus_name']) ?> (<?= e($b['bus_number']) ?>)</option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Departure Time</label>
          <input class="form-input" type="time" name="departure_time" required>
        </div>
        <div class="form-group">
          <label class="form-label">Arrival Time</label>
          <input class="form-input" type="time" name="arrival_time" required>
        </div>
        <div class="form-group">
          <label class="form-label">Ticket Price (KES)</label>
          <input class="form-input" type="number" name="price" placeholder="1200" min="50" step="50" required>
        </div>
        <div class="form-group">
          <label class="form-label">Travel Date</label>
          <input class="form-input" type="date" name="travel_date" min="<?=date('Y-m-d')?>">
          <small class="text-dim">Leave empty for a bus that runs every day</small>
        </div>
      </div>
      <button type="submit" class="btn btn-primary mt-4">+ Add Route</button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="panel-title">All Routes</div>
    <span class="badge bb"><?=mysqli_num_rows($routes)?> routes</span>
  </div>
  <table class="tbl">
    <thead><tr><th>#</th><th>Route</th><th>Bus</th><th>Departure</th><th>Arrival</th><th>Price</th><th>Bookings</th><th>Runs</th><th>Action</th></tr></thead>
    <tbody>
    <?php while($r=mysqli_fetch_assoc($routes)): ?>
    <tr>
      <td class="mono text-dim">#<?=$r['id']?></td>
      <td class="fw-700"><?= e($r['origin']) ?> → <?= e($r['destination']) ?></td>
      <td>
        <div><?= e($r['bus_name']) ?></div>
        <span class="badge bb text-xs"><?= e($r['bus_type']) ?></span>
      </td>
      <td class="mono"><?=date('H:i',strtotime($r['departure_time']))?></td>
      <td class="mono"><?=date('H:i',strtotime($r['arrival_time']))?></td>
      <td class="mono fw-700 text-green">KES <?=number_format($r['price'])?></td>
      <td><span class="badge bb"><?=$r['bookings']?></span></td>
      <td class="text-dim mono text-xs"><?=$r['travel_date']?date('d M y',strtotime($r['travel_date'])):'Every day'?></td>
      <td>
        <a href="?del=<?=$r['id']?>&csrf_token=<?=csrf_token()?>" onclick="return confirm('Delete this route? A route with bookings cannot be deleted.')" class="btn btn-danger btn-xs">Delete</a>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include('_footer.php'); ?>
