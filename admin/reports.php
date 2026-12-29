<?php
include('../config/db.php');
$page_title = 'Reports & Analytics';
$page_sub   = 'Comprehensive business intelligence';
$active_nav = 'reports';
assert_admin($conn);
include('_layout.php');

// 12-month trend
$monthly = [];
for ($i=11;$i>=0;$i--) {
    $m   = date('Y-m',strtotime("-$i months"));
    $lbl = date('M y',strtotime("-$i months"));
    $rev = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(p.amount),0) v FROM payments p JOIN bookings b ON p.booking_id=b.id WHERE DATE_FORMAT(b.booking_date,'%Y-%m')='$m' AND p.payment_status='completed'"))['v'];
    $bks = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE DATE_FORMAT(booking_date,'%Y-%m')='$m' AND status='confirmed'"))['v'];
    $monthly[] = ['label'=>$lbl,'revenue'=>(float)$rev,'bookings'=>(int)$bks];
}

// Booking status distribution
$conf = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE status='confirmed'"))['v'];
$pend = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE status='pending'"))['v'];
$canc = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE status='cancelled'"))['v'];
$total_bk = $conf+$pend+$canc;

// KPIs
$total_rev = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COALESCE(SUM(amount),0) v FROM payments WHERE payment_status='completed'"))['v'];
$avg_ticket= $conf>0 ? round($total_rev/$conf) : 0;
$success_rate = $total_bk>0 ? round(($conf/$total_bk)*100) : 0;

// Route performance
$route_perf = mysqli_query($conn,"SELECT r.origin,r.destination,COUNT(b.id) bookings,COALESCE(SUM(b.total_price),0) revenue,bs.total_seats FROM routes r LEFT JOIN bookings b ON b.route_id=r.id AND b.status='confirmed' JOIN buses bs ON r.bus_id=bs.id GROUP BY r.id ORDER BY bookings DESC LIMIT 10");

// Bus utilization
$bus_util = mysqli_query($conn,"SELECT bs.bus_name,bs.bus_number,bs.total_seats,COUNT(b.id) bookings FROM buses bs LEFT JOIN routes r ON r.bus_id=bs.id LEFT JOIN bookings b ON b.route_id=r.id AND b.status='confirmed' GROUP BY bs.id ORDER BY bookings DESC");

// Day-of-week breakdown
$dow = [];
$dow_labels = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
for($d=0;$d<7;$d++) {
    $cnt = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) v FROM bookings WHERE DAYOFWEEK(booking_date)=".($d+1)." AND status='confirmed'"))['v'];
    $dow[] = (int)$cnt;
}
?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Reports & Analytics</div>
    <div class="page-sub">Full performance data for SwiftRide operations</div>
  </div>
  <div class="page-actions">
    <a href="view_bookings.php?export=csv" class="btn btn-ghost btn-sm"> Export Data</a>
  </div>
</div>

<!-- KPI CARDS -->
<div class="stat-grid mb-6">
  <div class="stat-card sc-green">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
    <div class="sc-val">KES <?=number_format($total_rev)?></div>
    <div class="sc-label">Total Revenue</div>
    <div class="sc-change flat">All-time</div>
  </div>
  <div class="stat-card sc-blue">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v2z"/></svg></div>
    <div class="sc-val"><?=number_format($conf)?></div>
    <div class="sc-label">Confirmed Bookings</div>
    <div class="sc-change flat">of <?=$total_bk?> total</div>
  </div>
  <div class="stat-card sc-amber">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></div>
    <div class="sc-val">KES <?=number_format($avg_ticket)?></div>
    <div class="sc-label">Avg. Ticket Value</div>
    <div class="sc-change flat">Per booking</div>
  </div>
  <div class="stat-card sc-purple">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
    <div class="sc-val"><?=$success_rate?>%</div>
    <div class="sc-label">Booking Success Rate</div>
    <div class="sc-change <?=$success_rate>=70?'up':'down'?>"><?=$success_rate>=70?'↑ Good':'↓ Needs work'?></div>
  </div>
</div>

<!-- CHARTS 2x2 -->
<div class="grid-2 mb-6">
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Monthly Revenue (12m)</div>
    </div>
    <div class="panel-body"><canvas id="chartMonthly" height="160"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Booking Status Distribution</div>
    </div>
    <div class="panel-body" style="display:flex;align-items:center;gap:24px">
      <canvas id="chartPie" style="max-height:180px;max-width:180px;flex-shrink:0"></canvas>
      <div style="flex:1">
        <?php foreach([['Confirmed',$conf,'#10b981'],['Pending',$pend,'#f59e0b'],['Cancelled',$canc,'#ef4444']] as [$lbl,$val,$clr]):
          $pct=$total_bk>0?round(($val/$total_bk)*100):0; ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
          <div style="display:flex;align-items:center;gap:8px">
            <div style="width:10px;height:10px;border-radius:50%;background:<?=$clr?>"></div>
            <span style="font-size:13px"><?=$lbl?></span>
          </div>
          <div>
            <span class="mono fw-700"><?=$val?></span>
            <span class="text-dim text-xs" style="margin-left:6px"><?=$pct?>%</span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Monthly Booking Volume (12m)</div>
    </div>
    <div class="panel-body"><canvas id="chartBkTrend" height="160"></canvas></div>
  </div>
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Bookings by Day of Week</div>
    </div>
    <div class="panel-body"><canvas id="chartDow" height="160"></canvas></div>
  </div>
</div>

<!-- ROUTE PERFORMANCE TABLE -->
<div class="panel mb-6">
  <div class="panel-head">
    <div class="panel-title">Route Performance</div>
    <div class="panel-sub">Top routes ranked by bookings and revenue</div>
  </div>
  <table class="tbl">
    <thead><tr><th>#</th><th>Route</th><th>Bookings</th><th>Revenue</th><th>Avg/Booking</th><th>Popularity</th></tr></thead>
    <tbody>
    <?php
    $i=1; $rrows=[];
    while($r=mysqli_fetch_assoc($route_perf)) $rrows[]=$r;
    $maxb=max(1,max(array_column($rrows,'bookings')?:[1]));
    foreach($rrows as $r):
      $pct=round(($r['bookings']/$maxb)*100);
      $avg=$r['bookings']>0?round($r['revenue']/$r['bookings']):0;
    ?>
    <tr>
      <td class="mono text-dim"><?=$i++?></td>
      <td class="fw-700"><?= e($r['origin']) ?> → <?= e($r['destination']) ?></td>
      <td><span class="badge bb"><?=$r['bookings']?></span></td>
      <td class="mono fw-700 text-green">KES <?=number_format($r['revenue'])?></td>
      <td class="mono text-dim">KES <?=number_format($avg)?></td>
      <td style="min-width:140px">
        <div style="display:flex;align-items:center;gap:8px">
          <div class="progress" style="flex:1"><div class="progress-bar pb-blue" style="width:<?=$pct?>%"></div></div>
          <span class="mono text-xs text-dim"><?=$pct?>%</span>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- BUS UTILIZATION -->
<div class="panel">
  <div class="panel-head">
    <div class="panel-title">Bus Utilization</div>
    <div class="panel-sub">Bookings per bus relative to capacity</div>
  </div>
  <table class="tbl">
    <thead><tr><th>Bus</th><th>Number Plate</th><th>Capacity</th><th>Bookings</th><th>Utilization</th></tr></thead>
    <tbody>
    <?php while($b=mysqli_fetch_assoc($bus_util)):
      $util=$b['total_seats']>0?min(100,round(($b['bookings']/$b['total_seats'])*100)):0;
      $cls=$util>=80?'pb-red':($util>=50?'pb-amber':'pb-green');
    ?>
    <tr>
      <td class="fw-700"><?= e($b['bus_name']) ?></td>
      <td class="mono text-dim"><?= e($b['bus_number']) ?></td>
      <td class="mono"><?=$b['total_seats']?> seats</td>
      <td><span class="badge bb"><?=$b['bookings']?> trips</span></td>
      <td style="min-width:160px">
        <div style="display:flex;align-items:center;gap:8px">
          <div class="progress" style="flex:1"><div class="progress-bar <?=$cls?>" style="width:<?=$util?>%"></div></div>
          <span class="mono text-xs text-dim"><?=$util?>%</span>
        </div>
      </td>
    </tr>
    <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
Chart.defaults.color='#64748b';
Chart.defaults.borderColor='rgba(255,255,255,0.05)';
const co={responsive:true,plugins:{legend:{display:false},tooltip:{backgroundColor:'#1a2235',titleColor:'#e2e8f0',bodyColor:'#94a3b8',padding:10,cornerRadius:8}},scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{size:11}}},y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#64748b',font:{size:11}}}}};

const ml=<?=json_encode(array_column($monthly,'label'))?>;
const mr=<?=json_encode(array_column($monthly,'revenue'))?>;
const mb=<?=json_encode(array_column($monthly,'bookings'))?>;

new Chart('chartMonthly',{type:'bar',data:{labels:ml,datasets:[{data:mr,backgroundColor:'rgba(59,130,246,0.2)',borderColor:'#3b82f6',borderWidth:2,borderRadius:6}]},options:co});
new Chart('chartPie',{type:'doughnut',data:{labels:['Confirmed','Pending','Cancelled'],datasets:[{data:[<?=$conf?>,<?=$pend?>,<?=$canc?>],backgroundColor:['#10b981','#f59e0b','#ef4444'],borderWidth:0,hoverOffset:4}]},options:{responsive:true,cutout:'72%',plugins:{legend:{display:false}}}});
new Chart('chartBkTrend',{type:'line',data:{labels:ml,datasets:[{data:mb,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,0.08)',borderWidth:2.5,fill:true,tension:0.4,pointBackgroundColor:'#10b981',pointRadius:3}]},options:co});
new Chart('chartDow',{type:'bar',data:{labels:<?=json_encode($dow_labels)?>,datasets:[{data:<?=json_encode($dow)?>,backgroundColor:'rgba(99,102,241,0.2)',borderColor:'#6366f1',borderWidth:2,borderRadius:4}]},options:co});
</script>

<?php include('_footer.php'); ?>
