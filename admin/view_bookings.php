<?php
include('../config/db.php');
$page_title = 'Bookings';
$page_sub   = 'Manage all passenger reservations';
$active_nav = 'bookings';
assert_admin($conn);

$admin_id = (int)$_SESSION['admin_id'];

// Stops a spreadsheet from running a passenger's name as a formula
function csv_safe($v) {
    return preg_match('/^[=+\-@\t\r]/', (string)$v) && !is_numeric($v) ? "'" . $v : $v;
}

// ── CSV export (admin only, assert_admin already ran)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="bookings_' . date('Y-m-d') . '.csv"');
    $fp  = fopen('php://output', 'w');
    fputcsv($fp, ['ID','Passenger','Email','Phone','Origin','Destination','Bus','Seat','Amount','Status','M-Pesa Code','Travel Date','Booked']);
    $exp = $conn->query("SELECT bk.*,u.name,u.email,u.phone,r.origin,r.destination,bs.bus_name,p.mpesa_code FROM bookings bk JOIN users u ON bk.user_id=u.id JOIN routes r ON bk.route_id=r.id JOIN buses bs ON r.bus_id=bs.id LEFT JOIN payments p ON p.booking_id=bk.id ORDER BY bk.id DESC");
    while ($row = $exp->fetch_assoc()) {
        fputcsv($fp, array_map('csv_safe', [$row['id'],$row['name'],$row['email'],$row['phone'],$row['origin'],$row['destination'],$row['bus_name'],$row['seat_number'],$row['total_price'],$row['status'],$row['mpesa_code']??'',$row['travel_date'],$row['booking_date']]));
    }
    fclose($fp);
    security_log_event($conn, 'bookings_exported_csv', $admin_id, '');
    exit;
}

// ── Cancel booking (prepared, admin only)
if (isset($_GET['cancel'])) {
    csrf_verify_link();
    $id  = safe_int($_GET['cancel'], 1);
    $pf  = in_array($_GET['pf'] ?? '', ['all','confirmed','pending','cancelled']) ? $_GET['pf'] : 'all';
    $stmt = $conn->prepare("UPDATE bookings SET status='cancelled' WHERE id = ?");
    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
    security_log_event($conn, 'booking_cancelled_by_admin', $admin_id, "booking_id=$id");
    header("Location: view_bookings.php?filter=$pf&msg=cancelled"); exit;
}

// ── Filter & search — whitelist filter, escape search
$allowed_filters = ['all','confirmed','pending','cancelled'];
$filter  = in_array($_GET['filter'] ?? '', $allowed_filters) ? $_GET['filter'] : 'all';
$search_raw = trim($_GET['search'] ?? '');
$search     = $search_raw;
$page    = max(1, safe_int($_GET['p'] ?? 1, 1));
$per     = 15;
$offset  = ($page - 1) * $per;

// Build WHERE safely — no raw interpolation
$where_parts = ['1=1'];
$bind_types  = '';
$bind_vals   = [];

if ($filter !== 'all') {
    $where_parts[] = "bk.status = ?";
    $bind_types   .= 's';
    $bind_vals[]   = $filter;
}

if ($search_raw !== '') {
    $like = '%' . escape_like($conn, $search_raw) . '%';
    $where_parts[] = "(u.name LIKE ? OR r.origin LIKE ? OR r.destination LIKE ? OR CAST(bk.id AS CHAR) = ? OR p.mpesa_code LIKE ? OR CONCAT('SK',UPPER(LEFT(MD5(CONCAT(bk.id,bk.user_id)),8))) = ?)";
    $bind_types   .= 'ssssss';
    $bind_vals     = array_merge($bind_vals, [$like, $like, $like, $search_raw, $like, strtoupper($search_raw)]);
}

$where = 'WHERE ' . implode(' AND ', $where_parts);

// Count total rows
$count_sql = "SELECT COUNT(*) c FROM bookings bk JOIN users u ON bk.user_id=u.id JOIN routes r ON bk.route_id=r.id JOIN buses bs ON r.bus_id=bs.id LEFT JOIN payments p ON p.booking_id=bk.id $where";
$cstmt = $conn->prepare($count_sql);
if ($bind_types) $cstmt->bind_param($bind_types, ...$bind_vals);
$cstmt->execute();
$total_rows  = $cstmt->get_result()->fetch_assoc()['c'];
$cstmt->close();
$total_pages = max(1, (int)ceil($total_rows / $per));

// Fetch page
$data_sql = "SELECT bk.*,u.name uname,u.email,u.phone,r.origin,r.destination,r.departure_time,bs.bus_name,p.mpesa_code,p.payment_status,p.amount FROM bookings bk JOIN users u ON bk.user_id=u.id JOIN routes r ON bk.route_id=r.id JOIN buses bs ON r.bus_id=bs.id LEFT JOIN payments p ON p.booking_id=bk.id $where ORDER BY bk.booking_date DESC LIMIT ? OFFSET ?";
$dstmt = $conn->prepare($data_sql);
$full_types = $bind_types . 'ii';
$full_vals  = array_merge($bind_vals, [$per, $offset]);
$dstmt->bind_param($full_types, ...$full_vals);
$dstmt->execute();
$rows = $dstmt->get_result();
$dstmt->close();

// Status counts (simple, no user input)
$counts = [];
foreach (['all','confirmed','pending','cancelled'] as $s) {
    $w = $s === 'all' ? "" : "WHERE status='$s'";
    $counts[$s] = $conn->query("SELECT COUNT(*) c FROM bookings $w")->fetch_assoc()['c'];
}

include('_layout.php');
?>

<?php if(isset($_GET['msg'])): ?>
<div class="alert alert-info">Info: Booking cancelled and seat released.</div>
<?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">All Bookings</div>
    <div class="page-sub"><?= number_format($total_rows) ?> reservations found</div>
  </div>
  <div class="page-actions">
    <a href="?export=csv" class="btn btn-ghost btn-sm"> Export CSV</a>
  </div>
</div>

<!-- Search + Filters -->
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px">
  <form method="GET" style="display:flex;gap:8px;flex:1;max-width:400px">
    <input type="hidden" name="filter" value="<?= $filter ?>">
    <div class="search-bar" style="flex:1">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="search" placeholder="Name, route, ID, M-Pesa code…" value="<?= htmlspecialchars($search) ?>">
    </div>
    <button type="submit" class="btn btn-primary btn-sm">Search</button>
    <?php if($search): ?><a href="?filter=<?=$filter?>" class="btn btn-ghost btn-sm">x</a><?php endif; ?>
  </form>

  <div class="filter-tabs">
    <?php foreach(['all'=>'All','confirmed'=>'Confirmed','pending'=>'Pending','cancelled'=>'Cancelled'] as $k=>$lbl): ?>
    <a href="?filter=<?=$k?><?=$search?"&search=".urlencode($search):''?>" class="filter-tab <?=$filter===$k?'active':''?>">
      <?=$lbl?> <span class="tab-count">(<?=$counts[$k]?>)</span>
    </a>
    <?php endforeach; ?>
  </div>
</div>

<div class="panel">
  <table class="tbl">
    <thead>
      <tr>
        <th>#</th><th>Passenger</th><th>Route</th><th>Bus</th>
        <th>Seat</th><th>Travel</th><th>Amount</th><th>M-Pesa</th>
        <th>Status</th><th>Booked</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
    <?php $n=0; while($b=$rows->fetch_assoc()): $n++; ?>
    <tr>
      <td class="mono text-dim fw-600">#<?=$b['id']?></td>
      <td>
        <div class="user-cell">
          <div class="avatar avatar-sm"><?=strtoupper(substr($b['uname'],0,1))?></div>
          <div>
            <div class="user-cell-name"><?=htmlspecialchars($b['uname'])?></div>
            <div class="user-cell-sub"><?= e($b['phone'] ?: $b['email']) ?></div>
          </div>
        </div>
      </td>
      <td class="fw-600"><?= e($b['origin']) ?> → <?= e($b['destination']) ?></td>
      <td class="text-dim"><?= e($b['bus_name']) ?></td>
      <td><span class="badge bb"><?=$b['seat_number']?></span></td>
      <td class="mono text-xs"><?=date('d M y',strtotime($b['travel_date']))?>, <?=date('H:i',strtotime($b['departure_time']))?></td>
      <td class="mono fw-700">KES <?=number_format($b['total_price'])?></td>
      <td><span class="mono text-xs text-green"><?= e($b['mpesa_code'] ?? '—') ?></span></td>
      <td>
        <?php if($b['status']==='confirmed'): ?><span class="badge bg">Confirmed</span>
        <?php elseif($b['status']==='pending'):?><span class="badge by">Pending</span>
        <?php else:?><span class="badge br">Cancelled</span><?php endif;?>
      </td>
      <td class="mono text-xs text-dim"><?=date('d M y',strtotime($b['booking_date']))?></td>
      <td>
        <?php if($b['status']!=='cancelled'): ?>
        <a href="?cancel=<?=$b['id']?>&csrf_token=<?=csrf_token()?>&pf=<?=$filter?><?=$search?"&search=".urlencode($search):''?>"
           onclick="return confirm('Cancel booking #<?=$b['id']?>? This cannot be undone.')"
           class="btn btn-danger btn-xs">Cancel</a>
        <?php else: ?>
        <span class="text-dim text-xs">—</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endwhile; ?>
    <?php if(!$n): ?><tr><td colspan="11" class="tbl-empty">No bookings found<?=$search?" for \"".htmlspecialchars($search)."\"":" in this filter"?></td></tr><?php endif; ?>
    </tbody>
  </table>

  <!-- Pagination -->
  <?php if($total_pages > 1): ?>
  <div class="panel-foot" style="display:flex;align-items:center;justify-content:space-between">
    <span class="text-dim text-xs">Showing <?=$offset+1?>–<?=min($offset+$per,$total_rows)?> of <?=number_format($total_rows)?></span>
    <div style="display:flex;gap:6px">
      <?php if($page>1): ?><a href="?filter=<?=$filter?>&p=<?=$page-1?><?=$search?"&search=".urlencode($search):''?>" class="btn btn-ghost btn-xs">← Prev</a><?php endif; ?>
      <?php for($pp=max(1,$page-2);$pp<=min($total_pages,$page+2);$pp++): ?>
        <a href="?filter=<?=$filter?>&p=<?=$pp?><?=$search?"&search=".urlencode($search):''?>" class="btn btn-xs <?=$pp===$page?'btn-primary':'btn-ghost'?>"><?=$pp?></a>
      <?php endfor; ?>
      <?php if($page<$total_pages): ?><a href="?filter=<?=$filter?>&p=<?=$page+1?><?=$search?"&search=".urlencode($search):''?>" class="btn btn-ghost btn-xs">Next →</a><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php include('_footer.php'); ?>
