<?php
/**
 * Krishna Shopping - Admin Order Details & Status Updater
 */
require_once dirname(__DIR__) . '/config/app.php';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getConnection();

// Fetch Order
$stmt = $db->prepare("
    SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Order not found.');
    redirect('admin/orders.php');
}

$adminTitle = 'Order ' . $order['order_number'];

// Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {
    $newOrderStatus = sanitize($_POST['order_status'] ?? $order['order_status']);
    $newPaymentStatus = sanitize($_POST['payment_status'] ?? $order['payment_status']);
    $notes = sanitize($_POST['admin_notes'] ?? '');

    try {
        $db->beginTransaction();

        // If newly cancelled, restore product stock
        if ($newOrderStatus === 'Cancelled' && $order['order_status'] !== 'Cancelled') {
            $itemStmt = $db->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
            $itemStmt->execute([$orderId]);
            $items = $itemStmt->fetchAll();

            $restStmt = $db->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    $restStmt->execute([$item['quantity'], $item['product_id']]);
                }
            }
        }

        $upStmt = $db->prepare("
            UPDATE orders 
            SET order_status = ?, payment_status = ?, notes = ? 
            WHERE id = ?
        ");
        $upStmt->execute([$newOrderStatus, $newPaymentStatus, $notes, $orderId]);

        // Also update payment record status if changed
        $payUp = $db->prepare("UPDATE payments SET payment_status = ? WHERE order_id = ?");
        $payUp->execute([$newPaymentStatus, $orderId]);

        $db->commit();
        set_flash('success', 'Order status updated successfully.');
        redirect('admin/order-detail.php?id=' . $orderId);
    } catch (Exception $e) {
        $db->rollBack();
        set_flash('danger', 'Failed to update order: ' . $e->getMessage());
    }
}

// Fetch Order Items
$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();

// Fetch Payment Record
$payStmt = $db->prepare("SELECT * FROM payments WHERE order_id = ?");
$payStmt->execute([$orderId]);
$payment = $payStmt->fetch();

$badgeCls = [
    'Pending' => 'badge-pending',
    'Processing' => 'badge-processing',
    'Shipped' => 'badge-shipped',
    'Delivered' => 'badge-delivered',
    'Cancelled' => 'badge-cancelled'
][$order['order_status']] ?? 'bg-secondary';

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h1 class="fs-4 fw-bold mb-1 text-dark">Order # <?= htmlspecialchars($order['order_number']) ?></h1>
    <span class="text-muted small">Placed on <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= url('admin/orders.php') ?>" class="btn btn-outline-secondary btn-sm">
      <i class="fa-solid fa-arrow-left me-1"></i> Back to Orders
    </a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print();">
      <i class="fa-solid fa-print me-1"></i> Print Invoice
    </button>
  </div>
</div>

<div class="row g-4">
  
  <!-- Left Column: Order Items & Delivery Meta -->
  <div class="col-12 col-lg-8">
    
    <!-- Items Card -->
    <div class="admin-card mb-4">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-box-open me-2 text-primary"></i>Items in this Order (<?= count($orderItems) ?>)</h5>
      </div>
      <div class="admin-card-body p-0">
        <div class="table-responsive">
          <table class="table align-middle mb-0 small">
            <thead class="table-light">
              <tr>
                <th style="width: 50px;">Image</th>
                <th>Item Details</th>
                <th class="text-center" style="width: 100px;">Price</th>
                <th class="text-center" style="width: 70px;">Qty</th>
                <th class="text-end" style="width: 110px;">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $item): ?>
                <tr>
                  <td>
                    <img src="<?= upload_url('products', $item['product_image']) ?>" class="rounded border" style="width: 44px; height: 44px; object-fit: contain;">
                  </td>
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($item['product_name']) ?></div>
                    <span class="text-muted" style="font-size: 0.72rem;">Product ID: <?= $item['product_id'] ?? 'N/A' ?></span>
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
                  <td colspan="4" class="text-end fw-semibold">Coupon Discount (<?= htmlspecialchars($order['coupon_code'] ?? '') ?>):</td>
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
      </div>
    </div>

    <!-- Customer & Address Meta -->
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <div class="admin-card h-100">
          <div class="admin-card-header">
            <h6 class="admin-card-title"><i class="fa-solid fa-truck-fast me-2 text-primary"></i>Delivery Destination</h6>
          </div>
          <div class="admin-card-body small leading-relaxed">
            <?= nl2br(htmlspecialchars($order['address_snapshot'])) ?>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-6">
        <div class="admin-card h-100">
          <div class="admin-card-header">
            <h6 class="admin-card-title"><i class="fa-solid fa-user me-2 text-primary"></i>Customer Profile</h6>
          </div>
          <div class="admin-card-body small">
            <div><strong>Name:</strong> <?= htmlspecialchars($order['customer_name'] ?? 'Guest Customer') ?></div>
            <div><strong>Email:</strong> <?= htmlspecialchars($order['customer_email'] ?? 'N/A') ?></div>
            <div><strong>Phone:</strong> <?= htmlspecialchars($order['customer_phone'] ?? 'N/A') ?></div>
            <div><strong>User ID:</strong> <?= $order['user_id'] ?></div>
          </div>
        </div>
      </div>
    </div>

  </div>

  <!-- Right Column: Status Updater & Payment -->
  <div class="col-12 col-lg-4">
    
    <!-- Order Lifecycle Status Updater -->
    <div class="admin-card mb-4">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Update Order Status</h5>
      </div>
      <div class="admin-card-body">
        <form action="<?= url('admin/order-detail.php?id=' . $orderId) ?>" method="POST">
          <input type="hidden" name="update_order" value="1">

          <div class="mb-3">
            <label class="form-label small fw-bold">Current Status:</label>
            <div><span class="badge-status <?= $badgeCls ?> fs-6"><?= htmlspecialchars($order['order_status']) ?></span></div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Change Fulfillment Status</label>
            <select name="order_status" class="form-select">
              <option value="Pending" <?= $order['order_status'] === 'Pending' ? 'selected' : '' ?>>Pending (Order Received)</option>
              <option value="Processing" <?= $order['order_status'] === 'Processing' ? 'selected' : '' ?>>Processing (Packing in Progress)</option>
              <option value="Shipped" <?= $order['order_status'] === 'Shipped' ? 'selected' : '' ?>>Shipped (With Courier Partner)</option>
              <option value="Delivered" <?= $order['order_status'] === 'Delivered' ? 'selected' : '' ?>>Delivered (Order Completed)</option>
              <option value="Cancelled" <?= $order['order_status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled (Restores Inventory)</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Payment Status</label>
            <select name="payment_status" class="form-select">
              <option value="Pending" <?= $order['payment_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
              <option value="Paid" <?= $order['payment_status'] === 'Paid' ? 'selected' : '' ?>>Paid (Authorized & Received)</option>
              <option value="Failed" <?= $order['payment_status'] === 'Failed' ? 'selected' : '' ?>>Failed</option>
              <option value="Refunded" <?= $order['payment_status'] === 'Refunded' ? 'selected' : '' ?>>Refunded</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold">Internal Admin Notes / Instructions</label>
            <textarea name="admin_notes" rows="3" class="form-control form-control-sm" placeholder="e.g. Dispatched via Bluedart AWB # 12345678"><?= htmlspecialchars($order['notes'] ?? '') ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary w-100 fw-bold shadow-sm">
            <i class="fa-solid fa-check-circle me-1"></i> Save Changes
          </button>
        </form>
      </div>
    </div>

    <!-- Payment Transaction Details -->
    <div class="admin-card">
      <div class="admin-card-header">
        <h5 class="admin-card-title"><i class="fa-solid fa-receipt me-2 text-primary"></i>Transaction Record</h5>
      </div>
      <div class="admin-card-body small">
        <div><strong>Method:</strong> <?= htmlspecialchars($order['payment_method']) ?></div>
        <div><strong>Status:</strong> <?= htmlspecialchars($order['payment_status']) ?></div>
        <?php if ($payment): ?>
          <div><strong>Txn ID:</strong> <code><?= htmlspecialchars($payment['transaction_id']) ?></code></div>
          <div><strong>Amount:</strong> <?= format_price($payment['amount']) ?></div>
          <div><strong>Details:</strong> <?= htmlspecialchars($payment['payment_details'] ?? 'N/A') ?></div>
          <div><strong>Date:</strong> <?= date('d M Y, h:i A', strtotime($payment['created_at'])) ?></div>
        <?php endif; ?>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
