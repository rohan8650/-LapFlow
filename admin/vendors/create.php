<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'Add Vendor';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['vendor_name','company','service_product','repair_type','cost_per_job','turnaround_time','phone','email','status','city','state','country','bank_name','account_number','notes'] as $f)
    $d[$f] = trim($_POST[$f] ?? '');
  if (!$d['vendor_name'] || !$d['phone']) {
    $error = "Vendor name and phone required.";
  } else {
    // Store city, state, country combined into the location column (no schema change needed)
    $location = implode(', ', array_filter([$d['city'], $d['state'], $d['country']]));
    $st = $conn->prepare("INSERT INTO vendors (vendor_name,company,service_product,repair_type,cost_per_job,turnaround_time,phone,email,status,location,bank_name,account_number,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->bind_param("ssssdsssissss",
      $d['vendor_name'], $d['company'], $d['service_product'], $d['repair_type'],
      $d['cost_per_job'], $d['turnaround_time'], $d['phone'], $d['email'],
      $d['status'], $location,
      $d['bank_name'], $d['account_number'], $d['notes']
    );
    $st->execute();
    header("Location:/lapflow/admin/vendors/index.php?msg=created");
    exit;
  }
}
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
  <div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
    <div class="page-body">
      <div class="page-header">
        <div><h1>Add Vendor</h1><div class="breadcrumb">Dashboard / Vendors / Add</div></div>
        <a href="/lapflow/admin/vendors/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <?php if ($error): ?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST" id="formVendor">
        <div class="row g-4">
          <div class="col-md-8">
            <div class="card">
              <div class="card-header-custom"><div class="card-title-custom">Vendor Info</div></div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-6">
                  <label class="lf-form-label">Vendor Name *</label>
                  <input type="text" name="vendor_name" class="lf-form-control" placeholder="Vendor Name" required value="<?= htmlspecialchars($_POST['vendor_name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Company</label>
                  <input type="text" name="company" class="lf-form-control" placeholder="Company" value="<?= htmlspecialchars($_POST['company'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Phone *</label>
                  <input type="text" name="phone" class="lf-form-control" placeholder="Phone" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Email</label>
                  <input type="email" name="email" class="lf-form-control" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Service / Product</label>
                  <input type="text" name="service_product" class="lf-form-control" placeholder="Service / Product" value="<?= htmlspecialchars($_POST['service_product'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Repair Type</label>
                  <select name="repair_type" class="lf-form-control">
                    <?php foreach (['Chip Level','Hardware Supply','Software','Display Repair','Battery Replacement','Other'] as $rt): ?>
                      <option<?= (($_POST['repair_type'] ?? '') === $rt) ? ' selected' : '' ?>><?= $rt ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Cost per Job (&#8377;)</label>
                  <input type="number" name="cost_per_job" class="lf-form-control" min="0" value="<?= htmlspecialchars($_POST['cost_per_job'] ?? '0') ?>" placeholder="0">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Turnaround Time</label>
                  <input type="text" name="turnaround_time" class="lf-form-control" placeholder="e.g. 3 Days" value="<?= htmlspecialchars($_POST['turnaround_time'] ?? '') ?>">
                </div>
                <?php
                  require_once __DIR__ . '/../../common/location_fields.php';
                  renderLocationFields(
                    $_POST['city']    ?? '',
                    $_POST['state']   ?? '',
                    $_POST['country'] ?? 'India',
                    'city', 'state', 'country', 'col-md-4'
                  );
                ?>
                <div class="col-12">
                  <label class="lf-form-label">Notes</label>
                  <textarea name="notes" class="lf-form-control" rows="2" placeholder="Notes"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-header-custom"><div class="card-title-custom">Bank &amp; Status</div></div>
              <div style="padding:20px" class="row g-3">
                <div class="col-12">
                  <label class="lf-form-label">Status</label>
                  <select name="status" class="lf-form-control">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="lf-form-label">Bank Name</label>
                  <input type="text" name="bank_name" class="lf-form-control" placeholder="Bank Name" value="<?= htmlspecialchars($_POST['bank_name'] ?? '') ?>">
                </div>
                <div class="col-12">
                  <label class="lf-form-label">Account Number</label>
                  <input type="text" name="account_number" class="lf-form-control" placeholder="Account Number" value="<?= htmlspecialchars($_POST['account_number'] ?? '') ?>">
                </div>
              </div>
            </div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Add Vendor</button>
            <a href="/lapflow/admin/vendors/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../common/footer.php'; ?>
<script>
lfValidateForm('formVendor', [
  { name: 'vendor_name', label: 'Vendor Name', required: true },
  { name: 'phone',       label: 'Phone',       required: true, phone: true },
  { name: 'email',       label: 'Email',       email: true }
]);
</script>
