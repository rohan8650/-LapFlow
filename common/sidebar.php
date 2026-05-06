<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$cur = $_SERVER['REQUEST_URI'];
function nav($path){ global $cur; return strpos($cur,$path)!==false?'active':''; }
$isAdmin = isset($_SESSION['role']) && (int)$_SESSION['role'] === 1;
$uname   = $_SESSION['name'] ?? 'User';
?>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-laptop"></i><span>LapFlow</span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="/lapflow/admin/dashboard/index.php" class="nav-link <?=nav('dashboard')?>">
      <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
    </a>

    <div class="nav-section">Operations</div>
    <a href="/lapflow/admin/jobs/index.php"      class="nav-link <?=nav('/jobs')?>">
      <i class="bi bi-tools"></i><span>Job Cards</span>
    </a>
    <a href="/lapflow/admin/customers/index.php" class="nav-link <?=nav('customers')?>">
      <i class="bi bi-people-fill"></i><span>Customers</span>
    </a>
    <a href="/lapflow/admin/vendors/index.php"   class="nav-link <?=nav('vendors')?>">
      <i class="bi bi-building"></i><span>Vendors</span>
    </a>

    <div class="nav-section">Inventory</div>
    <a href="/lapflow/admin/inventory/index.php"   class="nav-link <?=nav('inventory/index')?>">
      <i class="bi bi-box-seam-fill"></i><span>Products</span>
    </a>
    <a href="/lapflow/admin/inventory/adjust.php"  class="nav-link <?=nav('inventory/adjust')?>">
      <i class="bi bi-arrow-left-right"></i><span>Stock Adjust</span>
    </a>
    <a href="/lapflow/admin/inventory/history.php" class="nav-link <?=nav('inventory/history')?>">
      <i class="bi bi-clock-history"></i><span>Stock History</span>
    </a>

    <div class="nav-section">Finance</div>
    <a href="/lapflow/admin/invoices/index.php"  class="nav-link <?=nav('invoices')?>">
      <i class="bi bi-receipt-cutoff"></i><span>Invoices</span>
    </a>
    <a href="/lapflow/admin/payments/index.php"  class="nav-link <?=nav('payments')?>">
      <i class="bi bi-cash-coin"></i><span>Payments</span>
    </a>

    <?php if($isAdmin): ?>
    <div class="nav-section">Admin</div>
    <a href="/lapflow/admin/reports/index.php" class="nav-link <?=nav('reports')?>">
      <i class="bi bi-bar-chart-fill"></i><span>Reports</span>
    </a>
    <a href="/lapflow/admin/users/index.php"   class="nav-link <?=nav('users')?>">
      <i class="bi bi-person-gear"></i><span>Users</span>
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= strtoupper(substr($uname,0,1)) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($uname) ?></div>
        <div class="user-role"><?= $isAdmin ? 'Administrator' : 'Staff' ?></div>
      </div>
    </div>
    <a href="/lapflow/logout.php" class="btn-logout" title="Logout">
      <i class="bi bi-box-arrow-right"></i>
    </a>
  </div>
</aside>
