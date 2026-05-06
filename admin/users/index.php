<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); $pageTitle='Users';
$rows=$conn->query("SELECT * FROM users ORDER BY id ASC");
$msg=$_GET['msg']??'';
$totU=$conn->query("SELECT COUNT(*) FROM users")->fetch_row()[0];
$admU=$conn->query("SELECT COUNT(*) FROM users WHERE role=1")->fetch_row()[0];
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($msg==='created'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> User created successfully.</div><?php endif;?>
<?php if($msg==='updated'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> User updated successfully.</div><?php endif;?>
<?php if($msg==='deleted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> User deleted.</div><?php endif;?>
<div class="page-header">
  <div><h1>User Management</h1><div class="breadcrumb">Dashboard / Users</div></div>
  <a href="/lapflow/admin/users/create.php" class="btn-lf btn-lf-primary"><i class="bi bi-person-plus"></i> Add User</a>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon navy"><i class="bi bi-people-fill"></i></div><div><div class="stat-label">Total Users</div><div class="stat-value"><?=$totU?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon amber"><i class="bi bi-shield-check"></i></div><div><div class="stat-label">Admins</div><div class="stat-value"><?=$admU?></div></div></div></div>
  <div class="col-6 col-md-4"><div class="stat-card h-100"><div class="stat-icon teal"><i class="bi bi-person-badge"></i></div><div><div class="stat-label">Staff</div><div class="stat-value"><?=$totU-$admU?></div></div></div></div>
</div>
<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Actions</th></tr></thead>
<tbody>
<?php if($rows->num_rows===0):?>
<tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i><p>No users found</p></div></td></tr>
<?php else: while($u=$rows->fetch_assoc()):?>
<tr>
  <td style="color:#94a3b8"><?=$u['id']?></td>
  <td>
    <div class="d-flex align-items-center gap-2">
      <div style="width:34px;height:34px;border-radius:8px;background:<?=$u['role']?'var(--amber)':'var(--teal)'?>;color:<?=$u['role']?'var(--navy)':'#fff'?>;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.88rem;flex-shrink:0"><?=strtoupper(substr($u['name'],0,1))?></div>
      <div style="font-weight:600"><?=htmlspecialchars($u['name'])?></div>
      <?php if($u['id']===$_SESSION['user_id']):?><span style="font-size:.72rem;color:#94a3b8;background:#f1f5f9;padding:1px 7px;border-radius:99px">You</span><?php endif;?>
    </div>
  </td>
  <td style="color:#64748b"><?=htmlspecialchars($u['email'])?></td>
  <td><span class="badge-status <?=$u['role']?'badge-pending':'badge-inrepair'?>"><?=$u['role']?'Admin':'Staff'?></span></td>
  <td style="font-size:.8rem"><?=date('d M Y',strtotime($u['created_at']))?></td>
  <td>
    <div class="d-flex gap-1">
      <a href="/lapflow/admin/users/edit.php?id=<?=$u['id']?>" class="btn-lf btn-lf-secondary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil"></i></a>
      <?php if($u['id']!==$_SESSION['user_id']):?>
      <a href="/lapflow/admin/users/delete.php?id=<?=$u['id']?>" class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm"
         data-confirm="Delete user '<?=htmlspecialchars(addslashes($u['name']))?>'?"
         data-confirm-text="This user will be permanently removed from the system."
         title="Delete"><i class="bi bi-trash"></i></a>
      <?php endif;?>
    </div>
  </td>
</tr>
<?php endwhile; endif;?>
</tbody></table></div></div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
