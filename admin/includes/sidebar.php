<?php
/**
 * Krishna Shopping - Admin Sidebar Component
 */
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<aside class="admin-sidebar">
  <a href="<?= url('admin/index.php') ?>" class="admin-brand">
    <i class="fa-solid fa-cube text-warning fs-4"></i>
    <span>Krishna <span class="text-warning">Admin</span></span>
  </a>

  <ul class="admin-nav">
    <li class="admin-nav-item">
      <a href="<?= url('admin/index.php') ?>" class="admin-nav-link <?= $currentPage === 'index' ? 'active' : '' ?>">
        <i class="fa-solid fa-gauge-high"></i> Dashboard
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/products.php') ?>" class="admin-nav-link <?= in_array($currentPage, ['products', 'product-add', 'product-edit']) ? 'active' : '' ?>">
        <i class="fa-solid fa-boxes-stacked"></i> Products Catalog
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/categories.php') ?>" class="admin-nav-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
        <i class="fa-solid fa-tags"></i> Categories
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/orders.php') ?>" class="admin-nav-link <?= in_array($currentPage, ['orders', 'order-detail']) ? 'active' : '' ?>">
        <i class="fa-solid fa-cart-shopping"></i> Orders & Status
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/customers.php') ?>" class="admin-nav-link <?= $currentPage === 'customers' ? 'active' : '' ?>">
        <i class="fa-solid fa-users"></i> Customers
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/coupons.php') ?>" class="admin-nav-link <?= $currentPage === 'coupons' ? 'active' : '' ?>">
        <i class="fa-solid fa-ticket"></i> Coupons & Discounts
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/reviews.php') ?>" class="admin-nav-link <?= $currentPage === 'reviews' ? 'active' : '' ?>">
        <i class="fa-solid fa-star"></i> Reviews Moderation
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/reports.php') ?>" class="admin-nav-link <?= $currentPage === 'reports' ? 'active' : '' ?>">
        <i class="fa-solid fa-chart-line"></i> Sales Reports
      </a>
    </li>

    <li class="admin-nav-item mt-4 pt-3 border-top border-secondary border-opacity-25">
      <a href="<?= url() ?>" target="_blank" class="admin-nav-link text-warning">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> View Storefront
      </a>
    </li>

    <li class="admin-nav-item">
      <a href="<?= url('admin/logout.php') ?>" class="admin-nav-link text-danger">
        <i class="fa-solid fa-power-off"></i> Logout
      </a>
    </li>
  </ul>
</aside>
