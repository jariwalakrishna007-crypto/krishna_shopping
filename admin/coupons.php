<?php
/**
 * Krishna Shopping - Admin Coupons & Discounts Management
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Manage Coupons';
$db = Database::getConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    $del = $db->prepare("DELETE FROM coupons WHERE id = ?");
    $del->execute([$delId]);
    set_flash('success', 'Coupon deleted successfully.');
    redirect('admin/coupons.php');
}

// Handle Toggle
if (isset($_GET['toggle'])) {
    $tId = (int)$_GET['toggle'];
    $db->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([$tId]);
    set_flash('success', 'Coupon status updated.');
    redirect('admin/coupons.php');
}

// Handle Add / Edit Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim(sanitize($_POST['code'] ?? '')));
    $type = sanitize($_POST['discount_type'] ?? 'percentage');
    $val = (float)($_POST['discount_value'] ?? 0);
    $minOrder = (float)($_POST['min_order_amount'] ?? 0);
    $maxDisc = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $limit = (int)($_POST['usage_limit'] ?? 1000);
    $validFrom = !empty($_POST['valid_from']) ? $_POST['valid_from'] : date('Y-m-d');
    $validTo = !empty($_POST['valid_to']) ? $_POST['valid_to'] : '2030-12-31';

    if (empty($code) || $val <= 0) {
        set_flash('danger', 'Please enter a valid coupon code and discount value.');
    } else {
        $chk = $db->prepare("SELECT id FROM coupons WHERE code = ?");
        $chk->execute([$code]);
        if ($chk->fetch()) {
            set_flash('danger', 'A coupon with code "' . htmlspecialchars($code) . '" already exists.');
        } else {
            $stmt = $db->prepare("
                INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, valid_from, valid_to, usage_limit, is_active)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$code, $type, $val, $minOrder, $maxDisc, $validFrom, $validTo, $limit]);
            set_flash('success', 'Coupon code "' . htmlspecialchars($code) . '" created successfully.');
            redirect('admin/coupons.php');
        }
    }
}

// Fetch all coupons
$coupons = $db->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Promotional Coupons & Discounts</h1>
    <span class="text-muted small">Create and manage marketing promo vouchers for your shoppers</span>
  </div>
</div>

<div class="row g-4">
  
  <!-- Left Column: Add Coupon Form -->
  <div class="col-12 col-lg-4">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-plus-circle me-2 text-primary"></i>Create New Coupon</h5>
      </div>
      <div class="admin-card-body">
        <form action="<?= url('admin/coupons.php') ?>" method="POST">
          <div class="mb-3">
            <label class="form-label small fw-bold">Coupon Code *</label>
            <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. KRISHNA25" required>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Discount Type *</label>
              <select name="discount_type" class="form-select form-select-sm" required>
                <option value="percentage">Percentage (%)</option>
                <option value="fixed">Fixed Amount (₹)</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Discount Value *</label>
              <input type="number" step="0.01" name="discount_value" class="form-control form-control-sm" placeholder="e.g. 15 or 100" required>
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Min Order ₹</label>
              <input type="number" step="0.01" name="min_order_amount" class="form-control form-control-sm" placeholder="e.g. 499" value="0">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Max Cap ₹</label>
              <input type="number" step="0.01" name="max_discount" class="form-control form-control-sm" placeholder="Optional">
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-bold">Valid From</label>
              <input type="date" name="valid_from" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-6">
              <label class="form-label small fw-bold">Valid Until</label>
              <input type="date" name="valid_to" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+1 year')) ?>">
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label small fw-bold">Max Uses Limit</label>
            <input type="number" name="usage_limit" class="form-control form-control-sm" value="500">
          </div>

          <button type="submit" class="btn btn-primary w-100 fw-bold">
            <i class="fa-solid fa-ticket me-1"></i> Save Coupon Code
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- Right Column: Coupons List -->
  <div class="col-12 col-lg-8">
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title">Existing Coupons (<?= count($coupons) ?>)</h5>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th>Code</th>
                <th>Discount</th>
                <th>Min Order</th>
                <th>Max Cap</th>
                <th class="text-center">Times Used</th>
                <th>Status</th>
                <th class="text-end" style="width: 100px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($coupons)): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">No coupons created yet.</td></tr>
              <?php else: ?>
                <?php foreach ($coupons as $cp): ?>
                  <tr>
                    <td>
                      <span class="badge bg-dark px-2 py-1 font-monospace fs-6"><?= htmlspecialchars($cp['code']) ?></span>
                    </td>
                    <td>
                      <strong><?= $cp['discount_type'] === 'percentage' ? $cp['discount_value'] . '%' : format_price($cp['discount_value']) ?></strong>
                    </td>
                    <td><?= format_price($cp['min_order_amount']) ?></td>
                    <td><?= $cp['max_discount'] ? format_price($cp['max_discount']) : 'No Cap' ?></td>
                    <td class="text-center">
                      <span class="badge bg-light text-dark border"><?= $cp['times_used'] ?> / <?= $cp['usage_limit'] ?></span>
                    </td>
                    <td>
                      <a href="<?= url('admin/coupons.php?toggle=' . $cp['id']) ?>" class="badge <?= $cp['is_active'] ? 'bg-success' : 'bg-secondary' ?> text-decoration-none">
                        <?= $cp['is_active'] ? 'Active' : 'Inactive' ?>
                      </a>
                    </td>
                    <td class="text-end">
                      <a href="<?= url('admin/coupons.php?delete=' . $cp['id']) ?>" class="btn btn-outline-danger btn-sm btn-confirm-delete" title="Delete">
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
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
