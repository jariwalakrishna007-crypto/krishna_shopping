<?php
/**
 * Krishna Shopping - My Orders
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$pageTitle = 'My Orders';
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

$statusFilter = sanitize($_GET['status'] ?? '');

$sql = "SELECT * FROM orders WHERE user_id = ?";
$params = [$userId];

if (!empty($statusFilter)) {
    $sql .= " AND order_status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item active" aria-current="page">My Orders</li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- Sidebar -->
    <div class="col-12 col-lg-3">
      <?php require_once __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="col-12 col-lg-9">
      
      <!-- Orders Header & Filters -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-box-archive text-primary me-2"></i>My Orders (<?= count($orders) ?>)</h4>
        
        <div class="btn-group btn-group-sm">
          <a href="<?= url('account/orders.php') ?>" class="btn btn-outline-secondary <?= empty($statusFilter) ? 'active' : '' ?>">All</a>
          <a href="<?= url('account/orders.php?status=Pending') ?>" class="btn btn-outline-secondary <?= $statusFilter === 'Pending' ? 'active' : '' ?>">Pending</a>
          <a href="<?= url('account/orders.php?status=Processing') ?>" class="btn btn-outline-secondary <?= $statusFilter === 'Processing' ? 'active' : '' ?>">Processing</a>
          <a href="<?= url('account/orders.php?status=Shipped') ?>" class="btn btn-outline-secondary <?= $statusFilter === 'Shipped' ? 'active' : '' ?>">Shipped</a>
          <a href="<?= url('account/orders.php?status=Delivered') ?>" class="btn btn-outline-secondary <?= $statusFilter === 'Delivered' ? 'active' : '' ?>">Delivered</a>
          <a href="<?= url('account/orders.php?status=Cancelled') ?>" class="btn btn-outline-secondary <?= $statusFilter === 'Cancelled' ? 'active' : '' ?>">Cancelled</a>
        </div>
      </div>

      <?php if (empty($orders)): ?>
        <div class="p-5 bg-white rounded shadow-sm text-center border">
          <i class="fa-solid fa-box-open fs-1 text-muted mb-3"></i>
          <h5>No orders found</h5>
          <p class="text-secondary mb-3">You haven't placed any orders matching this status yet.</p>
          <a href="<?= url('products/index.php') ?>" class="btn btn-warning fw-bold px-4">Start Shopping</a>
        </div>
      <?php else: ?>
        
        <div class="d-flex flex-column gap-3">
          <?php foreach ($orders as $order): ?>
            <?php
            // Fetch items for this order
            $iStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $iStmt->execute([$order['id']]);
            $items = $iStmt->fetchAll();

            $statusBadge = [
                'Pending' => 'bg-warning text-dark',
                'Processing' => 'bg-info text-dark',
                'Shipped' => 'bg-primary text-white',
                'Delivered' => 'bg-success text-white',
                'Cancelled' => 'bg-danger text-white'
            ][$order['order_status']] ?? 'bg-secondary';
            ?>
            
            <div class="card shadow-sm border">
              <!-- Order Card Header -->
              <div class="card-header bg-light py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                <div class="d-flex gap-4">
                  <div>
                    <span class="text-muted d-block">ORDER PLACED</span>
                    <span class="fw-bold text-dark"><?= date('d M Y', strtotime($order['created_at'])) ?></span>
                  </div>
                  <div>
                    <span class="text-muted d-block">TOTAL</span>
                    <span class="fw-bold text-dark"><?= format_price($order['grand_total']) ?></span>
                  </div>
                  <div class="d-none d-md-block">
                    <span class="text-muted d-block">SHIP TO</span>
                    <span class="fw-bold text-dark text-truncate d-inline-block" style="max-width: 140px;"><?= htmlspecialchars(explode('|', $order['address_snapshot'])[0]) ?></span>
                  </div>
                </div>
                <div class="text-end">
                  <span class="text-muted d-block">ORDER # <?= htmlspecialchars($order['order_number']) ?></span>
                  <div class="d-flex gap-2 justify-content-end mt-1">
                    <a href="<?= url('account/order-detail.php?id=' . $order['id']) ?>" class="text-primary fw-semibold">Order Details</a>
                    <span class="text-muted">|</span>
                    <a href="<?= url('orders/tracking.php?order=' . urlencode($order['order_number'])) ?>" class="text-primary fw-semibold">Track</a>
                  </div>
                </div>
              </div>

              <!-- Order Card Body -->
              <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <span class="badge <?= $statusBadge ?> px-3 py-2 fw-bold">
                    <i class="fa-solid fa-circle-dot me-1 small"></i> Status: <?= htmlspecialchars($order['order_status']) ?>
                  </span>
                  <span class="text-muted small">Payment: <strong><?= htmlspecialchars($order['payment_method']) ?></strong> (<?= htmlspecialchars($order['payment_status']) ?>)</span>
                </div>

                <!-- Items Loop -->
                <div class="d-flex flex-column gap-2">
                  <?php foreach ($items as $item): ?>
                    <div class="d-flex align-items-center gap-3 p-2 border rounded bg-white">
                      <img src="<?= upload_url('products', $item['product_image']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: contain;">
                      <div class="flex-grow-1 small">
                        <div class="fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></div>
                        <div class="text-muted">Qty: <?= $item['quantity'] ?> &times; <?= format_price($item['price']) ?></div>
                      </div>
                      <div class="fw-bold text-dark small text-end"><?= format_price($item['total_price']) ?></div>
                    </div>
                  <?php endforeach; ?>
                </div>

                <!-- Footer Actions -->
                <div class="d-flex justify-content-end gap-2 mt-3 pt-2 border-top">
                  <a href="<?= url('orders/tracking.php?order=' . urlencode($order['order_number'])) ?>" class="btn btn-outline-primary btn-sm">
                    <i class="fa-solid fa-location-dot me-1"></i> Track Package
                  </a>
                  <a href="<?= url('account/order-detail.php?id=' . $order['id']) ?>" class="btn btn-warning btn-sm fw-bold">
                    View Invoice & Details
                  </a>
                </div>

              </div>
            </div>

          <?php endforeach; ?>
        </div>

      <?php endif; ?>

    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
