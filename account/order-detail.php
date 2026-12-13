<?php
/**
 * Krishna Shopping - Customer Order Details
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Fetch Order
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Order not found.');
    redirect('account/orders.php');
}

$pageTitle = 'Order ' . $order['order_number'];

// Fetch Items
$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();

// Fetch Payment Details
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
$payStmt->execute([$orderId]);
$payment = $payStmt->fetch();

$statusBadge = [
    'Pending' => 'bg-warning text-dark',
    'Processing' => 'bg-info text-dark',
    'Shipped' => 'bg-primary text-white',
    'Delivered' => 'bg-success text-white',
    'Cancelled' => 'bg-danger text-white'
][$order['order_status']] ?? 'bg-secondary';

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/profile.php') ?>">Account</a></li>
      <li class="breadcrumb-item"><a href="<?= url('account/orders.php') ?>">My Orders</a></li>
      <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($order['order_number']) ?></li>
    </ol>
  </nav>

  <div class="row g-4">
    <!-- Sidebar -->
    <div class="col-12 col-lg-3">
      <?php require_once __DIR__ . '/sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="col-12 col-lg-9">
      
      <!-- Top Title & Action Bar -->
      <div class="card shadow-sm border p-4 bg-white mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
          <div>
            <h1 class="fs-4 fw-bold mb-1">Order # <?= htmlspecialchars($order['order_number']) ?></h1>
            <div class="small text-muted">
              Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge <?= $statusBadge ?> px-3 py-2 fw-bold fs-6"><?= htmlspecialchars($order['order_status']) ?></span>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print();">
              <i class="fa-solid fa-print me-1"></i> Print Invoice
            </button>
          </div>
        </div>

        <!-- Tracking Visualizer -->
        <?php if ($order['order_status'] === 'Cancelled'): ?>
          <div class="alert alert-danger mb-4">
            <i class="fa-solid fa-ban me-2"></i> <strong>This order was cancelled.</strong> Any payment deducted has been initiated for refund.
          </div>
        <?php else: ?>
          <?php
          $stepIndex = 1;
          if ($order['order_status'] === 'Processing') $stepIndex = 2;
          elseif ($order['order_status'] === 'Shipped') $stepIndex = 3;
          elseif ($order['order_status'] === 'Delivered') $stepIndex = 4;
          ?>
          <div class="ks-tracking-timeline mb-4">
            <div class="ks-track-step <?= $stepIndex >= 1 ? ($stepIndex > 1 ? 'completed' : 'active') : '' ?>">
              <div class="ks-track-dot"><i class="fa-solid fa-receipt"></i></div>
              <div class="ks-track-label">Ordered</div>
            </div>
            <div class="ks-track-step <?= $stepIndex >= 2 ? ($stepIndex > 2 ? 'completed' : 'active') : '' ?>">
              <div class="ks-track-dot"><i class="fa-solid fa-box"></i></div>
              <div class="ks-track-label">Processing</div>
            </div>
            <div class="ks-track-step <?= $stepIndex >= 3 ? ($stepIndex > 3 ? 'completed' : 'active') : '' ?>">
              <div class="ks-track-dot"><i class="fa-solid fa-truck-fast"></i></div>
              <div class="ks-track-label">Shipped</div>
            </div>
            <div class="ks-track-step <?= $stepIndex >= 4 ? 'completed' : '' ?>">
              <div class="ks-track-dot"><i class="fa-solid fa-house-chimney"></i></div>
              <div class="ks-track-label">Delivered</div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Address and Payment Meta -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-6">
            <div class="p-3 bg-light rounded border h-100 small">
              <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-location-dot text-primary me-2"></i>Shipping Address</h6>
              <?= nl2br(htmlspecialchars($order['address_snapshot'])) ?>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <div class="p-3 bg-light rounded border h-100 small">
              <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-credit-card text-success me-2"></i>Payment Information</h6>
              <div><strong>Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
              <div><strong>Status:</strong> <span class="badge bg-<?= $order['payment_status'] === 'Paid' ? 'success' : 'warning text-dark' ?>"><?= htmlspecialchars($order['payment_status']) ?></span></div>
              <?php if ($payment): ?>
                <div><strong>Transaction:</strong> <?= htmlspecialchars($payment['transaction_id']) ?></div>
              <?php endif; ?>
              <?php if (!empty($order['notes'])): ?>
                <div class="mt-1 text-muted"><strong>Notes:</strong> <?= htmlspecialchars($order['notes']) ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Items Table -->
        <h6 class="fw-bold text-dark mb-3">Order Items</h6>
        <div class="table-responsive mb-4">
          <table class="table table-bordered align-middle small">
            <thead class="table-light">
              <tr>
                <th style="width: 60px;">Image</th>
                <th>Item Details</th>
                <th class="text-center" style="width: 110px;">Price</th>
                <th class="text-center" style="width: 80px;">Qty</th>
                <th class="text-end" style="width: 120px;">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $item): ?>
                <tr>
                  <td class="text-center">
                    <img src="<?= upload_url('products', $item['product_image']) ?>" class="rounded" style="width: 50px; height: 50px; object-fit: contain;">
                  </td>
                  <td>
                    <?php if (!empty($item['product_id'])): ?>
                      <a href="<?= url('products/detail.php?id=' . $item['product_id']) ?>" class="fw-bold text-dark text-decoration-none hover-primary">
                        <?= htmlspecialchars($item['product_name']) ?>
                      </a>
                    <?php else: ?>
                      <span class="fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center"><?= format_price($item['price']) ?></td>
                  <td class="text-center"><?= $item['quantity'] ?></td>
                  <td class="text-end fw-bold"><?= format_price($item['total_price']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="4" class="text-end fw-semibold">Subtotal:</td>
                <td class="text-end fw-semibold"><?= format_price($order['subtotal']) ?></td>
              </tr>
              <?php if ($order['discount_amount'] > 0): ?>
                <tr class="text-success">
                  <td colspan="4" class="text-end fw-semibold">Coupon Discount:</td>
                  <td class="text-end fw-semibold">-<?= format_price($order['discount_amount']) ?></td>
                </tr>
              <?php endif; ?>
              <tr>
                <td colspan="4" class="text-end fw-semibold">Shipping:</td>
                <td class="text-end fw-semibold"><?= $order['shipping_fee'] == 0 ? '<span class="text-success">FREE</span>' : format_price($order['shipping_fee']) ?></td>
              </tr>
              <tr class="table-light fs-6">
                <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                <td class="text-end fw-bolder text-primary"><?= format_price($order['grand_total']) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <!-- Order Cancellation Option -->
        <?php if (in_array($order['order_status'], ['Pending', 'Processing'])): ?>
          <div class="p-3 bg-light rounded border d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
              <h6 class="fw-bold text-danger mb-1">Want to cancel this order?</h6>
              <span class="text-muted small">You can cancel your order while it is still in Pending or Processing status.</span>
            </div>
            <a href="<?= url('account/cancel-order.php?id=' . $order['id']) ?>" class="btn btn-outline-danger btn-sm fw-bold" onclick="return confirm('Are you sure you want to cancel this order? This cannot be undone.');">
              <i class="fa-solid fa-xmark me-1"></i> Cancel Order
            </a>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
