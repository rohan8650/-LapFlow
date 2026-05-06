<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin();$id=intval($_GET['id']??0);
$st=$conn->prepare("SELECT * FROM invoices WHERE id=?");$st->bind_param("i",$id);$st->execute();
$inv=$st->get_result()->fetch_assoc();
if(!$inv){header("Location:/lapflow/admin/invoices/index.php");exit;}
$pageTitle='Invoice '.$inv['invoice_no'];
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<div class="page-header"><div><h1><?=htmlspecialchars($inv['invoice_no'])?></h1><div class="breadcrumb">Dashboard / Invoices / View</div></div>
<div style="display:flex;gap:8px"><button onclick="window.print()" class="btn-lf btn-lf-secondary"><i class="bi bi-printer"></i> Print</button>
<a href="/lapflow/admin/invoices/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a></div></div>
<div class="card" id="printArea"><div style="padding:40px">
  <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:32px;padding-bottom:20px;border-bottom:2px solid var(--amber)">
    <div><div style="font-family:var(--font-head);font-size:1.8rem;font-weight:800;color:var(--navy)">LapFlow</div>
    <div style="font-size:.8rem;color:#64748b">Delite Infotech — IT Solutions, Pune</div></div>
    <div style="text-align:right"><div style="font-family:var(--font-head);font-size:1.3rem;font-weight:800;color:var(--navy)">INVOICE</div>
    <div style="font-size:.9rem;font-weight:600;color:var(--amber)"><?=htmlspecialchars($inv['invoice_no'])?></div>
    <div style="font-size:.8rem;color:#64748b">Date: <?=$inv['date']?date('d M Y',strtotime($inv['date'])):'—'?></div>
    <span class="badge-status badge-<?=strtolower($inv['status'])?>" style="margin-top:6px;display:inline-block"><?=$inv['status']?></span></div>
  </div>
  <div style="margin-bottom:24px"><div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#94a3b8;margin-bottom:6px">Bill To</div>
  <div style="font-weight:700;font-size:1rem;color:var(--navy)"><?=htmlspecialchars($inv['customer'])?></div>
  <?php if($inv['model']):?><div style="font-size:.85rem;color:#64748b">Device: <?=htmlspecialchars($inv['model'])?></div><?php endif;?></div>
  <table style="width:100%;border-collapse:collapse;margin-bottom:24px">
    <thead><tr style="background:#f8fafc">
      <th style="padding:10px 14px;text-align:left;font-size:.75rem;text-transform:uppercase;letter-spacing:.6px;color:#64748b;border-bottom:1px solid #e2e8f0">Description</th>
      <th style="padding:10px 14px;text-align:right;font-size:.75rem;text-transform:uppercase;letter-spacing:.6px;color:#64748b;border-bottom:1px solid #e2e8f0">Amount</th>
    </tr></thead>
    <tbody>
      <?php if($inv['repair_cost']>0):?><tr><td style="padding:10px 14px;border-bottom:1px solid #f1f5f9">Repair Service</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #f1f5f9">&#8377;<?=number_format($inv['repair_cost'],2)?></td></tr><?php endif;?>
      <?php if($inv['parts_cost']>0):?><tr><td style="padding:10px 14px;border-bottom:1px solid #f1f5f9">Parts / Components</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #f1f5f9">&#8377;<?=number_format($inv['parts_cost'],2)?></td></tr><?php endif;?>
      <?php if($inv['discount']>0):?><tr><td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:var(--green)">Discount</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #f1f5f9;color:var(--green)">−&#8377;<?=number_format($inv['discount'],2)?></td></tr><?php endif;?>
      <?php if($inv['gst_type']==='GST'&&$inv['gst_amount']>0):?><tr><td style="padding:10px 14px;border-bottom:1px solid #f1f5f9">GST (<?=$inv['gst_percent']?>%)</td><td style="padding:10px 14px;text-align:right;border-bottom:1px solid #f1f5f9">&#8377;<?=number_format($inv['gst_amount'],2)?></td></tr><?php endif;?>
    </tbody>
    <tfoot><tr style="background:#f8fafc">
      <td style="padding:14px;font-family:var(--font-head);font-weight:800;font-size:1.05rem;color:var(--navy)">TOTAL</td>
      <td style="padding:14px;text-align:right;font-family:var(--font-head);font-weight:800;font-size:1.2rem;color:var(--amber)">&#8377;<?=number_format($inv['total'],2)?></td>
    </tr></tfoot>
  </table>
  <?php if($inv['notes']):?><div style="background:#f8fafc;border-radius:8px;padding:14px;margin-bottom:20px"><div style="font-size:.75rem;font-weight:700;text-transform:uppercase;color:#94a3b8;margin-bottom:4px">Notes</div><div style="font-size:.88rem;color:#374151"><?=nl2br(htmlspecialchars($inv['notes']))?></div></div><?php endif;?>
  <div style="text-align:center;font-size:.78rem;color:#94a3b8;margin-top:24px;padding-top:16px;border-top:1px solid #e2e8f0">Thank you for choosing Delite Infotech.</div>
</div></div>
</div></div></div>
<style>@media print{.sidebar,.topbar,.page-header,.btn-lf{display:none!important}.main-content{margin-left:0!important;padding-top:0!important}.page-body{padding:0!important}#printArea{box-shadow:none!important;border:none!important}}</style>
<?php include __DIR__.'/../../common/footer.php';?>
