<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); $pageTitle='Edit Product';
$id=intval($_GET['id']??0);
$st=$conn->prepare("SELECT * FROM products WHERE id=?");
$st->bind_param("i",$id); $st->execute();
$pr=$st->get_result()->fetch_assoc();
if(!$pr){ header("Location:/lapflow/admin/inventory/index.php"); exit; }

$cats=$conn->query("SELECT name FROM categories ORDER BY name");
$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
  $sku=trim($_POST['sku']??''); $name=trim($_POST['name']??'');
  $cat=trim($_POST['category']??''); $desc=trim($_POST['description']??'');
  $price=floatval($_POST['price']??0); $cost=floatval($_POST['cost_price']??0);
  $reorder=intval($_POST['reorder_level']??5); $sup=trim($_POST['supplier']??'');

  if(!$name){ $error="Product name is required."; }
  elseif($sku && $sku!==$pr['sku']){
    $ck=$conn->prepare("SELECT id FROM products WHERE sku=? AND id!=?");
    $ck->bind_param("si",$sku,$id); $ck->execute();
    if($ck->get_result()->num_rows) $error="SKU already used by another product.";
  }

  $img=$pr['image'];
  if(!empty($_POST['remove_image'])){
    if($img && file_exists(__DIR__.'/../../assets/images/'.$img)) @unlink(__DIR__.'/../../assets/images/'.$img);
    $img='';
  }
  if(!empty($_FILES['image']['name']) && $_FILES['image']['error']===0){
    $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
    if(in_array($ext,['jpg','jpeg','png','gif','webp'])){
      if($img && file_exists(__DIR__.'/../../assets/images/'.$img)) @unlink(__DIR__.'/../../assets/images/'.$img);
      $img=uniqid('prod_').'.'.$ext;
      move_uploaded_file($_FILES['image']['tmp_name'],__DIR__.'/../../assets/images/'.$img);
    } else { $error="Invalid image type. Use JPG, PNG, GIF, or WEBP."; }
  }

  if(!$error){
    // 10 params: s s s s d d i s s i
    $su=$conn->prepare("UPDATE products SET sku=?,name=?,category=?,description=?,price=?,cost_price=?,reorder_level=?,supplier=?,image=?,updated_at=NOW() WHERE id=?");
    $su->bind_param("ssssddissi",$sku,$name,$cat,$desc,$price,$cost,$reorder,$sup,$img,$id);
    $su->execute();
    header("Location:/lapflow/admin/inventory/index.php?msg=updated"); exit;
  }
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($error):?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?=htmlspecialchars($error)?></div><?php endif;?>
<div class="page-header">
  <div><h1>Edit Product</h1><div class="breadcrumb">Dashboard / Inventory / Edit</div></div>
  <div class="d-flex gap-2">
    <a href="/lapflow/admin/inventory/adjust.php?id=<?=$id?>" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left-right"></i> Adjust Stock</a>
    <a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
  </div>
</div>

<div class="lf-alert lf-alert-info mb-4">
  <i class="bi bi-info-circle-fill fs-5"></i>
  <div><strong>Current Stock: <?=$pr['quantity']?> units</strong> — To change quantity, use <a href="/lapflow/admin/inventory/adjust.php?id=<?=$id?>" style="color:var(--amber);font-weight:700">Stock Adjust</a>. This form edits product details only.</div>
</div>

<form method="POST" enctype="multipart/form-data" id="formInvEdit">
<div class="row g-4">
  <div class="col-12 col-lg-8">
    <div class="card mb-4">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-box-seam me-2 text-amber"></i>Product Details</div></div>
      <div class="p-4"><div class="row g-3">
        <div class="col-12 col-md-8"><label class="lf-form-label">Product Name *</label><input type="text" name="name" class="lf-form-control" placeholder="Product name" value="<?=htmlspecialchars($pr['name'])?>" required></div>
        <div class="col-12 col-md-4"><label class="lf-form-label">SKU</label><input type="text" name="sku" class="lf-form-control" placeholder="e.g. BAT-65W" value="<?=htmlspecialchars($pr['sku']??'')?>"></div>
        <div class="col-12 col-md-6">
          <label class="lf-form-label">Category</label>
          <select name="category" class="lf-form-control">
            <option value="">-- Select --</option>
            <?php while($c=$cats->fetch_assoc()):?><option value="<?=htmlspecialchars($c['name'])?>"<?=$pr['category']===$c['name']?' selected':''?>><?=htmlspecialchars($c['name'])?></option><?php endwhile;?>
          </select>
        </div>
        <div class="col-12 col-md-6"><label class="lf-form-label">Supplier</label><input type="text" name="supplier" class="lf-form-control" placeholder="Supplier name" value="<?=htmlspecialchars($pr['supplier']??'')?>"></div>
        <div class="col-12"><label class="lf-form-label">Description</label><textarea name="description" class="lf-form-control" rows="2" placeholder="Specs, compatibility..."><?=htmlspecialchars($pr['description']??'')?></textarea></div>
        <div class="col-12">
          <label class="lf-form-label">Image</label>
          <?php if($pr['image'] && file_exists(__DIR__.'/../../assets/images/'.$pr['image'])):?>
          <div class="d-flex align-items-center gap-3 mb-2 p-3" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
            <img src="/lapflow/assets/images/<?=htmlspecialchars($pr['image'])?>" style="width:64px;height:64px;object-fit:cover;border-radius:8px">
            <div><div style="font-size:.82rem;font-weight:600">Current Image</div><label class="d-flex align-items-center gap-2 mt-1" style="font-size:.8rem;color:var(--red);cursor:pointer"><input type="checkbox" name="remove_image" value="1"> Remove image</label></div>
          </div>
          <?php endif;?>
          <input type="file" name="image" class="lf-form-control" accept="image/*">
          <div style="font-size:.72rem;color:#94a3b8;margin-top:3px">JPG, PNG, GIF, WEBP — replaces current</div>
        </div>
      </div></div>
    </div>
  </div>
  <div class="col-12 col-lg-4">
    <div class="card mb-4">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-currency-rupee me-2 text-amber"></i>Pricing</div></div>
      <div class="p-4"><div class="row g-3">
        <div class="col-12"><label class="lf-form-label">Selling Price (&#8377;)</label><input type="number" name="price" id="priceEl" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?=$pr['price']?>"></div>
        <div class="col-12"><label class="lf-form-label">Cost Price (&#8377;)</label><input type="number" name="cost_price" id="costEl" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?=$pr['cost_price']?>"></div>
        <div class="col-12" id="marginBox" style="background:#f0fdf4;border-radius:8px;padding:10px;display:none">
          <div id="marginVal" style="font-size:.75rem;font-weight:600;color:#16a34a"></div>
        </div>
      </div></div>
    </div>
    <div class="card mb-4">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-sliders me-2 text-amber"></i>Stock Settings</div></div>
      <div class="p-4"><div class="row g-3">
        <div class="col-12"><label class="lf-form-label">Reorder Level</label><input type="number" name="reorder_level" class="lf-form-control" min="0" placeholder="5" value="<?=$pr['reorder_level']?>"></div>
        <div class="col-12" style="background:#f8fafc;border-radius:8px;padding:12px;font-size:.82rem">
          <div class="d-flex justify-content-between mb-1"><span style="color:#64748b">Stock</span><strong><?=$pr['quantity']?> units</strong></div>
          <div class="d-flex justify-content-between mb-1"><span style="color:#64748b">Value</span><strong>&#8377;<?=number_format($pr['quantity']*$pr['price'])?></strong></div>
          <div class="d-flex justify-content-between"><span style="color:#64748b">Updated</span><strong><?=date('d M Y',strtotime($pr['updated_at']))?></strong></div>
        </div>
      </div></div>
    </div>
    <div class="d-flex flex-column gap-2">
      <button type="submit" class="btn-lf btn-lf-primary justify-content-center py-2"><i class="bi bi-check-lg"></i> Update Product</button>
      <a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary justify-content-center">Cancel</a>
    </div>
  </div>
</div>
</form>
</div></div></div>
<script>
function calcMargin(){
  const p=parseFloat(document.getElementById('priceEl').value)||0;
  const c=parseFloat(document.getElementById('costEl').value)||0;
  if(p>0&&c>0){
    const profit=p-c, margin=(profit/p*100).toFixed(1);
    const box=document.getElementById('marginBox'), val=document.getElementById('marginVal');
    box.style.display='block';
    box.style.background=profit>=0?'#f0fdf4':'#fef2f2';
    val.style.color=profit>=0?'#16a34a':'#dc2626';
    val.textContent='Margin: '+margin+'% | Profit: ₹'+profit.toFixed(0)+'/unit';
  } else { document.getElementById('marginBox').style.display='none'; }
}
document.getElementById('priceEl').addEventListener('input',calcMargin);
document.getElementById('costEl').addEventListener('input',calcMargin);
calcMargin();
lfValidateForm('formInvEdit',[{name:'name',label:'Product Name',required:true}],
  {confirmEdit:true,confirmTitle:'Update Product?',confirmText:'Product details will be saved.'});
</script>
<?php include __DIR__.'/../../common/footer.php';?>
