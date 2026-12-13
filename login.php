<?php
/**
 * Krishna Shopping - Customer Login
 */
require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Sign In';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim(sanitize($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email address and password.';
    } else {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'blocked') {
                $error = 'Your account has been deactivated. Please contact customer support.';
            } else {
                // Regenerate session ID for security
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Merge guest cart items into user's account
                if (!empty($_SESSION['session_id'])) {
                    $guestCart = $db->prepare("SELECT * FROM cart WHERE session_id = ?");
                    $guestCart->execute([$_SESSION['session_id']]);
                    $items = $guestCart->fetchAll();

                    foreach ($items as $item) {
                        $chk = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                        $chk->execute([$user['id'], $item['product_id']]);
                        $exist = $chk->fetch();

                        if ($exist) {
                            $up = $db->prepare("UPDATE cart SET quantity = quantity + ? WHERE id = ?");
                            $up->execute([$item['quantity'], $exist['id']]);
                        } else {
                            $ins = $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                            $ins->execute([$user['id'], $item['product_id'], $item['quantity']]);
                        }
                    }

                    // Delete guest cart items
                    $delGuest = $db->prepare("DELETE FROM cart WHERE session_id = ?");
                    $delGuest->execute([$_SESSION['session_id']]);
                }

                set_flash('success', 'Welcome back, ' . htmlspecialchars($user['name']) . '!');
                $redirectUrl = $_SESSION['redirect_after_login'] ?? 'index.php';
                unset($_SESSION['redirect_after_login']);
                redirect($redirectUrl);
            }
        } else {
            $error = 'Invalid email address or password. Please try again.';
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
            <h1 class="fs-4 fw-bold mt-3 mb-1">Customer Sign-In</h1>
            <p class="text-muted small">Access your orders, wishlist, and recommendations</p>
          </div>

          <?php if ($error): ?>
            <div class="alert alert-danger py-2 small d-flex align-items-center">
              <i class="fa-solid fa-circle-exclamation me-2 fs-5"></i>
              <div><?= htmlspecialchars($error) ?></div>
            </div>
          <?php endif; ?>

          <form action="<?= url('login.php') ?>" method="POST">
            <div class="mb-3">
              <label class="form-label small fw-bold">Email Address</label>
              <input type="email" name="email" id="loginEmail" class="form-control" placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>

            <div class="mb-3">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label small fw-bold mb-0">Password</label>
                <a href="#" class="small text-primary text-decoration-none" onclick="alert('Demo Mode: Use password Customer@12345 or change it in My Account.'); return false;">Forgot password?</a>
              </div>
              <input type="password" name="password" id="loginPassword" class="form-control" placeholder="••••••••" required>
            </div>

            <button type="submit" class="btn btn-warning w-100 py-2 fw-bold shadow-sm mb-3" style="background-color: #ff9900; border-color: #ff9900;">
              Sign In
            </button>
          </form>

          <!-- Quick Fill Demo Login Button -->
          <div class="p-3 bg-light rounded border text-center mb-3">
            <span class="small text-muted d-block mb-2">Want a quick test?</span>
            <button type="button" class="btn btn-outline-primary btn-sm fw-bold w-100" onclick="document.getElementById('loginEmail').value='krishna@example.com'; document.getElementById('loginPassword').value='Customer@12345';">
              <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Fill Customer Demo Credentials
            </button>
          </div>

          <div class="text-center pt-3 border-top">
            <span class="small text-muted">New to Krishna Shopping?</span>
            <a href="<?= url('register.php') ?>" class="btn btn-outline-secondary btn-sm w-100 mt-2 fw-bold">
              Create your Krishna Shopping account
            </a>
          </div>

        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
