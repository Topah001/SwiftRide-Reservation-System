<?php
include('../config/db.php');
$page_title = 'Trip Management';
$page_sub   = 'Manage upcoming departures and passenger lists';
$active_nav = 'trips';
assert_admin($conn);
include('_layout.php');

release_unpaid_seats($conn);
$day = read_date($_GET['date'] ?? '');

// Get the day's trips with their passenger counts
$trips = mysqli_query($conn,"
  SELECT r.*,b.bus_name,b.bus_number,b.total_seats,b.bus_type,
    COUNT(bk.id) booked_seats,
    COALESCE(SUM(bk.total_price),0) trip_revenue
  FROM routes r
  JOIN buses b ON r.bus_id=b.id
  LEFT JOIN bookings bk ON bk.route_id=r.id AND bk.status='confirmed' AND bk.travel_date='$day'
  WHERE r.travel_date IS NULL OR r.travel_date='$day'
  GROUP BY r.id
  ORDER BY r.departure_time ASC
");

$selected_route = isset($_GET['route']) ? (int)$_GET['route'] : 0;
$passengers = [];
if ($selected_route) {
    $pq = mysqli_query($conn,"
        SELECT bk.*,u.name uname,u.email,u.phone
        FROM bookings bk JOIN users u ON bk.user_id=u.id
        WHERE bk.route_id=$selected_route AND bk.status='confirmed' AND bk.travel_date='$day'
        ORDER BY bk.seat_number
    ");
    while($p=mysqli_fetch_assoc($pq)) $passengers[]=$p;
}
?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Trip Management</div>
    <div class="page-sub">Departures, passenger lists and occupancy</div>
  </div>
</div>

<div class="grid-2-1" style="align-items:start">
  <!-- Trip List -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Trips on <?=date('d M Y',strtotime($day))?></div>
      <form method="GET"><input class="form-input" type="date" name="date" value="<?=$day?>" aria-label="Travel date" onchange="this.form.submit()"></form>
      <a href="manage_routes.php" class="btn btn-ghost btn-sm">+ Add Route</a>
    </div>
    <table class="tbl">
      <thead><tr><th>Route</th><th>Bus</th><th>Departure</th><th>Seats</th><th>Revenue</th><th>Occupancy</th><th>Action</th></tr></thead>
      <tbody>
      <?php while($t=mysqli_fetch_assoc($trips)):
        $occ=$t['total_seats']>0?min(100,round(($t['booked_seats']/$t['total_seats'])*100)):0;
        $occ_cls=$occ>=80?'pb-red':($occ>=50?'pb-amber':'pb-green');
      ?>
      <tr class="<?=$selected_route==$t['id']?'' : ''?>">
        <td class="fw-700"><?= e($t['origin']) ?> → <?= e($t['destination']) ?></td>
        <td class="text-dim text-sm"><?= e($t['bus_name']) ?></td>
        <td class="mono"><?=date('H:i',strtotime($t['departure_time']))?></td>
        <td class="mono"><?=$t['booked_seats']?>/<?=$t['total_seats']?></td>
        <td class="mono fw-600 text-green">KES <?=number_format($t['trip_revenue'])?></td>
        <td style="min-width:120px">
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="flex:1"><div class="progress-bar <?=$occ_cls?>" style="width:<?=$occ?>%"></div></div>
            <span class="mono text-xs"><?=$occ?>%</span>
          </div>
        </td>
        <td><a href="?route=<?=$t['id']?>&date=<?=$day?>" class="btn btn-ghost btn-xs <?=$selected_route==$t['id']?'btn-primary':''?>">Passengers</a></td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <!-- Passenger List -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Passenger Manifest</div>
      <?php if($selected_route && $passengers): ?>
      <span class="badge bg"><?=count($passengers)?> passengers</span>
      <?php endif; ?>
    </div>
    <?php if(!$selected_route): ?>
      <div class="panel-body" style="text-align:center;padding:40px">
        <div style="font-size:32px;margin-bottom:12px"></div>
        <div class="text-dim text-sm">Select a trip to view its passengers</div>
      </div>
    <?php elseif(empty($passengers)): ?>
      <div class="panel-body" style="text-align:center;padding:40px">
        <div style="font-size:32px;margin-bottom:12px"></div>
        <div class="text-dim text-sm">No confirmed passengers for this trip</div>
      </div>
    <?php else: ?>
      <table class="tbl">
        <thead><tr><th>Seat</th><th>Passenger</th><th>Phone</th><th>Amount</th></tr></thead>
        <tbody>
        <?php foreach($passengers as $p): ?>
        <tr>
          <td><span class="badge bb"><?=$p['seat_number']?></span></td>
          <td>
            <div class="user-cell">
              <div class="avatar avatar-sm"><?=strtoupper(substr($p['uname'],0,1))?></div>
              <div>
                <div class="user-cell-name"><?=htmlspecialchars($p['uname'])?></div>
                <div class="user-cell-sub"><?= e($p['email']) ?></div>
              </div>
            </div>
          </td>
          <td class="mono text-xs text-dim"><?=$p['phone']??'—'?></td>
          <td class="mono fw-700">KES <?=number_format($p['total_price'])?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php include('_footer.php'); ?>
