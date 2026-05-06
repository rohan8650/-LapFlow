<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function isLoggedIn() { return isset($_SESSION['user_id']); }
function isAdmin()    { return isset($_SESSION['role']) && (int)$_SESSION['role'] === 1; }

function requireLogin() {
  if (!isLoggedIn()) {
    header("Location: /lapflow/login.php"); exit;
  }
}

function requireAdmin() {
  requireLogin();
  if (!isAdmin()) {
    // Staff tried to access an admin-only page — redirect to dashboard with a flag
    header("Location: /lapflow/admin/dashboard/index.php?msg=access_denied"); exit;
  }
}
