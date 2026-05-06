<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'New Invoice';
$jobs = $conn->query("SELECT id,cust_name,brand,model,est_cost FROM job ORDER BY id DESC");
$lastId = $conn->query("SELECT MAX(id) FROM invoices")->fetch_row()[0] ?? 0;
$autoNo = 'INV-' . str_pad($lastId + 1, 5, '0', STR_PAD_LEFT);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['invoice_no', 'date', 'customer', 'model', 'notes', 'gst_type', 'status'] as $f) $d[$f] = trim($_POST[$f] ?? '');
  $d['job_id'] = intval($_POST['job_id'] ?? 0);
  $d['repair_cost'] = floatval($_POST['repair_cost'] ?? 0);
  $d['vendor_cost'] = floatval($_POST['vendor_cost'] ?? 0);
  $d['parts_cost'] = floatval($_POST['parts_cost'] ?? 0);
  $d['discount'] = floatval($_POST['discount'] ?? 0);
  $d['gst_percent'] = floatval($_POST['gst_percent'] ?? 0);
  if (!$d['invoice_no'] || !$d['customer']) {
    $error = "Invoice number and customer required.";
  } else {
    $sub = $d['repair_cost'] + $d['parts_cost'] - $d['discount'];
    $gst = $d['gst_type'] === 'GST' ? round($sub * $d['gst_percent'] / 100, 2) : 0;
    $total = $sub + $gst;
    $profit = $total - $d['vendor_cost'] - $d['parts_cost'];
    $st = $conn->prepare("INSERT INTO invoices (invoice_no,date,job_id,customer,model,repair_cost,vendor_cost,parts_cost,discount,gst_type,gst_percent,gst_amount,total,profit,status,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->bind_param("ssissdddddddddss", $d['invoice_no'], $d['date'], $d['job_id'], $d['customer'], $d['model'], $d['repair_cost'], $d['vendor_cost'], $d['parts_cost'], $d['discount'], $d['gst_type'], $d['gst_percent'], $gst, $total, $profit, $d['status'], $d['notes']);
    $st->execute();
    header("Location:/lapflow/admin/invoices/index.php?msg=created");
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
          <h1>New Invoice</h1>
          <div class="breadcrumb">Dashboard / Invoices / New</div>
        </div>
        <a href="/lapflow/admin/invoices/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <?php if ($error): ?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle"></i><?= $error ?></div><?php endif; ?>
      <form method="POST" id="formInvoice">
        <div class="row g-4">
          <div class="col-md-8">
            <div class="card mb-4">
              <div class="card-header-custom">
                <div class="card-title-custom">Invoice Details</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-4"><label class="lf-form-label">Invoice No *</label><input type="text" name="invoice_no" class="lf-form-control" required placeholder="Invoice NO." value="<?= htmlspecialchars($_POST['invoice_no'] ?? $autoNo) ?>"></div>
                <div class="col-md-4"><label class="lf-form-label">Date</label><input type="date" name="date" class="lf-form-control"  value="<?= $_POST['date'] ?? date('Y-m-d') ?>"></div>
                <div class="col-md-4"><label class="lf-form-label">Status</label><select name="status" class="lf-form-control">
                    <option>Unpaid</option>
                    <option>Paid</option>
                    <option>Partial</option>
                  </select></div>
                <div class="col-md-6"><label class="lf-form-label">Linked Job</label><select name="job_id" class="lf-form-control" id="jobSel">
                    <option value="0">-- None --</option>
                    <?php while ($j = $jobs->fetch_assoc()): ?><option value="<?= $j['id'] ?>" data-c="<?= htmlspecialchars($j['cust_name']) ?>" data-m="<?= htmlspecialchars($j['brand'] . ' ' . $j['model']) ?>" data-e="<?= $j['est_cost'] ?>">#<?= $j['id'] ?> — <?= htmlspecialchars($j['cust_name']) ?></option><?php endwhile; ?>
                  </select></div>
                <div class="col-md-6"><label class="lf-form-label">Customer *</label><input type="text" name="customer" id="custF" class="lf-form-control" placeholder="Customer" required value="<?= htmlspecialchars($_POST['customer'] ?? '') ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Device Model</label><input type="text" name="model" id="modelF" class="lf-form-control" placeholder="Device model" value="<?= htmlspecialchars($_POST['model'] ?? '') ?>"></div>
                <div class="col-12"><label class="lf-form-label">Notes</label><textarea name="notes" class="lf-form-control" rows="2" placeholder="Notes"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea></div>
              </div>
            </div>
            <div class="card">
              <div class="card-header-custom">
                <div class="card-title-custom">Cost Breakdown</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-6"><label class="lf-form-label">Repair Cost (&#8377;)</label><input type="number" name="repair_cost" id="rc" placeholder="Repair Cost" class="lf-form-control calc" min="0" step="0.01" value="0"></div>
                <div class="col-md-6"><label class="lf-form-label">Vendor Cost (&#8377;)</label><input type="number" name="vendor_cost" id="vc" placeholder="Vendor Cost" class="lf-form-control calc" min="0" step="0.01" value="0"></div>
                <div class="col-md-6"><label class="lf-form-label">Parts Cost (&#8377;)</label><input type="number" name="parts_cost" id="pc" placeholder="Parts Cost" class="lf-form-control calc" min="0" step="0.01" value="0"></div>
                <div class="col-md-6"><label class="lf-form-label">Discount (&#8377;)</label><input type="number" name="discount" id="dc" placeholder="Discount" class="lf-form-control calc" min="0" step="0.01" value="0"></div>
                <div class="col-md-6"><label class="lf-form-label">GST Type</label><select name="gst_type" id="gt" class="lf-form-control calc">
                    <option value="Non-GST">Non-GST</option>
                    <option value="GST">GST</option>
                  </select></div>
                <div class="col-md-6"><label class="lf-form-label">GST %</label><input type="number" name="gst_percent" placeholder="GST %" id="gp" class="lf-form-control calc" min="0" max="100" value="18"></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card" style="position:sticky;top:80px">
              <div class="card-header-custom">
                <div class="card-title-custom">Summary</div>
              </div>
              <div style="padding:20px">
                <table style="width:100%;font-size:.88rem">
                  <tr>
                    <td style="color:#64748b;padding:7px 0">Repair Cost</td>
                    <td style="text-align:right" id="s_r">&#8377;0</td>
                  </tr>
                  <tr>
                    <td style="color:#64748b;padding:7px 0">Parts Cost</td>
                    <td style="text-align:right" id="s_p">&#8377;0</td>
                  </tr>
                  <tr>
                    <td style="color:#64748b;padding:7px 0">Discount</td>
                    <td style="text-align:right;color:var(--green)" id="s_d">&#8377;0</td>
                  </tr>
                  <tr id="gRow" style="display:none">
                    <td style="color:#64748b;padding:7px 0" id="gLbl">GST</td>
                    <td style="text-align:right" id="s_g">&#8377;0</td>
                  </tr>
                  <tr>
                    <td colspan="2">
                      <hr style="margin:8px 0;border-color:#e2e8f0">
                    </td>
                  </tr>
                  <tr>
                    <td style="font-weight:700;font-family:var(--font-head)">Total</td>
                    <td style="text-align:right;font-family:var(--font-head);font-size:1.2rem;font-weight:800;color:var(--amber)" id="s_t">&#8377;0</td>
                  </tr>
                  <tr>
                    <td style="color:#64748b;padding:7px 0">Vendor Out</td>
                    <td style="text-align:right;color:var(--red)" id="s_v">&#8377;0</td>
                  </tr>
                  <tr>
                    <td style="font-weight:700;padding:7px 0">Profit</td>
                    <td style="text-align:right;font-weight:700" id="s_pr">&#8377;0</td>
                  </tr>
                </table>
                <button type="submit" class="btn-lf btn-lf-primary w-100 justify-content-center mt-3" style="padding:11px"><i class="bi bi-check-lg"></i> Create Invoice</button>
                <a href="/lapflow/admin/invoices/index.php" class="btn-lf btn-lf-secondary w-100 justify-content-center mt-2">Cancel</a>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  document.getElementById('jobSel').addEventListener('change', function() {
    const o = this.options[this.selectedIndex];
    if (o.value !== '0') {
      document.getElementById('custF').value = o.dataset.c || '';
      document.getElementById('modelF').value = o.dataset.m || '';
      document.getElementById('rc').value = o.dataset.e || 0;
      calc();
    }
  });

  function fmt(n) {
    return '&#8377;' + parseFloat(n).toLocaleString('en-IN', {
      minimumFractionDigits: 0,
      maximumFractionDigits: 2
    });
  }

  function calc() {
    const r = parseFloat(document.getElementById('rc').value) || 0;
    const v = parseFloat(document.getElementById('vc').value) || 0;
    const p = parseFloat(document.getElementById('pc').value) || 0;
    const d = parseFloat(document.getElementById('dc').value) || 0;
    const gt = document.getElementById('gt').value;
    const gp = parseFloat(document.getElementById('gp').value) || 0;
    const sub = r + p - d;
    const gst = gt === 'GST' ? sub * gp / 100 : 0;
    const tot = sub + gst;
    const pr = tot - v - p;
    document.getElementById('s_r').innerHTML = fmt(r);
    document.getElementById('s_p').innerHTML = fmt(p);
    document.getElementById('s_d').innerHTML = fmt(d);
    document.getElementById('s_t').innerHTML = fmt(tot);
    document.getElementById('s_v').innerHTML = fmt(v);
    document.getElementById('s_pr').innerHTML = fmt(pr);
    document.getElementById('s_pr').style.color = pr >= 0 ? 'var(--green)' : 'var(--red)';
    const gr = document.getElementById('gRow');
    gr.style.display = gt === 'GST' ? '' : 'none';
    if (gt === 'GST') {
      document.getElementById('gLbl').textContent = 'GST (' + gp + '%)';
      document.getElementById('s_g').innerHTML = fmt(gst);
    }
  }
  document.querySelectorAll('.calc').forEach(e => e.addEventListener('input', calc));
  calc();
  lfValidateForm('formInvoice', [{
      name: 'invoice_no',
      label: 'Invoice No',
      required: true
    },
    {
      name: 'customer',
      label: 'Customer',
      required: true
    },
    {
      name: 'discount',
      label: 'Discount',
      minVal: 0
    }
  ]);
</script>
<?php include __DIR__ . '/../../common/footer.php'; ?>