<?php
require_once __DIR__.'/config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id'])) { header("Location:/lapflow/admin/dashboard/index.php"); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $pass  = trim($_POST['password'] ?? '');
  if (!$email || !$pass) {
    $error = 'Please enter both email and password.';
  } else {
    $st = $conn->prepare("SELECT id,name,password,role FROM users WHERE email=? LIMIT 1");
    $st->bind_param("s", $email); $st->execute();
    $user = $st->get_result()->fetch_assoc();
    if ($user && ($pass === $user['password'] || password_verify($pass, $user['password']))) {
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['name']    = $user['name'];
      $_SESSION['role']    = $user['role'];
      header("Location:/lapflow/admin/dashboard/index.php"); exit;
    } else {
      $error = 'Invalid email or password. Please try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — LapFlow LSOMS</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/lapflow/assets/css/style.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-brand">
      <div class="logo-icon"><i class="bi bi-laptop"></i></div>
      <h1>LapFlow</h1>
      <p>Laptop Service & Operations Management</p>
    </div>

    <?php if ($error): ?>
    <div class="lf-alert lf-alert-danger mb-3">
      <i class="bi bi-exclamation-circle-fill"></i> <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="loginForm" novalidate>
      <div class="mb-3">
        <label class="lf-form-label"><i class="bi bi-envelope me-1"></i>Email Address</label>
        <input type="email" name="email" class="lf-form-control"
               placeholder="admin@lapflow.in"
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
               required autofocus>
      </div>
      <div class="mb-4 position-relative">
        <label class="lf-form-label"><i class="bi bi-lock me-1"></i>Password</label>
        <input type="password" name="password" id="passInput" class="lf-form-control"
               placeholder="Enter your password" required>
        <button type="button" onclick="togglePass()" style="position:absolute;right:12px;bottom:9px;background:none;border:none;color:#94a3b8;cursor:pointer;padding:0;font-size:.95rem">
          <i class="bi bi-eye" id="passEye"></i>
        </button>
      </div>
      <button type="submit" class="btn-lf btn-lf-primary w-100 justify-content-center py-2" style="font-size:.95rem">
        <i class="bi bi-box-arrow-in-right"></i> Sign In
      </button>
    </form>

    <div class="mt-4 p-3" style="background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0">
      <div style="font-size:.74rem;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px">Demo Credentials</div>
      <div style="font-size:.8rem;color:#374151;display:flex;flex-direction:column;gap:5px">
        <div><span style="font-weight:700;color:var(--amber)">Admin:</span> admin@lapflow.in / admin123</div>
        <div><span style="font-weight:700;color:var(--teal)">Staff:</span> staff@lapflow.in / staff123</div>
      </div>
    </div>

    <div class="text-center mt-4" style="font-size:.74rem;color:#94a3b8">
      &copy; <?= date('Y') ?> LapFlow LSOMS. All rights reserved.
    </div>
  </div>
</div>
<script>
function togglePass(){
  const inp=document.getElementById('passInput');
  const eye=document.getElementById('passEye');
  if(inp.type==='password'){ inp.type='text'; eye.className='bi bi-eye-slash'; }
  else { inp.type='password'; eye.className='bi bi-eye'; }
}
</script>
</body>
</html>
