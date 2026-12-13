<?php
/**
 * Krishna Shopping - Admin Login Portal
 */
require_once dirname(__DIR__) . '/config/app.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$pageTitle = 'Admin Login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(sanitize($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your admin email and password.';
    } else {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM admins WHERE email = ? OR username = ?");
        $stmt->execute([$email, $email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_name'] = $admin['full_name'];
            $_SESSION['admin_role'] = $admin['role'];

            set_flash('success', 'Welcome, ' . htmlspecialchars($admin['full_name']) . '! You are logged in as Administrator.');
            redirect('admin/index.php');
        } else {
            $error = 'Invalid administrative credentials. Access denied.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Portal Login | <?= APP_NAME ?></title>
  
  <link rel="icon" type="image/svg+xml" href="<?= asset('images/logo.svg') ?>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body style="background: linear-gradient(135deg, #0f172a, #1e293b); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;">

<div class="card shadow-lg border-0 rounded-4" style="max-width: 440px; width: 100%; overflow: hidden;">
  <div class="card-header bg-dark p-4 text-center border-bottom border-secondary border-opacity-25">
    <div class="d-inline-flex p-3 rounded-circle bg-primary bg-opacity-20 text-warning mb-2 fs-2">
      <i class="fa-solid fa-shield-halved"></i>
    </div>
    <h4 class="fw-bold text-white mb-0">Krishna Shopping</h4>
    <span class="badge bg-warning text-dark fw-bold mt-2">Staff & Admin Portal</span>
  </div>

  <div class="card-body p-4 p-md-5 bg-white">
    
    <?php if ($error): ?>
      <div class="alert alert-danger py-2 small d-flex align-items-center mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i>
        <div><?= htmlspecialchars($error) ?></div>
      </div>
    <?php endif; ?>

    <form action="<?= url('admin/login.php') ?>" method="POST">
      <div class="mb-3">
        <label class="form-label small fw-bold">Admin Email / Username</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="fa-solid fa-user-shield text-muted"></i></span>
          <input type="text" name="email" id="adminEmail" class="form-control" placeholder="admin@krishnashopping.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
        </div>
      </div>

      <div class="mb-4">
        <label class="form-label small fw-bold">Password</label>
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
          <input type="password" name="password" id="adminPassword" class="form-control" placeholder="••••••••" required>
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm mb-3">
        <i class="fa-solid fa-right-to-bracket me-1"></i> Access Admin Dashboard
      </button>
    </form>

    <!-- Quick Fill Admin Credentials -->
    <div class="p-3 bg-light rounded border text-center mb-3">
      <span class="small text-muted d-block mb-2">Testing credentials:</span>
      <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-bold" onclick="document.getElementById('adminEmail').value='admin@krishnashopping.com'; document.getElementById('adminPassword').value='Admin@12345';">
        <i class="fa-solid fa-key text-warning me-1"></i> Autofill Admin Credentials
      </button>
    </div>

    <div class="text-center pt-2">
      <a href="<?= url() ?>" class="text-muted small text-decoration-none">
        <i class="fa-solid fa-arrow-left me-1"></i> Return to Storefront
      </a>
    </div>

  </div>
</div>

</body>
</html>
