<?php
/**
 * Krishna Shopping - Admin Reviews Moderation
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Moderate Reviews';
$db = Database::getConnection();

// Handle Status Change
if (isset($_GET['status']) && isset($_GET['id'])) {
    $rId = (int)$_GET['id'];
    $newStatus = sanitize($_GET['status']);
    if (in_array($newStatus, ['approved', 'rejected', 'pending'])) {
        $db->prepare("UPDATE reviews SET status = ? WHERE id = ?")->execute([$newStatus, $rId]);
        set_flash('success', 'Review status set to ' . $newStatus . '.');
    }
    redirect('admin/reviews.php');
}

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $db->prepare("DELETE FROM reviews WHERE id = ?")->execute([$delId]);
    set_flash('success', 'Review deleted.');
    redirect('admin/reviews.php');
}

// Fetch Reviews
$reviews = $db->query("
    SELECT r.*, p.name as product_name, p.featured_image, u.name as reviewer_name, u.email as reviewer_email
    FROM reviews r
    JOIN products p ON r.product_id = p.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Customer Reviews Moderation</h1>
    <span class="text-muted small">Manage and review feedback submitted by buyers</span>
  </div>
</div>

<div class="admin-card">
  <div class="admin-card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Product</th>
            <th>Reviewer</th>
            <th class="text-center" style="width: 120px;">Rating</th>
            <th>Review Comment</th>
            <th>Date</th>
            <th>Status</th>
            <th class="text-end" style="width: 140px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($reviews)): ?>
            <tr><td colspan="7" class="text-center py-4 text-muted">No reviews submitted yet.</td></tr>
          <?php else: ?>
            <?php foreach ($reviews as $rev): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2" style="max-width: 220px;">
                    <img src="<?= upload_url('products', $rev['featured_image']) ?>" class="rounded border" style="width: 36px; height: 36px; object-fit: contain;">
                    <a href="<?= url('products/detail.php?id=' . $rev['product_id']) ?>" target="_blank" class="fw-bold text-dark text-truncate" title="<?= htmlspecialchars($rev['product_name']) ?>">
                      <?= htmlspecialchars($rev['product_name']) ?>
                    </a>
                  </div>
                </td>
                <td>
                  <div class="fw-semibold text-dark"><?= htmlspecialchars($rev['reviewer_name']) ?></div>
                  <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($rev['reviewer_email']) ?></span>
                </td>
                <td class="text-center">
                  <div class="text-warning small">
                    <?php
                    for ($i = 1; $i <= 5; $i++) {
                        echo $i <= $rev['rating'] ? '<i class="fa-solid fa-star"></i>' : '<i class="fa-regular fa-star"></i>';
                    }
                    ?>
                  </div>
                  <span class="fw-bold"><?= $rev['rating'] ?>/5</span>
                </td>
                <td>
                  <div class="fw-bold text-dark"><?= htmlspecialchars($rev['title'] ?? '') ?></div>
                  <p class="text-secondary mb-0 small" style="max-width: 300px;"><?= htmlspecialchars($rev['comment']) ?></p>
                </td>
                <td class="text-muted"><?= date('d M Y', strtotime($rev['created_at'])) ?></td>
                <td>
                  <span class="badge bg-<?= $rev['status'] === 'approved' ? 'success' : ($rev['status'] === 'rejected' ? 'danger' : 'warning text-dark') ?>">
                    <?= ucfirst($rev['status']) ?>
                  </span>
                </td>
                <td class="text-end">
                  <?php if ($rev['status'] !== 'approved'): ?>
                    <a href="<?= url('admin/reviews.php?status=approved&id=' . $rev['id']) ?>" class="btn btn-outline-success btn-sm" title="Approve">
                      <i class="fa-solid fa-check"></i>
                    </a>
                  <?php endif; ?>
                  <?php if ($rev['status'] !== 'rejected'): ?>
                    <a href="<?= url('admin/reviews.php?status=rejected&id=' . $rev['id']) ?>" class="btn btn-outline-warning btn-sm" title="Reject">
                      <i class="fa-solid fa-ban"></i>
                    </a>
                  <?php endif; ?>
                  <a href="<?= url('admin/reviews.php?delete=' . $rev['id']) ?>" class="btn btn-outline-danger btn-sm btn-confirm-delete" title="Delete">
                    <i class="fa-regular fa-trash-can"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
