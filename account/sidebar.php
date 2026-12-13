<?php
/**
 * Customer Account Sidebar Component
 */
$currentUser = current_user();
$activePage = basename($_SERVER['PHP_SELF'], '.php');
?>
<div class="ks-account-sidebar">
  <div class="ks-account-header">
    <div class="d-flex align-items-center gap-3">
      <div class="rounded-circle bg-white text-primary d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 52px; height: 52px;">
        <?= strtoupper(substr($currentUser['name'] ?? 'U', 0, 1)) ?>
      </div>
      <div>
        <div class="small opacity-75">Hello,</div>
        <div class="fw-bold fs-6"><?= htmlspecialchars($currentUser['name'] ?? '') ?></div>
      </div>
    </div>
  </div>

  <ul class="ks-account-menu">
    <li>
      <a href="<?= url('account/profile.php') ?>" class="<?= $activePage === 'profile' ? 'active' : '' ?>">
        <i class="fa-regular fa-id-card"></i> My Profile
      </a>
    </li>
    <li>
      <a href="<?= url('account/orders.php') ?>" class="<?= in_array($activePage, ['orders', 'order-detail']) ? 'active' : '' ?>">
        <i class="fa-solid fa-box-archive"></i> My Orders
      </a>
    </li>
    <li>
      <a href="<?= url('account/wishlist.php') ?>" class="<?= $activePage === 'wishlist' ? 'active' : '' ?>">
        <i class="fa-regular fa-heart"></i> My Wishlist
      </a>
    </li>
    <li>
      <a href="<?= url('account/addresses.php') ?>" class="<?= $activePage === 'addresses' ? 'active' : '' ?>">
        <i class="fa-solid fa-map-location-dot"></i> Saved Addresses
      </a>
    </li>
    <li>
      <a href="<?= url('account/change-password.php') ?>" class="<?= $activePage === 'change-password' ? 'active' : '' ?>">
        <i class="fa-solid fa-key"></i> Change Password
      </a>
    </li>
    <li>
      <a href="<?= url('logout.php') ?>" class="text-danger">
        <i class="fa-solid fa-right-from-bracket"></i> Sign Out
      </a>
    </li>
  </ul>
</div>
