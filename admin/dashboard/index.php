<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle = 'Dashboard';
$isAdmin = isAdmin();

$totJ = $conn->query("SELECT COUNT(*) FROM job")->fetch_row()[0];
$penJ = $conn->query("SELECT COUNT(*) FROM job WHERE status='Pending'")->fetch_row()[0];
$repJ = $conn->query("SELECT COUNT(*) FROM job WHERE status='In Repair'")->fetch_row()[0];
$comJ = $conn->query("SELECT COUNT(*) FROM job WHERE status='Completed'")->fetch_row()[0];
$delJ = $conn->query("SELECT COUNT(*) FROM job WHERE status='Delivered'")->fetch_row()[0];
$totC = $conn->query("SELECT COUNT(*) FROM customers")->fetch_row()[0];
$unpI = $conn->query("SELECT COUNT(*) FROM invoices WHERE status='Unpaid'")->fetch_row()[0];
$rev  = $conn->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status='Paid'")->fetch_row()[0];
$lowS = $conn->query("SELECT COUNT(*) FROM products WHERE quantity <= reorder_level AND quantity > 0")->fetch_row()[0];
$outS = $conn->query("SELECT COUNT(*) FROM products WHERE quantity = 0")->fetch_row()[0];
$sR   = $conn->query("SELECT status, COUNT(*) c FROM job GROUP BY status");
$sL=[]; $sV=[];
while($r=$sR->fetch_assoc()){ $sL[]=$r['status']; $sV[]=$r['c']; }
$recJ = $conn->query("SELECT * FROM job ORDER BY created_at DESC LIMIT 8");
$lowProds = $conn->query("SELECT id,name,sku,quantity,reorder_level FROM products WHERE quantity <= reorder_level ORDER BY quantity ASC LIMIT 6");
$todayAmt = $conn->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_date=CURDATE() AND payment_type='Customer'")->fetch_row()[0];
?>
<?php include __DIR__.'/../../common/header.php'; ?>
<div class="layout">
<?php include __DIR__.'/../../common/sidebar.php'; ?>
<div class="main-content">
<?php include __DIR__.'/../../common/topbar.php'; ?>
<div class="page-body">

<!-- Welcome Banner -->
<div class="lf-welcome-banner mb-4">
  <div class="lf-welcome-inner">
    <div>
      <div class="lf-welcome-greeting">
        <?php
          $hour = (int)date('H');
          if ($hour < 12)      echo 'Good Morning';
          elseif ($hour < 17)  echo 'Good Afternoon';
          else                 echo 'Good Evening';
        ?>, <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?> 👋
      </div>
      <div class="lf-welcome-sub">
        <?php if($isAdmin): ?>
          Here's what's happening at your shop today.
        <?php else: ?>
          Welcome back — here's your current job overview.
        <?php endif; ?>
      </div>
    </div>
    <div class="lf-welcome-meta">
      <div class="lf-welcome-date"><?= date('l, d F Y') ?></div>
      <?php if($todayAmt > 0): ?>
        <div class="lf-welcome-today">Today's collection: <strong>&#8377;<?= number_format($todayAmt) ?></strong></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Stock alert banner -->
<?php if ($outS > 0 || $lowS > 0): ?>
<div class="lf-alert lf-alert-warning mb-4" style="border-radius:10px;padding:14px 18px">
  <i class="bi bi-exclamation-triangle-fill fs-5"></i>
  <div class="flex-grow-1">
    <strong>Stock Alert:</strong>
    <?php if($outS>0): ?><?= $outS ?> product(s) <strong>out of stock</strong><?= $lowS>0?' — ':'' ?><?php endif; ?>
    <?php if($lowS>0): ?><?= $lowS ?> product(s) running <strong>low</strong><?php endif; ?>
  </div>
  <a href="/lapflow/admin/inventory/index.php?filter=low" class="btn-lf btn-lf-sm" style="background:#92400e;color:#fff;white-space:nowrap">View Inventory</a>
</div>
<?php endif; ?>

<!-- Stats Grid -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon amber"><i class="bi bi-tools"></i></div>
    <div><div class="stat-label">Total Jobs</div><div class="stat-value"><?= $totJ ?></div></div>
  </div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon red"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="stat-label">Pending</div><div class="stat-value"><?= $penJ ?></div></div>
  </div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon teal"><i class="bi bi-gear-fill"></i></div>
    <div><div class="stat-label">In Repair</div><div class="stat-value"><?= $repJ ?></div></div>
  </div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
    <div><div class="stat-label">Completed</div><div class="stat-value"><?= $comJ ?></div></div>
  </div></div>
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon navy"><i class="bi bi-people-fill"></i></div>
    <div><div class="stat-label">Customers</div><div class="stat-value"><?= $totC ?></div></div>
  </div></div>
  <?php if($isAdmin): ?>
  <div class="col-6 col-md-4 col-xl-2"><div class="stat-card h-100">
    <div class="stat-icon amber"><i class="bi bi-currency-rupee"></i></div>
    <div><div class="stat-label">Revenue</div><div class="stat-value" style="font-size:1rem">&#8377;<?= number_format($rev) ?></div></div>
  </div></div>
  <?php endif; ?>
</div>

<!-- Main content grid -->
<div class="row g-3 mb-3">
  <!-- Recent Jobs -->
  <div class="col-12 col-xl-8">
    <div class="card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-tools me-2 text-amber"></i>Recent Job Cards</div>
        <a href="/lapflow/admin/jobs/index.php" class="btn-lf btn-lf-secondary btn-lf-sm">View All</a>
      </div>
      <div class="table-wrapper">
        <table class="lf-table">
          <thead><tr><th>#</th><th>Customer</th><th>Device</th><th>Priority</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
          <?php if($recJ->num_rows===0): ?>
            <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i><p>No jobs yet</p></div></td></tr>
          <?php else: while($j=$recJ->fetch_assoc()):
            $s = strtolower(str_replace(' ','',$j['status']));
            $p = strtolower($j['priority']);
          ?>
          <tr>
            <td><span class="fw-head" style="color:var(--amber)">#<?= $j['id'] ?></span></td>
            <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($j['cust_name']) ?></td>
            <td style="white-space:nowrap"><small><?= htmlspecialchars($j['brand'].' '.$j['model']) ?></small></td>
            <td><span class="badge-status badge-<?= $p ?>"><?= $j['priority'] ?></span></td>
            <td><span class="badge-status badge-<?= $s ?>"><?= $j['status'] ?></span></td>
            <td style="white-space:nowrap"><small><?= date('d M', strtotime($j['created_at'])) ?></small></td>
            <td><a href="/lapflow/admin/jobs/view.php?id=<?= $j['id'] ?>" class="btn-lf btn-lf-secondary btn-lf-icon btn-lf-sm"><i class="bi bi-eye"></i></a></td>
          </tr>
          <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Right panel: chart + low stock -->
  <div class="col-12 col-xl-4">
    <div class="card mb-3">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-pie-chart me-2 text-amber"></i>Job Status</div></div>
      <div class="p-3"><canvas id="jobChart" height="200"></canvas></div>
    </div>
    <?php if($lowProds->num_rows > 0): ?>
    <div class="card">
      <div class="card-header-custom">
        <div class="card-title-custom" style="color:var(--red)"><i class="bi bi-exclamation-triangle-fill me-2"></i>Low Stock</div>
        <a href="/lapflow/admin/inventory/adjust.php" class="btn-lf btn-lf-sm" style="background:#fef3c7;color:#92400e">Adjust</a>
      </div>
      <?php while($lp=$lowProds->fetch_assoc()): $isOut=$lp['quantity']==0; ?>
      <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
        <div>
          <div style="font-size:.82rem;font-weight:600;color:var(--navy)"><?= htmlspecialchars($lp['name']) ?></div>
          <?php if($lp['sku']): ?><div style="font-size:.7rem;color:#94a3b8"><?= $lp['sku'] ?></div><?php endif; ?>
        </div>
        <div class="text-end">
          <div style="font-size:1rem;font-weight:800;color:<?= $isOut?'var(--red)':'var(--amber)' ?>"><?= $lp['quantity'] ?></div>
          <div style="font-size:.68rem;color:#94a3b8">/ <?= $lp['reorder_level'] ?></div>
        </div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Quick Actions -->
<div class="card">
  <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-lightning-fill me-2 text-amber"></i>Quick Actions</div></div>
  <div class="p-3 d-flex flex-wrap gap-2">
    <a href="/lapflow/admin/jobs/create.php"       class="btn-lf btn-lf-primary"><i class="bi bi-plus-lg"></i> New Job</a>
    <a href="/lapflow/admin/inventory/adjust.php"  class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left-right"></i> Stock Adjust</a>
    <a href="/lapflow/admin/customers/create.php"  class="btn-lf btn-lf-secondary"><i class="bi bi-person-plus"></i> Add Customer</a>
    <a href="/lapflow/admin/invoices/create.php"   class="btn-lf btn-lf-secondary"><i class="bi bi-receipt"></i> New Invoice</a>
    <a href="/lapflow/admin/payments/create.php"   class="btn-lf btn-lf-secondary"><i class="bi bi-cash-coin"></i> Record Payment</a>
    <?php if($isAdmin): ?>
    <a href="/lapflow/admin/inventory/create.php"  class="btn-lf btn-lf-secondary"><i class="bi bi-box-seam"></i> Add Product</a>
    <a href="/lapflow/admin/reports/index.php"     class="btn-lf btn-lf-secondary"><i class="bi bi-bar-chart-fill"></i> Reports</a>
    <?php endif; ?>
  </div>
</div>

</div></div></div>
<script>
new Chart(document.getElementById('jobChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($sL) ?>,
    datasets: [{ data: <?= json_encode($sV) ?>,
      backgroundColor:['#f59e0b','#3b82f6','#22c55e','#94a3b8'],
      borderWidth: 0
    }]
  },
  options: {
    plugins: { legend: { position:'bottom', labels:{ font:{family:'Inter',size:11}, boxWidth:12, padding:14 }}},
    cutout: '65%'
  }
});
</script>
<?php include __DIR__.'/../../common/footer.php'; ?>
