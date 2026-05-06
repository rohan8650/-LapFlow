<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); $pageTitle = 'Add Product'; // ADMIN ONLY
$cats  = $conn->query("SELECT name FROM categories ORDER BY name");
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name    = trim($_POST['name']    ?? '');
  $sku     = trim($_POST['sku']     ?? '');
  $cat     = trim($_POST['category']?? '');
  $desc    = trim($_POST['description'] ?? '');
  $qty     = intval($_POST['quantity']  ?? 0);
  $price   = floatval($_POST['price']   ?? 0);
  $cost    = floatval($_POST['cost_price'] ?? 0);
  $reorder = intval($_POST['reorder_level'] ?? 5);
  $sup     = trim($_POST['supplier'] ?? '');

  if (!$name) { $error = "Product name is required."; }
  elseif ($sku) {
    $ck = $conn->prepare("SELECT id FROM products WHERE sku=?");
    $ck->bind_param("s",$sku); $ck->execute();
    if ($ck->get_result()->num_rows) { $error = "SKU already exists. Use a unique SKU."; }
  }
  if (!$error) {
    $img = '';
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === 0) {
      $allowed = ['jpg','jpeg','png','gif','webp'];
      $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, $allowed)) {
        $img = uniqid('prod_').'.'.$ext;
        move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/../../assets/images/'.$img);
      } else { $error = "Invalid image type. Allowed: JPG, PNG, GIF, WEBP."; }
    }
    if (!$error) {
      $st = $conn->prepare("INSERT INTO products (sku,name,category,description,quantity,price,cost_price,reorder_level,supplier,image) VALUES (?,?,?,?,?,?,?,?,?,?)");
      $st->bind_param("ssssiidiss",$sku,$name,$cat,$desc,$qty,$price,$cost,$reorder,$sup,$img);
      $st->execute();
      $pid = $conn->insert_id;

      // Log initial stock movement
      if ($qty > 0) {
        $uid = $_SESSION['user_id']; $uname = $_SESSION['name'];
        $type   = 'INITIAL';
        $reason = 'Opening stock';
        $sm = $conn->prepare("INSERT INTO stock_movements (product_id,product_name,type,quantity,balance,reason,user_id,user_name) VALUES (?,?,?,?,?,?,?,?)");
        $sm->bind_param("issiisis",$pid,$name,$type,$qty,$qty,$reason,$uid,$uname);
        $sm->execute();
      }
      header("Location:/lapflow/admin/inventory/index.php?msg=created"); exit;
    }
  }
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">

<div class="page-header">
  <div><h1>Add Product</h1><div class="breadcrumb">Dashboard / Inventory / Add</div></div>
  <a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
</div>

<?php if($error):?><div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?=htmlspecialchars($error)?></div><?php endif;?>

<form method="POST" enctype="multipart/form-data" id="formInventory">
<div class="row g-4">

  <!-- Main Details -->
  <div class="col-md-8"><div class="card">
    <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-box-seam me-2 text-amber"></i>Product Details</div></div>
    <div style="padding:20px" class="row g-3">

      <div class="col-md-8">
        <label class="lf-form-label">Product Name *</label>
        <input type="text" name="name" class="lf-form-control" required placeholder="e.g. Laptop Battery 65W Universal" value="<?=htmlspecialchars($_POST['name']??'')?>">
      </div>
      <div class="col-md-4">
        <label class="lf-form-label">SKU / Part Code</label>
        <input type="text" name="sku" class="lf-form-control" placeholder="e.g. BAT-65W" value="<?=htmlspecialchars($_POST['sku']??'')?>">
        <div style="font-size:.72rem;color:#94a3b8;margin-top:3px">Unique code for this product</div>
      </div>

      <div class="col-md-6">
        <label class="lf-form-label">Category</label>
        <select name="category" class="lf-form-control">
          <option value="">-- Select Category --</option>
          <?php while($c=$cats->fetch_assoc()):?>
          <option value="<?=htmlspecialchars($c['name'])?>"<?=($_POST['category']??'')===$c['name']?' selected':''?>><?=htmlspecialchars($c['name'])?></option>
          <?php endwhile;?>
        </select>
      </div>
      <div class="col-md-6">
        <label class="lf-form-label">Supplier</label>
        <input type="text" name="supplier" class="lf-form-control" placeholder="e.g. TechParts Hub" value="<?=htmlspecialchars($_POST['supplier']??'')?>">
      </div>

      <div class="col-12">
        <label class="lf-form-label">Description</label>
        <textarea name="description" class="lf-form-control" rows="2" placeholder="Brief product description, specs, compatibility..."><?=htmlspecialchars($_POST['description']??'')?></textarea>
      </div>

      <!-- Image Upload -->
      <div class="col-12">
        <label class="lf-form-label">Product Image</label>
        <div id="dropZone" style="border:2px dashed #cbd5e1;border-radius:12px;padding:20px;text-align:center;cursor:pointer;transition:.2s;background:#fafbfc"
             onclick="document.getElementById('imgInput').click()"
             ondragover="event.preventDefault();this.style.borderColor='var(--amber)'"
             ondragleave="this.style.borderColor='#cbd5e1'"
             ondrop="handleDrop(event)">
          <div id="previewWrap" style="display:none;margin-bottom:12px">
            <img id="imgPreview" src="" alt="" style="max-height:160px;max-width:100%;border-radius:8px;object-fit:contain;box-shadow:0 2px 12px rgba(0,0,0,.1)">
          </div>
          <div id="uploadPlaceholder">
            <i class="bi bi-cloud-arrow-up" style="font-size:2rem;color:#94a3b8"></i>
            <div style="color:#64748b;margin-top:6px;font-size:.9rem">Click or drag &amp; drop an image here</div>
            <div style="color:#94a3b8;font-size:.78rem;margin-top:2px">JPG, PNG, GIF, WEBP — max 5MB</div>
          </div>
          <input type="file" id="imgInput" name="image" accept="image/*" style="display:none" onchange="previewImage(this)">
        </div>
        <div id="fileName" style="font-size:.78rem;color:#64748b;margin-top:6px"></div>
      </div>

    </div>
  </div></div>

  <!-- Pricing & Stock -->
  <div class="col-md-4">
    <div class="card mb-4">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-currency-rupee me-2 text-amber"></i>Pricing</div></div>
      <div style="padding:20px" class="row g-3">
        <div class="col-12">
          <label class="lf-form-label">Selling Price (&#8377;) *</label>
          <input type="number" name="price" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?=htmlspecialchars($_POST['price']??'0')?>">
        </div>
        <div class="col-12">
          <label class="lf-form-label">Cost Price (&#8377;)</label>
          <input type="number" name="cost_price" class="lf-form-control" min="0" step="0.01" placeholder="0.00" value="<?=htmlspecialchars($_POST['cost_price']??'0')?>">
          <div style="font-size:.72rem;color:#94a3b8;margin-top:3px">What you paid the supplier</div>
        </div>
        <div class="col-12" id="marginBox" style="background:#f0fdf4;border-radius:8px;padding:10px;display:none">
          <div style="font-size:.72rem;color:#16a34a;font-weight:600">Margin: <span id="marginVal">—</span></div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-boxes me-2 text-amber"></i>Stock Settings</div></div>
      <div style="padding:20px" class="row g-3">
        <div class="col-12">
          <label class="lf-form-label">Opening Stock Qty</label>
          <input type="number" name="quantity" class="lf-form-control" min="0" placeholder="0" value="<?=htmlspecialchars($_POST['quantity']??'0')?>">
          <div style="font-size:.72rem;color:#94a3b8;margin-top:3px">Will be logged as INITIAL stock</div>
        </div>
        <div class="col-12">
          <label class="lf-form-label">Reorder Level</label>
          <input type="number" name="reorder_level" class="lf-form-control" min="0" placeholder="5" value="<?=htmlspecialchars($_POST['reorder_level']??'5')?>">
          <div style="font-size:.72rem;color:#94a3b8;margin-top:3px">Alert when stock falls to or below this</div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-12">
    <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Add Product</button>
    <a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary ms-2">Cancel</a>
  </div>

</div></form>
</div></div></div>

<script>
function previewImage(input) {
  if (input.files && input.files[0]) {
    const r = new FileReader();
    r.onload = e => {
      document.getElementById('imgPreview').src = e.target.result;
      document.getElementById('previewWrap').style.display = 'block';
      document.getElementById('uploadPlaceholder').style.display = 'none';
      document.getElementById('fileName').textContent = input.files[0].name + ' (' + Math.round(input.files[0].size/1024) + ' KB)';
      document.getElementById('dropZone').style.borderColor = 'var(--green,#22c55e)';
    };
    r.readAsDataURL(input.files[0]);
  }
}
function handleDrop(e) {
  e.preventDefault();
  const inp = document.getElementById('imgInput');
  inp.files = e.dataTransfer.files;
  previewImage(inp);
  document.getElementById('dropZone').style.borderColor = '#cbd5e1';
}

// Live margin calculation
const priceEl = document.querySelector('[name="price"]');
const costEl  = document.querySelector('[name="cost_price"]');
function calcMargin() {
  const p = parseFloat(priceEl.value) || 0;
  const c = parseFloat(costEl.value)  || 0;
  if (p > 0 && c > 0) {
    const margin = ((p - c) / p * 100).toFixed(1);
    const profit = p - c;
    document.getElementById('marginVal').textContent = `${margin}% (₹${profit.toFixed(0)} per unit)`;
    document.getElementById('marginBox').style.display = 'block';
    document.getElementById('marginBox').style.background = profit >= 0 ? '#f0fdf4' : '#fef2f2';
    document.getElementById('marginVal').style.color = profit >= 0 ? '#16a34a' : '#dc2626';
  } else {
    document.getElementById('marginBox').style.display = 'none';
  }
}
priceEl.addEventListener('input', calcMargin);
costEl.addEventListener('input', calcMargin);

lfValidateForm('formInventory', [
  { name: 'name',  label: 'Product Name', required: true },
  { name: 'price', label: 'Selling Price', minVal: 0 }
]);
</script>
<?php include __DIR__.'/../../common/footer.php';?>
