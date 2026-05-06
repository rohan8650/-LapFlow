<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); $pageTitle='Add User';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??''); $email=trim($_POST['email']??'');
  $pass=trim($_POST['password']??''); $role=intval($_POST['role']??0);
  if(!$name||!$email||!$pass){ $error="All fields are required."; }
  else {
    $ck=$conn->prepare("SELECT id FROM users WHERE email=?"); $ck->bind_param("s",$email); $ck->execute();
    if($ck->get_result()->num_rows){ $error="Email already exists."; }
    else {
      $hashed = password_hash($pass, PASSWORD_DEFAULT);
      $st=$conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
      $st->bind_param("sssi",$name,$email,$hashed,$role); $st->execute();
      header("Location:/lapflow/admin/users/index.php?msg=created"); exit;
    }
  }
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($error):?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?=htmlspecialchars($error)?></div><?php endif;?>
<div class="page-header"><div><h1>Add User</h1><div class="breadcrumb">Dashboard / Users / Add</div></div><a href="/lapflow/admin/users/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a></div>
<div class="row justify-content-center"><div class="col-12 col-md-7 col-lg-5">
<div class="card"><div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-person-plus me-2 text-amber"></i>New User</div></div>
<form method="POST" id="formUser" class="p-4">
  <div class="row g-3">
    <div class="col-12"><label class="lf-form-label">Full Name *</label><input type="text" name="name" class="lf-form-control" placeholder="e.g. Suresh Patil" value="<?=htmlspecialchars($_POST['name']??'')?>" required></div>
    <div class="col-12"><label class="lf-form-label">Email Address *</label><input type="email" name="email" class="lf-form-control" placeholder="user@lapflow.in" value="<?=htmlspecialchars($_POST['email']??'')?>" required></div>
    <div class="col-12"><label class="lf-form-label">Password *</label><input type="password" name="password" class="lf-form-control" placeholder="Set a password" required></div>
    <div class="col-12"><label class="lf-form-label">Role</label><select name="role" class="lf-form-control"><option value="0">Staff Member</option><option value="1">Administrator</option></select></div>
    <div class="col-12 d-flex gap-2 mt-2"><button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Create User</button><a href="/lapflow/admin/users/index.php" class="btn-lf btn-lf-secondary">Cancel</a></div>
  </div>
</form></div></div></div>
</div></div></div>
<script>lfValidateForm('formUser',[{name:'name',label:'Full Name',required:true},{name:'email',label:'Email',required:true,email:true},{name:'password',label:'Password',required:true}]);</script>
<?php include __DIR__.'/../../common/footer.php';?>
