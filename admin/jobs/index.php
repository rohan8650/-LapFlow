<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle = 'Job Cards';

$search   = trim($_GET['search'] ?? '');
$status_f = $_GET['status']   ?? '';
$prio_f   = $_GET['priority'] ?? '';
$export   = $_GET['export']   ?? '';

$w='WHERE 1=1'; $p=[]; $t='';
if($search){ $w.=" AND (j.cust_name LIKE ? OR j.phone_no LIKE ? OR j.brand LIKE ? OR j.model LIKE ?)"; $s="%$search%"; $p=[$s,$s,$s,$s]; $t='ssss'; }
if($status_f){ $w.=" AND j.status=?"; $p[]=$status_f; $t.='s'; }
if($prio_f)  { $w.=" AND j.priority=?"; $p[]=$prio_f;  $t.='s'; }

$perPage=10; $page=max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;

// Join with users to get technician name
$baseSql="FROM job j LEFT JOIN users u ON u.name = j.assigned_technician $w";
$sqlCount="SELECT COUNT(*) $baseSql";
if($p){ $stc=$conn->prepare($sqlCount); $stc->bind_param($t,...$p); $stc->execute(); $totalRows=$stc->get_result()->fetch_row()[0]; }
else $totalRows=$conn->query($sqlCount)->fetch_row()[0];
$totalPages=max(1,ceil($totalRows/$perPage));

$selectSql="SELECT j.*, u.name AS tech_name $baseSql ORDER BY j.id DESC";
if($export){
  if($p){ $st=$conn->prepare($selectSql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
  else $rows=$conn->query($selectSql);
} else {
  $selectSql.=" LIMIT $perPage OFFSET $offset";
  if($p){ $st=$conn->prepare($selectSql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
  else $rows=$conn->query($selectSql);
}

$msg=$_GET['msg']??'';
$totJ=$conn->query("SELECT COUNT(*) FROM job")->fetch_row()[0];
$penJ=$conn->query("SELECT COUNT(*) FROM job WHERE status='Pending'")->fetch_row()[0];
$repJ=$conn->query("SELECT COUNT(*) FROM job WHERE status='In Repair'")->fetch_row()[0];
$comJ=$conn->query("SELECT COUNT(*) FROM job WHERE status='Completed'")->fetch_row()[0];

// CSV Export
if($export==='csv'){
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="jobs_'.date('Ymd').'.csv"');
  $out=fopen('php://output','w');
  fputcsv($out,['#','Customer','Phone','Device','Brand','Model','Category','Est. Cost','Advance','Priority','Status','Technician','Date']);
  while($j=$rows->fetch_assoc())
    fputcsv($out,[$j['id'],$j['cust_name'],$j['phone_no']??'',$j['device']??'',$j['brand'],$j['model'],$j['category']??'',$j['est_cost'],$j['advance'],$j['priority'],$j['status'],$j['tech_name']??($j['assigned_technician']??'—'),date('d M Y',strtotime($j['created_at']))]);
  fclose($out); exit;
}
// PDF Export
if($export==='pdf'){
  $all=[]; while($j=$rows->fetch_assoc()) $all[]=$j;
  header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Jobs Export</title><style>body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}h2{font-size:13px;margin-bottom:4px;}p{margin:0 0 8px;color:#555;font-size:9px;}table{width:100%;border-collapse:collapse;}th{background:#1e293b;color:#fff;padding:5px 6px;text-align:left;font-size:9px;}td{padding:4px 6px;border-bottom:1px solid #e2e8f0;font-size:9px;}tr:nth-child(even){background:#f8fafc;}@media print{body{margin:0;}}</style></head><body>';
  echo '<h2>Job Cards Report</h2><p>Generated: '.date('d M Y H:i').' | Total: '.count($all).'</p>';
  echo '<table><thead><tr><th>#</th><th>Customer</th><th>Phone</th><th>Device</th><th>Problem</th><th>Est.</th><th>Priority</th><th>Status</th><th>Technician</th><th>Date</th></tr></thead><tbody>';
  foreach($all as $j){
    $tech = $j['tech_name'] ?? ($j['assigned_technician'] ?? '—');
    echo '<tr><td>#'.$j['id'].'</td><td>'.htmlspecialchars($j['cust_name']).'</td><td>'.htmlspecialchars($j['phone_no']??'').'</td><td>'.htmlspecialchars($j['brand'].' '.$j['model']).'</td><td style="max-width:120px">'.htmlspecialchars(mb_substr($j['problem'],0,60)).'</td><td>&#8377;'.number_format($j['est_cost']).'</td><td>'.htmlspecialchars($j['priority']).'</td><td>'.htmlspecialchars($j['status']).'</td><td>'.htmlspecialchars($tech).'</td><td>'.date('d M Y',strtotime($j['created_at'])).'</td></tr>';
  }
  echo '</tbody></table><script>window.onload=function(){window.print();}</script></body></html>';
  exit;
}
?>
<?php include __DIR__.'/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php'; ?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php'; ?>
<div class="page-body">

<?php if($msg==='created'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Job card created.</div><?php endif;?>
<?php if($msg==='updated'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Job updated.</div><?php endif;?>
<?php if($msg==='deleted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Job deleted.</div><?php endif;?>

<div class="page-header">
  <div><h1>Job Cards</h1><div class="breadcrumb">Dashboard / Jobs</div></div>
  <div class="d-flex gap-2 flex-wrap">
    <?php $ep=array_filter(['search'=>$search,'status'=>$status_f,'priority'=>$prio_f]); ?>
    <a href="?<?=http_build_query(array_merge($ep,['export'=>'pdf']))?>" class="btn-lf btn-lf-secondary" target="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    <a href="?<?=http_build_query(array_merge($ep,['export'=>'csv']))?>" class="btn-lf btn-lf-secondary"><i class="bi bi-file-earmark-spreadsheet"></i> CSV</a>
    <a href="/lapflow/admin/jobs/create.php" class="btn-lf btn-lf-primary text-white "><i class="bi bi-plus-lg text-white "></i> New Job</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon navy"><i class="bi bi-tools"></i></div><div><div class="stat-label">Total</div><div class="stat-value"><?=$totJ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon red"><i class="bi bi-hourglass-split"></i></div><div><div class="stat-label">Pending</div><div class="stat-value"><?=$penJ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon teal"><i class="bi bi-gear-fill"></i></div><div><div class="stat-label">In Repair</div><div class="stat-value"><?=$repJ?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div><div><div class="stat-label">Completed</div><div class="stat-value"><?=$comJ?></div></div></div></div>
</div>

<div class="card mb-4"><div class="p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-sm-6 col-md-4"><input type="text" name="search" class="lf-form-control" placeholder="Customer, phone, brand, model..." value="<?=htmlspecialchars($search)?>"></div>
    <div class="col-6 col-sm-3 col-md-2">
      <select name="status" class="lf-form-control">
        <option value="">All Status</option>
        <?php foreach(['Pending','In Repair','Completed','Delivered'] as $s): ?>
        <option value="<?=$s?>"<?=$status_f===$s?' selected':''?>><?=$s?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-sm-3 col-md-2">
      <select name="priority" class="lf-form-control">
        <option value="">All Priority</option>
        <?php foreach(['Normal','High','Urgent'] as $pr): ?>
        <option value="<?=$pr?>"<?=$prio_f===$pr?' selected':''?>><?=$pr?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto d-flex gap-2">
      <button type="submit" class="btn-lf btn-lf-primary text-white "><i class="bi bi-search"></i> Search</button>
      <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary">Reset</a>
    </div>
  </form>
</div></div>

<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr><th>#</th><th>Customer</th><th>Device</th><th>Category</th><th>Problem</th><th>Est.</th><th>Advance</th><th>Priority</th><th>Status</th><th>Technician</th><th>Date</th><th>Actions</th></tr></thead>
<tbody>
<?php if($rows->num_rows===0): ?>
  <tr><td colspan="12"><div class="empty-state"><i class="bi bi-tools"></i><p>No jobs found</p></div></td></tr>
<?php else: while($j=$rows->fetch_assoc()):
  $s=strtolower(str_replace(' ','',$j['status']));
  $pr=strtolower($j['priority']);
  $techDisplay = !empty($j['tech_name']) ? $j['tech_name'] : (!empty($j['assigned_technician']) ? $j['assigned_technician'] : '—');
?>
<tr>
  <td><strong class="fw-head" style="color:var(--amber)">#<?=$j['id']?></strong></td>
  <td>
    <div style="font-weight:600;font-size:.84rem"><?=htmlspecialchars($j['cust_name'])?></div>
    <div style="font-size:.74rem;color:#94a3b8"><?=htmlspecialchars($j['phone_no']??'')?></div>
  </td>
  <td style="white-space:nowrap">
    <div style="font-size:.83rem;font-weight:600"><?=htmlspecialchars($j['brand'].' '.$j['model'])?></div>
    <div style="font-size:.73rem;color:#94a3b8"><?=htmlspecialchars($j['device']??'')?></div>
  </td>
  <td style="font-size:.8rem;color:#64748b"><?=htmlspecialchars($j['category']??'—')?></td>
  <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.82rem" title="<?=htmlspecialchars($j['problem'])?>"><?=htmlspecialchars($j['problem'])?></td>
  <td>&#8377;<?=number_format($j['est_cost'])?></td>
  <td>&#8377;<?=number_format($j['advance'])?></td>
  <td><span class="badge-status badge-<?=$pr?>"><?=$j['priority']?></span></td>
  <td><span class="badge-status badge-<?=$s?>"><?=$j['status']?></span></td>
  <td style="font-size:.8rem">
    <?php if(!empty($j['assigned_technician'])): ?>
      <div style="font-weight:600"><?=htmlspecialchars($techDisplay)?></div>
      <?php if(!empty($j['tech_name'])): // found in users table ?>
      <div style="font-size:.72rem;color:#94a3b8"><i class="bi bi-person-check"></i> Assigned</div>
      <?php endif; ?>
    <?php else: ?>
      <span style="color:#94a3b8">—</span>
    <?php endif; ?>
  </td>
  <td style="white-space:nowrap;font-size:.8rem"><?=date('d M Y',strtotime($j['created_at']))?></td>
  <td>
    <div class="d-flex gap-1">
      <a href="/lapflow/admin/jobs/view.php?id=<?=$j['id']?>" class="btn-lf btn-lf-navy btn-lf-icon btn-lf-sm" title="View"><i class="bi bi-eye text-white"></i></a>
      <a href="/lapflow/admin/jobs/edit.php?id=<?=$j['id']?>" class="btn-lf btn-lf-primary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil text-white"></i></a>
      <a href="/lapflow/admin/jobs/delete.php?id=<?=$j['id']?>"
         class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm"
         data-confirm="Delete Job #<?=$j['id']?>?"
         data-confirm-text="This job card will be permanently deleted."
         title="Delete"><i class="bi bi-trash text-white"></i></a>
    </div>
  </td>
</tr>
<?php endwhile; endif; ?>
</tbody></table></div>
<?php if($totalPages>1): ?>
<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;flex-wrap:wrap;gap:8px;border-top:1px solid #e2e8f0">
  <div style="font-size:.82rem;color:#64748b">Showing <?=min($offset+1,$totalRows)?>&#8211;<?=min($offset+$perPage,$totalRows)?> of <?=$totalRows?> jobs</div>
  <div style="display:flex;gap:4px;flex-wrap:wrap">
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'priority'=>$prio_f]),['page'=>max(1,$page-1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page<=1?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page<=1?'pointer-events:none;':''?>">&laquo;</a>
    <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'priority'=>$prio_f]),['page'=>$i]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;text-decoration:none;<?=$i===$page?'background:var(--navy);color:#fff;border:1px solid var(--navy);':'color:var(--navy);background:#f1f5f9;border:1px solid #e2e8f0;'?>"><?=$i?></a>
    <?php endfor; ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'priority'=>$prio_f]),['page'=>min($totalPages,$page+1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page>=$totalPages?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page>=$totalPages?'pointer-events:none;':''?>">&raquo;</a>
  </div>
</div>
<?php endif; ?>
</div></div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php'; ?>
