<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$uname   = $_SESSION['name'] ?? 'User';
$isAdmin = isset($_SESSION['role']) && (int)$_SESSION['role'] === 1;
?>
<div class="topbar" id="topbar">
  <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <i class="bi bi-list"></i>
  </button>
  <div class="topbar-title">
    <?= isset($pageTitle) ? htmlspecialchars($pageTitle) : 'LapFlow' ?>
  </div>
  <div class="topbar-right">
    <!-- Quick add -->
    <div class="dropdown">
      <button class="btn-lf btn-lf-primary btn-lf-sm" data-bs-toggle="dropdown" title="Quick Add">
        <i class="bi bi-plus-lg"></i>
        <span class="d-none d-sm-inline">New</span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><a class="dropdown-item" href="/lapflow/admin/jobs/create.php"><i class="bi bi-tools me-2 text-amber"></i>New Job Card</a></li>
        <li><a class="dropdown-item" href="/lapflow/admin/customers/create.php"><i class="bi bi-person-plus me-2 text-amber"></i>Add Customer</a></li>
        <li><a class="dropdown-item" href="/lapflow/admin/invoices/create.php"><i class="bi bi-receipt me-2 text-amber"></i>New Invoice</a></li>
        <li><a class="dropdown-item" href="/lapflow/admin/payments/create.php"><i class="bi bi-cash-coin me-2 text-amber"></i>Record Payment</a></li>
        <?php if($isAdmin): ?>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="/lapflow/admin/inventory/create.php"><i class="bi bi-box-seam me-2 text-amber"></i>Add Product</a></li>
        <?php endif; ?>
      </ul>
    </div>

    <!-- User menu -->
    <div class="dropdown">
      <button class="btn-avatar" data-bs-toggle="dropdown" title="<?= htmlspecialchars($uname) ?>">
        <?= strtoupper(substr($uname,0,1)) ?>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="min-width:200px">
        <li>
          <div class="px-3 py-2 border-bottom">
            <div style="font-weight:700;font-size:.86rem;color:var(--navy)"><?= htmlspecialchars($uname) ?></div>
            <div style="font-size:.74rem;color:#94a3b8"><?= $isAdmin ? 'Administrator' : 'Staff Member' ?></div>
          </div>
        </li>
        <li><a class="dropdown-item" href="/lapflow/admin/dashboard/index.php"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
        <?php if($isAdmin): ?>
        <li><a class="dropdown-item" href="/lapflow/admin/reports/index.php"><i class="bi bi-bar-chart me-2"></i>Reports</a></li>
        <li><a class="dropdown-item" href="/lapflow/admin/users/index.php"><i class="bi bi-people me-2"></i>Manage Users</a></li>
        <?php endif; ?>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item text-danger" href="/lapflow/logout.php">
            <i class="bi bi-box-arrow-right me-2"></i>Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
</div>
