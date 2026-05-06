<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireLogin();
$id = intval($_GET['id'] ?? 0);
if ($id) {
  $d = $conn->prepare("DELETE FROM customers WHERE id=?");
  $d->bind_param("i",$id); $d->execute();
}
header("Location:/lapflow/admin/customers/index.php?msg=deleted"); exit;
