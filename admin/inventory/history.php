<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle = 'Stock History';
$isAdmin = isAdmin();

// ── AJAX response for adjust.php live panel ────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
  $pid = intval($_GET['pid'] ?? 0);
  if (!$pid) { echo json_encode([]); exit; }
  $st = $conn->prepare("SELECT type,quantity,balance,user_name,DATE_FORMAT(created_at,'%d %b, %H:%i') created_at FROM stock_movements WHERE product_id=? ORDER BY id DESC LIMIT 6");
  $st->bind_param("i", $pid); $st->execute();
  echo json_encode($st->get_result()->fetch_all(MYSQLI_ASSOC));
  exit;
}

// ── Normal page ────────────────────────────────────────────
$pid    = intval($_GET['pid'] ?? 0);
$type_f = $_GET['type'] ?? '';
$from   = $_GET['from'] ?? '';
$to     = $_GET['to']   ?? '';
$search = trim($_GET['search'] ?? '');

$w = "WHERE 1=1"; $p = []; $t = '';

// Staff can only see their own movements
if (!$isAdmin) {
  $uid = $_SESSION['user_id'];
  $w .= " AND sm.user_id = ?"; $p[] = $uid; $t .= 'i';
}
if ($pid)    { $w .= " AND sm.product_id = ?"; $p[] = $pid; $t .= 'i'; }
if ($type_f) { $w .= " AND sm.type = ?";       $p[] = $type_f; $t .= 's'; }
if ($search) { $w .= " AND (sm.product_name LIKE ? OR sm.reason LIKE ? OR sm.reference LIKE ?)"; $s="%$search%"; $p[]=$s;$p[]=$s;$p[]=$s; $t.='sss'; }
if ($from)   { $w .= " AND DATE(sm.created_at) >= ?"; $p[] = $from; $t .= 's'; }
if ($to)     { $w .= " AND DATE(sm.created_at) <= ?"; $p[] = $to;   $t .= 's'; }

$sql = "SELECT sm.*, p.name as prod_name, p.sku, p.quantity as current_qty
        FROM stock_movements sm
        LEFT JOIN products p ON p.id = sm.product_id
        $w ORDER BY sm.id DESC LIMIT 500";

if ($p) { $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
else $rows = $conn->query($sql);

// Stats
$todayIn  = $conn->query("SELECT COALESCE(SUM(quantity),0) FROM stock_movements WHERE type='IN' AND DATE(created_at)=CURDATE()")->fetch_row()[0];
$todayOut = $conn->query("SELECT COALESCE(SUM(quantity),0) FROM stock_movements WHERE type='OUT' AND DATE(created_at)=CURDATE()")->fetch_row()[0];
$totalMov = $conn->query("SELECT COUNT(*) FROM stock_movements")->fetch_row()[0];

// Products for filter dropdown
$prods = $conn->query("SELECT id,sku,name FROM products ORDER BY name");
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">

<div class="page-header">
  <div>
    <h1>Stock Movement History</h1>
    <div class="breadcrumb">Dashboard / Inventory / History</div>
  </div>
  <a href="/lapflow/admin/inventory/adjust.php" class="btn-lf btn-lf-primary"><i class="bi bi-arrow-left-right"></i> New Adjustment</a>
</div>

<?php if(!$isAdmin):?>
<div class="lf-alert" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;border-radius:10px;padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;gap:10px">
  <i class="bi bi-info-circle-fill"></i>
  <span><strong>Staff View:</strong> You can see your own stock adjustments. Admins can view all movements.</span>
</div>
<?php endif;?>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon green"><i class="bi bi-arrow-down-circle-fill"></i></div>
    <div><div class="stat-label">Today's Stock IN</div><div class="stat-value">+<?=$todayIn?></div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon red"><i class="bi bi-arrow-up-circle-fill"></i></div>
    <div><div class="stat-label">Today's Stock OUT</div><div class="stat-value">-<?=$todayOut?></div></div></div>
  </div>
  <div class="col-md-4">
    <div class="stat-card"><div class="stat-icon navy"><i class="bi bi-journal-text"></i></div>
    <div><div class="stat-label">Total Movements</div><div class="stat-value"><?=$totalMov?></div></div></div>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4"><div style="padding:16px">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <input type="text" name="search" class="lf-form-control" placeholder="Product, reason, reference..." value="<?=htmlspecialchars($search)?>">
    </div>
    <div class="col-md-2">
      <select name="pid" class="lf-form-control">
        <option value="">All Products</option>
        <?php while($pr=$prods->fetch_assoc()):?>
        <option value="<?=$pr['id']?>"<?=$pid==$pr['id']?' selected':''?>>
          <?=htmlspecialchars(($pr['sku']?'['.$pr['sku'].'] ':'').$pr['name'])?>
        </option>
        <?php endwhile;?>
      </select>
    </div>
    <div class="col-md-2">
      <select name="type" class="lf-form-control">
        <option value="">All Types</option>
        <option value="IN"<?=$type_f==='IN'?' selected':''?>>Stock IN</option>
        <option value="OUT"<?=$type_f==='OUT'?' selected':''?>>Stock OUT</option>
        <option value="ADJUSTMENT"<?=$type_f==='ADJUSTMENT'?' selected':''?>>Adjustment</option>
        <option value="INITIAL"<?=$type_f==='INITIAL'?' selected':''?>>Initial</option>
      </select>
    </div>
    <div class="col-md-2">
      <input type="date" name="from" class="lf-form-control" value="<?=htmlspecialchars($from)?>" title="From date">
    </div>
    <div class="col-md-2">
      <input type="date" name="to" class="lf-form-control" value="<?=htmlspecialchars($to)?>" title="To date">
    </div>
    <div class="col-auto">
      <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-funnel"></i> Filter</button>
      <a href="/lapflow/admin/inventory/history.php" class="btn-lf btn-lf-secondary ms-1">Reset</a>
    </div>
  </form>
</div></div>

<!-- Table -->
<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr>
  <th>#</th>
  <th>Product</th>
  <th>Type</th>
  <th>Qty Change</th>
  <th>Balance After</th>
  <th>Reason</th>
  <th>Reference</th>
  <th>Done By</th>
  <th>Date & Time</th>
</tr></thead>
<tbody>
<?php if($rows->num_rows===0):?>
  <tr><td colspan="9"><div class="empty-state"><i class="bi bi-clock-history"></i><p>No stock movements found</p></div></td></tr>
<?php else: while($m=$rows->fetch_assoc()):
  $colors = ['IN'=>'#22c55e','OUT'=>'#ef4444','ADJUSTMENT'=>'#f59e0b','INITIAL'=>'#94a3b8'];
  $icons  = ['IN'=>'arrow-down-circle-fill','OUT'=>'arrow-up-circle-fill','ADJUSTMENT'=>'pencil-square','INITIAL'=>'box-seam'];
  $col    = $colors[$m['type']] ?? '#64748b';
  $ico    = $icons[$m['type']]  ?? 'circle';
?>
<tr>
  <td style="color:#94a3b8;font-size:.8rem"><?=$m['id']?></td>
  <td>
    <div style="font-weight:600;font-size:.88rem"><?=htmlspecialchars($m['product_name'])?></div>
    <?php if($m['sku']):?><div style="font-size:.72rem;color:#94a3b8"><?=htmlspecialchars($m['sku'])?></div><?php endif;?>
  </td>
  <td>
    <span style="display:inline-flex;align-items:center;gap:5px;font-size:.75rem;font-weight:700;color:<?=$col?>;padding:3px 10px;border-radius:6px;background:<?=$col?>18">
      <i class="bi bi-<?=$ico?>"></i> <?=$m['type']?>
    </span>
  </td>
  <td>
    <span style="font-size:1rem;font-weight:800;font-family:var(--font-head);color:<?=$col?>">
      <?=$m['type']==='OUT'?'−':'+'?><?=$m['quantity']?>
    </span>
    <?php if($m['type']==='ADJUSTMENT'):?>
    <span style="font-size:.7rem;color:#94a3b8;display:block">→ set to <?=$m['quantity']?></span>
    <?php endif;?>
  </td>
  <td>
    <strong style="color:var(--navy)"><?=$m['balance']?></strong>
    <?php if(isset($m['current_qty']) && $m['current_qty'] !== null && $m['balance'] != $m['current_qty']):?>
    <span style="font-size:.68rem;color:#94a3b8;display:block">now: <?=$m['current_qty']?></span>
    <?php endif;?>
  </td>
  <td style="max-width:160px">
    <span title="<?=htmlspecialchars($m['reason']??'')?>">
      <?=htmlspecialchars(strlen($m['reason']??'')>40 ? substr($m['reason'],0,40).'…' : ($m['reason']??'—'))?>
    </span>
  </td>
  <td style="font-size:.8rem;color:#64748b"><?=htmlspecialchars($m['reference']??'—')?></td>
  <td>
    <div style="font-size:.82rem;font-weight:600"><?=htmlspecialchars($m['user_name'])?></div>
  </td>
  <td style="font-size:.78rem;color:#64748b;white-space:nowrap">
    <?=date('d M Y',strtotime($m['created_at']))?><br>
    <span style="color:#94a3b8"><?=date('h:i A',strtotime($m['created_at']))?></span>
  </td>
</tr>
<?php endwhile; endif;?>
</tbody></table></div></div>

</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
