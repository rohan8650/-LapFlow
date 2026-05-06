<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle='Customers';
$search=trim($_GET['search']??''); $status_f=$_GET['status']??''; $type_f=$_GET['type']??'';
$export=$_GET['export']??'';

$w="WHERE 1=1"; $p=[]; $t='';
if($search){ $w.=" AND (name LIKE ? OR mobile LIKE ? OR email LIKE ? OR city LIKE ?)"; $s="%$search%"; $p=[$s,$s,$s,$s]; $t='ssss'; }
if($status_f){ $w.=" AND status=?"; $p[]=$status_f; $t.='s'; }
if($type_f)  { $w.=" AND customer_type=?"; $p[]=$type_f; $t.='s'; }

$perPage=10; $page=max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;
$sqlCount="SELECT COUNT(*) FROM customers $w";
if($p){ $stc=$conn->prepare($sqlCount); $stc->bind_param($t,...$p); $stc->execute(); $totalRows=$stc->get_result()->fetch_row()[0]; }
else $totalRows=$conn->query($sqlCount)->fetch_row()[0];
$totalPages=max(1,ceil($totalRows/$perPage));

$sql="SELECT * FROM customers $w ORDER BY id DESC";
if($export){
  if($p){ $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
  else $rows=$conn->query($sql);
} else {
  $sql.=" LIMIT $perPage OFFSET $offset";
  if($p){ $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
  else $rows=$conn->query($sql);
}

$msg=$_GET['msg']??'';
$totC=$conn->query("SELECT COUNT(*) FROM customers")->fetch_row()[0];
$actC=$conn->query("SELECT COUNT(*) FROM customers WHERE status='Active'")->fetch_row()[0];
$bizC=$conn->query("SELECT COUNT(*) FROM customers WHERE customer_type='Business'")->fetch_row()[0];

if($export==='csv'){
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="customers_'.date('Ymd').'.csv"');
  $out=fopen('php://output','w');
  fputcsv($out,['#','Name','Contact Person','Type','Mobile','Email','City','Status','Credit Limit']);
  while($c=$rows->fetch_assoc()) fputcsv($out,[$c['id'],$c['name'],$c['contact_person']??'',$c['customer_type'],$c['mobile'],$c['email']??'',$c['city']??'',$c['status'],number_format($c['credit_limit'])]);
  fclose($out); exit;
}
if($export==='pdf'){
  $all=[]; while($c=$rows->fetch_assoc()) $all[]=$c;
  header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Customers Export</title><style>body{font-family:Arial,sans-serif;font-size:11px;margin:20px;}h2{margin-bottom:6px;font-size:14px;}p{margin:0 0 10px;color:#555;font-size:10px;}table{width:100%;border-collapse:collapse;}th{background:#1e293b;color:#fff;padding:6px 8px;text-align:left;font-size:10px;}td{padding:5px 8px;border-bottom:1px solid #e2e8f0;font-size:10px;}tr:nth-child(even){background:#f8fafc;}.badge{padding:2px 7px;border-radius:9px;font-size:9px;font-weight:600;}.active{background:#dcfce7;color:#166534;}.inactive{background:#fee2e2;color:#991b1b;}.business{background:#dbeafe;color:#1e40af;}.individual{background:#f3f4f6;color:#374151;}@media print{body{margin:0;}}</style></head><body>';
  echo '<h2>Customers Report</h2><p>Generated: '.date('d M Y H:i').' &nbsp;|&nbsp; Total Records: '.count($all).'</p>';
  echo '<table><thead><tr><th>#</th><th>Name</th><th>Contact Person</th><th>Type</th><th>Mobile</th><th>Email</th><th>City</th><th>Status</th><th>Credit Limit</th></tr></thead><tbody>';
  foreach($all as $c){
    echo '<tr><td>'.$c['id'].'</td><td>'.htmlspecialchars($c['name']).'</td><td>'.htmlspecialchars($c['contact_person']??'—').'</td><td><span class="badge '.strtolower($c['customer_type']).'">'.htmlspecialchars($c['customer_type']).'</span></td><td>'.htmlspecialchars($c['mobile']).'</td><td>'.htmlspecialchars($c['email']??'—').'</td><td>'.htmlspecialchars($c['city']??'—').'</td><td><span class="badge '.strtolower($c['status']).'">'.htmlspecialchars($c['status']).'</span></td><td>&#8377;'.number_format($c['credit_limit']).'</td></tr>';
  }
  echo '</tbody></table><script>window.onload=function(){window.print();}</script></body></html>';
  exit;
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($msg==='created'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Customer added.</div><?php endif;?>
<?php if($msg==='updated'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Customer updated.</div><?php endif;?>
<?php if($msg==='deleted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Customer deleted.</div><?php endif;?>
<div class="page-header">
  <div><h1>Customers</h1><div class="breadcrumb">Dashboard / Customers</div></div>
  <div class="d-flex gap-2 flex-wrap">
    <?php $exportParams=array_merge(array_filter(['search'=>$search,'status'=>$status_f,'type'=>$type_f]),['export'=>'pdf']); ?>
    <a href="?<?=http_build_query($exportParams)?>" class="btn-lf btn-lf-secondary" target="_blank" title="Export PDF"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    <?php $exportParams['export']='csv'; ?>
    <a href="?<?=http_build_query($exportParams)?>" class="btn-lf btn-lf-secondary" title="Export CSV"><i class="bi bi-file-earmark-spreadsheet"></i> CSV</a>
    <a href="/lapflow/admin/customers/create.php" class="btn-lf btn-lf-primary text-white "><i class="bi bi-person-plus text-white "></i> Add Customer</a>
  </div>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon navy"><i class="bi bi-people-fill"></i></div><div><div class="stat-label">Total</div><div class="stat-value"><?=$totC?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon green"><i class="bi bi-person-check-fill"></i></div><div><div class="stat-label">Active</div><div class="stat-value"><?=$actC?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon amber"><i class="bi bi-building"></i></div><div><div class="stat-label">Business</div><div class="stat-value"><?=$bizC?></div></div></div></div>
</div>
<div class="card mb-4"><div class="p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-sm-6 col-md-4"><input type="text" name="search" class="lf-form-control" placeholder="Name, mobile, email, city..." value="<?=htmlspecialchars($search)?>"></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="status" class="lf-form-control"><option value="">All Status</option><option value="Active"<?=$status_f==='Active'?' selected':''?>>Active</option><option value="Inactive"<?=$status_f==='Inactive'?' selected':''?>>Inactive</option></select></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="type" class="lf-form-control"><option value="">All Types</option><option value="Individual"<?=$type_f==='Individual'?' selected':''?>>Individual</option><option value="Business"<?=$type_f==='Business'?' selected':''?>>Business</option></select></div>
    <div class="col-auto d-flex gap-2"><button type="submit" class="btn-lf btn-lf-primary text-white "><i class="bi bi-search"></i> Search</button><a href="/lapflow/admin/customers/index.php" class="btn-lf btn-lf-secondary">Reset</a></div>
  </form>
</div></div>
<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr><th>#</th><th>Name</th><th>Type</th><th>Mobile</th><th>Email</th><th>City</th><th>Status</th><th>Credit Limit</th><th>Actions</th></tr></thead>
<tbody>
<?php if($rows->num_rows===0):?><tr><td colspan="9"><div class="empty-state"><i class="bi bi-people"></i><p>No customers found</p></div></td></tr>
<?php else: while($c=$rows->fetch_assoc()):?>
<tr>
  <td style="color:#94a3b8;font-size:.78rem"><?=$c['id']?></td>
  <td><div style="font-weight:600;font-size:.84rem"><?=htmlspecialchars($c['name'])?></div><?php if($c['contact_person']):?><div style="font-size:.72rem;color:#94a3b8"><?=htmlspecialchars($c['contact_person'])?></div><?php endif;?></td>
  <td><span class="badge-status <?=$c['customer_type']==='Business'?'badge-inrepair':'badge-normal'?>"><?=$c['customer_type']?></span></td>
  <td style="white-space:nowrap"><?=htmlspecialchars($c['mobile'])?></td>
  <td style="font-size:.8rem;color:#64748b"><?=htmlspecialchars($c['email']??'—')?></td>
  <td><?=htmlspecialchars($c['city']??'—')?></td>
  <td><span class="badge-status badge-<?=strtolower($c['status'])?>"><?=$c['status']?></span></td>
  <td>&#8377;<?=number_format($c['credit_limit'])?></td>
  <td><div class="d-flex gap-1">
    <a href="/lapflow/admin/customers/edit.php?id=<?=$c['id']?>" class="btn-lf btn-lf-primary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil text-white"></i></a>
    <a href="/lapflow/admin/customers/delete.php?id=<?=$c['id']?>" class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm" data-confirm="Delete <?=htmlspecialchars(addslashes($c['name']))?>?" data-confirm-text="Customer record will be permanently deleted." title="Delete"><i class="bi bi-trash"></i></a>
  </div></td>
</tr>
<?php endwhile; endif;?>
</tbody></table></div>
<?php if($totalPages>1): ?>
<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;flex-wrap:wrap;gap:8px;border-top:1px solid #e2e8f0">
  <div style="font-size:.82rem;color:#64748b">Showing <?=min($offset+1,$totalRows)?>&#8211;<?=min($offset+$perPage,$totalRows)?> of <?=$totalRows?> customers</div>
  <div style="display:flex;gap:4px;flex-wrap:wrap">
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'type'=>$type_f]),['page'=>max(1,$page-1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page<=1?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page<=1?'pointer-events:none;':''?>">&laquo;</a>
    <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'type'=>$type_f]),['page'=>$i]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;text-decoration:none;<?=$i===$page?'background:var(--navy);color:#fff;border:1px solid var(--navy);':'color:var(--navy);background:#f1f5f9;border:1px solid #e2e8f0;'?>"><?=$i?></a>
    <?php endfor; ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'status'=>$status_f,'type'=>$type_f]),['page'=>min($totalPages,$page+1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page>=$totalPages?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page>=$totalPages?'pointer-events:none;':''?>">&raquo;</a>
  </div>
</div>
<?php endif; ?>
</div></div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
