<?php
/**
 * Krishna Shopping - Customer Wishlist
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Handle Wishlist Toggle
if (isset($_GET['toggle'])) {
    $pId = (int)$_GET['toggle'];
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$userId, $pId]);
    $exists = $stmt->fetch();

    if ($exists) {
        $del = $db->prepare("DELETE FROM wishlist WHERE id = ?");
        $del->execute([$exists['id']]);
        set_flash('info', 'Item removed from your wishlist.');
    } else {
        $ins = $db->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
        $ins->execute([$userId, $pId]);
        set_flash('success', 'Product added to your wishlist!');
    }

    $referrer = $_SERVER['HTTP_REFERER'] ?? url('account/wishlist.php');
    redirect($referrer);
}

// Handle Move to Cart
if (isset($_GET['move_to_cart'])) {
    $pId = (int)$_GET['move_to_cart'];

    // Add to cart
    $chk = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $chk->execute([$userId, $pId]);
    $exist = $chk->fetch();

    if ($exist) {
        $db->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?")->execute([$exist['id']]);
    } else {
        $db->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)")->execute([$userId, $pId]);
    }

    // Remove from wishlist
    $del = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $del->execute([$userId, $pId]);

    set_flash('success', 'Item moved to your shopping cart!');
    redirect('cart/index.php');
}

// Handle Direct Remove
if (isset($_GET['remove'])) {
    $pId = (int)$_GET['remove'];
    $del = $db->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $del->execute([$userId, $pId]);
    set_flash('info', 'Item removed from your wishlist.');
    redirect('account/wishlist.php');
}

// Fetch Wishlist Items
$stmt = $db->prepare("
    SELECT w.id as wishlist_id, p.*, c.name as category_name
    FROM wishlist w
    JOIN products p ON w.product_id = p.id
    JOIN categories c ON p.category_id = c.id
    WHERE w.user_id = ?
    ORDER BY w.id DESC
");
$stmt->execute([$userId]);
$wishlistItems = $stmt->fetchAll();

$pageTitle = 'My Wishlist';

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item active" aria-current="page">My Wishlist</li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- Sidebar -->
    <div class="col-12 col-lg-3">
      <?php require_once __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="col-12 col-lg-9">
      <div class="card shadow-sm border mb-4">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
          <h5 class="fw-bold mb-0 text-dark">
            <i class="fa-solid fa-heart text-danger me-2"></i>My Wishlist (<?= count($wishlistItems) ?>)
          </h5>
        </div>
        <div class="card-body p-4">
          
          <?php if (empty($wishlistItems)): ?>
            <div class="p-5 text-center bg-light rounded border">
              <i class="fa-regular fa-heart fs-1 text-muted mb-3"></i>
              <h5 class="fw-bold">Your Wishlist is empty</h5>
              <p class="text-secondary mb-3">Save items that you like and want to buy later.</p>
              <a href="<?= url('products/index.php') ?>" class="btn btn-warning fw-bold px-4">Discover Products</a>
            </div>
          <?php else: ?>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-3">
              <?php foreach ($wishlistItems as $p): ?>
                <?php $dPct = calc_discount_pct($p['price'], $p['discount_price']); ?>
                <div class="col">
                  <div class="ks-product-card">
                    <?php if ($dPct > 0): ?>
                      <span class="ks-card-badge"><?= $dPct ?>% OFF</span>
                    <?php endif; ?>

                    <a href="<?= url('account/wishlist.php?remove=' . $p['id']) ?>" class="ks-wishlist-btn active" title="Remove from Wishlist">
                      <i class="fa-solid fa-trash-can text-danger"></i>
                    </a>

                    <a href="<?= url('products/detail.php?id=' . $p['id']) ?>" class="ks-product-img-wrap">
                      <img src="<?= upload_url('products', $p['featured_image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="ks-product-img">
                    </a>

                    <div class="ks-product-category"><?= htmlspecialchars($p['category_name']) ?></div>
                    <a href="<?= url('products/detail.php?id=' . $p['id']) ?>">
                      <h4 class="ks-product-title"><?= htmlspecialchars($p['name']) ?></h4>
                    </a>

                    <div class="ks-price-row">
                      <span class="ks-current-price"><?= format_price($p['discount_price'] ?? $p['price']) ?></span>
                      <?php if (!empty($p['discount_price'])): ?>
                        <span class="ks-original-price"><?= format_price($p['price']) ?></span>
                      <?php endif; ?>
                    </div>

                    <div class="ks-card-actions">
                      <?php if ($p['stock_quantity'] > 0): ?>
                        <a href="<?= url('account/wishlist.php?move_to_cart=' . $p['id']) ?>" class="btn btn-warning btn-sm w-100 fw-bold">
                          <i class="fa-solid fa-cart-shopping me-1"></i> Move to Cart
                        </a>
                      <?php else: ?>
                        <button class="btn btn-secondary btn-sm w-100" disabled>Out of Stock</button>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
