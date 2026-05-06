<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin(); $pageTitle = 'Invoices';

$filter = $_GET['filter'] ?? '';
$search = trim($_GET['search'] ?? '');
$month  = $_GET['month']  ?? '';   // YYYY-MM for report filter

$w = "WHERE 1=1"; $p = []; $t = '';
if ($search) { $w .= " AND (customer LIKE ? OR invoice_no LIKE ? OR model LIKE ?)"; $s="%$search%"; $p=[$s,$s,$s]; $t='sss'; }
if ($filter === 'unpaid')  { $w .= " AND status='Unpaid'"; }
if ($filter === 'paid')    { $w .= " AND status='Paid'"; }
if ($filter === 'partial') { $w .= " AND status='Partial'"; }
if ($month) { $w .= " AND DATE_FORMAT(date,'%Y-%m')=?"; $p[]=$month; $t.='s'; }

$perPage=10; $page=max(1,intval($_GET['page']??1)); $offset=($page-1)*$perPage;
$sqlCount="SELECT COUNT(*) FROM invoices $w";
if($p){ $stc=$conn->prepare($sqlCount); $stc->bind_param($t,...$p); $stc->execute(); $totalRows=$stc->get_result()->fetch_row()[0]; }
else $totalRows=$conn->query($sqlCount)->fetch_row()[0];
$totalPages=max(1,ceil($totalRows/$perPage));
$sql  = "SELECT * FROM invoices $w ORDER BY id ASC LIMIT $perPage OFFSET $offset";
if ($p) { $st=$conn->prepare($sql); $st->bind_param($t,...$p); $st->execute(); $rows=$st->get_result(); }
else $rows = $conn->query($sql);

$msg   = $_GET['msg'] ?? '';
$totI  = $conn->query("SELECT COUNT(*) FROM invoices")->fetch_row()[0];
$paidI = $conn->query("SELECT COUNT(*) FROM invoices WHERE status='Paid'")->fetch_row()[0];
$unpI  = $conn->query("SELECT COUNT(*) FROM invoices WHERE status='Unpaid'")->fetch_row()[0];
$partI = $conn->query("SELECT COUNT(*) FROM invoices WHERE status='Partial'")->fetch_row()[0];
$totA  = $conn->query("SELECT COALESCE(SUM(total),0) FROM invoices")->fetch_row()[0];
$totPd = $conn->query("SELECT COALESCE(SUM(total),0) FROM invoices WHERE status='Paid'")->fetch_row()[0];

// Months list for filter dropdown
$months = $conn->query("SELECT DISTINCT DATE_FORMAT(date,'%Y-%m') ym, DATE_FORMAT(date,'%b %Y') label FROM invoices WHERE date IS NOT NULL ORDER BY ym DESC");
?>
<?php include __DIR__.'/../../common/header.php'; ?>
<div class="layout">
<?php include __DIR__.'/../../common/sidebar.php'; ?>
<div class="main-content">
<?php include __DIR__.'/../../common/topbar.php'; ?>
<div class="page-body">

<?php if ($msg==='created'): ?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Invoice created successfully.</div><?php endif; ?>
<?php if ($msg==='deleted'): ?><div class="lf-alert lf-alert-success"><i class="bi bi-check-circle-fill"></i> Invoice deleted.</div><?php endif; ?>

<!-- Page Header -->
<div class="page-header">
  <div>
    <h1>Invoices</h1>
    <div class="breadcrumb">Dashboard / Invoices</div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <!-- Export dropdown -->
    <div class="dropdown">
      <button class="btn-lf btn-lf-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
        <i class="bi bi-download"></i> Download Report
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><h6 class="dropdown-header">Payments Monthly Report</h6></li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="#" onclick="exportReport('pdf')">
            <i class="bi bi-file-earmark-pdf-fill text-danger"></i> Download as PDF
          </a>
        </li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="#" onclick="exportReport('excel')">
            <i class="bi bi-file-earmark-excel-fill text-success"></i> Download as Excel
          </a>
        </li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="#" onclick="exportReport('word')">
            <i class="bi bi-file-earmark-word-fill text-primary"></i> Download as Word
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a class="dropdown-item d-flex align-items-center gap-2" href="#" onclick="window.print()">
            <i class="bi bi-printer-fill text-secondary"></i> Print Page
          </a>
        </li>
      </ul>
    </div>
    <a href="/lapflow/admin/invoices/create.php" class="btn-lf btn-lf-primary text-white ">
      <i class="bi bi-plus-lg"></i> New Invoice
    </a>
  </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon navy"><i class="bi bi-receipt-cutoff"></i></div>
      <div><div class="stat-label">Total</div><div class="stat-value"><?= $totI ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon green"><i class="bi bi-check-circle-fill"></i></div>
      <div><div class="stat-label">Paid</div><div class="stat-value"><?= $paidI ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon red"><i class="bi bi-x-circle-fill"></i></div>
      <div><div class="stat-label">Unpaid</div><div class="stat-value"><?= $unpI ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon amber"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="stat-label">Partial</div><div class="stat-value"><?= $partI ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon teal"><i class="bi bi-cash-coin"></i></div>
      <div><div class="stat-label">Total Amt</div><div class="stat-value" style="font-size:1rem">&#8377;<?= number_format($totA) ?></div></div>
    </div>
  </div>
  <div class="col-6 col-md-3 col-xl-2">
    <div class="stat-card"><div class="stat-icon green"><i class="bi bi-currency-rupee"></i></div>
      <div><div class="stat-label">Paid Amt</div><div class="stat-value" style="font-size:1rem">&#8377;<?= number_format($totPd) ?></div></div>
    </div>
  </div>
</div>

<!-- Filters -->
<div class="card mb-4">
  <div class="p-3">
    <form method="GET" class="row g-2 align-items-end">
      <div class="col-12 col-sm-6 col-md-4">
        <label class="lf-form-label ">Search</label>
        <input type="text" name="search" class="lf-form-control" placeholder="Customer, invoice no, model..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-6 col-sm-3 col-md-2">
        <label class="lf-form-label">Status</label>
        <select name="filter" class="lf-form-control">
          <option value="">All</option>
          <option value="paid"    <?= $filter==='paid'    ? 'selected':'' ?>>Paid</option>
          <option value="unpaid"  <?= $filter==='unpaid'  ? 'selected':'' ?>>Unpaid</option>
          <option value="partial" <?= $filter==='partial' ? 'selected':'' ?>>Partial</option>
        </select>
      </div>
      <div class="col-6 col-sm-3 col-md-2">
        <label class="lf-form-label">Month</label>
        <select name="month" class="lf-form-control">
          <option value="">All Months</option>
          <?php while ($mo = $months->fetch_assoc()): ?>
          <option value="<?= $mo['ym'] ?>"<?= $month===$mo['ym']?' selected':''?>><?= $mo['label'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-auto">
        <label class="lf-form-label">&nbsp;</label>
        <div class="d-flex gap-2">
          <button type="submit" class="btn-lf btn-lf-primary text-white "><i class="bi bi-search"></i> Search</button>
          <a href="/lapflow/admin/invoices/index.php" class="btn-lf btn-lf-secondary">Reset</a>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Table -->
<div class="card">
  <div class="table-wrapper">
    <!-- Hidden data for JS export -->
    <table id="exportTable" style="display:none">
      <thead><tr><th>Invoice No</th><th>Date</th><th>Customer</th><th>Model</th><th>Repair Cost</th><th>Vendor Cost</th><th>Parts Cost</th><th>Discount</th><th>GST</th><th>Total</th><th>Profit</th><th>Status</th></tr></thead>
      <tbody id="exportBody"></tbody>
    </table>
    <table class="lf-table" id="invoicesTable">
      <thead>
        <tr>
          <th>Invoice No</th>
          <th>Date</th>
          <th>Customer</th>
          <th>Model</th>
          <th>Repair</th>
          <th>Vendor</th>
          <th>Total</th>
          <th>Profit</th>
          <th>GST</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($rows->num_rows === 0): ?>
        <tr><td colspan="11"><div class="empty-state"><i class="bi bi-receipt"></i><p>No invoices found</p></div></td></tr>
      <?php else: while ($inv = $rows->fetch_assoc()): ?>
      <tr data-row='<?= json_encode([
        $inv['invoice_no'],
        $inv['date'] ? date('d M Y', strtotime($inv['date'])) : '',
        $inv['customer'],
        $inv['model'],
        $inv['repair_cost'],
        $inv['vendor_cost'],
        $inv['parts_cost'],
        $inv['discount'],
        $inv['gst_type'].' '.($inv['gst_percent']>0 ? $inv['gst_percent'].'%':''),
        $inv['total'],
        $inv['profit'],
        $inv['status']
      ]) ?>'>
        <td><strong style="color:var(--amber);font-family:var(--font-head)"><?= htmlspecialchars($inv['invoice_no']) ?></strong></td>
        <td style="white-space:nowrap"><?= $inv['date'] ? date('d M Y', strtotime($inv['date'])) : '—' ?></td>
        <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($inv['customer']) ?></td>
        <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($inv['model'] ?? '—') ?></td>
        <td>&#8377;<?= number_format($inv['repair_cost']) ?></td>
        <td>&#8377;<?= number_format($inv['vendor_cost']) ?></td>
        <td><strong>&#8377;<?= number_format($inv['total']) ?></strong></td>
        <td style="color:<?= $inv['profit'] >= 0 ? 'var(--green)' : 'var(--red)' ?>">
          <?= $inv['profit'] < 0 ? '-' : '' ?>&#8377;<?= number_format(abs($inv['profit'])) ?>
        </td>
        <td>
          <span class="badge-status <?= $inv['gst_type']==='GST' ? 'badge-inrepair' : 'badge-delivered' ?>">
            <?= $inv['gst_type'] ?><?= $inv['gst_percent'] > 0 ? ' '.$inv['gst_percent'].'%' : '' ?>
          </span>
        </td>
        <td><span class="badge-status badge-<?= strtolower($inv['status']) ?>"><?= $inv['status'] ?></span></td>
        <td>
          <a href="/lapflow/admin/invoices/view.php?id=<?= $inv['id'] ?>" class="btn-lf btn-lf-navy btn-lf-icon btn-lf-sm" title="View / Print"><i class="bi bi-eye"></i></a>
          <a href="/lapflow/admin/invoices/delete.php?id=<?= $inv['id'] ?>"
             class="btn-lf btn-lf-danger btn-lf-icon btn-lf-sm ms-1"
             data-confirm="Delete <?= htmlspecialchars(addslashes($inv['invoice_no'])) ?>?"
             data-confirm-text="This invoice record will be permanently removed."
             title="Delete"><i class="bi bi-trash"></i></a>
        </td>
      </tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
<?php if($totalPages>1): ?>
<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;flex-wrap:wrap;gap:8px;border-top:1px solid #e2e8f0">
  <div style="font-size:.82rem;color:#64748b">Showing <?=min($offset+1,$totalRows)?>&#8211;<?=min($offset+$perPage,$totalRows)?> of <?=$totalRows?> invoices</div>
  <div style="display:flex;gap:4px;flex-wrap:wrap">
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'filter'=>$filter,'month'=>$month]),['page'=>max(1,$page-1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page<=1?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page<=1?'pointer-events:none;':''?>">&laquo;</a>
    <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'filter'=>$filter,'month'=>$month]),['page'=>$i]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;text-decoration:none;<?=$i===$page?'background:var(--navy);color:#fff;border:1px solid var(--navy);':'color:var(--navy);background:#f1f5f9;border:1px solid #e2e8f0;'?>"><?=$i?></a>
    <?php endfor; ?>
    <a href="?<?=http_build_query(array_merge(array_filter(['search'=>$search,'filter'=>$filter,'month'=>$month]),['page'=>min($totalPages,$page+1)]))?>" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:6px;font-size:.8rem;font-weight:600;color:<?=$page>=$totalPages?'#cbd5e1':'var(--navy)'?>;background:#f1f5f9;border:1px solid #e2e8f0;text-decoration:none;<?=$page>=$totalPages?'pointer-events:none;':''?>">&raquo;</a>
  </div>
</div>
<?php endif; ?>
</div>

</div></div></div>

<script>
/* ── Build export data from table rows ───────────────────── */
function getExportRows() {
  const headers = ['Invoice No','Date','Customer','Model','Repair Cost','Vendor Cost','Parts Cost','Discount','GST','Total (₹)','Profit (₹)','Status'];
  const rows = [headers];
  document.querySelectorAll('#invoicesTable tbody tr[data-row]').forEach(tr => {
    try { rows.push(JSON.parse(tr.dataset.row)); } catch(e){}
  });
  return rows;
}

function exportReport(type) {
  const rows = getExportRows();
  if (rows.length <= 1) { LF.error('No data to export.'); return; }

  const title  = 'LapFlow — Payments Monthly Report';
  const today  = new Date().toLocaleDateString('en-IN');
  const period = '<?= htmlspecialchars("$from to $to") ?>';

  if (type === 'excel') exportExcel(rows, title, today);
  else if (type === 'pdf') exportPDF(rows, title, today, period);
  else if (type === 'word') exportWord(rows, title, today, period);
}

/* ── Excel (XLSX) ──────────────────────────────────────────── */
function exportExcel(rows, title, today) {
  const wb = XLSX.utils.book_new();

  // Summary sheet
  const summaryData = [
    [title],
    ['Generated on:', today],
    [],
    ...rows
  ];
  const ws = XLSX.utils.aoa_to_sheet(summaryData);

  // Style header row (index 3 = 4th row)
  const headerRowIdx = 3;
  const ncols = rows[0].length;
  for (let c = 0; c < ncols; c++) {
    const addr = XLSX.utils.encode_cell({r: headerRowIdx, c});
    if (ws[addr]) {
      ws[addr].s = {
        font: { bold: true, color: { rgb: '0D1B2A' } },
        fill: { fgColor: { rgb: 'F59E0B' } },
        alignment: { horizontal: 'center' }
      };
    }
  }

  // Column widths
  ws['!cols'] = rows[0].map((_, i) => ({ wch: i === 2 ? 22 : i === 3 ? 20 : 14 }));

  XLSX.utils.book_append_sheet(wb, ws, 'Invoices');
  XLSX.writeFile(wb, 'LapFlow_Payments_Report.xlsx');
  LF.toast('success', '✓ Excel report downloaded!');
}

/* ── PDF (jsPDF + AutoTable) ───────────────────────────────── */
function exportPDF(rows, title, today, period) {
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });

  // Header band
  doc.setFillColor(13, 27, 42);
  doc.rect(0, 0, 297, 22, 'F');
  doc.setTextColor(245, 158, 11);
  doc.setFontSize(14); doc.setFont('helvetica','bold');
  doc.text(title, 14, 13);
  doc.setFontSize(9); doc.setTextColor(180,180,180);
  doc.text('Generated: ' + today + '   |   Period: ' + period, 14, 19);

  // Summary totals
  const dataRows = rows.slice(1);
  const totalAmt = dataRows.reduce((s, r) => s + (parseFloat(r[9]) || 0), 0);
  const totalPro = dataRows.reduce((s, r) => s + (parseFloat(r[10]) || 0), 0);
  const paid     = dataRows.filter(r => r[11]==='Paid').length;
  const unpaid   = dataRows.filter(r => r[11]==='Unpaid').length;
  const partial  = dataRows.filter(r => r[11]==='Partial').length;

  doc.setFillColor(248, 250, 252);
  doc.rect(0, 22, 297, 14, 'F');
  doc.setFontSize(8); doc.setTextColor(71, 85, 105); doc.setFont('helvetica','normal');
  doc.text(`Total Invoices: ${dataRows.length}   Paid: ${paid}   Unpaid: ${unpaid}   Partial: ${partial}   Total: ₹${totalAmt.toLocaleString('en-IN')}   Profit: ₹${totalPro.toLocaleString('en-IN')}`, 14, 31);

  // Table
  doc.autoTable({
    head: [rows[0]],
    body: dataRows,
    startY: 38,
    styles: { fontSize: 7.5, cellPadding: 3, font: 'helvetica' },
    headStyles: { fillColor: [13, 27, 42], textColor: [245, 158, 11], fontStyle: 'bold', halign: 'center' },
    alternateRowStyles: { fillColor: [248, 250, 252] },
    columnStyles: {
      0: { halign: 'left',  fontStyle: 'bold', cellWidth: 24 },
      1: { halign: 'center', cellWidth: 22 },
      2: { cellWidth: 28 },
      9: { halign: 'right', fontStyle: 'bold' },
      10:{ halign: 'right' },
      11:{ halign: 'center' }
    },
    didDrawCell(data) {
      if (data.section==='body' && data.column.index===11) {
        const v = data.cell.raw;
        if (v==='Paid')    doc.setTextColor(6, 95, 70);
        else if (v==='Unpaid') doc.setTextColor(153, 27, 27);
        else                doc.setTextColor(146, 64, 14);
        doc.setFontSize(7);
        doc.text(v, data.cell.x + data.cell.width/2, data.cell.y + 5, {align:'center'});
        doc.setTextColor(0,0,0);
        data.cell.text = [];
      }
    },
    foot: [['', '', '', '', '', '', '', '', 'TOTAL', '₹'+totalAmt.toLocaleString('en-IN'), '₹'+totalPro.toLocaleString('en-IN'), '']],
    footStyles: { fillColor: [245, 158, 11], textColor: [13, 27, 42], fontStyle: 'bold' },
    margin: { top: 38, left: 8, right: 8 }
  });

  // Footer
  const pageCount = doc.internal.getNumberOfPages();
  for (let i = 1; i <= pageCount; i++) {
    doc.setPage(i);
    doc.setFontSize(7); doc.setTextColor(148, 163, 184);
    doc.text('LapFlow LSOMS — Confidential', 14, 205);
    doc.text('Page ' + i + ' of ' + pageCount, 283, 205, {align:'right'});
  }

  doc.save('LapFlow_Payments_Report.pdf');
  LF.toast('success', '✓ PDF report downloaded!');
}

/* ── Word (HTML → .doc) ────────────────────────────────────── */
function exportWord(rows, title, today, period) {
  const dataRows = rows.slice(1);
  const totalAmt = dataRows.reduce((s, r) => s + (parseFloat(r[9]) || 0), 0);
  const totalPro = dataRows.reduce((s, r) => s + (parseFloat(r[10]) || 0), 0);

  const thead = `<tr>${rows[0].map(h => `<th style="background:#0d1b2a;color:#f59e0b;padding:7px 10px;font-size:11px;font-family:Arial;text-align:center">${h}</th>`).join('')}</tr>`;
  const tbody = dataRows.map((r, i) => {
    const bg = i%2===0?'#ffffff':'#f8fafc';
    return `<tr style="background:${bg}">${r.map((cell, ci) => `<td style="padding:6px 9px;border:1px solid #e2e8f0;font-size:10px;font-family:Arial;${ci===9?'font-weight:bold;text-align:right':''}">${cell}</td>`).join('')}</tr>`;
  }).join('');
  const tfoot = `<tr style="background:#f59e0b"><td colspan="9" style="padding:6px 9px;font-weight:bold;font-family:Arial;font-size:10px">TOTAL</td><td style="padding:6px 9px;font-weight:bold;font-family:Arial;font-size:10px;text-align:right">₹${totalAmt.toLocaleString('en-IN')}</td><td style="padding:6px 9px;font-weight:bold;font-family:Arial;font-size:10px;text-align:right">₹${totalPro.toLocaleString('en-IN')}</td><td></td></tr>`;

  const html = `<!DOCTYPE html><html><head><meta charset="UTF-8">
<style>body{font-family:Arial;margin:30px}h1{color:#0d1b2a;font-size:16px}p{color:#64748b;font-size:11px}table{border-collapse:collapse;width:100%}</style>
</head><body>
<h1>🔧 ${title}</h1>
<p>Generated: ${today} &nbsp;|&nbsp; Period: ${period} &nbsp;|&nbsp; Total: ₹${totalAmt.toLocaleString('en-IN')} &nbsp;|&nbsp; Profit: ₹${totalPro.toLocaleString('en-IN')}</p>
<br>
<table><thead>${thead}</thead><tbody>${tbody}${tfoot}</tbody></table>
<br><p style="color:#94a3b8;font-size:9px">LapFlow LSOMS — Confidential Document</p>
</body></html>`;

  const blob = new Blob(['\ufeff', html], { type: 'application/msword' });
  const a = document.createElement('a');
  a.href = URL.createObjectURL(blob);
  a.download = 'LapFlow_Payments_Report.doc';
  a.click();
  LF.toast('success', '✓ Word document downloaded!');
}
</script>
<?php include __DIR__.'/../../common/footer.php'; ?>
