<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin();
$id=intval($_GET['id']??0);
$st=$conn->prepare("SELECT * FROM job WHERE id=?");$st->bind_param("i",$id);$st->execute();
$j=$st->get_result()->fetch_assoc();
if(!$j){header("Location:/lapflow/admin/jobs/index.php");exit;}
$pageTitle='Job #'.$id;
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<div class="page-header"><div><h1>Job Card #<?=$id?></h1><div class="breadcrumb">Dashboard / Jobs / View</div></div>
<div style="display:flex;gap:8px">
  <a href="/lapflow/admin/jobs/edit.php?id=<?=$id?>" class="btn-lf btn-lf-primary"><i class="bi bi-pencil"></i> Edit</a>
  <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div></div>
<div class="row g-4">
  <div class="col-md-6"><div class="card"><div class="card-header-custom"><div class="card-title-custom">Customer</div></div>
    <div style="padding:20px"><table style="width:100%;font-size:.88rem">
      <tr><td style="color:#64748b;width:130px;padding:6px 0">Name</td><td><strong><?=htmlspecialchars($j['cust_name'])?></strong></td></tr>
      <tr><td style="color:#64748b;padding:6px 0">Phone</td><td><?=htmlspecialchars($j['phone_no'])?></td></tr>
      <tr><td style="color:#64748b;padding:6px 0">Email</td><td><?=htmlspecialchars($j['email'])?></td></tr>
    </table></div></div></div>
  <div class="col-md-6"><div class="card"><div class="card-header-custom"><div class="card-title-custom">Device</div></div>
    <div style="padding:20px"><table style="width:100%;font-size:.88rem">
      <tr><td style="color:#64748b;width:130px;padding:6px 0">Brand</td><td><?=htmlspecialchars($j['brand'])?></td></tr>
      <tr><td style="color:#64748b;padding:6px 0">Model</td><td><?=htmlspecialchars($j['model'])?></td></tr>
      <tr><td style="color:#64748b;padding:6px 0">Type</td><td><?=htmlspecialchars($j['device'])?></td></tr>
      <tr><td style="color:#64748b;padding:6px 0">Category</td><td><?=htmlspecialchars($j['category'])?></td></tr>
    </table></div></div></div>
  <div class="col-md-8"><div class="card"><div class="card-header-custom"><div class="card-title-custom">Repair Info</div></div>
    <div style="padding:20px">
      <p style="font-size:.88rem;margin-bottom:14px"><strong>Problem:</strong><br><?=nl2br(htmlspecialchars($j['problem']))?></p>
      <table style="width:100%;font-size:.88rem">
        <tr><td style="color:#64748b;width:160px;padding:6px 0">Technician</td><td><?=htmlspecialchars($j['assigned_technician']?:'—')?></td></tr>
        <tr><td style="color:#64748b;padding:6px 0">Outsourced To</td><td><?=htmlspecialchars($j['outsourced_vendor']?:'In-house')?></td></tr>
        <tr><td style="color:#64748b;padding:6px 0">Created</td><td><?=date('d M Y, h:i A',strtotime($j['created_at']))?></td></tr>
      </table>
    </div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-header-custom"><div class="card-title-custom">Cost & Status</div></div>
    <div style="padding:20px">
      <?php $s=strtolower(str_replace(' ','',$j['status']));$p=strtolower($j['priority']);?>
      <div style="margin-bottom:14px"><div style="font-size:.72rem;color:#64748b;text-transform:uppercase;letter-spacing:.5px">Status</div>
        <span class="badge-status badge-<?=$s?>" style="margin-top:6px;font-size:.85rem;padding:5px 14px"><?=$j['status']?></span></div>
      <div style="margin-bottom:14px"><div style="font-size:.72rem;color:#64748b;text-transform:uppercase;letter-spacing:.5px">Priority</div>
        <span class="badge-status badge-<?=$p==='urgent'?'urgent':($p==='high'?'high':'normal')?>" style="margin-top:6px"><?=$j['priority']?></span></div>
      <table style="width:100%;font-size:.9rem">
        <tr><td style="color:#64748b;padding:6px 0">Est. Cost</td><td><strong>&#8377;<?=number_format($j['est_cost'])?></strong></td></tr>
        <tr><td style="color:#64748b;padding:6px 0">Advance</td><td><strong style="color:var(--green)">&#8377;<?=number_format($j['advance'])?></strong></td></tr>
        <tr><td style="color:#64748b;padding:6px 0">Balance</td><td><strong style="color:var(--red)">&#8377;<?=number_format($j['est_cost']-$j['advance'])?></strong></td></tr>
      </table>
    </div></div></div>
</div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
