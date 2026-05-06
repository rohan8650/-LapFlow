<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin();
$id = intval($_GET['id'] ?? 0);
if ($id) { $d=$conn->prepare("DELETE FROM invoices WHERE id=?"); $d->bind_param("i",$id); $d->execute(); }
header("Location:/lapflow/admin/invoices/index.php?msg=deleted"); exit;
