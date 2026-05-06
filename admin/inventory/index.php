<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle='Inventory'; $isAdmin=isAdmin();
$filter=trim($_GET['filter']??''); $search=trim($_GET['search']??''); $cat_f=trim($_GET['cat']??'');
$w="WHERE 1=1"; $p=[]; $t='';
if($search){ $w.=" AND (name LIKE ? OR sku LIKE ? OR supplier LIKE ?)"; $s="%$search%"; $p=[$s,$s,$s]; $t='sss'; }
if($filter==='low')  $w.=" AND quantity <= reorder_level AND quantity > 0";
if($filter==='out')  $w.=" AND quantity = 0";
if($cat_f){ $w.=" AND category=?"; $p[]=$cat_f; $t.='s'; }
$sql="SELECT * FROM products $w ORDER BY id DESC";
if($p){ $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
else $rows=$conn->query($sql);
$msg=$_GET['msg']??'';
$totP=$conn->query("SELECT COUNT(*) FROM products")->fetch_row()[0];
$lowS=$conn->query("SELECT COUNT(*) FROM products WHERE quantity <= reorder_level AND quantity > 0")->fetch_row()[0];
$outS=$conn->query("SELECT COUNT(*) FROM products WHERE quantity = 0")->fetch_row()[0];
$totV=$conn->query("SELECT COALESCE(SUM(quantity*price),0) FROM products")->fetch_row()[0];
$cats=$conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category!='' ORDER BY category");
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">
<?php if($msg==='created'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Product added.</div><?php endif;?>
<?php if($msg==='updated'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Product updated.</div><?php endif;?>
<?php if($msg==='deleted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Product deleted.</div><?php endif;?>
<?php if($msg==='adjusted'):?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Stock adjusted.</div><?php endif;?>
<div class="page-header">
  <div><h1>Inventory</h1><div class="breadcrumb">Dashboard / Inventory</div></div>
  <div class="d-flex flex-wrap gap-2">
    <a href="/lapflow/admin/inventory/adjust.php"  class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left-right"></i> <span class="d-none d-sm-inline">Adjust Stock</span></a>
    <a href="/lapflow/admin/inventory/history.php" class="btn-lf btn-lf-secondary"><i class="bi bi-clock-history"></i> <span class="d-none d-sm-inline">History</span></a>
    <?php if($isAdmin):?>
    <a href="/lapflow/admin/inventory/create.php"  class="btn-lf btn-lf-primary text-white "><i class="bi bi-plus-lg text-white  "></i> Add Product</a>
    <?php endif;?>
  </div>
</div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3"><a href="?filter=" style="text-decoration:none"><div class="stat-card h-100"><div class="stat-icon navy"><i class="bi bi-box-seam-fill"></i></div><div><div class="stat-label">Products</div><div class="stat-value"><?=$totP?></div></div></div></a></div>
  <div class="col-6 col-md-3"><a href="?filter=low" style="text-decoration:none"><div class="stat-card h-100" style="<?=$lowS>0?'border-left:3px solid var(--amber)':''?>"><div class="stat-icon amber"><i class="bi bi-exclamation-triangle-fill"></i></div><div><div class="stat-label">Low Stock</div><div class="stat-value"><?=$lowS?></div></div></div></a></div>
  <div class="col-6 col-md-3"><a href="?filter=out" style="text-decoration:none"><div class="stat-card h-100" style="<?=$outS>0?'border-left:3px solid var(--red)':''?>"><div class="stat-icon red"><i class="bi bi-x-circle-fill"></i></div><div><div class="stat-label">Out of Stock</div><div class="stat-value"><?=$outS?></div></div></div></a></div>
  <?php if($isAdmin):?>
  <div class="col-6 col-md-3"><div class="stat-card h-100"><div class="stat-icon teal"><i class="bi bi-currency-rupee"></i></div><div><div class="stat-label">Stock Value</div><div class="stat-value" style="font-size:1rem">&#8377;<?=number_format($totV)?></div></div></div></div>
  <?php endif;?>
</div>
<?php if(!$isAdmin):?>
<div class="lf-alert lf-alert-info mb-3"><i class="bi bi-info-circle-fill fs-5"></i><span><strong>Staff View:</strong> You can view stock and <a href="/lapflow/admin/inventory/adjust.php" style="color:var(--amber);font-weight:600">adjust quantities</a>. Contact Admin to add/edit/delete products.</span></div>
<?php endif;?>
<div class="card mb-4"><div class="p-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-sm-6 col-md-4"><input type="text" name="search" class="lf-form-control" placeholder="Search name, SKU, supplier..." value="<?=htmlspecialchars($search)?>"></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="cat" class="lf-form-control"><option value="">All Categories</option><?php while($c=$cats->fetch_assoc()):?><option value="<?=htmlspecialchars($c['category'])?>"<?=$cat_f===$c['category']?' selected':''?>><?=htmlspecialchars($c['category'])?></option><?php endwhile;?></select></div>
    <div class="col-6 col-sm-3 col-md-2"><select name="filter" class="lf-form-control"><option value="">All Status</option><option value="low"<?=$filter==='low'?' selected':''?>>Low Stock</option><option value="out"<?=$filter==='out'?' selected':''?>>Out of Stock</option></select></div>
    <div class="col-auto d-flex gap-2"><button type="submit" class="btn-lf btn-lf-primary text-white "><i class="bi bi-search"></i> Search</button><a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary">Reset</a></div>
  </form>
</div></div>
<div class="card"><div class="table-wrapper"><table class="lf-table">
<thead><tr><th>SKU</th><th>Product</th><th>Category</th><?php if($isAdmin):?><th>Supplier</th><?php endif;?><th>Stock</th><th>Reorder</th><?php if($isAdmin):?><th>Price</th><th>Cost</th><th>Value</th><?php endif;?><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php if($rows->num_rows===0):?><tr><td colspan="<?=$isAdmin?11:7?>"><div class="empty-state"><i class="bi bi-box-seam"></i><p>No products found</p></div></td></tr>
<?php else: while($pr=$rows->fetch_assoc()):
  $low=$pr['quantity']<=$pr['reorder_level']&&$pr['quantity']>0;
  $out=$pr['quantity']==0;
?>
<tr style="<?=$out?'background:rgba(239,68,68,.03)':($low?'background:rgba(245,158,11,.03)':'')?>">
  <td style="font-size:.76rem;color:#94a3b8;font-family:var(--font-head)"><?=htmlspecialchars($pr['sku']??'—')?></td>
  <td>
    <div style="font-weight:600;font-size:.84rem"><?=htmlspecialchars($pr['name'])?></div>
    <?php if($pr['description']):?><div style="font-size:.72rem;color:#94a3b8;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?=htmlspecialchars($pr['description'])?></div><?php endif;?>
  </td>
  <td style="font-size:.8rem"><?=htmlspecialchars($pr['category']??'—')?></td>
  <?php if($isAdmin):?><td style="font-size:.8rem;color:#64748b"><?=htmlspecialchars($pr['supplier']??'—')?></td><?php endif;?>
  <td><strong style="font-size:1.05rem;color:<?=$out?'var(--red)':($low?'var(--amber)':'var(--navy)')?>"> <?=$pr['quantity']?></strong></td>
  <td style="font-size:.8rem;color:#94a3b8"><?=$pr['reorder_level']?></td>
  <?php if($isAdmin):?>
  <td><strong>&#8377;<?=number_format($pr['price'])?></strong></td>
  <td style="color:#64748b">&#8377;<?=number_format($pr['cost_price'])?></td>
  <td style="color:var(--navy)">&#8377;<?=number_format($pr['quantity']*$pr['price'])?></td>
  <?php endif;?>
  <td>
    <?php if($out):?><span class="badge-status badge-unpaid">Out of Stock</span>
    <?php elseif($low):?><span class="badge-status badge-pending">Low Stock</span>
    <?php else:?><span class="badge-status badge-paid">In Stock</span><?php endif;?>
  </td>
  <td><div class="d-flex gap-1">
    <a href="/lapflow/admin/inventory/adjust.php?id=<?=$pr['id']?>" class="btn-lf btn-lf-secondary btn-lf-icon btn-lf-sm" title="Adjust Stock"><i class="bi bi-arrow-left-right"></i></a>
    <?php if($isAdmin):?>
    <a href="/lapflow/admin/inventory/edit.php?id=<?=$pr['id']?>" class="btn-lf btn-lf-primary btn-lf-icon btn-lf-sm" title="Edit"><i class="bi bi-pencil text-white"></i></a>
    <a href="/lapflow/admin/inventory/delete.php?id=<?=$pr['id']?>" class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm" data-confirm="Delete '<?=htmlspecialchars(addslashes($pr['name']))?>'?" data-confirm-text="Product and all stock history will be permanently deleted." title="Delete"><i class="bi bi-trash text-white"></i></a>
    <?php endif;?>
  </div></td>
</tr>
<?php endwhile; endif;?>
</tbody></table></div></div>
</div></div></div>
<?php include __DIR__.'/../../common/footer.php';?>
