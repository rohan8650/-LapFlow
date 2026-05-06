<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin();$id=intval($_GET['id']??0);
$st=$conn->prepare("SELECT * FROM users WHERE id=?");$st->bind_param("i",$id);$st->execute();
$u=$st->get_result()->fetch_assoc();
if(!$u){header("Location:/lapflow/admin/users/index.php");exit;}
$pageTitle='Edit User';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$pass=trim($_POST['password']??'');$role=intval($_POST['role']??0);
  if(!$name||!$email){$error="Name and email required.";}
  else{
    if($pass){$hashed=password_hash($pass,PASSWORD_DEFAULT);$st2=$conn->prepare("UPDATE users SET name=?,email=?,password=?,role=? WHERE id=?");$st2->bind_param("sssii",$name,$email,$hashed,$role,$id);}
    else{$st2=$conn->prepare("UPDATE users SET name=?,email=?,role=? WHERE id=?");$st2->bind_param("ssii",$name,$email,$role,$id);}
    $st2->execute();header("Location:/lapflow/admin/users/index.php?msg=updated");exit;
  }
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<div class="page-header"><div><h1>Edit User</h1><div class="breadcrumb">Dashboard / Users / Edit</div></div>
<a href="/lapflow/admin/users/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a></div>
<?php if($error):?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle"></i><?=$error?></div><?php endif;?>
<div class="row justify-content-center"><div class="col-md-5">
<form method="POST" id="formUser"><div class="card"><div class="card-header-custom"><div class="card-title-custom">Edit Account</div></div>
<div style="padding:24px" class="row g-3">
  <div class="col-12"><label class="lf-form-label">Full Name *</label><input type="text" name="name" class="lf-form-control" required value="<?=htmlspecialchars($u['name'])?>"></div>
  <div class="col-12"><label class="lf-form-label">Email *</label><input type="email" name="email" class="lf-form-control" required value="<?=htmlspecialchars($u['email'])?>"></div>
  <div class="col-12"><label class="lf-form-label">New Password <small style="color:#94a3b8">(blank = keep current)</small></label><input type="password" name="password" class="lf-form-control"></div>
  <div class="col-12"><label class="lf-form-label">Role</label><select name="role" class="lf-form-control"><option value="0"<?=$u['role']==0?' selected':''?>>Staff</option><option value="1"<?=$u['role']==1?' selected':''?>>Admin</option></select></div>
  <div class="col-12 mt-2"><button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Update User</button>
  <a href="/lapflow/admin/users/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a></div>
</div></div></form>
</div></div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
<script>
lfValidateForm('formUser', [
  { name: 'name',  label: 'Full Name', required: true },
  { name: 'email', label: 'Email',     required: true, email: true }
  // password is optional on edit (blank = keep current)
]);
</script>
