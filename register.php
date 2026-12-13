<?php
/**
 * Krishna Shopping - Customer Registration
 */
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Create Account';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim(sanitize($_POST['name'] ?? ''));
    $email = trim(sanitize($_POST['email'] ?? ''));
    $phone = trim(sanitize($_POST['phone'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($name) || empty($email) || empty($password)) {
        $error = 'Please fill in all mandatory fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $db = Database::getConnection();
        
        // Check duplicate email
        $chk = $db->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $error = 'An account with this email address already exists. Please sign in.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO users (name, email, phone, password, status) VALUES (?, ?, ?, ?, 'active')");
            $stmt->execute([$name, $email, $phone, $hashedPassword]);
            $newUserId = $db->lastInsertId();

            // Auto-login
            session_regenerate_id(true);
            $_SESSION['user_id'] = $newUserId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;

            // Merge guest cart
            if (!empty($_SESSION['session_id'])) {
                $guestCart = $db->prepare("UPDATE cart SET user_id = ?, session_id = NULL WHERE session_id = ?");
                $guestCart->execute([$newUserId, $_SESSION['session_id']]);
            }

            set_flash('success', 'Your Krishna Shopping account has been created successfully! Welcome aboard.');
            redirect('index.php');
        }
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
      
      <div class="card shadow border-0 rounded-3">
        <div class="card-body p-4 p-md-5">
          
          <div class="text-center mb-4">
            <a href="<?= url() ?>">
              <img src="<?= asset('images/logo.svg') ?>" alt="<?= APP_NAME ?>" style="height: 48px; background: #131921; padding: 6px 14px; border-radius: 8px;">
            </a>
            <h1 class="fs-4 fw-bold mt-3 mb-1">Create Account</h1>
            <p class="text-muted small">Your gateway to the best deals and personalized shopping</p>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger py-2 small d-flex align-items-center">
              <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
              <div><?= htmlspecialchars($error) ?></div>
            </div>
          <?php endif; ?>

          <form action="<?= url('register.php') ?>" method="POST">
            <div class="mb-3">
              <label class="form-label small fw-bold">Your Name *</label>
              <input type="text" name="name" class="form-control" placeholder="First and last name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">Mobile Number (Optional)</label>
              <input type="text" name="phone" class="form-control" placeholder="10-digit mobile number" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">Email Address *</label>
              <input type="email" name="email" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">Password *</label>
              <input type="password" name="password" class="form-control" placeholder="At least 6 characters" required>
              <div class="form-text small">Passwords must be at least 6 characters.</div>
            </div>

            <div class="mb-3">
              <label class="form-label small fw-bold">Re-enter Password *</label>
              <input type="password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
            </div>

            <button type="submit" class="btn btn-warning w-100 py-2 fw-bold shadow-sm mb-3" style="background-color: #ff9900; border-color: #ff9900;">
              Verify & Create Account
            </button>
          </form>

          <div class="text-center pt-3 border-top">
            <span class="small text-muted">Already have an account?</span>
            <a href="<?= url('login.php') ?>" class="text-primary fw-bold text-decoration-none ms-1">
              Sign In <i class="fa-solid fa-angle-right small"></i>
            </a>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
