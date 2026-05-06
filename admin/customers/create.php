<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'Add Customer';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['customer_type','name','contact_person','mobile','alt_mobile','email','address','city','state','country','status','credit_limit','consent'] as $f)
    $d[$f] = trim($_POST[$f] ?? '');
  if (!$d['name']) {
    $error = "Full name is required.";
  } elseif (!$d['mobile']) {
    $error = "Mobile number is required.";
  } elseif (!preg_match('/^\d{10}$/', $d['mobile'])) {
    $error = "Mobile number must be exactly 10 digits.";
  } elseif ($d['alt_mobile'] && !preg_match('/^\d{10}$/', $d['alt_mobile'])) {
    $error = "Alternate mobile must be exactly 10 digits.";
  } elseif ($d['contact_person'] && !preg_match('/^[a-zA-Z\s]+$/', $d['contact_person'])) {
    $error = "Contact Person name must contain only letters and spaces (no special characters or numbers).";
  } else {
    $locationState = $d['state'];
    $st = $conn->prepare("INSERT INTO customers (customer_type,name,contact_person,mobile,alt_mobile,email,address,city,state,status,credit_limit,consent) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->bind_param("ssssssssssds",
      $d['customer_type'], $d['name'], $d['contact_person'],
      $d['mobile'], $d['alt_mobile'], $d['email'],
      $d['address'], $d['city'], $locationState,
      $d['status'], $d['credit_limit'], $d['consent']
    );
    $st->execute();
    header("Location:/lapflow/admin/customers/index.php?msg=created");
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
          <h1>Add Customer</h1>
          <div class="breadcrumb">Dashboard / Customers / Add</div>
        </div>
        <a href="/lapflow/admin/customers/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <?php if ($error): ?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="POST" id="formCustomer">
        <div class="row g-4">
          <div class="col-md-8">
            <div class="card">
              <div class="card-header-custom">
                <div class="card-title-custom">Customer Information</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-6">
                  <label class="lf-form-label">Type</label>
                  <select name="customer_type" class="lf-form-control">
                    <option>Individual</option>
                    <option>Business</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Full Name *</label>
                  <input type="text" name="name" class="lf-form-control" placeholder="Full Name" required value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Contact Person <small style="color:#94a3b8">(letters only)</small></label>
                  <input type="text" name="contact_person" class="lf-form-control" placeholder="Contact Person" value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>" pattern="[a-zA-Z\s]+" title="Only letters and spaces allowed">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Mobile * <small style="color:#94a3b8">(10 digits)</small></label>
                  <input type="text" name="mobile" class="lf-form-control" placeholder="10-digit mobile number" required maxlength="10" value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Alt. Mobile <small style="color:#94a3b8">(10 digits)</small></label>
                  <input type="text" name="alt_mobile" class="lf-form-control" placeholder="10-digit alt. mobile" maxlength="10" value="<?= htmlspecialchars($_POST['alt_mobile'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                  <label class="lf-form-label">Email</label>
                  <input type="email" name="email" class="lf-form-control" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="col-12">
                  <label class="lf-form-label">Address</label>
                  <textarea name="address" class="lf-form-control" rows="2" placeholder="Address"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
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
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card">
              <div class="card-header-custom">
                <div class="card-title-custom">Settings</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-12">
                  <label class="lf-form-label">Status</label>
                  <select name="status" class="lf-form-control">
                    <option>Active</option>
                    <option>Inactive</option>
                  </select>
                </div>
                <div class="col-12">
                  <label class="lf-form-label">Credit Limit (&#8377;)</label>
                  <input type="number" name="credit_limit" class="lf-form-control" min="0" value="<?= htmlspecialchars($_POST['credit_limit'] ?? '0') ?>" placeholder="Credit Limit">
                </div>
                <div class="col-12">
                  <label class="lf-form-label">Consent</label>
                  <select name="consent" class="lf-form-control">
                    <option>Yes</option>
                    <option>No</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Add Customer</button>
            <a href="/lapflow/admin/customers/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../common/footer.php'; ?>
<script>
lfValidateForm('formCustomer', [
  { name: 'name',          label: 'Full Name',      required: true },
  { name: 'mobile',        label: 'Mobile',          required: true, phone: true },
  { name: 'alt_mobile',    label: 'Alt. Mobile',     phone: true },
  { name: 'email',         label: 'Email',           email: true },
  { name: 'contact_person',label: 'Contact Person',  textOnly: true }
]);
</script>
