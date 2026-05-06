<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin();
$id = intval($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT * FROM payments WHERE id=?");
$st->bind_param("i", $id); $st->execute();
$py = $st->get_result()->fetch_assoc();
if (!$py) { header("Location:/lapflow/admin/payments/index.php"); exit; }
$pageTitle = 'Edit Payment';
$jobs = $conn->query("SELECT id,cust_name FROM job ORDER BY id DESC");
$invs = $conn->query("SELECT id,invoice_no,customer FROM invoices ORDER BY id DESC");
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['payment_type','payer_name','method','payment_date','reference','invoice_no','notes'] as $f)
    $d[$f] = trim($_POST[$f] ?? '');
  $d['amount']  = floatval($_POST['amount']  ?? 0);
  $d['job_id']  = intval($_POST['job_id']   ?? 0);
  if (!$d['payer_name'] || $d['amount'] <= 0) {
    $error = "Payer name and a valid amount are required.";
  } else {
    $st2 = $conn->prepare("UPDATE payments SET payment_type=?,payer_name=?,amount=?,method=?,payment_date=?,reference=?,job_id=?,invoice_no=?,notes=? WHERE id=?");
    $st2->bind_param("ssdsssissi",
      $d['payment_type'],$d['payer_name'],$d['amount'],$d['method'],
      $d['payment_date'],$d['reference'],$d['job_id'],$d['invoice_no'],
      $d['notes'],$id);
    $st2->execute();
    header("Location:/lapflow/admin/payments/index.php?msg=updated"); exit;
  }
}
// Use POST values on error, otherwise DB values
$v = ($error && $_SERVER['REQUEST_METHOD']==='POST') ? array_merge($py, $_POST) : $py;
?>
<?php include __DIR__.'/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php'; ?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php'; ?>
<div class="page-body">

<div class="page-header">
  <div><h1>Edit Payment</h1><div class="breadcrumb">Dashboard / Payments / Edit</div></div>
  <a href="/lapflow/admin/payments/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if($error):?>
  <div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle"></i> <?=$error?></div>
<?php endif;?>

<form method="POST" id="formPayment"><div class="row g-4">

  <!-- Main form -->
  <div class="col-md-8"><div class="card">
    <div class="card-header-custom"><div class="card-title-custom">Payment Details</div></div>
    <div style="padding:20px" class="row g-3">

      <div class="col-md-6">
        <label class="lf-form-label">Payment Type</label>
        <select name="payment_type" class="lf-form-control" id="pt">
          <option value="Customer"<?=($v['payment_type']==='Customer')?' selected':''?>>Customer (Incoming)</option>
          <option value="Vendor"<?=($v['payment_type']==='Vendor')?' selected':''?>>Vendor (Outgoing)</option>
        </select>
      </div>

      <div class="col-md-6">
        <label class="lf-form-label" id="plbl"><?=$v['payment_type']==='Vendor'?'Payee (Vendor)':'Payer (Customer)'?> *</label>
        <input type="text" name="payer_name" class="lf-form-control" required value="<?=htmlspecialchars($v['payer_name'])?>">
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Amount (&#8377;) *</label>
        <input type="number" name="amount" class="lf-form-control" min="0.01" step="0.01" required value="<?=htmlspecialchars($v['amount'])?>">
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Method</label>
        <select name="method" class="lf-form-control">
          <?php foreach(['Cash','UPI','Bank Transfer','Cheque','Card','Other'] as $m):?>
            <option<?=$v['method']===$m?' selected':''?>><?=$m?></option>
          <?php endforeach;?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Date</label>
        <input type="date" name="payment_date" class="lf-form-control" value="<?=htmlspecialchars($v['payment_date'])?>">
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Reference / UTR</label>
        <input type="text" name="reference" class="lf-form-control" value="<?=htmlspecialchars($v['reference'] ?? '')?>">
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Linked Job</label>
        <select name="job_id" class="lf-form-control">
          <option value="0">-- None --</option>
          <?php while($j=$jobs->fetch_assoc()):?>
            <option value="<?=$j['id']?>"<?=($v['job_id']==$j['id'])?' selected':''?>>
              #<?=$j['id']?> — <?=htmlspecialchars($j['cust_name'])?>
            </option>
          <?php endwhile;?>
        </select>
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Linked Invoice</label>
        <select name="invoice_no" class="lf-form-control">
          <option value="">-- None --</option>
          <?php while($inv=$invs->fetch_assoc()):?>
            <option value="<?=htmlspecialchars($inv['invoice_no'])?>"<?=($v['invoice_no']===$inv['invoice_no'])?' selected':''?>>
              <?=htmlspecialchars($inv['invoice_no'])?> — <?=htmlspecialchars($inv['customer'])?>
            </option>
          <?php endwhile;?>
        </select>
      </div>

      <div class="col-12">
        <label class="lf-form-label">Notes</label>
        <textarea name="notes" class="lf-form-control" rows="2"><?=htmlspecialchars($v['notes'] ?? '')?></textarea>
      </div>

    </div>
  </div></div>

  <!-- Sidebar -->
  <div class="col-md-4"><div class="card"><div style="padding:20px">

    <!-- Payment summary box -->
    <div style="background:#f8fafc;border-radius:10px;padding:16px;margin-bottom:16px">
      <div style="font-size:.75rem;color:#94a3b8;text-transform:uppercase;letter-spacing:.05em;margin-bottom:10px">Original Record</div>
      <div style="display:flex;flex-direction:column;gap:6px;font-size:.85rem">
        <div style="display:flex;justify-content:space-between">
          <span style="color:#64748b">Payment #</span>
          <strong><?=$py['id']?></strong>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span style="color:#64748b">Recorded on</span>
          <strong><?=date('d M Y', strtotime($py['created_at']))?></strong>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span style="color:#64748b">Original amount</span>
          <strong style="color:<?=$py['payment_type']==='Customer'?'var(--green)':'var(--red)'?>">
            &#8377;<?=number_format($py['amount'])?>
          </strong>
        </div>
        <div style="display:flex;justify-content:space-between">
          <span style="color:#64748b">Type</span>
          <span class="badge-status <?=$py['payment_type']==='Customer'?'badge-paid':'badge-unpaid'?>">
            <?=$py['payment_type']?>
          </span>
        </div>
      </div>
    </div>

    <button type="submit" class="btn-lf btn-lf-primary w-100 justify-content-center" style="padding:11px">
      <i class="bi bi-check-lg"></i> Update Payment
    </button>
    <a href="/lapflow/admin/payments/index.php" class="btn-lf btn-lf-secondary w-100 justify-content-center mt-2">
      Cancel
    </a>

  </div></div></div>

</div></form>
</div></div></div>

<script>
document.getElementById('pt').addEventListener('change', function(){
  document.getElementById('plbl').textContent = this.value === 'Vendor' ? 'Payee (Vendor) *' : 'Payer (Customer) *';
});
lfValidateForm('formPayment', [
  { name: 'payer_name', label: 'Payer Name', required: true },
  { name: 'amount',     label: 'Amount',     required: true, positive: true }
]);
</script>
<?php include __DIR__.'/../../common/footer.php'; ?>
