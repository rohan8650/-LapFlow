<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/auth.php';
requireLogin();
$pageTitle = 'Vendors';
$search = trim($_GET['search'] ?? '');
$status_f = $_GET['status'] ?? '';
$w = "WHERE 1=1";
$p = [];
$t = '';
if ($search) {
  $w .= " AND (vendor_name LIKE ? OR company LIKE ? OR repair_type LIKE ? OR phone LIKE ?)";
  $s = "%$search%";
  $p = [$s, $s, $s, $s];
  $t = 'ssss';
}
if ($status_f !== '') {
  $w .= " AND status=?";
  $p[] = (int)$status_f;
  $t .= 'i';
}
$export = $_GET['export'] ?? '';
$perPage = 10;
$page = max(1, intval($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;
$sqlCount = "SELECT COUNT(*) FROM vendors $w";
if ($p) {
  $stc = $conn->prepare($sqlCount);
  $stc->bind_param($t, ...$p);
  $stc->execute();
  $totalRows = $stc->get_result()->fetch_row()[0];
} else $totalRows = $conn->query($sqlCount)->fetch_row()[0];
$totalPages = max(1, ceil($totalRows / $perPage));
$sql = "SELECT * FROM vendors $w ORDER BY id ASC";
if ($export) {
  if ($p) {
    $st = $conn->prepare($sql);
    $st->bind_param($t, ...$p);
    $st->execute();
    $rows = $st->get_result();
  } else $rows = $conn->query($sql);
} else {
  $sql .= " LIMIT $perPage OFFSET $offset";
  if ($p) {
    $st = $conn->prepare($sql);
    $st->bind_param($t, ...$p);
    $st->execute();
    $rows = $st->get_result();
  } else $rows = $conn->query($sql);
}
if ($export === 'csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="vendors_' . date('Ymd') . '.csv"');
  $out = fopen('php://output', 'w');
  fputcsv($out, ['#', 'Vendor Name', 'Contact Person', 'Mobile', 'Email', 'City', 'Status']);
  while ($v = $rows->fetch_assoc()) fputcsv($out, [$v['id'], $v['vendor_name'], $v['contact_person'] ?? '', $v['mobile'], $v['email'] ?? '', $v['city'] ?? '', $v['status'] == 1 ? 'Active' : 'Inactive']);
  fclose($out);
  exit;
}
if ($export === 'pdf') {
  $all = [];
  while ($v = $rows->fetch_assoc()) $all[] = $v;
  header('Content-Type: text/html; charset=utf-8');
  echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Vendors</title><style>body{font-family:Arial,sans-serif;font-size:10px;margin:20px;}h2{font-size:13px;}p{margin:0 0 8px;color:#555;font-size:9px;}table{width:100%;border-collapse:collapse;}th{background:#1e293b;color:#fff;padding:5px 6px;font-size:9px;}td{padding:4px 6px;border-bottom:1px solid #e2e8f0;font-size:9px;}tr:nth-child(even){background:#f8fafc;}@media print{body{margin:0;}}</style></head><body>';
  echo '<h2>Vendors Report</h2><p>Generated: ' . date('d M Y H:i') . ' | Total: ' . count($all) . '</p>';
  echo '<table><thead><tr><th>#</th><th>Vendor</th><th>Contact Person</th><th>Mobile</th><th>Email</th><th>City</th><th>Status</th></tr></thead><tbody>';
  foreach ($all as $v) {
    echo '<tr><td>' . $v['id'] . '</td><td>' . htmlspecialchars($v['vendor_name']) . '</td><td>' . htmlspecialchars($v['contact_person'] ?? '—') . '</td><td>' . htmlspecialchars($v['mobile']) . '</td><td>' . htmlspecialchars($v['email'] ?? '—') . '</td><td>' . htmlspecialchars($v['city'] ?? '—') . '</td><td>' . ($v['status'] == 1 ? 'Active' : 'Inactive') . '</td></tr>';
  }
  echo '</tbody></table><script>window.onload=function(){window.print();}<\/script></body></html>';
  exit;
}
$msg = $_GET['msg'] ?? '';
$totV = $conn->query("SELECT COUNT(*) FROM vendors")->fetch_row()[0];
$actV = $conn->query("SELECT COUNT(*) FROM vendors WHERE status=1")->fetch_row()[0];
?>
<?php include __DIR__ . '/../../common/header.php'; ?>
<div class="layout"><?php include __DIR__ . '/../../common/sidebar.php'; ?>
  <div class="main-content"><?php include __DIR__ . '/../../common/topbar.php'; ?>
    <div class="page-body">
      <?php if ($msg === 'created'): ?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Vendor added.</div><?php endif; ?>
      <?php if ($msg === 'updated'): ?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Vendor updated.</div><?php endif; ?>
      <?php if ($msg === 'deleted'): ?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Vendor deleted.</div><?php endif; ?>
      <div class="page-header">
        <div>
          <h1>Vendors</h1>
          <div class="breadcrumb">Dashboard / Vendors</div>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <?php $ep = array_filter(['search' => $search, 'status' => $status_f]); ?>
          <a href="?<?= http_build_query(array_merge($ep, ['export' => 'pdf'])) ?>" class="btn-lf btn-lf-secondary" target="_blank"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
          <a href="?<?= http_build_query(array_merge($ep, ['export' => 'csv'])) ?>" class="btn-lf btn-lf-secondary"><i class="bi bi-file-earmark-spreadsheet"></i> CSV</a>
          <a href="/lapflow/admin/vendors/create.php" class="btn-lf btn-lf-primary text-white"><i class="bi bi-plus-lg text-white "></i> Add Vendor</a>
        </div>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-4">
          <div class="stat-card h-100">
            <div class="stat-icon navy"><i class="bi bi-building"></i></div>
            <div>
              <div class="stat-label">Total</div>
              <div class="stat-value"><?= $totV ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-4">
          <div class="stat-card h-100">
            <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
            <div>
              <div class="stat-label">Active</div>
              <div class="stat-value"><?= $actV ?></div>
            </div>
          </div>
        </div>
        <div class="col-6 col-md-4">
          <div class="stat-card h-100">
            <div class="stat-icon red"><i class="bi bi-x-circle-fill"></i></div>
            <div>
              <div class="stat-label">Inactive</div>
              <div class="stat-value"><?= $totV - $actV ?></div>
            </div>
          </div>
        </div>
      </div>
      <div class="card mb-4">
        <div class="p-3">
          <form method="GET" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-5"><input type="text" name="search" class="lf-form-control" placeholder="Vendor name, company, repair type, phone..." value="<?= htmlspecialchars($search) ?>"></div>
            <div class="col-6 col-sm-3 col-md-2"><select name="status" class="lf-form-control">
                <option value="">All Status</option>
                <option value="1" <?= $status_f === '1' ? ' selected' : '' ?>>Active</option>
                <option value="0" <?= $status_f === '0' ? ' selected' : '' ?>>Inactive</option>
              </select></div>
            <div class="col-auto d-flex gap-2"><button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-search"></i> Search</button><a href="/lapflow/admin/vendors/index.php" class="btn-lf btn-lf-secondary">Reset</a></div>
          </form>
        </div>
      </div>
      <div class="card">
        <div class="table-wrapper">
          <table class="lf-table">
            <thead>
              <tr>
                <th>#</th>
                <th>Vendor</th>
                <th>Repair Type</th>
                <th>Cost/Job</th>
                <th>Turnaround</th>
                <th>Phone</th>
                <th>Location</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($rows->num_rows === 0): ?><tr>
                  <td colspan="9">
                    <div class="empty-state"><i class="bi bi-building"></i>
                      <p>No vendors found</p>
                    </div>
                  </td>
                </tr>
                <?php else: while ($v = $rows->fetch_assoc()): ?>
                  <tr>
                    <td style="color:#94a3b8;font-size:.78rem"><?= $v['id'] ?></td>
                    <td>
                      <div style="font-weight:600;font-size:.84rem"><?= htmlspecialchars($v['vendor_name']) ?></div>
                      <?php if ($v['company']): ?><div style="font-size:.72rem;color:#94a3b8"><?= htmlspecialchars($v['company']) ?></div><?php endif; ?>
                      <?php if ($v['email']): ?><div style="font-size:.72rem;color:#94a3b8"><?= htmlspecialchars($v['email']) ?></div><?php endif; ?>
                    </td>
                    <td style="font-size:.8rem"><?= htmlspecialchars($v['repair_type'] ?? '—') ?></td>
                    <td><strong>&#8377;<?= number_format($v['cost_per_job']) ?></strong></td>
                    <td style="font-size:.8rem;color:#64748b"><?= htmlspecialchars($v['turnaround_time'] ?? '—') ?></td>
                    <td style="white-space:nowrap"><?= htmlspecialchars($v['phone']) ?></td>
                    <td style="font-size:.78rem;color:#64748b;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($v['location'] ?? '—') ?></td>
                    <td><span class="badge-status <?= $v['status'] ? 'badge-active' : 'badge-inactive' ?>"><?= $v['status'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                      <div class="d-flex gap-1">
                        <a href="/lapflow/admin/vendors/edit.php?id=<?= $v['id'] ?>" class="btn-lf btn-lf-primary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil text-white"></i></a>
                        <a href="/lapflow/admin/vendors/delete.php?id=<?= $v['id'] ?>" class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm" data-confirm="Delete <?= htmlspecialchars(addslashes($v['vendor_name'])) ?>?" data-confirm-text="This vendor record will be permanently deleted." title="Delete"><i class="bi bi-trash"></i></a>
                      </div>
                    </td>
                  </tr>
              <?php endwhile;
              endif; ?>
            </tbody>
          </table>
        </div>
        <?php if ($totalPages > 1): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;flex-wrap:wrap;gap:8px;border-top:1px solid #e2e8f0">
            <div style="font-size:.82rem;color:#64748b">Showing <?= min($offset + 1, $totalRows) ?>&#8211;<?= min($offset + $perPage, $totalRows) ?> of <?= $totalRows ?> vendors</div>
            <div style="display:flex;gap:4px;flex-wrap:wrap">
              <a href="?<?= http_build_query(array_merge(array_filter(['search' => $search, 'status' => $status_f]), ['page' => max(1, $page - 1)])) ?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?= $page <= 1 ? '#cbd5e1' : 'var(--navy)' ?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?= $page <= 1 ? 'pointer-events:none;' : '' ?>">&laquo;</a>
              <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                <a href="?<?= http_build_query(array_merge(array_filter(['search' => $search, 'status' => $status_f]), ['page' => $i])) ?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;text-decoration:none;<?= $i === $page ? 'background:var(--navy);color:#fff;border:1px solid var(--navy);' : 'color:var(--navy);background:#f1f5f9;border:1px solid #e2e8f0;' ?>"><?= $i ?></a>
              <?php endfor; ?>
              <a href="?<?= http_build_query(array_merge(array_filter(['search' => $search, 'status' => $status_f]), ['page' => min($totalPages, $page + 1)])) ?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?= $page >= $totalPages ? '#cbd5e1' : 'var(--navy)' ?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?= $page >= $totalPages ? 'pointer-events:none;' : '' ?>">&raquo;</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php include __DIR__ . '/../../common/footer.php'; ?>