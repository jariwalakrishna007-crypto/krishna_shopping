<?php
/**
 * Krishna Shopping - Order Confirmation & Invoice
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Fetch Order
$ordStmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$ordStmt->execute([$orderId, $userId]);
$order = $ordStmt->fetch();

if (!$order) {
    set_flash('danger', 'Order not found.');
    redirect('account/orders.php');
}

// Fetch Order Items
$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();

// Fetch Payment Details
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
$payStmt->execute([$orderId]);
$payment = $payStmt->fetch();

$pageTitle = 'Order Confirmed - ' . $order['order_number'];

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  
  <!-- Success Celebration Banner -->
  <div class="card border-0 shadow-sm mb-4" style="background: linear-gradient(135deg, #10b981, #047857); color: #ffffff;">
    <div class="card-body p-4 p-md-5 text-center">
      <div class="rounded-circle bg-white text-success d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 72px; height: 72px; font-size: 2rem;">
        <i class="fa-solid fa-check"></i>
      </div>
      <h2 class="fw-bolder mb-2">Thank you! Your order has been placed.</h2>
      <p class="fs-6 opacity-90 mb-3">A confirmation notification and tax invoice receipt have been registered for your account.</p>
      <div class="badge bg-white text-dark px-3 py-2 fs-6 fw-bold shadow-sm">
        Order ID: <?= htmlspecialchars($order['order_number']) ?>
      </div>
    </div>
  </div>

  <div class="row g-4 mb-4">
    
    <!-- Left Column: Order Summary & Printable Receipt -->
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm border p-4 bg-white" id="printableReceipt">
        
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
          <div>
            <h4 class="fw-bold mb-1 text-primary"><?= APP_NAME ?></h4>
            <div class="small text-muted">Tax Invoice / Order Receipt</div>
          </div>
          <div class="text-end">
            <span class="badge bg-warning text-dark px-3 py-2 fw-bold"><?= htmlspecialchars($order['order_status']) ?></span>
            <div class="small text-muted mt-1"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
          </div>
        </div>

        <!-- Address & Payment Meta -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-6">
            <h6 class="fw-bold text-muted small text-uppercase mb-2"><i class="fa-solid fa-truck-fast me-1 text-primary"></i>Delivery Address</h6>
            <div class="p-3 bg-light rounded small leading-relaxed border">
              <?= nl2br(htmlspecialchars($order['address_snapshot'])) ?>
            </div>
          </div>
          <div class="col-12 col-md-6">
            <h6 class="fw-bold text-muted small text-uppercase mb-2"><i class="fa-solid fa-credit-card me-1 text-primary"></i>Payment Summary</h6>
            <div class="p-3 bg-light rounded small border">
              <div><strong>Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
              <div><strong>Status:</strong> <span class="badge bg-<?= $order['payment_status'] === 'Paid' ? 'success' : 'warning text-dark' ?>"><?= htmlspecialchars($order['payment_status']) ?></span></div>
              <?php if ($payment && $payment['transaction_id']): ?>
                <div class="mt-1"><strong>Txn ID:</strong> <?= htmlspecialchars($payment['transaction_id']) ?></div>
              <?php endif; ?>
              <?php if (!empty($order['notes'])): ?>
                <div class="mt-1 text-muted"><strong>Notes:</strong> <?= htmlspecialchars($order['notes']) ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Items Table -->
        <h6 class="fw-bold text-muted small text-uppercase mb-2">Purchased Items (<?= count($orderItems) ?>)</h6>
        <div class="table-responsive mb-4">
          <table class="table table-bordered align-middle small">
            <thead class="table-light">
              <tr>
                <th style="width: 60px;">Image</th>
                <th>Item Description</th>
                <th class="text-center" style="width: 100px;">Price</th>
                <th class="text-center" style="width: 80px;">Qty</th>
                <th class="text-end" style="width: 110px;">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $item): ?>
                <tr>
                  <td class="text-center">
                    <img src="<?= upload_url('products', $item['product_image']) ?>" class="rounded" style="width: 45px; height: 45px; object-fit: contain;">
                  </td>
                  <td>
                    <span class="fw-semibold text-dark"><?= htmlspecialchars($item['product_name']) ?></span>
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
                  <td colspan="4" class="text-end fw-semibold">Coupon Discount (<?= htmlspecialchars($order['coupon_code'] ?? 'PROMO') ?>):</td>
                  <td class="text-end fw-semibold">-<?= format_price($order['discount_amount']) ?></td>
                </tr>
              <?php endif; ?>
              <tr>
                <td colspan="4" class="text-end fw-semibold">Delivery Fee:</td>
                <td class="text-end fw-semibold"><?= $order['shipping_fee'] == 0 ? '<span class="text-success">FREE</span>' : format_price($order['shipping_fee']) ?></td>
              </tr>
              <tr class="table-light fs-6">
                <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                <td class="text-end fw-bolder text-primary"><?= format_price($order['grand_total']) ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center pt-3 border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print();">
            <i class="fa-solid fa-print me-1"></i> Print Invoice
          </button>
          <div class="text-muted small">Estimated Delivery: <strong><?= date('l, d M Y', strtotime('+4 days')) ?></strong></div>
        </div>

      </div>
    </div>

    <!-- Right Column: Quick Actions & Status -->
    <div class="col-12 col-lg-4">
      <div class="card shadow-sm border p-4 bg-white mb-3">
        <h5 class="fw-bold mb-3"><i class="fa-solid fa-truck text-warning me-2"></i>What's Next?</h5>
        
        <p class="small text-secondary mb-3">
          Our fulfillment team has started preparing your package for shipping. You will receive updates at each step.
        </p>

        <a href="<?= url('orders/tracking.php?order=' . urlencode($order['order_number'])) ?>" class="btn btn-primary w-100 fw-bold py-2 mb-2">
          <i class="fa-solid fa-location-dot me-1"></i> Live Order Tracking
        </a>

        <a href="<?= url('account/orders.php') ?>" class="btn btn-outline-secondary w-100 py-2 mb-2">
          <i class="fa-solid fa-box-archive me-1"></i> View All Orders
        </a>

        <a href="<?= url('products/index.php') ?>" class="btn btn-warning w-100 py-2 fw-bold" style="background-color: #ff9900; border-color: #ff9900;">
          <i class="fa-solid fa-bag-shopping me-1"></i> Continue Shopping
        </a>
      </div>

      <div class="p-3 bg-light rounded border small">
        <h6 class="fw-bold mb-1"><i class="fa-solid fa-headset text-primary me-2"></i>Need Help with this Order?</h6>
        <p class="text-muted mb-0">Our 24x7 Krishna Shopping customer support team is here to assist with any questions or delivery instructions.</p>
      </div>
    </div>

  </div>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
