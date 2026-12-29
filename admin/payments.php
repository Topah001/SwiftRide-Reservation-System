<?php
include('../config/db.php');
$page_title = 'Payments';
$page_sub   = 'M-Pesa transaction records';
$active_nav = 'payments';
assert_admin($conn);

$admin_id = (int)$_SESSION['admin_id'];

// Export CSV (admin-guarded)
if (isset($_GET['export'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="payments_' . date('Y-m-d') . '.csv"');
    $fp = fopen('php://output', 'w');
    fputcsv($fp, ['ID','Booking #','Passenger','Route','Amount','Phone','M-Pesa Code','Status','Date']);
    $ex = $conn->query("SELECT p.*,u.name,b.seat_number,r.origin,r.destination FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id JOIN routes r ON b.route_id=r.id ORDER BY p.id DESC");
    while ($r = $ex->fetch_assoc()) {
        fputcsv($fp, [$r['id'],$r['booking_id'],$r['name'],$r['origin'].'→'.$r['destination'],$r['amount'],$r['phone_number'],$r['mpesa_code'],$r['payment_status'],$r['payment_date']]);
    }
    fclose($fp);
    security_log_event($conn, 'payments_exported_csv', $admin_id, '');
    exit;
}

include('_layout.php');

// Whitelist filter — never interpolate user input into SQL
$allowed_filters = ['all','completed','pending','failed'];
$filter = in_array($_GET['filter'] ?? '', $allowed_filters) ? $_GET['filter'] : 'all';

if ($filter !== 'all') {
    $stmt = $conn->prepare("SELECT p.*,b.seat_number,b.total_price,b.status bk_status,u.name uname,u.email,u.phone,r.origin,r.destination,bs.bus_name FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id JOIN routes r ON b.route_id=r.id JOIN buses bs ON r.bus_id=bs.id WHERE p.payment_status = ? ORDER BY p.payment_date DESC");
    $stmt->bind_param('s', $filter);
    $stmt->execute();
    $payments = $stmt->get_result();
    $stmt->close();
} else {
    $payments = $conn->query("SELECT p.*,b.seat_number,b.total_price,b.status bk_status,u.name uname,u.email,u.phone,r.origin,r.destination,bs.bus_name FROM payments p JOIN bookings b ON p.booking_id=b.id JOIN users u ON b.user_id=u.id JOIN routes r ON b.route_id=r.id JOIN buses bs ON r.bus_id=bs.id ORDER BY p.payment_date DESC");
}

$total_rev  = $conn->query("SELECT COALESCE(SUM(amount),0) v FROM payments WHERE payment_status='completed'")->fetch_assoc()['v'];
$count_comp = $conn->query("SELECT COUNT(*) v FROM payments WHERE payment_status='completed'")->fetch_assoc()['v'];
$count_pend = $conn->query("SELECT COUNT(*) v FROM payments WHERE payment_status='pending'")->fetch_assoc()['v'];
$avg_ticket = $count_comp > 0 ? round($total_rev / $count_comp) : 0;
?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Payment Records</div>
    <div class="page-sub">All M-Pesa transactions</div>
  </div>
  <div class="page-actions">
    <a href="?export=1" class="btn btn-ghost btn-sm"> Export CSV</a>
  </div>
</div>

<div class="stat-grid stat-grid-3 mb-6">
  <div class="stat-card sc-green">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div>
    <div class="sc-val">KES <?=number_format($total_rev)?></div>
    <div class="sc-label">Total Revenue Collected</div>
    <div class="sc-change up">↑ <?=$count_comp?> transactions</div>
  </div>
  <div class="stat-card sc-amber">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></div>
    <div class="sc-val"><?=$count_pend?></div>
    <div class="sc-label">Pending Transactions</div>
    <?php if($count_pend>0): ?><div class="sc-change down">Awaiting confirmation</div><?php else: ?><div class="sc-change flat">All clear</div><?php endif; ?>
  </div>
  <div class="stat-card sc-blue">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></div>
    <div class="sc-val">KES <?=number_format($avg_ticket)?></div>
    <div class="sc-label">Average Ticket Value</div>
    <div class="sc-change flat">Per transaction</div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div>
      <div class="panel-title">Transaction Log</div>
      <div class="panel-sub">Chronological M-Pesa payment records</div>
    </div>
    <div class="filter-tabs">
      <a href="?filter=all"       class="filter-tab <?=$filter==='all'?'active':''?>">All</a>
      <a href="?filter=completed" class="filter-tab <?=$filter==='completed'?'active':''?>">Completed</a>
      <a href="?filter=pending"   class="filter-tab <?=$filter==='pending'?'active':''?>">Pending</a>
      <a href="?filter=failed"    class="filter-tab <?=$filter==='failed'?'active':''?>">Failed</a>
    </div>
  </div>
  <table class="tbl">
    <thead>
      <tr><th>Txn #</th><th>Passenger</th><th>Route</th><th>Seat</th><th>Amount</th><th>M-Pesa Code</th><th>Phone</th><th>Status</th><th>Date & Time</th></tr>
    </thead>
    <tbody>
    <?php $n=0; while($p=$payments->fetch_assoc()): $n++; ?>
    <tr>
      <td class="mono text-dim fw-600">#<?=$p['id']?></td>
      <td>
        <div class="user-cell">
          <div class="avatar avatar-sm"><?=strtoupper(substr($p['uname'],0,1))?></div>
          <div>
            <div class="user-cell-name"><?=htmlspecialchars($p['uname'])?></div>
            <div class="user-cell-sub"><?= e($p['email']) ?></div>
          </div>
        </div>
      </td>
      <td class="fw-600"><?= e($p['origin']) ?> → <?= e($p['destination']) ?></td>
      <td><span class="badge bb"><?=$p['seat_number']?></span></td>
      <td class="mono fw-700">KES <?=number_format($p['amount'])?></td>
      <td><span class="mono text-xs text-green"><?=$p['mpesa_code']??'—'?></span></td>
      <td class="mono text-xs text-dim"><?=$p['phone_number']??'—'?></td>
      <td>
        <?php if($p['payment_status']==='completed'): ?><span class="badge bg">Completed</span>
        <?php elseif($p['payment_status']==='pending'): ?><span class="badge by">Pending</span>
        <?php else: ?><span class="badge br">Failed</span><?php endif; ?>
      </td>
      <td class="mono text-xs text-dim"><?=date('d M y H:i',strtotime($p['payment_date']))?></td>
    </tr>
    <?php endwhile; ?>
    <?php if(!$n): ?><tr><td colspan="9" class="tbl-empty">No payment records found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php include('_footer.php'); ?>
