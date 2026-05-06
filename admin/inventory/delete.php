<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin(); // ADMIN ONLY — staff cannot delete products

$id = intval($_GET['id'] ?? 0);
if ($id) {
  $st = $conn->prepare("SELECT name, image FROM products WHERE id=?");
  $st->bind_param("i", $id); $st->execute();
  $pr = $st->get_result()->fetch_assoc();

  if ($pr) {
    // Remove image file if it exists
    $imgPath = __DIR__.'/../../assets/images/' . $pr['image'];
    if ($pr['image'] && file_exists($imgPath)) @unlink($imgPath);

    // Delete product (stock_movements cascade due to FK ON DELETE CASCADE)
    $d = $conn->prepare("DELETE FROM products WHERE id=?");
    $d->bind_param("i", $id);
    $d->execute();
  }
}
header("Location:/lapflow/admin/inventory/index.php?msg=deleted"); exit;
