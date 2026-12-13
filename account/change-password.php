<?php
/**
 * Krishna Shopping - Change Password
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$pageTitle = 'Change Password';
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $userRow = $stmt->fetch();

    if (!password_verify($currentPassword, $userRow['password'])) {
        set_flash('danger', 'Current password is incorrect.');
    } elseif (strlen($newPassword) < 6) {
        set_flash('danger', 'New password must be at least 6 characters long.');
    } elseif ($newPassword !== $confirmPassword) {
        set_flash('danger', 'New passwords do not match.');
    } else {
        $hashed = password_hash($newPassword, PASSWORD_BCRYPT);
        $up = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $up->execute([$hashed, $userId]);
        set_flash('success', 'Your password has been changed successfully.');
        redirect('account/profile.php');
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item active" aria-current="page">Change Password</li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- Sidebar -->
    <div class="col-12 col-lg-3">
      <?php require_once __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="col-12 col-lg-9">
      <div class="card shadow-sm border">
        <div class="card-header bg-white py-3 border-bottom">
          <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-key text-primary me-2"></i>Change Account Password</h5>
        </div>
        <div class="card-body p-4" style="max-width: 550px;">
          
          <form action="<?= url('account/change-password.php') ?>" method="POST">
            <div class="mb-3">
              <label class="form-label small fw-bold">Current Password *</label>
              <input type="password" name="current_password" class="form-control" placeholder="••••••••" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">New Password *</label>
              <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 characters" required>
            </div>

            <div class="mb-4">
              <label class="form-label small fw-bold">Confirm New Password *</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Re-type new password" required>
            </div>

            <button type="submit" class="btn btn-warning fw-bold px-4 shadow-sm" style="background-color: #ff9900; border-color: #ff9900;">
              Update Password
            </button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
