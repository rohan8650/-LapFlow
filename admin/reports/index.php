<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); $pageTitle = 'Reports';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

// Sanitise dates
$from = date('Y-m-d', strtotime($from));
$to   = date('Y-m-d', strtotime($to));

// ── Job stats for period ──────────────────────────────────────
$jS = $conn->prepare("SELECT status, COUNT(*) c FROM job WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
$jS->bind_param("ss", $from, $to); $jS->execute();
$jA = []; $res = $jS->get_result();
while ($r = $res->fetch_assoc()) $jA[$r['status']] = (int)$r['c'];

// ── Revenue & Profit ─────────────────────────────────────────
$rq = $conn->prepare("SELECT COALESCE(SUM(total),0) rev, COALESCE(SUM(profit),0) pro FROM invoices WHERE date BETWEEN ? AND ? AND status='Paid'");
$rq->bind_param("ss", $from, $to); $rq->execute();
$rev = $rq->get_result()->fetch_assoc();

// ── Payments ─────────────────────────────────────────────────
$pq = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN payment_type='Customer' THEN amount ELSE 0 END),0) pin, COALESCE(SUM(CASE WHEN payment_type='Vendor' THEN amount ELSE 0 END),0) pout FROM payments WHERE payment_date BETWEEN ? AND ?");
$pq->bind_param("ss", $from, $to); $pq->execute();
$pay = $pq->get_result()->fetch_assoc();

// ── Monthly Jobs — last 6 months ─────────────────────────────
// Build a full 6-month spine first so months with 0 jobs still appear
$spine = [];
for ($i = 5; $i >= 0; $i--) {
  $ym  = date('Y-m', strtotime("-$i months"));
  $mon = date('M Y', strtotime("-$i months"));
  $spine[$ym] = ['mon' => $mon, 'c' => 0];
}
$trend = $conn->query("
  SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) c
  FROM job
  WHERE created_at >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH),'%Y-%m-01')
  GROUP BY DATE_FORMAT(created_at,'%Y-%m')
");
while ($r = $trend->fetch_assoc()) {
  if (isset($spine[$r['ym']])) $spine[$r['ym']]['c'] = (int)$r['c'];
}
$mL = array_column($spine, 'mon');
$mV = array_column($spine, 'c');

// ── Top Outsource Vendors (BUG FIX: was ORDER BY ASC, should be DESC) ──
$topV = $conn->query("
  SELECT outsourced_vendor, COUNT(*) c
  FROM job
  WHERE outsourced_vendor IS NOT NULL AND TRIM(outsourced_vendor) != ''
  GROUP BY outsourced_vendor
  ORDER BY c DESC
  LIMIT 8
");

// ── Revenue by vendor ─────────────────────────────────────────
$vendorCost = $conn->query("
  SELECT outsourced_vendor, COUNT(*) jobs, SUM(est_cost) revenue
  FROM job
  WHERE outsourced_vendor IS NOT NULL AND TRIM(outsourced_vendor) != ''
  GROUP BY outsourced_vendor
  ORDER BY jobs DESC
  LIMIT 8
");

// ── Recent paid invoices ──────────────────────────────────────
$recI = $conn->query("SELECT * FROM invoices WHERE status='Paid' ORDER BY date ASC, id ASC LIMIT 10");

// ── Monthly revenue chart data ────────────────────────────────
// Build a full 6-month spine so months with no paid invoices still show as 0
$revSpine = [];
for ($i = 5; $i >= 0; $i--) {
  $ym  = date('Y-m', strtotime("-$i months"));
  $mon = date('M Y', strtotime("-$i months"));
  $revSpine[$ym] = ['mon' => $mon, 't' => 0, 'p' => 0];
}
$revChart = $conn->query("
  SELECT DATE_FORMAT(date,'%Y-%m') ym,
         COALESCE(SUM(total),0) t,
         COALESCE(SUM(profit),0) p
  FROM invoices
  WHERE date >= DATE_FORMAT(DATE_SUB(NOW(), INTERVAL 5 MONTH),'%Y-%m-01')
    AND status = 'Paid'
  GROUP BY DATE_FORMAT(date,'%Y-%m')
");
while ($r = $revChart->fetch_assoc()) {
  if (isset($revSpine[$r['ym']])) {
    $revSpine[$r['ym']]['t'] = round($r['t']);
    $revSpine[$r['ym']]['p'] = round($r['p']);
  }
}
$rL = array_column($revSpine, 'mon');
$rV = array_column($revSpine, 't');
$prV = array_column($revSpine, 'p');
?>
<?php include __DIR__.'/../../common/header.php'; ?>
<div class="layout">
<?php include __DIR__.'/../../common/sidebar.php'; ?>
<div class="main-content">
<?php include __DIR__.'/../../common/topbar.php'; ?>
<div class="page-body">

<!-- Header -->
<div class="page-header">
  <div>
    <h1>Reports &amp; Analytics</h1>
    <div class="breadcrumb">Dashboard / Reports</div>
  </div>
  <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
    <input type="date" name="from" class="lf-form-control" value="<?= $from ?>" style="width:148px">
    <span class="text-muted small">to</span>
    <input type="date" name="to"   class="lf-form-control" value="<?= $to ?>"   style="width:148px">
    <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-funnel"></i> Filter</button>
  </form>
</div>

<!-- Summary Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon amber"><i class="bi bi-tools"></i></div>
      <div><div class="stat-label">Jobs (Period)</div><div class="stat-value"><?= array_sum($jA) ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon green"><i class="bi bi-cash-coin"></i></div>
      <div><div class="stat-label">Revenue</div><div class="stat-value" style="font-size:1.1rem">&#8377;<?= number_format($rev['rev']) ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon teal"><i class="bi bi-graph-up-arrow"></i></div>
      <div><div class="stat-label">Profit</div>
        <div class="stat-value" style="font-size:1.1rem;color:<?= $rev['pro'] >= 0 ? 'var(--green)' : 'var(--red)' ?>">
          &#8377;<?= number_format($rev['pro']) ?>
        </div>
      </div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon navy"><i class="bi bi-arrow-left-right"></i></div>
      <div><div class="stat-label">Net Cash</div><div class="stat-value" style="font-size:1.1rem">&#8377;<?= number_format($pay['pin'] - $pay['pout']) ?></div></div>
    </div>
  </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
  <!-- Monthly Jobs Bar -->
  <div class="col-lg-7 col-12">
    <div class="card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-bar-chart-fill me-2 text-amber"></i>Monthly Jobs (Last 6 Months)</div>
      </div>
      <div class="p-3">
        <?php if (array_sum($mV) === 0): ?>
          <div class="empty-state"><i class="bi bi-bar-chart"></i><p>No job data available</p></div>
        <?php else: ?>
          <canvas id="monthlyJobsChart" height="180"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Job Status Breakdown -->
  <div class="col-lg-5 col-12">
    <div class="card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-pie-chart-fill me-2 text-amber"></i>Job Status (Period)</div>
      </div>
      <div class="p-3">
        <?php
        $cols = ['Pending'=>'#f59e0b','In Repair'=>'#3b82f6','Completed'=>'#22c55e','Delivered'=>'#94a3b8'];
        $tot  = max(1, array_sum($jA));
        foreach ($cols as $s => $col):
          $cnt = $jA[$s] ?? 0; $pct = round($cnt / $tot * 100);
        ?>
        <div class="mb-3">
          <div class="d-flex justify-content-between mb-1" style="font-size:.82rem">
            <span class="text-dark"><?= $s ?></span>
            <span class="fw-bold" style="color:<?= $col ?>"><?= $cnt ?> (<?= $pct ?>%)</span>
          </div>
          <div style="background:#f1f5f9;border-radius:99px;height:9px">
            <div style="background:<?= $col ?>;width:<?= $pct ?>%;height:9px;border-radius:99px;transition:width .6s"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Revenue Chart -->
<div class="row g-4 mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-graph-up me-2 text-amber"></i>Revenue vs Profit (Last 6 Months)</div>
      </div>
      <div class="p-3">
        <?php if (array_sum($rV) === 0 && array_sum($prV) === 0): ?>
          <div class="empty-state"><i class="bi bi-graph-up"></i><p>No invoice data for chart</p></div>
        <?php else: ?>
          <canvas id="revenueChart" height="100"></canvas>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Vendors + Recent Invoices -->
<div class="row g-4">
  <!-- Top Outsource Vendors -->
  <div class="col-lg-5 col-12">
    <div class="card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-building me-2 text-amber"></i>Top Outsource Vendors</div>
      </div>
      <div class="table-wrapper">
        <table class="lf-table">
          <thead><tr><th>#</th><th>Vendor</th><th>Jobs</th><th>Bar</th></tr></thead>
          <tbody>
          <?php
          if ($topV->num_rows === 0):
          ?>
          <tr><td colspan="4"><div class="empty-state"><i class="bi bi-building"></i><p>No outsourced jobs yet</p></div></td></tr>
          <?php
          else:
            // Get max for bar scaling
            $vendorCost->data_seek(0);
            $allV = $topV->fetch_all(MYSQLI_ASSOC);
            $maxC = max(array_column($allV, 'c') ?: [1]);
            foreach ($allV as $i => $v):
              $pct = round($v['c'] / $maxC * 100);
          ?>
          <tr>
            <td style="color:#94a3b8;font-size:.78rem"><?= $i+1 ?></td>
            <td><strong style="font-size:.84rem"><?= htmlspecialchars($v['outsourced_vendor']) ?></strong></td>
            <td><strong style="color:var(--amber);font-family:var(--font-head);font-size:1rem"><?= $v['c'] ?></strong></td>
            <td style="width:100px">
              <div style="background:#f1f5f9;border-radius:4px;height:7px">
                <div style="background:var(--amber);width:<?= $pct ?>%;height:7px;border-radius:4px"></div>
              </div>
            </td>
          </tr>
          <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Recent Paid Invoices -->
  <div class="col-lg-7 col-12">
    <div class="card h-100">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-receipt-cutoff me-2 text-amber"></i>Recent Paid Invoices</div>
        <a href="/lapflow/admin/invoices/index.php?filter=paid" class="btn-lf btn-lf-secondary btn-lf-sm">View All</a>
      </div>
      <div class="table-wrapper">
        <table class="lf-table">
          <thead><tr><th>Invoice</th><th>Customer</th><th>Total</th><th>Profit</th><th>GST</th><th>Date</th></tr></thead>
          <tbody>
          <?php if ($recI->num_rows === 0): ?>
            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-receipt"></i><p>No paid invoices</p></div></td></tr>
          <?php else: while ($inv = $recI->fetch_assoc()): ?>
          <tr>
            <td><strong style="color:var(--amber);font-family:var(--font-head)"><?= htmlspecialchars($inv['invoice_no']) ?></strong></td>
            <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($inv['customer']) ?></td>
            <td><strong>&#8377;<?= number_format($inv['total']) ?></strong></td>
            <td style="color:<?= $inv['profit'] >= 0 ? 'var(--green)' : 'var(--red)' ?>">
              &#8377;<?= number_format($inv['profit']) ?>
            </td>
            <td><span class="badge-status <?= $inv['gst_type']==='GST' ? 'badge-inrepair' : 'badge-delivered' ?>"><?= $inv['gst_type'] ?></span></td>
            <td style="white-space:nowrap"><?= $inv['date'] ? date('d M Y', strtotime($inv['date'])) : '—' ?></td>
          </tr>
          <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

</div></div></div>

<?php include __DIR__.'/../../common/footer.php'; ?>
<script>
<?php if (array_sum($mV) > 0): ?>
new Chart(document.getElementById('monthlyJobsChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($mL) ?>,
    datasets: [{
      label: 'Jobs',
      data: <?= json_encode($mV) ?>,
      backgroundColor: 'rgba(245,158,11,0.85)',
      borderRadius: 7,
      borderSkipped: false
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 }, grid: { color: '#f1f5f9' } },
      x: { grid: { display: false } }
    }
  }
});
<?php endif; ?>

<?php if (array_sum($rV) > 0 || array_sum($prV) > 0): ?>
new Chart(document.getElementById('revenueChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($rL) ?>,
    datasets: [
      {
        label: 'Revenue',
        data: <?= json_encode($rV) ?>,
        borderColor: '#f59e0b',
        backgroundColor: 'rgba(245,158,11,0.1)',
        borderWidth: 2.5,
        pointRadius: 5,
        fill: true,
        tension: 0.3
      },
      {
        label: 'Profit',
        data: <?= json_encode($prV) ?>,
        borderColor: '#22c55e',
        backgroundColor: 'rgba(34,197,94,0.08)',
        borderWidth: 2.5,
        pointRadius: 5,
        fill: true,
        tension: 0.3
      }
    ]
  },
  options: {
    responsive: true,
    plugins: {
      legend: { position: 'top', labels: { font: { family: 'Inter', size: 12 }, boxWidth: 14 } }
    },
    scales: {
      y: { beginAtZero: true, ticks: { callback: v => '₹' + v.toLocaleString('en-IN') }, grid: { color: '#f1f5f9' } },
      x: { grid: { display: false } }
    }
  }
});
<?php endif; ?>
</script>
