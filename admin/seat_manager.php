<?php
include('../config/db.php');
$page_title = 'Seat Manager';
$page_sub   = 'Seats sold on each trip';
$active_nav = 'seats';
assert_admin($conn);
include('_layout.php');

$sel   = isset($_GET['route']) ? (int)$_GET['route'] : 0;
$day   = read_date($_GET['date'] ?? '');
$trips = mysqli_query($conn,"SELECT r.*,b.bus_name FROM routes r JOIN buses b ON r.bus_id=b.id ORDER BY r.origin,r.destination,r.departure_time");

$bus_info = null; $seats = [];
if ($sel) {
    $bus_info = mysqli_fetch_assoc(mysqli_query($conn,"SELECT b.*,r.origin,r.destination,r.departure_time FROM routes r JOIN buses b ON r.bus_id=b.id WHERE r.id=$sel"));
    $sold = [];
    $res = mysqli_query($conn,"SELECT id,seat_number FROM bookings WHERE route_id=$sel AND travel_date='$day' AND status='confirmed'");
    while($s=mysqli_fetch_assoc($res)) $sold[(int)$s['seat_number']]=$s['id'];
    for($n=1;$n<=(int)($bus_info['total_seats']??0);$n++) $seats[]=['seat_number'=>$n,'bid'=>$sold[$n]??null];
}

$avail  = count(array_filter($seats,fn($s)=>$s['bid']===null));
$booked = count($seats)-$avail;
$occ    = count($seats)>0?round(($booked/count($seats))*100):0;
?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Seat Manager</div>
    <div class="page-sub">Choose a trip and a date to see which seats are sold</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Selector + stats -->
  <div style="display:flex;flex-direction:column;gap:var(--s2)">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Select Trip</div></div>
      <div class="panel-body">
        <form method="GET">
          <div class="form-group mb-4">
            <label class="form-label" for="route">Trip</label>
            <select class="form-select" id="route" name="route" onchange="this.form.submit()">
              <option value="">-- Select a trip --</option>
              <?php while($t=mysqli_fetch_assoc($trips)): ?>
              <option value="<?=$t['id']?>" <?=$sel==$t['id']?'selected':''?>><?=e($t['origin'])?> → <?=e($t['destination'])?>, <?=date('H:i',strtotime($t['departure_time']))?> (<?=e($t['bus_name'])?>)</option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="form-group mb-4">
            <label class="form-label" for="day">Travel date</label>
            <input class="form-input" id="day" type="date" name="date" value="<?=$day?>" onchange="this.form.submit()">
          </div>
        </form>

        <?php if($bus_info): ?>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--s2);margin-top:var(--s2)">
          <div style="background:rgba(16,185,129,0.08);border:1px solid rgba(16,185,129,0.2);border-radius:var(--r2);padding:14px;text-align:center">
            <div class="mono fw-800" style="font-size:28px;color:#34d399"><?=$avail?></div>
            <div class="text-xs text-dim" style="margin-top:4px">Available</div>
          </div>
          <div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.2);border-radius:var(--r2);padding:14px;text-align:center">
            <div class="mono fw-800" style="font-size:28px;color:#fca5a5"><?=$booked?></div>
            <div class="text-xs text-dim" style="margin-top:4px">Booked</div>
          </div>
        </div>
        <div style="margin-top:var(--s2)">
          <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
            <span class="text-dim">Occupancy</span>
            <span class="mono fw-600"><?=$occ?>%</span>
          </div>
          <div class="progress">
            <div class="progress-bar <?=$occ>=80?'pb-red':($occ>=50?'pb-amber':'pb-green')?>" style="width:<?=$occ?>%"></div>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Legend -->
    <?php if($bus_info): ?>
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Legend</div></div>
      <div class="panel-body-sm" style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;align-items:center;gap:12px">
          <div class="seat-btn seat-free" style="width:36px;height:32px;font-size:10px">1</div>
          <span class="text-sm text-dim">Available seat</span>
        </div>
        <div style="display:flex;align-items:center;gap:12px">
          <div class="seat-btn seat-booked" style="width:36px;height:32px;font-size:10px">2</div>
          <span class="text-sm text-dim">Booked — confirmed reservation</span>
        </div>
        <div style="display:flex;align-items:center;gap:12px">
          <div class="seat-btn seat-driver" style="width:36px;height:32px;font-size:10px">D</div>
          <span class="text-sm text-dim">Driver position</span>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- Seat Map -->
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title"><?=$bus_info?e($bus_info['bus_name']).' Seat Map':'Seat Map'?></div>
        <?php if($bus_info): ?><div class="panel-sub"><?= e($bus_info['bus_number']) ?> · <?= e($bus_info['bus_type']) ?></div><?php endif; ?>
      </div>
    </div>
    <div class="panel-body">
      <?php if(!$bus_info): ?>
        <div style="text-align:center;padding:48px;color:var(--text3)">
          <div style="margin-bottom:12px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:48px;height:48px;color:#60a5fa"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
          <p class="text-sm">Select a trip to view its seats</p>
        </div>
      <?php else: ?>
        <!-- Bus front -->
        <div style="background:linear-gradient(135deg,var(--blue),var(--indigo));color:#fff;text-align:center;padding:10px;border-radius:var(--rpill) var(--rpill) var(--r1) var(--r1);font-size:12px;font-weight:700;margin-bottom:var(--s2);letter-spacing:2px;font-family:'JetBrains Mono',monospace">
          DRIVER - FRONT OF BUS
        </div>

        <div style="display:grid;grid-template-columns:repeat(2,1fr) 20px repeat(2,1fr);gap:6px;max-width:260px;margin:0 auto">
          <?php
          $col=0;
          foreach($seats as $s):
            $col++;
            $isBooked = $s['bid']!==null;
            // Add aisle gap between seat 2 and 3 in each row of 4
            if(($col-1)%4===2) echo '<div></div>';
          ?>
          <div class="seat-btn <?=$isBooked?'seat-booked':'seat-free'?>"
               title="Seat <?=$s['seat_number']?> — <?=$isBooked?'BOOKED (Booking #'.$s['bid'].')':'Available'?>">
            <?=$s['seat_number']?>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="divider"></div>
        <p class="text-dim text-xs" style="text-align:center">
          <?=count($seats)?> total seats · <?=$avail?> available · <?=$booked?> booked
          <br>To release a seat, cancel the booking in <a href="view_bookings.php" style="color:#93c5fd">Bookings</a>
        </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include('_footer.php'); ?>
