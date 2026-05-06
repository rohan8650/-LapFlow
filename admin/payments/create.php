<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'Record Payment';
$jobs = $conn->query("SELECT id,cust_name FROM job ORDER BY id DESC");
$invs = $conn->query("SELECT id,invoice_no,customer FROM invoices ORDER BY id DESC");
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['payment_type', 'payer_name', 'method', 'payment_date', 'reference', 'invoice_no', 'notes'] as $f) $d[$f] = trim($_POST[$f] ?? '');
  $d['amount'] = floatval($_POST['amount'] ?? 0);
  $d['job_id'] = intval($_POST['job_id'] ?? 0);
  if (!$d['payer_name'] || $d['amount'] <= 0) {
    $error = "Payer name and valid amount required.";
  } else {
    $st = $conn->prepare("INSERT INTO payments (payment_type,payer_name,amount,method,payment_date,reference,job_id,invoice_no,notes) VALUES (?,?,?,?,?,?,?,?,?)");
    $st->bind_param("ssdsssiss", $d['payment_type'], $d['payer_name'], $d['amount'], $d['method'], $d['payment_date'], $d['reference'], $d['job_id'], $d['invoice_no'], $d['notes']);
    $st->execute();
    header("Location:/lapflow/admin/payments/index.php?msg=created");
    exit;
  }
}
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
  <div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
    <div class="page-body">
      <div class="page-header">
        <div>
          <h1>Record Payment</h1>
          <div class="breadcrumb">Dashboard / Payments / New</div>
        </div>
        <a href="/lapflow/admin/payments/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <?php if ($error): ?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle"></i><?= $error ?></div><?php endif; ?>
      <form method="POST" id="formPayment">
        <div class="row g-4">
          <div class="col-md-8">
            <div class="card">
              <div class="card-header-custom">
                <div class="card-title-custom">Payment Details</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-6"><label class="lf-form-label">Payment Type</label><select name="payment_type" class="lf-form-control" id="pt">
                    <option value="Customer">Customer (Incoming)</option>
                    <option value="Vendor">Vendor (Outgoing)</option>
                  </select></div>
                <div class="col-md-6"><label class="lf-form-label" id="plbl">Payer Name *</label><input type="text" name="payer_name" class="lf-form-control" placeholder="Payer Name" required value="<?= htmlspecialchars($_POST['payer_name'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Amount (&#8377;) *</label><input type="number" name="amount" class="lf-form-control" min="0.01" step="0.01" placeholder="Amount" required value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Method</label><select name="method" class="lf-form-control"><?php foreach (['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card', 'Other'] as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="lf-form-label">Date</label><input type="date" name="payment_date" class="lf-form-control" value="<?= $_POST['payment_date'] ?? date('Y-m-d') ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Reference / UTR</label><input type="text" name="reference" class="lf-form-control" placeholder="Reference" value="<?= htmlspecialchars($_POST['reference'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Linked Job</label><select name="job_id" class="lf-form-control">
                    <option value="0">-- None --</option><?php while ($j = $jobs->fetch_assoc()): ?><option value="<?= $j['id'] ?>">#<?= $j['id'] ?> — <?= htmlspecialchars($j['cust_name']) ?></option><?php endwhile; ?>
                  </select></div>
                <div class="col-md-6"><label class="lf-form-label">Linked Invoice</label><select name="invoice_no" class="lf-form-control">
                    <option value="">-- None --</option><?php while ($inv = $invs->fetch_assoc()): ?><option value="<?= htmlspecialchars($inv['invoice_no']) ?>"><?= htmlspecialchars($inv['invoice_no']) ?> — <?= htmlspecialchars($inv['customer']) ?></option><?php endwhile; ?>
                  </select></div>
                <div class="col-12"><label class="lf-form-label">Notes</label><textarea name="notes" class="lf-form-control" placeholder="Notes" rows="2"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div style="padding:20px">
                <div style="background:#f8fafc;border-radius:10px;padding:20px;text-align:center;margin-bottom:16px"><i class="bi bi-cash-coin" style="font-size:2.5rem;color:var(--amber)"></i>
                  <div style="font-size:.78rem;color:#64748b;margin-top:8px">Payments are logged in the ledger. They do not automatically update invoice status.</div>
                </div>
                <button type="submit" class="btn-lf btn-lf-primary w-100 justify-content-center" style="padding:11px"><i class="bi bi-check-lg"></i> Record Payment</button>
                <a href="/lapflow/admin/payments/index.php" class="btn-lf btn-lf-secondary w-100 justify-content-center mt-2">Cancel</a>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.getElementById('pt').addEventListener('change', function() {
    document.getElementById('plbl').textContent = this.value === 'Vendor' ? 'Payee (Vendor) *' : 'Payer (Customer) *';
  });
  lfValidateForm('formPayment', [{
      name: 'payer_name',
      label: 'Payer Name',
      required: true
    },
    {
      name: 'amount',
      label: 'Amount',
      required: true,
      positive: true
    }
  ]);
</script>
<?php include __DIR__ . '/../../common/footer.php'; ?>