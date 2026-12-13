<?php
/**
 * Krishna Shopping - Order Tracking Page
 */
require_once dirname(__DIR__) . '/config/app.php';

$pageTitle = 'Track Your Order';
$orderNumber = sanitize($_GET['order'] ?? '');
$db = Database::getConnection();
$order = null;
$orderItems = [];

if (!empty($orderNumber)) {
    $stmt = $db->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();

    if ($order) {
        $iStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $iStmt->execute([$order['id']]);
        $orderItems = $iStmt->fetchAll();
    } else {
        set_flash('danger', 'Order number "' . htmlspecialchars($orderNumber) . '" was not found.');
    }
}

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Track Order</li>
    </ol>
  </nav>

  <!-- Search Card -->
  <div class="card shadow-sm border p-4 bg-white mb-4">
    <div class="row align-items-center g-3">
      <div class="col-12 col-md-6">
        <h1 class="fs-4 fw-bold mb-1"><i class="fa-solid fa-location-dot text-primary me-2"></i>Live Order Tracking</h1>
        <p class="text-muted small mb-0">Enter your Krishna Shopping Order Number to see real-time fulfillment status.</p>
      </div>
      <div class="col-12 col-md-6">
        <form action="<?= url('orders/tracking.php') ?>" method="GET" class="d-flex gap-2">
          <input type="text" name="order" class="form-control text-uppercase" placeholder="e.g. ORD-20261121-XXXX" value="<?= htmlspecialchars($orderNumber) ?>" required>
          <button type="submit" class="btn btn-warning fw-bold px-4 text-nowrap">Track</button>
        </form>
      </div>
    </div>
  </div>

  <?php if ($order): ?>
    
    <!-- Tracking Timeline Card -->
    <div class="card shadow-sm border p-4 bg-white mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
        <div>
          <span class="text-muted small">Tracking Order:</span>
          <span class="fw-bold fs-5 text-dark ms-1"><?= htmlspecialchars($order['order_number']) ?></span>
        </div>
        <div>
          <span class="badge bg-secondary p-2 me-2">Placed: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span>
          <?php
          $statusClasses = [
              'Pending' => 'bg-warning text-dark',
              'Processing' => 'bg-info text-dark',
              'Shipped' => 'bg-primary text-white',
              'Delivered' => 'bg-success text-white',
              'Cancelled' => 'bg-danger text-white'
          ];
          $currentStatus = $order['order_status'];
          $badgeClass = $statusClasses[$currentStatus] ?? 'bg-secondary';
          ?>
          <span class="badge <?= $badgeClass ?> p-2 fs-6 fw-bold"><?= htmlspecialchars($currentStatus) ?></span>
        </div>
      </div>

      <!-- Visual Step Tracker -->
      <?php if ($currentStatus === 'Cancelled'): ?>
        <div class="alert alert-danger d-flex align-items-center mb-4">
          <i class="fa-solid fa-ban fs-3 me-3"></i>
          <div>
            <h5 class="fw-bold mb-1">Order Cancelled</h5>
            <p class="mb-0 small">This order was cancelled. Any authorized online payments are initiated for automated refund to your source account.</p>
          </div>
        </div>
      <?php else: ?>
        
        <?php
        $stepIndex = 1;
        if ($currentStatus === 'Processing') $stepIndex = 2;
        elseif ($currentStatus === 'Shipped') $stepIndex = 3;
        elseif ($currentStatus === 'Delivered') $stepIndex = 4;
        ?>

        <div class="ks-tracking-timeline mb-5">
          <!-- Step 1 -->
          <div class="ks-track-step <?= $stepIndex >= 1 ? ($stepIndex > 1 ? 'completed' : 'active') : '' ?>">
            <div class="ks-track-dot">
              <i class="fa-solid <?= $stepIndex > 1 ? 'fa-check' : 'fa-receipt' ?>"></i>
            </div>
            <div class="ks-track-label">Order Placed</div>
            <div class="small text-muted"><?= date('d M', strtotime($order['created_at'])) ?></div>
          </div>

          <!-- Step 2 -->
          <div class="ks-track-step <?= $stepIndex >= 2 ? ($stepIndex > 2 ? 'completed' : 'active') : '' ?>">
            <div class="ks-track-dot">
              <i class="fa-solid <?= $stepIndex > 2 ? 'fa-check' : 'fa-box' ?>"></i>
            </div>
            <div class="ks-track-label">Processing</div>
            <div class="small text-muted">Warehouse Packed</div>
          </div>

          <!-- Step 3 -->
          <div class="ks-track-step <?= $stepIndex >= 3 ? ($stepIndex > 3 ? 'completed' : 'active') : '' ?>">
            <div class="ks-track-dot">
              <i class="fa-solid <?= $stepIndex > 3 ? 'fa-check' : 'fa-truck-fast' ?>"></i>
            </div>
            <div class="ks-track-label">Shipped</div>
            <div class="small text-muted">In Transit</div>
          </div>

          <!-- Step 4 -->
          <div class="ks-track-step <?= $stepIndex >= 4 ? 'completed' : '' ?>">
            <div class="ks-track-dot">
              <i class="fa-solid fa-house-chimney"></i>
            </div>
            <div class="ks-track-label">Delivered</div>
            <div class="small text-muted"><?= $stepIndex >= 4 ? 'Completed' : 'Expected 3-5 days' ?></div>
          </div>
        </div>

      <?php endif; ?>

      <!-- Order Details Grid -->
      <div class="row g-4 pt-3 border-top">
        <div class="col-12 col-md-6">
          <h6 class="fw-bold small text-muted text-uppercase mb-2">Delivery Address</h6>
          <div class="p-3 bg-light rounded border small">
            <?= nl2br(htmlspecialchars($order['address_snapshot'])) ?>
          </div>
        </div>
        <div class="col-12 col-md-6">
          <h6 class="fw-bold small text-muted text-uppercase mb-2">Payment Details</h6>
          <div class="p-3 bg-light rounded border small">
            <div><strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
            <div><strong>Payment Status:</strong> <?= htmlspecialchars($order['payment_status']) ?></div>
            <div><strong>Grand Total:</strong> <span class="fw-bold text-primary"><?= format_price($order['grand_total']) ?></span></div>
          </div>
        </div>
      </div>

      <!-- Items List -->
      <h6 class="fw-bold small text-muted text-uppercase mt-4 mb-3">Items in this Package</h6>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($orderItems as $item): ?>
          <div class="d-flex align-items-center gap-3 p-2 bg-light rounded border">
            <img src="<?= upload_url('products', $item['product_image']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: contain;">
            <div class="flex-grow-1 small">
              <div class="fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></div>
              <div class="text-muted">Quantity: <?= $item['quantity'] ?> &times; <?= format_price($item['price']) ?></div>
            </div>
            <div class="fw-bold text-dark small text-end"><?= format_price($item['total_price']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>

  <?php endif; ?>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
