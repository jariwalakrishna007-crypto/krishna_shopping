<?php
/**
 * Global Navigation Component (Amazon & Flipkart Inspired)
 */
$db = Database::getConnection();
$catStmt = $db->query("SELECT id, name, slug, icon FROM categories WHERE is_featured = 1 ORDER BY id ASC LIMIT 10");
$navCategories = $catStmt->fetchAll();

$cartCount = get_cart_count();
$wishlistCount = get_wishlist_count();
$user = current_user();
$searchQuery = sanitize($_GET['q'] ?? '');
$selectedCategory = sanitize($_GET['category'] ?? '');
?>

<!-- Top Utility Bar -->
<div class="ks-top-bar">
  <div class="container-fluid px-lg-4 d-flex justify-content-between align-items-center">
    <div class="d-none d-md-flex align-items-center gap-3">
      <span><i class="fa-solid fa-truck-fast text-warning me-1"></i> Free Express Delivery on orders over ₹499</span>
      <span><i class="fa-solid fa-shield-halved text-success me-1"></i> 100% Secure Payments</span>
    </div>
    <div class="d-flex align-items-center gap-3 ms-auto">
      <a href="<?= url('orders/tracking.php') ?>"><i class="fa-solid fa-location-dot me-1"></i> Track Order</a>
      <span class="text-secondary">|</span>
      <a href="<?= url('admin/login.php') ?>" class="text-warning"><i class="fa-solid fa-lock me-1"></i> Admin Portal</a>
    </div>
  </div>
</div>

<!-- Main Amazon/Flipkart Header -->
<header class="ks-main-header">
  <div class="container-fluid px-lg-4">
    <div class="row align-items-center g-2 g-md-3">
      
      <!-- Brand Logo -->
      <div class="col-6 col-md-3 col-lg-2">
        <a href="<?= url() ?>" class="d-flex align-items-center">
          <img src="<?= asset('images/logo.svg') ?>" alt="<?= APP_NAME ?>" class="ks-brand-logo">
        </a>
      </div>

      <!-- Search Bar -->
      <div class="col-12 col-md-5 col-lg-6 order-3 order-md-2">
        <form action="<?= url('search.php') ?>" method="GET" class="ks-search-group">
          <select name="category" class="ks-search-category d-none d-sm-block">
            <option value="">All Categories</option>
            <?php foreach ($navCategories as $cat): ?>
              <option value="<?= htmlspecialchars($cat['slug']) ?>" <?= $selectedCategory === $cat['slug'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($cat['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <input type="text" name="q" class="ks-search-input" placeholder="Search for products, brands and more..." value="<?= htmlspecialchars($searchQuery) ?>" required autocomplete="off">
          <button type="submit" class="ks-search-btn" aria-label="Search">
            <i class="fa-solid fa-magnifying-glass"></i>
          </button>
        </form>
      </div>

      <!-- Right Nav Icons -->
      <div class="col-6 col-md-4 col-lg-4 order-2 order-md-3 d-flex align-items-center justify-content-end gap-1 gap-md-2">
        
        <!-- Account Dropdown -->
        <div class="dropdown">
          <a href="#" class="ks-header-link dropdown-toggle" id="accountDropdown" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fa-regular fa-user fs-5 text-warning"></i>
            <div class="d-none d-lg-block text-start">
              <div class="ks-header-subtext">Hello, <?= $user ? htmlspecialchars(explode(' ', $user['name'])[0]) : 'Sign In' ?></div>
              <div class="ks-header-maintext">Account & Lists</div>
            </div>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow-lg py-2" aria-labelledby="accountDropdown" style="min-width: 220px;">
            <?php if ($user): ?>
              <li class="px-3 py-2 border-bottom">
                <div class="fw-bold text-dark"><?= htmlspecialchars($user['name']) ?></div>
                <div class="small text-muted text-truncate"><?= htmlspecialchars($user['email']) ?></div>
              </li>
              <li><a class="dropdown-item py-2" href="<?= url('account/profile.php') ?>"><i class="fa-regular fa-id-card me-2 text-primary"></i> My Profile</a></li>
              <li><a class="dropdown-item py-2" href="<?= url('account/orders.php') ?>"><i class="fa-solid fa-box-archive me-2 text-primary"></i> My Orders</a></li>
              <li><a class="dropdown-item py-2" href="<?= url('account/wishlist.php') ?>"><i class="fa-regular fa-heart me-2 text-danger"></i> My Wishlist</a></li>
              <li><a class="dropdown-item py-2" href="<?= url('account/addresses.php') ?>"><i class="fa-solid fa-map-location-dot me-2 text-success"></i> Saved Addresses</a></li>
              <li><a class="dropdown-item py-2" href="<?= url('account/change-password.php') ?>"><i class="fa-solid fa-key me-2 text-secondary"></i> Change Password</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item py-2 text-danger" href="<?= url('logout.php') ?>"><i class="fa-solid fa-right-from-bracket me-2"></i> Sign Out</a></li>
            <?php else: ?>
              <li class="p-3 text-center border-bottom">
                <a href="<?= url('login.php') ?>" class="btn btn-warning w-100 fw-bold mb-2">Sign In</a>
                <div class="small text-muted">New customer? <a href="<?= url('register.php') ?>" class="text-primary fw-semibold">Start here.</a></div>
              </li>
              <li><a class="dropdown-item py-2" href="<?= url('account/orders.php') ?>"><i class="fa-solid fa-box-archive me-2 text-muted"></i> Your Orders</a></li>
              <li><a class="dropdown-item py-2" href="<?= url('account/wishlist.php') ?>"><i class="fa-regular fa-heart me-2 text-muted"></i> Your Wishlist</a></li>
            <?php endif; ?>
          </ul>
        </div>

        <!-- Returns & Orders (Visible on lg) -->
        <a href="<?= url('account/orders.php') ?>" class="ks-header-link d-none d-lg-flex">
          <div class="text-start">
            <div class="ks-header-subtext">Returns</div>
            <div class="ks-header-maintext">& Orders</div>
          </div>
        </a>

        <!-- Wishlist -->
        <a href="<?= url('account/wishlist.php') ?>" class="ks-header-link position-relative" title="Wishlist">
          <i class="fa-regular fa-heart fs-5"></i>
          <span class="d-none d-xl-inline ks-header-maintext ms-1">Wishlist</span>
          <?php if ($wishlistCount > 0): ?>
            <span class="ks-cart-badge"><?= $wishlistCount ?></span>
          <?php endif; ?>
        </a>

        <!-- Shopping Cart -->
        <a href="<?= url('cart/index.php') ?>" class="ks-header-link position-relative" title="Cart">
          <i class="fa-solid fa-cart-shopping fs-5 text-warning"></i>
          <span class="d-none d-md-inline ks-header-maintext ms-1">Cart</span>
          <span class="ks-cart-badge"><?= $cartCount ?></span>
        </a>

      </div>
    </div>
  </div>
</header>

<!-- Category Sub-Navigation Bar -->
<nav class="ks-sub-nav">
  <div class="container-fluid px-lg-4 d-flex align-items-center gap-1">
    <a href="<?= url('products/index.php') ?>" class="ks-sub-link fw-bold">
      <i class="fa-solid fa-bars me-1"></i> All Products
    </a>
    <a href="<?= url('products/index.php?filter=deals') ?>" class="ks-sub-link text-warning">
      <i class="fa-solid fa-fire me-1"></i> Today's Deals
    </a>
    <?php foreach ($navCategories as $cat): ?>
      <a href="<?= url('products/index.php?category=' . urlencode($cat['slug'])) ?>" class="ks-sub-link <?= $selectedCategory === $cat['slug'] ? 'active' : '' ?>">
        <i class="fa-solid <?= htmlspecialchars($cat['icon']) ?> me-1"></i> <?= htmlspecialchars($cat['name']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</nav>
