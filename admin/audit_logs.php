<?php
include('../config/db.php');
$page_title = 'Audit Logs';
$page_sub   = 'Complete system activity timeline';
$active_nav = 'logs';
assert_admin($conn);
include('_layout.php');

// Collect all events from DB
$events = [];

// Bookings
$r = mysqli_query($conn,"SELECT bk.id,bk.booking_date ts,bk.status,u.name,r.origin,r.destination FROM bookings bk JOIN users u ON bk.user_id=u.id JOIN routes r ON bk.route_id=r.id ORDER BY bk.booking_date DESC LIMIT 30");
while($row=mysqli_fetch_assoc($r)) {
    $events[] = [
        'ts'     => $row['ts'],
        'module' => 'Booking',
        'type'   => $row['status']==='confirmed'?'success':($row['status']==='cancelled'?'danger':'warning'),
        'title'  => "Booking #{$row['id']} — {$row['origin']} → {$row['destination']}",
        'detail' => "Passenger: {$row['name']} · Status: " . ucfirst($row['status']),
        'dot'    => $row['status']==='confirmed'?'#10b981':($row['status']==='cancelled'?'#ef4444':'#f59e0b'),
    ];
}

// Payments
$r = mysqli_query($conn,"SELECT p.*,u.name FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id ORDER BY p.payment_date DESC LIMIT 20");
while($row=mysqli_fetch_assoc($r)) {
    $events[] = [
        'ts'     => $row['payment_date'],
        'module' => 'Payment',
        'type'   => $row['payment_status']==='completed'?'success':'warning',
        'title'  => "Payment KES ".number_format($row['amount'])." — M-Pesa Code: ".($row['mpesa_code']??'N/A'),
        'detail' => "Passenger: {$row['name']} · Booking #{$row['booking_id']} · ".ucfirst($row['payment_status']),
        'dot'    => $row['payment_status']==='completed'?'#10b981':'#f59e0b',
    ];
}

// User registrations
$r = mysqli_query($conn,"SELECT id,name,email,created_at FROM users ORDER BY created_at DESC LIMIT 15");
while($row=mysqli_fetch_assoc($r)) {
    $events[] = [
        'ts'     => $row['created_at'],
        'module' => 'User',
        'type'   => 'info',
        'title'  => "New user registered: {$row['name']}",
        'detail' => "Email: {$row['email']}",
        'dot'    => '#3b82f6',
    ];
}

// Sort by timestamp desc
usort($events, fn($a,$b) => strtotime($b['ts']) - strtotime($a['ts']));

// Filter
$filter = $_GET['module'] ?? 'all';
if ($filter !== 'all') {
    $events = array_values(array_filter($events, fn($e) => $e['module'] === $filter));
}

$module_badge = ['Booking'=>'bb','Payment'=>'bg','User'=>'bp'];
?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Audit Logs</div>
    <div class="page-sub"><?= count($events) ?> events recorded</div>
  </div>
  <div class="page-actions">
    <div class="filter-tabs">
      <a href="?module=all"     class="filter-tab <?=$filter==='all'?'active':''?>">All</a>
      <a href="?module=Booking" class="filter-tab <?=$filter==='Booking'?'active':''?>">Bookings</a>
      <a href="?module=Payment" class="filter-tab <?=$filter==='Payment'?'active':''?>">Payments</a>
      <a href="?module=User"    class="filter-tab <?=$filter==='User'?'active':''?>">Users</a>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="panel-title">Activity Timeline</div>
    <div class="panel-sub">Chronological log of all system events</div>
  </div>
  <div class="panel-body">
    <?php if(empty($events)): ?>
      <div style="text-align:center;padding:48px;color:var(--text3)">
        <div style="font-size:36px;margin-bottom:12px"></div>
        <p class="text-sm">No activity recorded yet</p>
      </div>
    <?php else: ?>
    <div class="log-list">
      <?php foreach($events as $e):
        $bc = $module_badge[$e['module']] ?? 'bb';
      ?>
      <div class="log-item">
        <div class="log-dot-col">
          <div class="log-dot" style="background:<?=$e['dot']?>;box-shadow:0 0 6px <?=$e['dot']?>55"></div>
          <div class="log-line"></div>
        </div>
        <div class="log-body">
          <div class="log-action"><?= htmlspecialchars($e['title']) ?></div>
          <div class="log-meta">
            <span class="badge <?=$bc?>"><?=$e['module']?></span>
            <span><?= htmlspecialchars($e['detail']) ?></span>
            <span class="mono"><?= date('d M Y H:i', strtotime($e['ts'])) ?></span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php include('_footer.php'); ?>
