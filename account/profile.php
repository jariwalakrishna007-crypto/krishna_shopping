<?php
/**
 * Krishna Shopping - My Profile
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$pageTitle = 'My Profile';
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(sanitize($_POST['name'] ?? ''));
    $phone = trim(sanitize($_POST['phone'] ?? ''));

    if (empty($name)) {
        set_flash('danger', 'Name field cannot be blank.');
    } else {
        $stmt = $db->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $userId]);
        $_SESSION['user_name'] = $name;
        set_flash('success', 'Profile information updated successfully.');
        redirect('account/profile.php');
    }
}

$user = current_user();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item active" aria-current="page">My Profile</li>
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
          <h5 class="fw-bold mb-0 text-dark"><i class="fa-regular fa-user text-primary me-2"></i>Personal Information</h5>
        </div>
        <div class="card-body p-4">
          
          <form action="<?= url('account/profile.php') ?>" method="POST">
            <div class="row g-3 mb-4">
              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Full Name *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Mobile Number</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="10-digit phone number">
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Email Address</label>
                <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
                <div class="form-text small">Email cannot be changed directly for account security.</div>
              </div>

              <div class="col-12 col-md-6">
                <label class="form-label small fw-bold">Account Created</label>
                <input type="text" class="form-control bg-light" value="<?= date('d M Y, h:i A', strtotime($user['created_at'])) ?>" readonly>
              </div>
            </div>

            <button type="submit" class="btn btn-primary fw-bold px-4">
              <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
            </button>
          </form>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
