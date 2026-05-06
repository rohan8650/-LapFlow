<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$id = intval($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT * FROM job WHERE id=?");
$st->bind_param("i", $id);
$st->execute();
$j = $st->get_result()->fetch_assoc();
if (!$j) {
  header("Location:/lapflow/admin/jobs/index.php");
  exit;
}
$pageTitle = 'Edit Job #' . $id;
$vendors = $conn->query("SELECT vendor_name FROM vendors WHERE status=1 ORDER BY vendor_name");
$cats   = $conn->query("SELECT name FROM categories ORDER BY name");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = [];
  foreach (['cust_name', 'phone_no', 'device', 'problem', 'est_cost', 'priority', 'brand', 'model', 'email', 'category', 'assigned_technician', 'outsourced_vendor', 'advance', 'status'] as $f) $d[$f] = trim($_POST[$f] ?? '');
  $st2 = $conn->prepare("UPDATE job SET cust_name=?,phone_no=?,device=?,problem=?,est_cost=?,priority=?,brand=?,model=?,email=?,category=?,assigned_technician=?,outsourced_vendor=?,advance=?,status=? WHERE id=?");
  $st2->bind_param("ssssdsssssssdsi", $d['cust_name'], $d['phone_no'], $d['device'], $d['problem'], $d['est_cost'], $d['priority'], $d['brand'], $d['model'], $d['email'], $d['category'], $d['assigned_technician'], $d['outsourced_vendor'], $d['advance'], $d['status'], $id);
  $st2->execute();
  header("Location:/lapflow/admin/jobs/index.php?msg=updated");
  exit;
}
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
  <div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
    <div class="page-body">
      <div class="page-header">
        <div>
          <h1>Edit Job #<?= $id ?></h1>
          <div class="breadcrumb">Dashboard / Jobs / Edit</div>
        </div>
        <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
      </div>
      <form method="POST" id="formJob">
        <div class="row g-4">
          <div class="col-md-6">
            <div class="card h-100">
              <div class="card-header-custom">
                <div class="card-title-custom">Customer Info</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-12"><label class="lf-form-label">Name *</label><input type="text" name="cust_name" class="lf-form-control" required value="<?= htmlspecialchars($j['cust_name']) ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Phone</label><input type="text" name="phone_no" class="lf-form-control" value="<?= htmlspecialchars($j['phone_no']) ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Email</label><input type="email" name="email" class="lf-form-control" value="<?= htmlspecialchars($j['email']) ?>"></div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="card h-100">
              <div class="card-header-custom">
                <div class="card-title-custom">Device Info</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-md-4"><label class="lf-form-label">Brand</label><input type="text" name="brand" class="lf-form-control" value="<?= htmlspecialchars($j['brand']) ?>"></div>
                <div class="col-md-4"><label class="lf-form-label">Model</label><input type="text" name="model" class="lf-form-control" value="<?= htmlspecialchars($j['model']) ?>"></div>
                <div class="col-md-4"><label class="lf-form-label">Type</label><select name="device" class="lf-form-control"><?php foreach (['Laptop', 'Desktop', 'Mobile', 'Tablet', 'Other'] as $d): ?><option<?= $j['device'] === $d ? ' selected' : '' ?>><?= $d ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="lf-form-label">Category</label><select name="category" class="lf-form-control">
                    <option value="">-- Select --</option><?php while ($cat = $cats->fetch_assoc()): ?><option<?= $j['category'] === $cat['name'] ? ' selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option><?php endwhile; ?>
                  </select></div>
              </div>
            </div>
          </div>
          <div class="col-md-8">
            <div class="card h-100">
              <div class="card-header-custom">
                <div class="card-title-custom">Repair Details</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-12"><label class="lf-form-label">Problem *</label><textarea name="problem" class="lf-form-control" rows="3" required><?= htmlspecialchars($j['problem']) ?></textarea></div>
                <div class="col-md-6"><label class="lf-form-label">Technician</label><input type="text" name="assigned_technician" class="lf-form-control" value="<?= htmlspecialchars($j['assigned_technician']) ?>"></div>
                <div class="col-md-6"><label class="lf-form-label">Outsourced Vendor</label><select name="outsourced_vendor" class="lf-form-control">
                    <option value="">-- In-house --</option><?php while ($v = $vendors->fetch_assoc()): ?><option<?= $j['outsourced_vendor'] === $v['vendor_name'] ? ' selected' : '' ?>><?= htmlspecialchars($v['vendor_name']) ?></option><?php endwhile; ?>
                  </select></div>
              </div>
            </div>
          </div>
          <div class="col-md-4">
            <div class="card h-100">
              <div class="card-header-custom">
                <div class="card-title-custom">Cost & Status</div>
              </div>
              <div style="padding:20px" class="row g-3">
                <div class="col-12"><label class="lf-form-label">Est. Cost (&#8377;)</label><input type="number" name="est_cost" class="lf-form-control" min="0" value="<?= $j['est_cost'] ?>"></div>
                <div class="col-12"><label class="lf-form-label">Advance (&#8377;)</label><input type="number" name="advance" class="lf-form-control" min="0" value="<?= $j['advance'] ?>"></div>
                <div class="col-12"><label class="lf-form-label">Priority</label><select name="priority" class="lf-form-control"><?php foreach (['Normal', 'High', 'Urgent'] as $p): ?><option<?= $j['priority'] === $p ? ' selected' : '' ?>><?= $p ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="lf-form-label">Status</label><select name="status" class="lf-form-control"><?php foreach (['Pending', 'In Repair', 'Completed', 'Delivered'] as $s): ?><option<?= $j['status'] === $s ? ' selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
              </div>
            </div>
          </div>
          <div class="col-12"><button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Update Job</button>
            <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../../common/footer.php'; ?>
<script>
lfValidateForm('formJob', [
  { name: 'cust_name', label: 'Customer Name', required: true },
  { name: 'phone_no',  label: 'Phone',          phone: true },
  { name: 'email',     label: 'Email',           email: true },
  { name: 'problem',   label: 'Problem',         required: true }
]);
</script>