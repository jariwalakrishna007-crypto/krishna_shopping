<?php
/**
 * Global Flash Alerts Component
 */
$flash = get_flash();
if ($flash):
?>
<div class="container mt-3">
  <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show d-flex align-items-center shadow-sm" role="alert">
    <?php if ($flash['type'] === 'success'): ?>
      <i class="fa-solid fa-circle-check fs-5 me-2"></i>
    <?php elseif ($flash['type'] === 'danger'): ?>
      <i class="fa-solid fa-circle-exclamation fs-5 me-2"></i>
    <?php elseif ($flash['type'] === 'warning'): ?>
      <i class="fa-solid fa-triangle-exclamation fs-5 me-2"></i>
    <?php else: ?>
      <i class="fa-solid fa-circle-info fs-5 me-2"></i>
    <?php endif; ?>
    <div><?= htmlspecialchars($flash['message']) ?></div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
</div>
<?php endif; ?>
