<?php
include('../config/db.php');
$page_title = 'User Management';
$page_sub   = 'Manage registered passengers';
$active_nav = 'users';
assert_admin($conn);

// Ensure blocked column exists
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS blocked TINYINT(1) DEFAULT 0");

$admin_id = (int)$_SESSION['admin_id'];

// Toggle block (GET action protected by assert_admin)
if (isset($_GET['toggle'])) {
    csrf_verify_link();
    $id   = safe_int($_GET['toggle'], 1);
    $stmt = $conn->prepare("SELECT blocked FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id); $stmt->execute();
    $row  = $stmt->get_result()->fetch_assoc(); $stmt->close();
    $new  = $row ? ($row['blocked'] ? 0 : 1) : 0;
    $stmt2 = $conn->prepare("UPDATE users SET blocked = ? WHERE id = ?");
    $stmt2->bind_param('ii', $new, $id); $stmt2->execute(); $stmt2->close();
    security_log_event($conn, $new ? 'user_blocked' : 'user_unblocked', $admin_id, "user_id=$id");
    header("Location: manage_users.php"); exit;
}

// Delete user — reviews and payments first, because they point at the bookings
$err = '';
if (isset($_GET['del'])) {
    csrf_verify_link();
    $id = safe_int($_GET['del'], 1);
    $ok = true;
    $conn->begin_transaction();
    foreach ([
        "DELETE rv FROM reviews rv LEFT JOIN bookings b ON rv.booking_id=b.id WHERE rv.user_id=$id OR b.user_id=$id",
        "DELETE p FROM payments p JOIN bookings b ON p.booking_id=b.id WHERE b.user_id=$id",
        "DELETE FROM bookings WHERE user_id=$id",
        "DELETE FROM users WHERE id=$id",
    ] as $sql) {
        $ok = $ok && $conn->query($sql);
    }
    if ($ok) {
        $conn->commit();
        security_log_event($conn, 'user_deleted', $admin_id, "user_id=$id");
        header("Location: manage_users.php?msg=deleted"); exit;
    }
    $conn->rollback();
    $err = "The user could not be deleted.";
}

// Search — use escape_like to prevent wildcard injection
$search_raw = trim($_GET['search'] ?? '');
$search     = $search_raw;
if ($search_raw) {
    $like = '%' . escape_like($conn, $search_raw) . '%';
    $stmt = $conn->prepare("SELECT u.*, COUNT(bk.id) trips, COALESCE(SUM(bk.total_price),0) spent FROM users u LEFT JOIN bookings bk ON bk.user_id=u.id AND bk.status='confirmed' WHERE u.name LIKE ? OR u.email LIKE ? GROUP BY u.id ORDER BY u.created_at DESC");
    $stmt->bind_param('ss', $like, $like);
} else {
    $stmt = $conn->prepare("SELECT u.*, COUNT(bk.id) trips, COALESCE(SUM(bk.total_price),0) spent FROM users u LEFT JOIN bookings bk ON bk.user_id=u.id AND bk.status='confirmed' GROUP BY u.id ORDER BY u.created_at DESC");
}
$stmt->execute();
$users = $stmt->get_result();
$stmt->close();

$total   = $conn->query("SELECT COUNT(*) v FROM users")->fetch_assoc()['v'];
$active  = $conn->query("SELECT COUNT(*) v FROM users WHERE blocked=0")->fetch_assoc()['v'];
$blocked = $conn->query("SELECT COUNT(*) v FROM users WHERE blocked=1")->fetch_assoc()['v'];

include('_layout.php');
?>

<?php if($err): ?><div class="alert alert-error">Warning: <?=htmlspecialchars($err)?></div><?php endif; ?>
<?php if(isset($_GET['msg'])): ?><div class="alert alert-warning">Deleted: User deleted.</div><?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">User Management</div>
    <div class="page-sub"><?=$total?> registered passengers</div>
  </div>
</div>

<div class="stat-grid stat-grid-3 mb-6">
  <div class="stat-card sc-blue">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
    <div class="sc-val"><?=$total?></div>
    <div class="sc-label">Total Users</div>
  </div>
  <div class="stat-card sc-green">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><polyline points="20 6 9 17 4 12"/></svg></div>
    <div class="sc-val"><?=$active?></div>
    <div class="sc-label">Active Users</div>
  </div>
  <div class="stat-card sc-red">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg></div>
    <div class="sc-val"><?=$blocked?></div>
    <div class="sc-label">Blocked Users</div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div class="panel-title">All Users</div>
    <form method="GET" style="display:flex;gap:8px">
      <div class="search-bar">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="search" placeholder="Search name or email…" value="<?=htmlspecialchars($search)?>">
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if($search): ?><a href="manage_users.php" class="btn btn-ghost btn-sm">x</a><?php endif; ?>
    </form>
  </div>
  <table class="tbl">
    <thead><tr><th>#</th><th>User</th><th>Phone</th><th>Trips</th><th>Total Spent</th><th>Joined</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php $n=0; while($u=mysqli_fetch_assoc($users)): $n++; ?>
    <tr>
      <td class="mono text-dim">#<?=$u['id']?></td>
      <td>
        <div class="user-cell">
          <div class="avatar avatar-sm" style="<?=$u['blocked']?'opacity:.4':''?>"><?=strtoupper(substr($u['name'],0,1))?></div>
          <div>
            <div class="user-cell-name <?=$u['blocked']?'text-dim':''?>"><?=htmlspecialchars($u['name'])?></div>
            <div class="user-cell-sub"><?= e($u['email']) ?></div>
          </div>
        </div>
      </td>
      <td class="mono text-dim text-xs"><?=$u['phone']??'—'?></td>
      <td><span class="badge bb"><?=$u['trips']?> trips</span></td>
      <td class="mono fw-700 text-green">KES <?=number_format($u['spent'])?></td>
      <td class="mono text-xs text-dim"><?=date('d M Y',strtotime($u['created_at']))?></td>
      <td>
        <?php if($u['blocked']): ?><span class="badge br">Blocked</span>
        <?php else: ?><span class="badge bg">Active</span><?php endif; ?>
      </td>
      <td>
        <div style="display:flex;gap:6px">
          <a href="?toggle=<?=$u['id']?>&csrf_token=<?=csrf_token()?>" class="btn btn-sm btn-xs <?=$u['blocked']?'btn-success':'btn-warning'?>">
            <?=$u['blocked']?'Unblock':'Block'?>
          </a>
          <a href="?del=<?=$u['id']?>&csrf_token=<?=csrf_token()?>" onclick="return confirm('Permanently delete user and their bookings, payments and reviews?')" class="btn btn-danger btn-xs">Del</a>
        </div>
      </td>
    </tr>
    <?php endwhile; ?>
    <?php if(!$n): ?><tr><td colspan="8" class="tbl-empty">No users found</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<?php include('_footer.php'); ?>
