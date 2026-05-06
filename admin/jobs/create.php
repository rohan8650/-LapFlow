<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'New Job Card';
$cats = $conn->query("SELECT name FROM categories ORDER BY name");
$vendors = $conn->query("SELECT vendor_name FROM vendors WHERE status=1 ORDER BY vendor_name");
$techs = $conn->query("SELECT name FROM users WHERE role = 0 ORDER BY name");
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $cust = trim($_POST['cust_name'] ?? '');
  $phone = trim($_POST['phone_no'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $device = trim($_POST['device'] ?? 'Laptop');
  $brand = trim($_POST['brand'] ?? '');
  $model = trim($_POST['model'] ?? '');
  $cat = trim($_POST['category'] ?? '');
  $problem = trim($_POST['problem'] ?? '');
  $est = floatval($_POST['est_cost'] ?? 0);
  $adv = floatval($_POST['advance'] ?? 0);
  $prio = trim($_POST['priority'] ?? 'Normal');
  $status = trim($_POST['status'] ?? 'Pending');
  $tech = trim($_POST['assigned_technician'] ?? '');
  $vendor = trim($_POST['outsourced_vendor'] ?? '');

  if (!$cust) {
    $error = "Customer name is required.";
  } elseif (!$problem) {
    $error = "Problem description is required.";
  } else {
    $st = $conn->prepare("INSERT INTO job (cust_name,phone_no,email,device,brand,model,category,problem,est_cost,advance,priority,status,assigned_technician,outsourced_vendor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $st->bind_param("ssssssssddssss", $cust, $phone, $email, $device, $brand, $model, $cat, $problem, $est, $adv, $prio, $status, $tech, $vendor);
    $st->execute();
    header("Location:/lapflow/admin/jobs/index.php?msg=created");
    exit;
  }
}
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
  <div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
    <div class="page-body">
      <?php if ($error): ?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <div class="page-header">
        <div>
          <h1>New Job Card</h1>
          <div class="breadcrumb">Dashboard / Jobs / Create</div>
        </div>
        <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <form method="POST" id="formJob">
        <div class="row g-4">
          <div class="col-12 col-lg-8">
            <div class="card mb-4">
              <div class="card-header-custom">
                <div class="card-title-custom"><i class="bi bi-person me-2 text-amber"></i>Customer Info</div>
              </div>
              <div class="p-4">
                <div class="row g-3">
                  <div class="col-12 col-md-6">
                    <label class="lf-form-label">Customer Name *</label>
                    <input type="text" name="cust_name" class="lf-form-control" placeholder="e.g. Rahul Sharma" value="<?= htmlspecialchars($_POST['cust_name'] ?? '') ?>" required>
                  </div>
                  <div class="col-12 col-md-6">
                    <label class="lf-form-label">Phone Number</label>
                    <input type="text" name="phone_no" class="lf-form-control" placeholder="e.g. 9876543210" value="<?= htmlspecialchars($_POST['phone_no'] ?? '') ?>">
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Email Address</label>
                    <input type="email" name="email" class="lf-form-control" placeholder="customer@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                  </div>
                </div>
              </div>
            </div>
            <div class="card mb-4">
              <div class="card-header-custom">
                <div class="card-title-custom"><i class="bi bi-laptop me-2 text-amber"></i>Device Info</div>
              </div>
              <div class="p-4">
                <div class="row g-3">
                  <div class="col-6 col-md-4">
                    <label class="lf-form-label">Device Type</label>
                    <select name="device" class="lf-form-control">
                      <?php foreach (['Laptop', 'Desktop', 'Mobile', 'Tablet', 'Other'] as $d): ?>
                        <option value="<?= $d ?>" <?= ($_POST['device'] ?? 'Laptop') === $d ? ' selected' : '' ?>><?= $d ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-6 col-md-4">
                    <label class="lf-form-label">Brand</label>
                    <input type="text" name="brand" class="lf-form-control" placeholder="e.g. Dell, HP, Lenovo" value="<?= htmlspecialchars($_POST['brand'] ?? '') ?>">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="lf-form-label">Model</label>
                    <input type="text" name="model" class="lf-form-control" placeholder="e.g. Inspiron 15 3000" value="<?= htmlspecialchars($_POST['model'] ?? '') ?>">
                  </div>
                  <div class="col-12 col-md-6">
                    <label class="lf-form-label">Repair Category</label>
                    <select name="category" class="lf-form-control">
                      <option value="">-- Select Category --</option>
                      <?php while ($c = $cats->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($c['name']) ?>" <?= ($_POST['category'] ?? '') === $c['name'] ? ' selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                      <?php endwhile; ?>
                    </select>
                  </div>
                  <div class="col-12 col-md-6">
                    <label class="lf-form-label">Outsource Vendor</label>
                    <select name="outsourced_vendor" class="lf-form-control">
                      <option value="">-- In-house / Not outsourced --</option>
                      <?php while ($vn = $vendors->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($vn['vendor_name']) ?>" <?= ($_POST['outsourced_vendor'] ?? '') === $vn['vendor_name'] ? ' selected' : '' ?>><?= htmlspecialchars($vn['vendor_name']) ?></option>
                      <?php endwhile; ?>
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Problem Description *</label>
                    <textarea name="problem" class="lf-form-control" rows="4" placeholder="Describe the issue in detail — what happens, when it started, any error messages..." required><?= htmlspecialchars($_POST['problem'] ?? '') ?></textarea>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="col-12 col-lg-4">
            <div class="card mb-4">
              <div class="card-header-custom">
                <div class="card-title-custom"><i class="bi bi-currency-rupee me-2 text-amber"></i>Cost & Priority</div>
              </div>
              <div class="p-4">
                <div class="row g-3">
                  <div class="col-12">
                    <label class="lf-form-label">Estimated Cost (&#8377;)</label>
                    <input type="number" name="est_cost" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?= htmlspecialchars($_POST['est_cost'] ?? '0') ?>">
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Advance Received (&#8377;)</label>
                    <input type="number" name="advance" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?= htmlspecialchars($_POST['advance'] ?? '0') ?>">
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Priority</label>
                    <select name="priority" class="lf-form-control">
                      <?php foreach (['Normal', 'High', 'Urgent'] as $pr): ?>
                        <option value="<?= $pr ?>" <?= ($_POST['priority'] ?? 'Normal') === $pr ? ' selected' : '' ?>><?= $pr ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Status</label>
                    <select name="status" class="lf-form-control">
                      <?php foreach (['Pending', 'In Repair', 'Completed', 'Delivered'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($_POST['status'] ?? 'Pending') === $st ? ' selected' : '' ?>><?= $st ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="lf-form-label">Assigned Technician</label>
                    <select name="assigned_technician" class="lf-form-control">
                      <option value="">-- Select Technician --</option>

                      <?php while ($t = $techs->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($t['name']) ?>"
                          <?= ($_POST['assigned_technician'] ?? '') === $t['name'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($t['name']) ?>
                        </option>
                      <?php endwhile; ?>

                    </select>
                  </div>
                </div>
              </div>
            </div>
            <div class="d-flex flex-column gap-2">
              <button type="submit" class="btn-lf btn-lf-primary justify-content-center py-2"><i class="bi bi-check-lg"></i> Create Job Card</button>
              <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary justify-content-center">Cancel</a>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  lfValidateForm('formJob', [{
      name: 'cust_name',
      label: 'Customer Name',
      required: true
    },
    {
      name: 'phone_no',
      label: 'Phone Number',
      phone: true
    },
    {
      name: 'email',
      label: 'Email',
      email: true
    },
    {
      name: 'problem',
      label: 'Problem Description',
      required: true
    }
  ]);
</script>
<?php include __DIR__ . '/../../common/footer.php'; ?>