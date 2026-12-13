<?php
/**
 * Krishna Shopping - Admin Topbar Component
 */
$admin = current_admin();
?>
<header class="admin-topbar">
  <div class="d-flex align-items-center gap-3">
    <button type="button" id="sidebarToggle" class="btn btn-outline-secondary btn-sm d-lg-none">
      <i class="fa-solid fa-bars"></i>
    </button>
    <div class="fw-bold fs-6 text-muted d-none d-sm-block">Store Management Portal</div>
  </div>

  <div class="d-flex align-items-center gap-3">
    <a href="<?= url() ?>" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
      <i class="fa-solid fa-store me-1"></i> View Live Site
    </a>

    <div class="dropdown">
      <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle text-dark" id="adminUserDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px;">
          <?= strtoupper(substr($admin['full_name'] ?? 'A', 0, 1)) ?>
        </div>
        <div class="d-none d-md-block text-start">
          <div class="fw-bold small lh-1"><?= htmlspecialchars($admin['full_name'] ?? 'Admin') ?></div>
          <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($admin['role'] ?? 'Administrator') ?></span>
        </div>
      </a>
      <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="adminUserDropdown">
        <li><a class="dropdown-item py-2" href="<?= url('admin/index.php') ?>"><i class="fa-solid fa-gauge me-2 text-primary"></i> Dashboard</a></li>
        <li><a class="dropdown-item py-2" href="<?= url('admin/reports.php') ?>"><i class="fa-solid fa-chart-line me-2 text-success"></i> Sales Reports</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item py-2 text-danger" href="<?= url('admin/logout.php') ?>"><i class="fa-solid fa-right-from-bracket me-2"></i> Log Out</a></li>
      </ul>
    </div>
  </div>
</header>
