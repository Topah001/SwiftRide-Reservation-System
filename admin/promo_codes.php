<?php
include('../config/db.php');
$page_title = 'Promo Codes';
$page_sub   = 'Create and manage discount codes';
$active_nav = 'promos';
assert_admin($conn);

$conn->query("CREATE TABLE IF NOT EXISTS promo_codes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) UNIQUE NOT NULL,
  discount_type ENUM('percent','fixed') DEFAULT 'percent',
  discount_value DECIMAL(10,2) NOT NULL,
  max_uses INT DEFAULT 100,
  used_count INT DEFAULT 0,
  valid_until DATE,
  active TINYINT(1) DEFAULT 1,
  description VARCHAR(200),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$admin_id = (int)$_SESSION['admin_id'];
$msg = ''; $err = '';

// Toggle active
if (isset($_GET['toggle'])) {
    csrf_verify_link();
    $id   = safe_int($_GET['toggle'], 1);
    $stmt = $conn->prepare("SELECT active FROM promo_codes WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id); $stmt->execute();
    $row  = $stmt->get_result()->fetch_assoc(); $stmt->close();
    $new  = $row ? ($row['active'] ? 0 : 1) : 0;
    $stmt2 = $conn->prepare("UPDATE promo_codes SET active = ? WHERE id = ?");
    $stmt2->bind_param('ii', $new, $id); $stmt2->execute(); $stmt2->close();
    security_log_event($conn, 'promo_toggled', $admin_id, "promo_id=$id active=$new");
    header("Location: promo_codes.php"); exit;
}

// Delete
if (isset($_GET['del'])) {
    csrf_verify_link();
    $id   = safe_int($_GET['del'], 1);
    $stmt = $conn->prepare("DELETE FROM promo_codes WHERE id = ?");
    $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
    security_log_event($conn, 'promo_deleted', $admin_id, "promo_id=$id");
    header("Location: promo_codes.php?msg=deleted"); exit;
}

// Add promo code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    csrf_verify();

    // Strict code validation — alphanumeric only, 3–20 chars
    $code  = strtoupper(preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($_POST['code'] ?? ''))));
    $type  = ($_POST['discount_type'] ?? '') === 'fixed' ? 'fixed' : 'percent';
    $val   = max(0.01, (float)($_POST['discount_value'] ?? 0));
    if ($type === 'percent') $val = min(100, $val);
    $max   = safe_int($_POST['max_uses'] ?? 100, 1, 10000);
    $until = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['valid_until'] ?? '') ? $_POST['valid_until'] : null;
    $desc  = safe_str($_POST['description'] ?? '', 200);

    if (!$code || strlen($code) < 3) {
        $err = "Code must be at least 3 alphanumeric characters.";
    } elseif (!$val) {
        $err = "Discount value must be greater than 0.";
    } else {
        $chk = $conn->prepare("SELECT id FROM promo_codes WHERE code = ? LIMIT 1");
        $chk->bind_param('s', $code); $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) {
            $err = "Promo code '$code' already exists.";
            $chk->close();
        } else {
            $chk->close();
            $stmt = $conn->prepare("INSERT INTO promo_codes (code, discount_type, discount_value, max_uses, valid_until, description) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssdiss', $code, $type, $val, $max, $until, $desc);
            $stmt->execute(); $stmt->close();
            security_log_event($conn, 'promo_created', $admin_id, "code=$code val=$val type=$type");
            $msg = "Promo code '$code' created!";
        }
    }
}

$promos        = $conn->query("SELECT * FROM promo_codes ORDER BY created_at DESC");
$promos_arr    = $promos ? $promos->fetch_all(MYSQLI_ASSOC) : [];
$total_promos  = $conn->query("SELECT COUNT(*) v FROM promo_codes")->fetch_assoc()['v'];
$active_promos = $conn->query("SELECT COUNT(*) v FROM promo_codes WHERE active=1")->fetch_assoc()['v'];
$total_uses    = $conn->query("SELECT COALESCE(SUM(used_count),0) v FROM promo_codes")->fetch_assoc()['v'];

include('_layout.php');
?>

<?php if($msg): ?><div class="alert alert-success">OK: <?=htmlspecialchars($msg)?></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-error">Warning: <?=htmlspecialchars($err)?></div><?php endif; ?>
<?php if(isset($_GET['msg'])): ?><div class="alert alert-warning">Deleted: Promo code deleted.</div><?php endif; ?>

<div class="page-header">
  <div class="page-title-block">
    <div class="page-title">Promo Codes</div>
    <div class="page-sub">Manage discount and promotional codes</div>
  </div>
</div>

<div class="stat-grid stat-grid-3 mb-6">
  <div class="stat-card sc-purple">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></div>
    <div class="sc-val"><?=$total_promos?></div>
    <div class="sc-label">Total Promo Codes</div>
  </div>
  <div class="stat-card sc-green">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><polyline points="20 6 9 17 4 12"/></svg></div>
    <div class="sc-val"><?=$active_promos?></div>
    <div class="sc-label">Active Codes</div>
  </div>
  <div class="stat-card sc-blue">
    <div class="sc-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="width:22px;height:22px"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg></div>
    <div class="sc-val"><?=$total_uses?></div>
    <div class="sc-label">Total Redemptions</div>
  </div>
</div>

<div class="grid-2" style="align-items:start">
  <!-- Create form -->
  <div class="panel">
    <div class="panel-head"><div class="panel-title">Create New Promo Code</div></div>
    <div class="panel-body">
      <form method="POST" class="form-section">
        <?= csrf_field() ?>
        <div class="form-group">
          <label class="form-label">Promo Code <span style="color:var(--text3)">(auto-uppercase)</span></label>
          <input class="form-input" type="text" name="code" placeholder="e.g. JAMBO20" style="text-transform:uppercase;font-family:'JetBrains Mono',monospace;letter-spacing:2px" required>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group">
            <label class="form-label">Discount Type</label>
            <select class="form-select" name="discount_type">
              <option value="percent">Percentage (%)</option>
              <option value="fixed">Fixed Amount (KES)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Discount Value</label>
            <input class="form-input" type="number" name="discount_value" placeholder="20" min="1" step="0.01" required>
          </div>
          <div class="form-group">
            <label class="form-label">Max Uses</label>
            <input class="form-input" type="number" name="max_uses" placeholder="100" min="1" value="100">
          </div>
          <div class="form-group">
            <label class="form-label">Valid Until</label>
            <input class="form-input" type="date" name="valid_until" value="<?=date('Y-m-d',strtotime('+30 days'))?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description <span style="color:var(--text3)">(optional)</span></label>
          <input class="form-input" type="text" name="description" placeholder="e.g. New user welcome discount">
        </div>
        <button type="submit" name="add" class="btn btn-primary btn-full mt-4">+ Create Promo Code</button>
      </form>
    </div>
  </div>

  <!-- Promo List -->
  <div class="panel">
    <div class="panel-head">
      <div class="panel-title">All Promo Codes</div>
    </div>
    <?php if (count($promos_arr) === 0): ?>
      <div class="panel-body" style="text-align:center;padding:40px">
        <div style="margin-bottom:12px"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="width:36px;height:36px;color:#94a3b8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg></div>
        <div class="text-dim text-sm">No promo codes yet. Create one above.</div>
      </div>
    <?php else: ?>
    <table class="tbl">
      <thead><tr><th>Code</th><th>Discount</th><th>Used</th><th>Valid Until</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php foreach($promos_arr as $p): ?>
      <?php
        $expired = $p['valid_until'] && $p['valid_until'] < date('Y-m-d');
        $maxed   = $p['used_count'] >= $p['max_uses'];
      ?>
      <tr>
        <td><span class="mono fw-700" style="letter-spacing:2px;color:#a78bfa"><?=htmlspecialchars($p['code'])?></span></td>
        <td class="fw-700">
          <?=$p['discount_type']==='percent'?$p['discount_value'].'%':'KES '.number_format($p['discount_value'])?>
        </td>
        <td class="mono"><?=$p['used_count']?>/<?=$p['max_uses']?></td>
        <td class="mono text-xs <?=$expired?'text-red':'text-dim'?>"><?=$p['valid_until']?date('d M y',strtotime($p['valid_until'])):'No expiry'?></td>
        <td>
          <?php if(!$p['active']): ?><span class="badge br">Disabled</span>
          <?php elseif($expired): ?><span class="badge br">Expired</span>
          <?php elseif($maxed):   ?><span class="badge by">Maxed Out</span>
          <?php else:             ?><span class="badge bg">Active</span><?php endif; ?>
        </td>
        <td>
          <div style="display:flex;gap:6px">
            <a href="?toggle=<?=$p['id']?>&csrf_token=<?=csrf_token()?>" class="btn btn-xs <?=$p['active']?'btn-warning':'btn-success'?>"><?=$p['active']?'Disable':'Enable'?></a>
            <a href="?del=<?=$p['id']?>&csrf_token=<?=csrf_token()?>" onclick="return confirm('Delete promo code <?=htmlspecialchars($p['code'])?>?')" class="btn btn-danger btn-xs">Del</a>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php include('_footer.php'); ?>
