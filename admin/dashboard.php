<?php
include('../config/db.php');
$page_title = 'Dashboard';
$page_sub   = 'Real-time overview · ' . date('l, d F Y');
$active_nav = 'dashboard';
assert_admin($conn);
include('_layout.php');
// Core stats
$stats = [
  'total_bookings'  => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM bookings WHERE status='confirmed'"))['c'],
  'pending'         => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM bookings WHERE status='pending'"))['c'],
  'cancelled'       => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM bookings WHERE status='cancelled'"))['c'],
  'total_users'     => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users"))['c'],
  'total_buses'     => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM buses"))['c'],
  'total_routes'    => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM routes"))['c'],
  'total_revenue'   => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(amount),0) c FROM payments WHERE payment_status='completed'"))['c'],
  'today_bookings'  => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM bookings WHERE DATE(booking_date)=CURDATE()"))['c'],
  'today_revenue'   => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(p.amount),0) c FROM payments p JOIN bookings b ON p.booking_id=b.id WHERE DATE(b.booking_date)=CURDATE() AND p.payment_status='completed'"))['c'],
  'new_users_today' => mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM users WHERE DATE(created_at)=CURDATE()"))['c'],
];
// 7-day revenue spark
$spark = [];
for ($i = 6; $i >= 0; $i--) {
    $d  = date('Y-m-d', strtotime("-$i days"));
    $lbl = date('D', strtotime("-$i days"));
    $rev = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(p.amount),0) v FROM payments p JOIN bookings b ON p.booking_id=b.id WHERE DATE(b.booking_date)='$d' AND p.payment_status='completed'"))['v'];
    $bks = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE DATE(booking_date)='$d' AND status='confirmed'"))['v'];
    $spark[] = ['label'=>$lbl,'revenue'=>(float)$rev,'bookings'=>(int)$bks];
}
// 6-month revenue
$monthly = [];
for ($i = 5; $i >= 0; $i--) {
    $m   = date('Y-m', strtotime("-$i months"));
    $lbl = date('M y', strtotime("-$i months"));
    $rev = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(p.amount),0) v FROM payments p JOIN bookings b ON p.booking_id=b.id WHERE DATE_FORMAT(b.booking_date,'%Y-%m')='$m' AND p.payment_status='completed'"))['v'];
    $bks = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE DATE_FORMAT(booking_date,'%Y-%m')='$m' AND status='confirmed'"))['v'];
    $monthly[] = ['label'=>$lbl,'revenue'=>(float)$rev,'bookings'=>(int)$bks];
}
// Popular routes
$pop_routes = [];
$rr = mysqli_query($conn,"SELECT r.origin,r.destination,COUNT(b.id) cnt FROM bookings b JOIN routes r ON b.route_id=r.id WHERE b.status='confirmed' GROUP BY r.id ORDER BY cnt DESC LIMIT 5");
$max_cnt = 1;
while ($row = mysqli_fetch_assoc($rr)) { $pop_routes[] = $row; $max_cnt = max($max_cnt,$row['cnt']); }
// Recent bookings (8)
$recent_bk = mysqli_query($conn,"SELECT bk.*,u.name uname,r.origin,r.destination,bs.bus_name FROM bookings bk JOIN users u ON bk.user_id=u.id JOIN routes r ON bk.route_id=r.id JOIN buses bs ON r.bus_id=bs.id ORDER BY bk.booking_date DESC LIMIT 8");
// Recent payments (5)
$recent_pay = mysqli_query($conn,"SELECT p.*,u.name uname,r.origin,r.destination FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id JOIN routes r ON b.route_id=r.id ORDER BY p.payment_date DESC LIMIT 5");
// Top users by spending
$top_users = mysqli_query($conn,"SELECT u.name,u.email,COUNT(b.id) trips,COALESCE(SUM(b.total_price),0) spent FROM users u LEFT JOIN bookings b ON b.user_id=u.id AND b.status='confirmed' GROUP BY u.id ORDER BY spent DESC LIMIT 5");
?>

<!-- PAGE HEADER -->
<div class="page-header">
  <div class="page-title-block">
    <div class="page-kicker">SwiftRide Operations</div>
    <div class="page-title">Admin Dashboard</div>
    <div class="page-sub">All metrics are live · <?= date('H:i') ?> EAT</div>
  </div>
  <div class="page-actions">
    <a href="reports.php" class="btn btn-ghost btn-sm">Full Reports</a>
    <a href="view_bookings.php?export=csv" class="btn btn-primary btn-sm"> Export CSV</a>
  </div>
</div>

<!-- STAT CARDS -->
<div class="stat-grid mb-6">
  <div class="stat-card sc-blue">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v2z"/></svg></div>
    <div class="sc-val"><?= number_format($stats['total_bookings']) ?></div>
    <div class="sc-label">Confirmed Bookings</div>
    <div class="sc-change up">↑ <?= $stats['today_bookings'] ?> today</div>
  </div>
  <div class="stat-card sc-green">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
    <div class="sc-val">KES <?= number_format($stats['total_revenue']) ?></div>
    <div class="sc-label">Total Revenue</div>
    <div class="sc-change up">↑ KES <?= number_format($stats['today_revenue']) ?> today</div>
  </div>
  <div class="stat-card sc-amber">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
    <div class="sc-val"><?= number_format($stats['pending']) ?></div>
    <div class="sc-label">Pending Payments</div>
    <?php if($stats['pending']>0): ?>
    <a href="view_bookings.php?filter=pending" class="sc-change down" style="text-decoration:none">Warning: Needs action</a>
    <?php else: ?>
    <div class="sc-change flat">All clear</div>
    <?php endif; ?>
  </div>
  <div class="stat-card sc-purple">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
    <div class="sc-val"><?= number_format($stats['total_users']) ?></div>
    <div class="sc-label">Registered Users</div>
    <div class="sc-change <?= $stats['new_users_today']>0?'up':'flat' ?>">↑ <?= $stats['new_users_today'] ?> new today</div>
  </div>
</div>

<!-- CHARTS ROW -->
<div class="grid-2 mb-6" style="align-items:start">
  <!-- 6-month revenue bar -->
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Revenue Overview</div>
        <div class="panel-sub">Monthly revenue — last 6 months</div>
      </div>
      <span class="badge bb">KES <?= number_format($stats['total_revenue']) ?></span>
    </div>
    <div class="panel-body">
      <canvas id="chartRevenue" height="140"></canvas>
    </div>
  </div>

  <!-- 7-day sparkline + bookings -->
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">7-Day Activity</div>
        <div class="panel-sub">Bookings & revenue — last 7 days</div>
      </div>
      <span class="badge bg"><?= $stats['total_bookings'] ?> total</span>
    </div>
    <div class="panel-body">
      <canvas id="chartWeek" height="140"></canvas>
    </div>
  </div>
</div>

<!-- ROUTES + OVERVIEW ROW -->
<div class="grid-2-1 mb-6" style="align-items:start">
  <!-- Popular routes -->
  <div class="panel">
    <div class="panel-head">
      <div>
        <div class="panel-title">Popular Routes</div>
        <div class="panel-sub">Top 5 by confirmed bookings</div>
      </div>
      <a href="manage_routes.php" class="btn btn-ghost btn-sm">Manage →</a>
    </div>
    <div class="panel-body" style="padding-top:12px">
      <?php if(empty($pop_routes)): ?>
        <p class="text-dim text-sm" style="text-align:center;padding:20px">No booking data yet</p>
      <?php endif; ?>
      <?php
      $pb_classes = ['pb-blue','pb-green','pb-amber','pb-purple','pb-teal'];
      foreach ($pop_routes as $i => $r):
        $pct = round(($r['cnt']/$max_cnt)*100);
      ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px">
        <div style="width:24px;height:24px;border-radius:6px;background:var(--surface2);display:flex;align-items:center;justify-content:center;font-size:10px;font-weight:700;color:var(--text3);flex-shrink:0;font-family:'JetBrains Mono',monospace"><?= $i+1 ?></div>
        <div style="flex:1;min-width:0">
          <div style="font-size:13px;font-weight:600;color:var(--text);margin-bottom:5px"><?= e($r['origin']) ?> → <?= e($r['destination']) ?></div>
          <div class="progress"><div class="progress-bar <?= $pb_classes[$i] ?>" style="width:<?= $pct ?>%"></div></div>
        </div>
        <div style="text-align:right;flex-shrink:0">
          <div style="font-size:14px;font-weight:700;color:var(--text);font-family:'JetBrains Mono',monospace"><?= $r['cnt'] ?></div>
          <div style="font-size:10px;color:var(--text3)">trips</div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- System overview mini -->
  <div style="display:flex;flex-direction:column;gap:var(--s2)">
    <div class="panel">
      <div class="panel-head"><div class="panel-title">Fleet Status</div></div>
      <div class="panel-body-sm">
        <?php
        $mini = [
          ['Buses',$stats['total_buses'],'sc-blue'],
          ['Routes',$stats['total_routes'],'sc-green'],
          ['Confirmed',$stats['total_bookings'],'sc-teal'],
          ['Cancelled',$stats['cancelled'],'sc-red'],
        ];
        foreach($mini as [$lbl,$val,$cls]):
        ?>
        <div style="display:flex;align-items:center;justify-content:space-between;padding:10px;border-radius:var(--r1);margin-bottom:4px;background:var(--surface);border:1px solid var(--border)">
          <div style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--text2)"><?= $lbl ?></div>
          <div style="font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--text)"><?= $val ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><div class="panel-title">Quick Actions</div></div>
      <div class="panel-body-sm" style="display:flex;flex-direction:column;gap:8px">
        <a href="manage_buses.php"  class="btn btn-ghost btn-sm btn-full">+ Add Bus</a>
        <a href="manage_routes.php" class="btn btn-ghost btn-sm btn-full">+ Add Route</a>
        <a href="promo_codes.php"   class="btn btn-ghost btn-sm btn-full">+ Create Promo</a>
        <a href="view_bookings.php" class="btn btn-primary btn-sm btn-full">View All Bookings</a>
      </div>
    </div>
  </div>
</div>

<!-- RECENT BOOKINGS TABLE -->
<div class="panel mb-6">
  <div class="panel-head">
    <div>
      <div class="panel-title">Recent Bookings</div>
      <div class="panel-sub">Latest 8 reservations</div>
    </div>
    <a href="view_bookings.php" class="btn btn-ghost btn-sm">View All →</a>
  </div>
  <table class="tbl">
    <thead>
      <tr>
        <th>#</th><th>Passenger</th><th>Route</th><th>Bus</th>
        <th>Seat</th><th>Amount</th><th>Status</th><th>Date</th>
      </tr>
    </thead>
    <tbody>
    <?php $n=0; while ($b = mysqli_fetch_assoc($recent_bk)): $n++; ?>
    <tr>
      <td class="mono text-dim fw-600">#<?= $b['id'] ?></td>
      <td>
        <div class="user-cell">
          <div class="avatar avatar-sm"><?= strtoupper(substr($b['uname'],0,1)) ?></div>
          <span class="fw-600"><?= htmlspecialchars($b['uname']) ?></span>
        </div>
      </td>
      <td><?= e($b['origin']) ?> → <?= e($b['destination']) ?></td>
      <td class="text-dim"><?= e($b['bus_name']) ?></td>
      <td><span class="badge bb"><?= $b['seat_number'] ?></span></td>
      <td><strong class="mono">KES <?= number_format($b['total_price']) ?></strong></td>
      <td>
        <?php if($b['status']==='confirmed'): ?><span class="badge bg">Confirmed</span>
        <?php elseif($b['status']==='pending'):?><span class="badge by">Pending</span>
        <?php else: ?><span class="badge br">Cancelled</span><?php endif; ?>
      </td>
      <td class="text-dim mono text-xs"><?= date('d M y H:i',strtotime($b['booking_date'])) ?></td>
    </tr>
    <?php endwhile; ?>
    <?php if(!$n): ?><tr><td colspan="8" class="tbl-empty">No bookings yet</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<!-- BOTTOM ROW: Recent Payments + Top Users -->
<div class="grid-2">
  <!-- Recent Payments -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Recent Payments</div>
      <a href="payments.php" class="btn btn-ghost btn-sm">View All →</a>
    </div>
    <table class="tbl">
      <thead><tr><th>Passenger</th><th>Route</th><th>Amount</th><th>Code</th><th>Status</th></tr></thead>
      <tbody>
      <?php $n=0; while($p=mysqli_fetch_assoc($recent_pay)): $n++; ?>
      <tr>
        <td class="fw-600"><?= htmlspecialchars($p['uname']) ?></td>
        <td class="text-dim text-sm"><?= e($p['origin']) ?>→<?= e($p['destination']) ?></td>
        <td class="mono fw-700">KES <?= number_format($p['amount']) ?></td>
        <td><span class="mono text-xs text-green"><?= $p['mpesa_code']??'—' ?></span></td>
        <td>
          <?php if($p['payment_status']==='completed'): ?><span class="badge bg">Paid</span>
          <?php elseif($p['payment_status']==='pending'): ?><span class="badge by">Pending</span>
          <?php else: ?><span class="badge br">Failed</span><?php endif; ?>
        </td>
      </tr>
      <?php endwhile; ?>
      <?php if(!$n): ?><tr><td colspan="5" class="tbl-empty">No payments yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Top Passengers -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Top Passengers</div>
      <a href="manage_users.php" class="btn btn-ghost btn-sm">All Users →</a>
    </div>
    <table class="tbl">
      <thead><tr><th>User</th><th>Trips</th><th>Spent</th></tr></thead>
      <tbody>
      <?php $n=0; while($u=mysqli_fetch_assoc($top_users)): $n++; ?>
      <tr>
        <td>
          <div class="user-cell">
            <div class="avatar avatar-sm"><?= strtoupper(substr($u['name'],0,1)) ?></div>
            <div>
              <div class="fw-600 text-sm"><?= htmlspecialchars($u['name']) ?></div>
              <div class="text-xs text-dim"><?= e($u['email']) ?></div>
            </div>
          </div>
        </td>
        <td><span class="badge bb"><?= $u['trips'] ?></span></td>
        <td class="mono fw-700 text-green">KES <?= number_format($u['spent']) ?></td>
      </tr>
      <?php endwhile; ?>
      <?php if(!$n): ?><tr><td colspan="3" class="tbl-empty">No data yet</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- CHARTS SCRIPT -->
<script>
Chart.defaults.color = '#64748b';
Chart.defaults.borderColor = 'rgba(255,255,255,0.05)';

const chartOpts = (color, fill=false) => ({
  responsive: true,
  plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1a2235', titleColor:'#e2e8f0', bodyColor:'#94a3b8', padding:10, cornerRadius:8 } },
  scales: {
    x: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#64748b', font:{size:11} } },
    y: { grid: { color: 'rgba(255,255,255,0.04)' }, ticks: { color: '#64748b', font:{size:11} } }
  }
});

const monthLabels  = <?= json_encode(array_column($monthly,'label')) ?>;
const monthRevs    = <?= json_encode(array_column($monthly,'revenue')) ?>;
const weekLabels   = <?= json_encode(array_column($spark,'label')) ?>;
const weekRevs     = <?= json_encode(array_column($spark,'revenue')) ?>;
const weekBks      = <?= json_encode(array_column($spark,'bookings')) ?>;

// 6-month bar
new Chart('chartRevenue', {
  type: 'bar',
  data: {
    labels: monthLabels,
    datasets: [{
      data: monthRevs,
      backgroundColor: 'rgba(59,130,246,0.2)',
      borderColor: '#3b82f6',
      borderWidth: 2,
      borderRadius: 6,
      borderSkipped: false,
    }]
  },
  options: chartOpts('#3b82f6')
});

// 7-day dual-axis line
new Chart('chartWeek', {
  type: 'line',
  data: {
    labels: weekLabels,
    datasets: [
      {
        label: 'Revenue (KES)',
        data: weekRevs,
        borderColor: '#10b981',
        backgroundColor: 'rgba(16,185,129,0.08)',
        borderWidth: 2.5, fill: true, tension: 0.4,
        pointBackgroundColor: '#10b981', pointRadius: 4, yAxisID: 'y',
      },
      {
        label: 'Bookings',
        data: weekBks,
        borderColor: '#3b82f6',
        backgroundColor: 'transparent',
        borderWidth: 2, borderDash: [4,4],
        pointBackgroundColor: '#3b82f6', pointRadius: 3, yAxisID: 'y1',
      }
    ]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: true, labels: { color:'#94a3b8', font:{size:11}, boxWidth:12, usePointStyle:true } }, tooltip: { backgroundColor:'#1a2235', titleColor:'#e2e8f0', bodyColor:'#94a3b8', padding:10, cornerRadius:8 } },
    scales: {
      x:  { grid: { color:'rgba(255,255,255,0.04)' }, ticks: { color:'#64748b', font:{size:11} } },
      y:  { grid: { color:'rgba(255,255,255,0.04)' }, ticks: { color:'#64748b', font:{size:11} }, position:'left' },
      y1: { grid: { drawOnChartArea:false }, ticks: { color:'#64748b', font:{size:11} }, position:'right' }
    }
  }
});
</script>

<?php include('_footer.php'); ?>
