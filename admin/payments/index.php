<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle='Payments';
$search=trim($_GET['search']??''); $type_f=$_GET['type']??''; $method_f=$_GET['method']??'';
$w="WHERE 1=1"; $p=[]; $t='';
if($search){ $w.=" AND (payer_name LIKE ? OR invoice_no LIKE ? OR reference LIKE ?)"; $s="%$search%"; $p=[$s,$s,$s]; $t='sss'; }
if($type_f)  { $w.=" AND payment_type=?"; $p[]=$type_f;   $t.='s'; }
if($method_f){ $w.=" AND method=?";       $p[]=$method_f; $t.='s'; }
$export=$_GET['export']??'';
$perPage=10; $page=max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;
$sqlCount="SELECT COUNT(*) FROM payments $w";
if($p){ $stc=$conn->prepare($sqlCount); $stc->bind_param($t,...$p); $stc->execute(); $totalRows=$stc->get_result()->fetch_row()[0]; }
else $totalRows=$conn->query($sqlCount)->fetch_row()[0];
$totalPages=max(1,ceil($totalRows/$perPage));
$sql="SELECT * FROM payments $w ORDER BY id ASC";
if($export){ if($p){ $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); } else $rows=$conn->query($sql); }
else { $sql.=" LIMIT $perPage OFFSET $offset"; if($p){ $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); } else $rows=$conn->query($sql); }
if($export==='csv'){ header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="payments_'.date('Ymd').'.csv"'); $out=fopen('php://output','w'); fputcsv($out,['#','Payer','Type','Amount','Method','Invoice','Reference','Date']); while($pay=$rows->fetch_assoc()) fputcsv($out,[$pay['id'],$pay['payer_name'],$pay['payment_type'],$pay['amount'],$pay['method'],$pay['invoice_no']??'',$pay['reference']??'',$pay['payment_date']]); fclose($out); exit; }
if($export==='pdf'){ $all=[]; while($pay=$rows->fetch_assoc()) $all[]=$pay; header('Content-Type: text/html; charset=utf-8'); echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Payments</title><style>body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}h2{font-size:13px;}p{margin:0 0 8px;color:#555;font-size:9px;}table{width:100%;border-collapse:collapse;}th{background:#1e293b;color:#fff;padding:5px 6px;font-size:9px;}td{padding:4px 6px;border-bottom:1px solid #e2e8f0;font-size:9px;}tr:nth-child(even){background:#f8fafc;}@media print{body{margin:0;}}</style></head><body>'; echo '<h2>Payments Report</h2><p>Generated: '.date('d M Y H:i').' | Total: '.count($all).'</p>'; echo '<table><thead><tr><th>#</th><th>Payer</th><th>Type</th><th>Amount</th><th>Method</th><th>Invoice</th><th>Reference</th><th>Date</th></tr></thead><tbody>'; foreach($all as $pay){ echo '<tr><td>'.$pay['id'].'</td><td>'.htmlspecialchars($pay['payer_name']).'</td><td>'.htmlspecialchars($pay['payment_type']).'</td><td>&#8377;'.number_format($pay['amount']).'</td><td>'.htmlspecialchars($pay['method']).'</td><td>'.htmlspecialchars($pay['invoice_no']??'—').'</td><td>'.htmlspecialchars($pay['reference']??'—').'</td><td>'.htmlspecialchars($pay['payment_date']).'</td></tr>'; } echo '</tbody></table><script>window.onload=function(){window.print();}<\/script></body></html>'; exit; }
$msg=$_GET['msg']??'';
$totPay=$conn->query("SELECT COUNT(*) FROM payments")->fetch_row()[0];
$custAmt=$conn->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_type='Customer'")->fetch_row()[0];
$vendAmt=$conn->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_type='Vendor'")->fetch_row()[0];
$todayAmt=$conn->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date=CURDATE()")->fetch_row()[0];
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($msg==='created'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Payment recorded.</div><?php endif;?>
<?php if($msg==='updated'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Payment updated.</div><?php endif;?>
<?php if($msg==='deleted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Payment deleted.</div><?php endif;?>
<div class="page-header">
  <div><h1>Payments</h1><div class="breadcrumb">Dashboard / Payments</div></div>
  <div class="d-flex gap-2 flex-wrap">
    <?php $ep=array_filter(['search'=>$search,'type'=>$type_f,'method'=>$method_f]); ?>
    <a href="?<?=http_build_query(array_merge($ep,['export'=>'pdf']))?>" class="btn-lf btn-lf-secondary" target="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    <a href="?<?=http_build_query(array_merge($ep,['export'=>'csv']))?>" class="btn-lf btn-lf-secondary"><i class="bi bi-file-earmark-spreadsheet"></i> CSV</a>
    <a href="/lapflow/admin/payments/create.php" class="btn-lf btn-lf-primary text-white "><i class="bi bi-plus-lg text-white "></i> Record Payment</a>
  </div>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon navy"><i class="bi bi-cash-coin"></i></div><div><div class="stat-label">Total Entries</div><div class="stat-value"><?=$totPay?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon green"><i class="bi bi-arrow-down-circle-fill"></i></div><div><div class="stat-label">From Customers</div><div class="stat-value" style="font-size:1rem">&#8377;<?=number_format($custAmt)?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon red"><i class="bi bi-arrow-up-circle-fill"></i></div><div><div class="stat-label">To Vendors</div><div class="stat-value" style="font-size:1rem">&#8377;<?=number_format($vendAmt)?></div></div></div></div>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon amber"><i class="bi bi-calendar-check"></i></div><div><div class="stat-label">Today</div><div class="stat-value" style="font-size:1rem">&#8377;<?=number_format($todayAmt)?></div></div></div></div>
</div>
<div class="card mb-4"><div class="p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-sm-6 col-md-4"><input type="text" name="search" class="lf-form-control" placeholder="Payer name, invoice, reference..." value="<?=htmlspecialchars($search)?>"></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="type" class="lf-form-control"><option value="">All Types</option><option value="Customer"<?=$type_f==='Customer'?' selected':''?>>Customer</option><option value="Vendor"<?=$type_f==='Vendor'?' selected':''?>>Vendor</option></select></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="method" class="lf-form-control"><option value="">All Methods</option><?php foreach(['Cash','UPI','Cheque','Online Transfer','Bank Transfer','Card'] as $m): ?><option value="<?=$m?>"<?=$method_f===$m?' selected':''?>><?=$m?></option><?php endforeach;?></select></div>
    <div class="col-auto d-flex gap-2"><button type="submit" class="btn-lf btn-lf-primary text-white "><i class="bi bi-search"></i> Search</button><a href="/lapflow/admin/payments/index.php" class="btn-lf btn-lf-secondary">Reset</a></div>
  </form>
</div></div>
<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr><th>#</th><th>Type</th><th>Payer / Payee</th><th>Amount</th><th>Method</th><th>Invoice</th><th>Date</th><th>Notes</th><th>Actions</th></tr></thead>
<tbody>
<?php if($rows->num_rows===0):?><tr><td colspan="9"><div class="empty-state"><i class="bi bi-cash-coin"></i><p>No payments found</p></div></td></tr>
<?php else: while($pay=$rows->fetch_assoc()):
  $isCustomer=$pay['payment_type']==='Customer';
?>
<tr>
  <td style="color:#94a3b8;font-size:.78rem"><?=$pay['id']?></td>
  <td><span class="badge-status <?=$isCustomer?'badge-paid':'badge-unpaid'?>"><?=$isCustomer?'IN':'OUT'?> <?=$pay['payment_type']?></span></td>
  <td><div style="font-weight:600;font-size:.84rem"><?=htmlspecialchars($pay['payer_name'])?></div></td>
  <td><strong style="font-size:.95rem;color:<?=$isCustomer?'var(--green)':'var(--red)'?>">&#8377;<?=number_format($pay['amount'])?></strong></td>
  <td><span class="badge-status badge-normal"><?=htmlspecialchars($pay['method'])?></span></td>
  <td style="font-size:.8rem;color:var(--amber)"><?=htmlspecialchars($pay['invoice_no']??'—')?></td>
  <td style="white-space:nowrap;font-size:.8rem"><?=$pay['payment_date']?date('d M Y',strtotime($pay['payment_date'])):'—'?></td>
  <td style="font-size:.78rem;color:#64748b;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($pay['notes']??'—')?></td>
  <td><div class="d-flex gap-1">
    <a href="/lapflow/admin/payments/edit.php?id=<?=$pay['id']?>" class="btn-lf btn-lf-primary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil text-white"></i></a>
    <a href="/lapflow/admin/payments/delete.php?id=<?=$pay['id']?>" class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm" data-confirm="Delete this payment?" data-confirm-text="This payment record will be permanently removed." title="Delete"><i class="bi bi-trash"></i></a>
  </div></td>
</tr>
<?php endwhile; endif;?>
</tbody></table></div>
<?php if($totalPages>1): ?>
<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;flex-wrap:wrap;gap:8px;border-top:1px solid #e2e8f0">
  <div style="font-size:.82rem;color:#64748b">Showing <?=min($offset+1,$totalRows)?>&#8211;<?=min($offset+$perPage,$totalRows)?> of <?=$totalRows?> payments</div>
  <div style="display:flex;gap:4px;flex-wrap:wrap">
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'type'=>$type_f,'method'=>$method_f]),['page'=>max(1,$page-1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page<=1?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page<=1?'pointer-events:none;':''?>">&laquo;</a>
    <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'type'=>$type_f,'method'=>$method_f]),['page'=>$i]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;text-decoration:none;<?=$i===$page?'background:var(--navy);color:#fff;border:1px solid var(--navy);':'color:var(--navy);background:#f1f5f9;border:1px solid #e2e8f0;'?>"><?=$i?></a>
    <?php endfor; ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'type'=>$type_f,'method'=>$method_f]),['page'=>min($totalPages,$page+1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page>=$totalPages?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page>=$totalPages?'pointer-events:none;':''?>">&raquo;</a>
  </div>
</div>
<?php endif; ?>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
