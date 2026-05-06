<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$id = intval($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT * FROM customers WHERE id=?");
$st->bind_param("i", $id);
$st->execute();
$c = $st->get_result()->fetch_assoc();
if (!$c) { header("Location:/lapflow/admin/customers/index.php"); exit; }
$pageTitle = 'Edit Customer';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['customer_type','name','contact_person','mobile','alt_mobile','email','address','city','state','country','status','credit_limit','consent'] as $f)
    $d[$f] = trim($_POST[$f] ?? '');
  $st2 = $conn->prepare("UPDATE customers SET customer_type=?,name=?,contact_person=?,mobile=?,alt_mobile=?,email=?,address=?,city=?,state=?,status=?,credit_limit=?,consent=? WHERE id=?");
  $st2->bind_param("ssssssssssdsi",
    $d['customer_type'], $d['name'], $d['contact_person'],
    $d['mobile'], $d['alt_mobile'], $d['email'],
    $d['address'], $d['city'], $d['state'],
    $d['status'], $d['credit_limit'], $d['consent'], $id
  );
  $st2->execute();
  header("Location:/lapflow/admin/customers/index.php?msg=updated");
  exit;
}
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
<div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
<div class="page-body">
<div class="page-header">
  <div><h1>Edit Customer</h1><div class="breadcrumb">Dashboard / Customers / Edit</div></div>
  <a href="/lapflow/admin/customers/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>
<form method="POST" id="formCustomer">
<div class="row g-4">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header-custom"><div class="card-title-custom">Customer Info</div></div>
      <div style="padding:20px" class="row g-3">
        <div class="col-md-6">
          <label class="lf-form-label">Type</label>
          <select name="customer_type" class="lf-form-control">
            <option<?= $c['customer_type']==='Individual' ? ' selected' : '' ?>>Individual</option>
            <option<?= $c['customer_type']==='Business'   ? ' selected' : '' ?>>Business</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="lf-form-label">Full Name *</label>
          <input type="text" name="name" class="lf-form-control" placeholder="Full Name" required value="<?= htmlspecialchars($c['name']) ?>">
        </div>
        <div class="col-md-6">
          <label class="lf-form-label">Contact Person</label>
          <input type="text" name="contact_person" class="lf-form-control" placeholder="Contact Person" value="<?= htmlspecialchars($c['contact_person'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="lf-form-label">Mobile *</label>
          <input type="text" name="mobile" class="lf-form-control" placeholder="Mobile" required value="<?= htmlspecialchars($c['mobile']) ?>">
        </div>
        <div class="col-md-6">
          <label class="lf-form-label">Alt. Mobile</label>
          <input type="text" name="alt_mobile" class="lf-form-control" placeholder="Alt. Mobile" value="<?= htmlspecialchars($c['alt_mobile'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="lf-form-label">Email</label>
          <input type="email" name="email" class="lf-form-control" placeholder="Email" value="<?= htmlspecialchars($c['email'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="lf-form-label">Address</label>
          <textarea name="address" class="lf-form-control" rows="2" placeholder="Address"><?= htmlspecialchars($c['address'] ?? '') ?></textarea>
        </div>
        <?php
          require_once __DIR__ . '/../../common/location_fields.php';
          renderLocationFields(
            $_POST['city']    ?? $c['city']    ?? '',
            $_POST['state']   ?? $c['state']   ?? '',
            $_POST['country'] ?? $c['country'] ?? 'India',
            'city', 'state', 'country', 'col-md-4'
          );
        ?>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header-custom"><div class="card-title-custom">Settings</div></div>
      <div style="padding:20px" class="row g-3">
        <div class="col-12">
          <label class="lf-form-label">Status</label>
          <select name="status" class="lf-form-control">
            <option<?= $c['status']==='Active'   ? ' selected' : '' ?>>Active</option>
            <option<?= $c['status']==='Inactive' ? ' selected' : '' ?>>Inactive</option>
          </select>
        </div>
        <div class="col-12">
          <label class="lf-form-label">Credit Limit (&#8377;)</label>
          <input type="number" name="credit_limit" class="lf-form-control" min="0" placeholder="Credit Limit" value="<?= htmlspecialchars($c['credit_limit']) ?>">
        </div>
        <div class="col-12">
          <label class="lf-form-label">Consent</label>
          <select name="consent" class="lf-form-control">
            <option<?= $c['consent']==='Yes' ? ' selected' : '' ?>>Yes</option>
            <option<?= $c['consent']==='No'  ? ' selected' : '' ?>>No</option>
          </select>
        </div>
      </div>
    </div>
  </div>
  <div class="col-12">
    <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Update Customer</button>
    <a href="/lapflow/admin/customers/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a>
  </div>
</div>
</form>
</div></div></div>
<?php include __DIR__ . '/../../common/footer.php'; ?>
<script>
lfValidateForm('formCustomer', [
  { name: 'name',      label: 'Full Name', required: true },
  { name: 'mobile',    label: 'Mobile',    required: true, phone: true },
  { name: 'alt_mobile',label: 'Alt. Mobile', phone: true },
  { name: 'email',     label: 'Email',     email: true }
]);
</script>
