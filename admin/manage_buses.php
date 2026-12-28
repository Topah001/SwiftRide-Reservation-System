<?php
include('../config/db.php');
$page_title = 'Bus Management';
$page_sub   = 'Add, configure and manage your fleet';
$active_nav = 'buses';
assert_admin($conn);

$msg = ''; $err = '';

// Delete bus (a bus still used by routes cannot be deleted)
if (isset($_GET['del'])) {
    csrf_verify_link();
    $id = safe_int($_GET['del'], 1);
    $used = $conn->query("SELECT COUNT(*) c FROM routes WHERE bus_id=$id")->fetch_assoc()['c'];
    if ($used > 0) {
        $err = "This bus is used by $used route(s). Delete those routes first.";
    } else {
        $s1 = $conn->prepare("DELETE FROM seats WHERE bus_id = ?");
        $s1->bind_param('i', $id); $s1->execute(); $s1->close();
        $s2 = $conn->prepare("DELETE FROM buses WHERE id = ?");
        $s2->bind_param('i', $id); $s2->execute(); $s2->close();
        security_log_event($conn, 'bus_deleted', (int)$_SESSION['admin_id'], "bus_id=$id");
        header("Location: manage_buses.php?msg=deleted"); exit;
    }
}

// Add bus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    csrf_verify();
    $name  = safe_str($_POST['bus_name']   ?? '', 100);
    $num   = safe_str($_POST['bus_number'] ?? '', 20);
    $seats = safe_int($_POST['total_seats']?? 0, 10, 65);
    $type  = in_array($_POST['bus_type'] ?? '', ['Standard','Executive','VIP','Luxury','Express'])
             ? $_POST['bus_type'] : 'Standard';

    if (!$name || !$num) { $err = "Please fill in all fields."; }
    else {
        $stmt = $conn->prepare("INSERT INTO buses (bus_name, bus_number, total_seats, bus_type) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssis', $name, $num, $seats, $type);
        $stmt->execute();
        $bid = $stmt->insert_id;
        $stmt->close();

        // Bulk-insert seats
        $conn->begin_transaction();
        $si = $conn->prepare("INSERT INTO seats (bus_id, seat_number, status) VALUES (?, ?, 'available')");
        for ($i = 1; $i <= $seats; $i++) {
            $si->bind_param('ii', $bid, $i);
            $si->execute();
        }
        $si->close();
        $conn->commit();

        security_log_event($conn, 'bus_added', (int)$_SESSION['admin_id'], "bus=$name seats=$seats");
        $msg = "Bus '$name' added with $seats seats!";
    }
}

$buses = $conn->query("SELECT b.*,
    (SELECT COUNT(*) FROM routes WHERE bus_id=b.id) routes_count,
    (SELECT COUNT(*) FROM bookings bk JOIN routes r ON bk.route_id=r.id WHERE r.bus_id=b.id AND bk.status='confirmed') total_trips
    FROM buses b ORDER BY b.id DESC");

include('_layout.php');
?>

<?php if($msg): ?><div class="alert alert-success">OK: <?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-error">Warning: <?=htmlspecialchars($err)?></div><?php endif; ?>
<?php if(isset($_GET['msg'])&&$_GET['msg']==='deleted'): ?><div class="alert alert-warning">Deleted: Bus deleted.</div><?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Fleet Management</div>
    <div class="page-sub">All registered buses</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Add Bus Form -->
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Add New Bus</div></div>
    <div class="panel-body">
      <form method="POST" class="form-section">
        <?= csrf_field() ?>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">Bus Name</label>
            <input class="form-input" type="text" name="bus_name" placeholder="e.g. Nairobi Express" required>
          </div>
          <div class="form-group">
            <label class="form-label">Number Plate</label>
            <input class="form-input" type="text" name="bus_number" placeholder="e.g. KCA 123A" required>
          </div>
          <div class="form-group">
            <label class="form-label">Total Seats</label>
            <input class="form-input" type="number" name="total_seats" placeholder="40" min="10" max="65" required>
          </div>
          <div class="form-group">
            <label class="form-label">Bus Class</label>
            <select class="form-select" name="bus_type">
              <option>Standard</option>
              <option>Executive</option>
              <option>VIP</option>
              <option>Luxury</option>
              <option>Express</option>
            </select>
          </div>
        </div>
        <button type="submit" name="add" class="btn btn-primary btn-full mt-4">+ Add Bus</button>
      </form>
    </div>
  </div>

  <!-- Bus List -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">Registered Buses</div>
      <span class="badge bb"><?=mysqli_num_rows($buses)?> buses</span>
    </div>
    <?php while($b=mysqli_fetch_assoc($buses)):
      $type_badge=['Standard'=>'bb','Executive'=>'bg','VIP'=>'by','Luxury'=>'bp','Express'=>'bt'];
      $bc=$type_badge[$b['bus_type']]??'bb';
    ?>
    <div style="display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--border)">
      <div style="width:40px;height:40px;border-radius:var(--r2);background:rgba(59,130,246,0.1);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:20px;height:20px;color:#60a5fa"><rect x="1" y="3" width="22" height="13" rx="2"/><path d="M5 19h14M3 16l2 3M19 16l2 3"/></svg></div>
      <div style="flex:1;min-width:0">
        <div class="fw-700" style="font-size:14px"><?=htmlspecialchars($b['bus_name'])?></div>
        <div class="text-dim text-xs mono" style="margin-top:2px"><?=$b['bus_number']?> · <?=$b['total_seats']?> seats · <?=$b['routes_count']?> routes · <?=$b['total_trips']?> trips</div>
      </div>
      <span class="badge <?=$bc?>"><?=$b['bus_type']?></span>
      <a href="seat_manager.php?bus=<?=$b['id']?>" class="btn btn-ghost btn-xs">Seats</a>
      <a href="?del=<?=$b['id']?>&csrf_token=<?=csrf_token()?>" onclick="return confirm('Delete this bus and its seats?')" class="btn btn-danger btn-xs">Del</a>
    </div>
    <?php endwhile; ?>
  </div>
</div>

<?php include('_footer.php'); ?>
