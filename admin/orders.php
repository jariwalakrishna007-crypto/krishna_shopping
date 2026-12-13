<?php
/**
 * Krishna Shopping - Admin Orders List
 */
require_once dirname(__DIR__) . '/config/app.php';

$adminTitle = 'Manage Orders';
$db = Database::getConnection();

$statusFilter = sanitize($_GET['status'] ?? '');
$search = sanitize($_GET['q'] ?? '');

$sql = "
    SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE 1=1
";
$params = [];

if (!empty($statusFilter)) {
    $sql .= " AND o.order_status = ?";
    $params[] = $statusFilter;
}

if (!empty($search)) {
    $sql .= " AND (o.order_number LIKE ? OR u.name LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Customer Orders</h1>
    <span class="text-muted small">Monitor, track and fulfill orders placed across your store</span>
  </div>
</div>

<!-- Filters Card -->
<div class="card shadow-sm border mb-4">
  <div class="card-body p-3">
    <form action="<?= url('admin/orders.php') ?>" method="GET" class="row g-2 align-items-center">
      <div class="col-12 col-md-5">
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Search by Order # or Customer..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <div class="col-12 col-md-4">
        <select name="status" class="form-select form-select-sm">
          <option value="">All Statuses</option>
          <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : '' ?>>Pending</option>
          <option value="Processing" <?= $statusFilter === 'Processing' ? 'selected' : '' ?>>Processing</option>
          <option value="Shipped" <?= $statusFilter === 'Shipped' ? 'selected' : '' ?>>Shipped</option>
          <option value="Delivered" <?= $statusFilter === 'Delivered' ? 'selected' : '' ?>>Delivered</option>
          <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
        </select>
      </div>
      <div class="col-12 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-dark btn-sm flex-grow-1">Filter</button>
        <?php if (!empty($search) || !empty($statusFilter)): ?>
          <a href="<?= url('admin/orders.php') ?>" class="btn btn-outline-secondary btn-sm">Reset</a>
        <?php endif; ?>
      </div>
    </form>
  </div>
</div>

<!-- Orders Table -->
<div class="admin-card">
  <div class="admin-card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
          <tr>
            <th>Order Number</th>
            <th>Customer</th>
            <th>Order Date</th>
            <th>Amount</th>
            <th>Payment</th>
            <th>Fulfillment Status</th>
            <th class="text-end" style="width: 100px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($orders)): ?>
            <tr><td colspan="7" class="text-center py-4 text-muted">No orders match the selected criteria.</td></tr>
          <?php else: ?>
            <?php foreach ($orders as $ord): ?>
              <?php
              $badgeCls = [
                  'Pending' => 'badge-pending',
                  'Processing' => 'badge-processing',
                  'Shipped' => 'badge-shipped',
                  'Delivered' => 'badge-delivered',
                  'Cancelled' => 'badge-cancelled'
              ][$ord['order_status']] ?? 'bg-secondary';
              ?>
              <tr>
                <td>
                  <a href="<?= url('admin/order-detail.php?id=' . $ord['id']) ?>" class="fw-bold text-primary">
                    <?= htmlspecialchars($ord['order_number']) ?>
                  </a>
                </td>
                <td>
                  <div class="fw-semibold text-dark"><?= htmlspecialchars($ord['customer_name'] ?? 'Guest') ?></div>
                  <span class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($ord['customer_email'] ?? '') ?></span>
                </td>
                <td class="text-muted"><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                <td class="fw-bold text-dark"><?= format_price($ord['grand_total']) ?></td>
                <td>
                  <div><span class="badge bg-light text-dark border"><?= htmlspecialchars($ord['payment_method']) ?></span></div>
                  <span class="badge bg-<?= $ord['payment_status'] === 'Paid' ? 'success' : 'warning text-dark' ?> mt-1" style="font-size: 0.7rem;"><?= htmlspecialchars($ord['payment_status']) ?></span>
                </td>
                <td>
                  <span class="badge-status <?= $badgeCls ?>"><?= htmlspecialchars($ord['order_status']) ?></span>
                </td>
                <td class="text-end">
                  <a href="<?= url('admin/order-detail.php?id=' . $ord['id']) ?>" class="btn btn-outline-primary btn-sm" title="View & Manage Order">
                    <i class="fa-regular fa-eye"></i> Manage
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
