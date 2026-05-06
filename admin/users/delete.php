<?php
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../config/auth.php';
requireAdmin();
$id = intval($_GET['id'] ?? 0);
$msg = 'error';
if ($id && $id !== (int)$_SESSION['user_id']) {
  $d = $conn->prepare("DELETE FROM users WHERE id=?");
  $d->bind_param("i", $id);
  $d->execute();
  if ($d->affected_rows > 0) $msg = 'deleted';
}
header("Location:/lapflow/admin/users/index.php?msg=$msg"); exit;
