<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle = 'Stock Adjustment';

$preId = intval($_GET['id'] ?? 0);
$error = '';

// Load all products for the dropdown
$products = $conn->query("SELECT id, sku, name, quantity, reorder_level FROM products ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $prod_id = intval($_POST['product_id'] ?? 0);
  $type    = trim($_POST['type']     ?? '');
  $qty     = intval($_POST['quantity']?? 0);
  $reason  = trim($_POST['reason']   ?? '');
  $ref     = trim($_POST['reference']?? '');

  if (!$prod_id)                                      { $error = "Please select a product."; }
  elseif (!in_array($type,['IN','OUT','ADJUSTMENT'])) { $error = "Invalid movement type."; }
  elseif ($qty <= 0)                                  { $error = "Quantity must be greater than 0."; }
  elseif (!$reason)                                   { $error = "Reason is required."; }
  else {
    $sp = $conn->prepare("SELECT id, name, quantity FROM products WHERE id=?");
    $sp->bind_param("i", $prod_id); $sp->execute();
    $prod = $sp->get_result()->fetch_assoc();

    if (!$prod) {
      $error = "Product not found.";
    } elseif ($type === 'OUT' && $prod['quantity'] < $qty) {
      $error = "Cannot remove {$qty} units — only {$prod['quantity']} currently in stock.";
    } else {
      if ($type === 'IN')              { $newQty = $prod['quantity'] + $qty; }
      elseif ($type === 'OUT')         { $newQty = $prod['quantity'] - $qty; }
      else /* ADJUSTMENT */           { $newQty = $qty; }

      // Update stock
      $su = $conn->prepare("UPDATE products SET quantity=?, updated_at=NOW() WHERE id=?");
      $su->bind_param("ii", $newQty, $prod_id);
      $su->execute();

      // Log movement
      $uid   = (int)$_SESSION['user_id'];
      $uname = (string)$_SESSION['name'];
      $pname = (string)$prod['name'];
      $sm = $conn->prepare("INSERT INTO stock_movements (product_id,product_name,type,quantity,balance,reason,reference,user_id,user_name) VALUES (?,?,?,?,?,?,?,?,?)");
      $sm->bind_param("issiissis", $prod_id, $pname, $type, $qty, $newQty, $reason, $ref, $uid, $uname);
      $sm->execute();

      header("Location:/lapflow/admin/inventory/index.php?msg=adjusted"); exit;
    }
  }
}
?>
<?php include __DIR__.'/../../common/header.php';?>
<div class="layout"><?php include __DIR__.'/../../common/sidebar.php';?>
<div class="main-content"><?php include __DIR__.'/../../common/topbar.php';?>
<div class="page-body">

<div class="page-header">
  <div><h1>Stock Adjustment</h1><div class="breadcrumb">Dashboard / Inventory / Adjust Stock</div></div>
  <div style="display:flex;gap:8px">
    <a href="/lapflow/admin/inventory/history.php" class="btn-lf btn-lf-secondary"><i class="bi bi-clock-history"></i> History</a>
    <a href="/lapflow/admin/inventory/index.php"   class="btn-lf btn-lf-secondary"><i class="bi bi-arrow-left"></i> Back</a>
  </div>
</div>

<?php if($error):?>
<div class="lf-alert lf-alert-danger"><i class="bi bi-exclamation-circle-fill"></i> <?=htmlspecialchars($error)?></div>
<?php endif;?>

<div class="row g-4">

  <!-- ── Adjustment Form ─────────────────────────────────── -->
  <div class="col-md-7"><div class="card">
    <div class="card-header-custom">
      <div class="card-title-custom"><i class="bi bi-arrow-left-right me-2 text-amber"></i>Record Stock Movement</div>
    </div>
    <div style="padding:24px" class="row g-3">
      <form method="POST" id="formAdjust" style="display:contents">

        <!-- Product Select -->
        <div class="col-12">
          <label class="lf-form-label">Select Product *</label>
          <select name="product_id" class="lf-form-control" id="prodSel" required>
            <option value="">-- Choose a product --</option>
            <?php $products->data_seek(0); while($pr=$products->fetch_assoc()):?>
            <option value="<?=$pr['id']?>"
                    data-qty="<?=$pr['quantity']?>"
                    data-reorder="<?=$pr['reorder_level']?>"
                    <?=$preId===$pr['id']?' selected':''?>>
              <?=htmlspecialchars(($pr['sku']?'['.$pr['sku'].'] ':'').$pr['name'])?> — Current Stock: <?=$pr['quantity']?>
            </option>
            <?php endwhile;?>
          </select>
        </div>

        <!-- Live Stock Preview Box -->
        <div class="col-12" id="stockInfo" style="display:none">
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px 18px;display:flex;gap:24px;align-items:center;flex-wrap:wrap">
            <div style="text-align:center">
              <div style="font-size:.68rem;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;margin-bottom:2px">Current Stock</div>
              <div id="curQty" style="font-size:1.6rem;font-weight:800;font-family:var(--font-head);color:var(--navy)">—</div>
            </div>
            <div style="width:1px;height:40px;background:#e2e8f0"></div>
            <div style="text-align:center">
              <div style="font-size:.68rem;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;margin-bottom:2px">Reorder Level</div>
              <div id="curReorder" style="font-size:1.3rem;font-weight:700;color:var(--amber)">—</div>
            </div>
            <div style="width:1px;height:40px;background:#e2e8f0"></div>
            <div style="text-align:center">
              <div style="font-size:.68rem;text-transform:uppercase;color:#94a3b8;letter-spacing:.05em;margin-bottom:2px">After Adjustment</div>
              <div id="newQty" style="font-size:1.6rem;font-weight:800;font-family:var(--font-head);color:#0d9488">—</div>
            </div>
          </div>
        </div>

        <!-- Movement Type Cards -->
        <div class="col-12">
          <label class="lf-form-label">Movement Type *</label>
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px">
            <?php
            $types = [
              ['IN','arrow-down-circle-fill','#22c55e','Stock IN','Purchase / Return'],
              ['OUT','arrow-up-circle-fill','#ef4444','Stock OUT','Used / Damaged'],
              ['ADJUSTMENT','pencil-square','#f59e0b','Set Absolute','Manual Count'],
            ];
            foreach($types as [$tv,$ti,$tc,$tl,$ts]):
            ?>
            <label class="type-card" data-type="<?=$tv?>" style="display:block;border:2px solid #e2e8f0;border-radius:10px;padding:14px 10px;text-align:center;cursor:pointer;transition:.2s">
              <input type="radio" name="type" value="<?=$tv?>" style="display:none" <?=($_POST['type']??'')===$tv?'checked':''?>>
              <i class="bi bi-<?=$ti?>" style="font-size:1.5rem;color:<?=$tc?>;display:block;margin-bottom:6px"></i>
              <div style="font-size:.8rem;font-weight:700;color:#374151"><?=$tl?></div>
              <div style="font-size:.7rem;color:#94a3b8;margin-top:2px"><?=$ts?></div>
            </label>
            <?php endforeach;?>
          </div>
        </div>

        <!-- Quantity -->
        <div class="col-md-6">
          <label class="lf-form-label" id="qtyLabel">Quantity *</label>
          <input type="number" name="quantity" id="qtyInput" class="lf-form-control" min="1" placeholder="Enter quantity" value="<?=htmlspecialchars($_POST['quantity']??'')?>">
          <div id="qtyHint" style="font-size:.73rem;color:#94a3b8;margin-top:4px"></div>
        </div>

        <!-- Reason -->
        <div class="col-md-6">
          <label class="lf-form-label">Reason *</label>
          <select name="reason" class="lf-form-control" id="reasonSel" onchange="toggleCustom(this)">
            <option value="">-- Select reason --</option>
            <optgroup label="➕ Stock IN">
              <option value="Purchase from supplier">Purchase from supplier</option>
              <option value="Customer return – good condition">Customer return</option>
              <option value="Transfer received from branch">Branch transfer</option>
              <option value="Inventory count correction">Count correction</option>
            </optgroup>
            <optgroup label="➖ Stock OUT">
              <option value="Used in job repair">Used in job repair</option>
              <option value="Damaged or defective">Damaged / Defective</option>
              <option value="Expired or obsolete">Expired / Obsolete</option>
              <option value="Internal use">Internal use</option>
            </optgroup>
            <optgroup label="🔧 Other">
              <option value="Physical count adjustment">Physical count adjustment</option>
              <option value="custom">✏ Custom reason...</option>
            </optgroup>
          </select>
        </div>

        <!-- Custom reason -->
        <div class="col-12" id="customReasonWrap" style="display:none">
          <label class="lf-form-label">Custom Reason *</label>
          <input type="text" name="reason_custom" id="customReason" class="lf-form-control" placeholder="Type the reason for this adjustment...">
        </div>

        <!-- Reference -->
        <div class="col-12">
          <label class="lf-form-label">Reference <small style="color:#94a3b8;font-weight:400">(optional — Job #, Invoice, PO)</small></label>
          <input type="text" name="reference" class="lf-form-control" placeholder="e.g. Job #42 | INV-00012 | PO-2024-01" value="<?=htmlspecialchars($_POST['reference']??'')?>">
        </div>

        <div class="col-12" style="display:flex;gap:10px;padding-top:4px">
          <button type="submit" class="btn-lf btn-lf-primary"><i class="bi bi-check-lg"></i> Record Adjustment</button>
          <a href="/lapflow/admin/inventory/index.php" class="btn-lf btn-lf-secondary">Cancel</a>
        </div>

      </form>
    </div>
  </div></div>

  <!-- ── Right Panel ─────────────────────────────────────── -->
  <div class="col-md-5">

    <!-- How It Works -->
    <div class="card mb-3">
      <div class="card-header-custom"><div class="card-title-custom"><i class="bi bi-info-circle me-2 text-amber"></i>Access Guide</div></div>
      <div style="padding:18px;display:flex;flex-direction:column;gap:14px">
        <?php
        $guide = [
          ['#22c55e','arrow-down-circle-fill','#dcfce7','Stock IN — Admin & Staff','Purchase received, customer return, branch transfer'],
          ['#ef4444','arrow-up-circle-fill','#fee2e2','Stock OUT — Admin & Staff','Parts used in repair, damaged, expired items'],
          ['#f59e0b','pencil-square','#fef3c7','Set Absolute — Admin & Staff','After physical stocktake, manual count override'],
        ];
        foreach($guide as [$col,$ico,$bg,$lbl,$desc]):?>
        <div style="display:flex;gap:12px;align-items:flex-start">
          <div style="width:34px;height:34px;border-radius:8px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="bi bi-<?=$ico?>" style="color:<?=$col?>"></i></div>
          <div>
            <div style="font-weight:700;font-size:.83rem;color:#374151"><?=$lbl?></div>
            <div style="font-size:.76rem;color:#64748b;margin-top:2px"><?=$desc?></div>
          </div>
        </div>
        <?php endforeach;?>
        <div style="background:#f0f9ff;border-radius:8px;padding:10px 12px;margin-top:4px">
          <div style="font-size:.75rem;color:#0369a1"><i class="bi bi-shield-lock-fill me-1"></i>
            <strong>Add / Edit / Delete Products</strong> — Admin only.<br>
            <strong>Stock Adjustments</strong> — Both Admin and Staff can record movements.
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Movements for selected product -->
    <div class="card" id="recentPanel" style="display:none">
      <div class="card-header-custom">
        <div class="card-title-custom"><i class="bi bi-clock-history me-2 text-amber"></i>Recent Movements</div>
        <a id="histLink" href="/lapflow/admin/inventory/history.php" style="font-size:.78rem;color:var(--amber);font-weight:600;text-decoration:none">View all →</a>
      </div>
      <div class="table-wrapper">
        <table class="lf-table">
          <thead><tr><th>Type</th><th>Qty</th><th>Balance</th><th>By</th><th>When</th></tr></thead>
          <tbody id="recentBody">
            <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:16px">Select a product above</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
</div></div></div>

<script>
const prodSel   = document.getElementById('prodSel');
const qtyInput  = document.getElementById('qtyInput');
const stockInfo = document.getElementById('stockInfo');
const curQtyEl  = document.getElementById('curQty');
const curReoEl  = document.getElementById('curReorder');
const newQtyEl  = document.getElementById('newQty');
let currentStock = 0;
let selectedType = '';

// ── Type card click ─────────────────────────────────────────
const typeColors = { IN:'#22c55e', OUT:'#ef4444', ADJUSTMENT:'#f59e0b' };
document.querySelectorAll('.type-card').forEach(card => {
  card.addEventListener('click', function () {
    document.querySelectorAll('.type-card').forEach(c => { c.style.borderColor='#e2e8f0'; c.style.background=''; });
    const t = this.dataset.type;
    this.style.borderColor = typeColors[t];
    this.style.background  = typeColors[t] + '18';
    this.querySelector('input').checked = true;
    selectedType = t;
    document.getElementById('qtyLabel').textContent = t === 'ADJUSTMENT' ? 'New Total Quantity *' : 'Quantity *';
    const hints = { IN:'Adds to current stock', OUT:'Removes from current stock', ADJUSTMENT:'Sets exact total quantity' };
    document.getElementById('qtyHint').textContent = hints[t] || '';
    updatePreview();
  });
});
// restore on page load (after POST validation error)
document.querySelectorAll('.type-card input:checked').forEach(r => r.closest('.type-card').click());

// ── Product change ──────────────────────────────────────────
prodSel.addEventListener('change', function () {
  const opt = this.options[this.selectedIndex];
  if (!opt.value) { stockInfo.style.display = 'none'; document.getElementById('recentPanel').style.display = 'none'; return; }
  currentStock      = parseInt(opt.dataset.qty)     || 0;
  curQtyEl.textContent  = currentStock;
  curReoEl.textContent  = opt.dataset.reorder || '—';
  stockInfo.style.display = 'block';
  updatePreview();
  loadRecent(opt.value);
  document.getElementById('histLink').href = '/lapflow/admin/inventory/history.php?pid=' + opt.value;
});
if (prodSel.value) prodSel.dispatchEvent(new Event('change'));
qtyInput.addEventListener('input', updatePreview);

function updatePreview () {
  if (!prodSel.value) return;
  const qty = parseInt(qtyInput.value) || 0;
  let after;
  if      (selectedType === 'IN')         after = currentStock + qty;
  else if (selectedType === 'OUT')        after = currentStock - qty;
  else if (selectedType === 'ADJUSTMENT') after = qty;
  else { newQtyEl.textContent = '—'; return; }
  newQtyEl.textContent = after;
  newQtyEl.style.color = after < 0 ? '#ef4444' : (after === 0 ? '#ef4444' : '#0d9488');
}

// ── AJAX recent movements ───────────────────────────────────
function loadRecent (pid) {
  const panel = document.getElementById('recentPanel');
  const body  = document.getElementById('recentBody');
  panel.style.display = 'block';
  body.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:14px;color:#94a3b8"><div class="sk-line" style="width:60%;margin:auto"></div></td></tr>';
  fetch('/lapflow/admin/inventory/history.php?pid=' + pid + '&ajax=1')
    .then(r => r.json())
    .then(data => {
      if (!data.length) { body.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:12px;color:#94a3b8">No movements yet</td></tr>'; return; }
      const c = { IN:'#22c55e', OUT:'#ef4444', ADJUSTMENT:'#f59e0b', INITIAL:'#94a3b8' };
      body.innerHTML = data.map(m => `<tr>
        <td><span style="font-size:.72rem;font-weight:700;color:${c[m.type]||'#64748b'};padding:2px 8px;border-radius:5px;background:${c[m.type]||'#94a3b8'}20">${m.type}</span></td>
        <td style="font-weight:700;color:${m.type==='OUT'?'#ef4444':'#22c55e'}">${m.type==='OUT'?'−':'+'} ${m.quantity}</td>
        <td style="font-weight:600">${m.balance}</td>
        <td style="font-size:.75rem;color:#64748b">${m.user_name}</td>
        <td style="font-size:.72rem;color:#94a3b8">${m.created_at}</td>
      </tr>`).join('');
    })
    .catch(() => { body.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:12px;color:#ef4444">Could not load</td></tr>'; });
}

// ── Custom reason toggle ────────────────────────────────────
function toggleCustom (sel) {
  const wrap = document.getElementById('customReasonWrap');
  wrap.style.display = sel.value === 'custom' ? 'block' : 'none';
  if (sel.value === 'custom') document.getElementById('customReason').focus();
}

// ── Form submit — client validation + SweetAlert confirm ───
document.getElementById('formAdjust').addEventListener('submit', function (e) {
  const prod   = prodSel.value;
  const type   = document.querySelector('input[name="type"]:checked')?.value;
  const qty    = parseInt(qtyInput.value) || 0;
  const rSel   = document.getElementById('reasonSel').value;
  const rCust  = document.getElementById('customReason').value.trim();
  const reason = rSel === 'custom' ? rCust : rSel;

  if (!prod)   { e.preventDefault(); LF.error('Please select a product.'); return; }
  if (!type)   { e.preventDefault(); LF.error('Please select a movement type (IN / OUT / Absolute).'); return; }
  if (qty <= 0){ e.preventDefault(); LF.error('Quantity must be greater than 0.'); return; }
  if (!reason) { e.preventDefault(); LF.error('Please select or type a reason for this adjustment.'); return; }
  if (type === 'OUT' && qty > currentStock) {
    e.preventDefault(); LF.error(`Cannot remove ${qty} units — only ${currentStock} currently in stock.`); return;
  }

  // Merge custom reason into named field before submit
  if (rSel === 'custom') {
    document.getElementById('reasonSel').name = '_reason_sel_unused';
    const h = document.createElement('input');
    h.type = 'hidden'; h.name = 'reason'; h.value = rCust;
    this.appendChild(h);
  }

  e.preventDefault();
  const labels = { IN: 'Add Stock IN', OUT: 'Remove Stock OUT', ADJUSTMENT: 'Set Absolute Qty' };
  const prodName = prodSel.options[prodSel.selectedIndex].text.split('—')[0].trim();
  Swal.fire({
    title: labels[type] || 'Confirm Adjustment',
    html: `<strong>${prodName}</strong><br><span style="color:#64748b;font-size:.9rem">Quantity: ${qty} &nbsp;|&nbsp; Reason: ${reason}</span>`,
    icon: type === 'OUT' ? 'warning' : 'question',
    showCancelButton:    true,
    confirmButtonColor:  typeColors[type] || '#f59e0b',
    cancelButtonColor:   '#64748b',
    confirmButtonText:   '<i class="bi bi-check-lg"></i> Yes, record it!',
    cancelButtonText:    'Cancel',
    reverseButtons:      true
  }).then(res => { if (res.isConfirmed) this.submit(); });
});
</script>
<?php include __DIR__.'/../../common/footer.php';?>
