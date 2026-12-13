<?php
/**
 * Krishna Shopping - Shopping Cart View
 */
require_once dirname(__DIR__) . '/config/app.php';

$pageTitle = 'Shopping Cart';
$db = Database::getConnection();

$userId = is_logged_in() ? $_SESSION['user_id'] : null;
$sessionId = $_SESSION['session_id'];

// Query Cart Items
if ($userId) {
    $stmt = $db->prepare("
        SELECT c.id as cart_id, c.quantity, p.*, cat.name as category_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN categories cat ON p.category_id = cat.id
        WHERE c.user_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$userId]);
} else {
    $stmt = $db->prepare("
        SELECT c.id as cart_id, c.quantity, p.*, cat.name as category_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN categories cat ON p.category_id = cat.id
        WHERE c.session_id = ?
        ORDER BY c.id DESC
    ");
    $stmt->execute([$sessionId]);
}
$cartItems = $stmt->fetchAll();

// Calculate Totals
$subtotal = 0.00;
$mrpTotal = 0.00;
$totalItems = 0;

foreach ($cartItems as $item) {
    $effectivePrice = $item['discount_price'] ?? $item['price'];
    $subtotal += ($effectivePrice * $item['quantity']);
    $mrpTotal += ($item['price'] * $item['quantity']);
    $totalItems += $item['quantity'];
}

// Calculate Coupon Discount
$couponDiscount = 0.00;
$appliedCoupon = $_SESSION['coupon'] ?? null;

if ($appliedCoupon && $subtotal >= ($appliedCoupon['min_order_amount'] ?? 0)) {
    if ($appliedCoupon['discount_type'] === 'percentage') {
        $couponDiscount = ($subtotal * $appliedCoupon['discount_value']) / 100;
        if (!empty($appliedCoupon['max_discount']) && $couponDiscount > $appliedCoupon['max_discount']) {
            $couponDiscount = $appliedCoupon['max_discount'];
        }
    } else {
        $couponDiscount = $appliedCoupon['discount_value'];
    }
} elseif ($appliedCoupon) {
    // Subtotal dropped below min order
    unset($_SESSION['coupon']);
    $appliedCoupon = null;
}

// Shipping: Free if subtotal >= 499 else 49
$shippingFee = ($subtotal >= 499 || $subtotal == 0) ? 0.00 : 49.00;
$grandTotal = max(0, ($subtotal - $couponDiscount) + $shippingFee);
$totalSavings = ($mrpTotal - $subtotal) + $couponDiscount;

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container-fluid px-lg-4 py-4">
  
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item active" aria-current="page">Shopping Cart</li>
    </ol>
  </nav>

  <h1 class="fs-4 fw-bold mb-4"><i class="fa-solid fa-cart-shopping me-2 text-warning"></i>Your Shopping Cart (<?= $totalItems ?> items)</h1>

  <?php if (empty($cartItems)): ?>
    <div class="p-5 bg-white rounded shadow-sm text-center border my-4">
      <i class="fa-solid fa-cart-arrow-down fs-1 text-muted mb-3"></i>
      <h3 class="fw-bold">Your Krishna Shopping Cart is empty</h3>
      <p class="text-secondary mb-4">Explore our daily deals, latest smartphones, and top trending items to add products.</p>
      <a href="<?= url('products/index.php') ?>" class="btn btn-warning fw-bold px-4 py-2">Start Shopping Now</a>
    </div>
  <?php else: ?>
    
    <div class="row g-4">
      
      <!-- Cart Items List (Left Column) -->
      <div class="col-12 col-lg-8">
        <div class="ks-cart-card">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead class="table-light text-uppercase small text-muted">
                <tr>
                  <th scope="col" style="width: 45%;">Product</th>
                  <th scope="col" class="text-center">Price</th>
                  <th scope="col" class="text-center" style="width: 140px;">Quantity</th>
                  <th scope="col" class="text-end">Subtotal</th>
                  <th scope="col" class="text-center" style="width: 50px;"></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cartItems as $item): ?>
                  <?php 
                    $itemPrice = $item['discount_price'] ?? $item['price'];
                    $lineTotal = $itemPrice * $item['quantity'];
                  ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center gap-3">
                        <a href="<?= url('products/detail.php?id=' . $item['id']) ?>" class="flex-shrink-0" style="width: 70px; height: 70px;">
                          <img src="<?= upload_url('products', $item['featured_image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="img-fluid rounded border" style="max-height: 100%; object-fit: contain;">
                        </a>
                        <div>
                          <span class="badge bg-light text-muted border small"><?= htmlspecialchars($item['category_name']) ?></span>
                          <a href="<?= url('products/detail.php?id=' . $item['id']) ?>" class="d-block fw-semibold text-dark text-decoration-none hover-primary mt-1" style="font-size: 0.95rem;">
                            <?= htmlspecialchars($item['name']) ?>
                          </a>
                          <span class="text-success small fw-semibold"><i class="fa-solid fa-check me-1"></i> In Stock</span>
                        </div>
                      </div>
                    </td>
                    <td class="text-center">
                      <div class="fw-bold"><?= format_price($itemPrice) ?></div>
                      <?php if (!empty($item['discount_price'])): ?>
                        <div class="text-muted small text-decoration-line-through"><?= format_price($item['price']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="text-center">
                      <form action="<?= url('cart/update.php') ?>" method="POST" class="d-inline-block">
                        <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                        <div class="ks-qty-group d-flex align-items-center justify-content-center gap-1">
                          <button type="button" class="ks-qty-btn btn-qty-minus">-</button>
                          <input type="number" name="quantity" class="ks-qty-input" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock_quantity'] ?>">
                          <button type="button" class="ks-qty-btn btn-qty-plus">+</button>
                        </div>
                      </form>
                    </td>
                    <td class="text-end fw-bold text-dark fs-6">
                      <?= format_price($lineTotal) ?>
                    </td>
                    <td class="text-center">
                      <a href="<?= url('cart/remove.php?id=' . $item['cart_id']) ?>" class="text-danger p-2 hover-danger" title="Remove Item" onclick="return confirm('Remove this product from cart?');">
                        <i class="fa-regular fa-trash-can"></i>
                      </a>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-2">
            <a href="<?= url('products/index.php') ?>" class="btn btn-outline-secondary btn-sm">
              <i class="fa-solid fa-arrow-left me-1"></i> Continue Shopping
            </a>
            <div class="text-end">
              <span class="text-muted small">Subtotal (<?= $totalItems ?> items):</span>
              <span class="fs-5 fw-bold text-dark ms-2"><?= format_price($subtotal) ?></span>
            </div>
          </div>
        </div>
      </div>

      <!-- Order Summary Card (Right Column) -->
      <div class="col-12 col-lg-4">
        
        <!-- Coupon Box -->
        <div class="p-3 bg-white rounded shadow-sm border mb-3">
          <h6 class="fw-bold mb-2"><i class="fa-solid fa-ticket text-warning me-2"></i>Have a Promo Coupon?</h6>
          <?php if ($appliedCoupon): ?>
            <div class="alert alert-success d-flex justify-content-between align-items-center mb-0 p-2">
              <div>
                <strong><?= htmlspecialchars($appliedCoupon['code']) ?></strong>
                <span class="small d-block text-success">Applied (-<?= format_price($couponDiscount) ?>)</span>
              </div>
              <a href="<?= url('cart/remove-coupon.php') ?>" class="btn btn-outline-danger btn-sm py-1 px-2" title="Remove Coupon">Remove</a>
            </div>
          <?php else: ?>
            <form action="<?= url('cart/apply-coupon.php') ?>" method="POST" class="mb-2">
              <div class="input-group">
                <input type="text" name="coupon_code" class="form-control text-uppercase" placeholder="e.g. KRISHNA10" required>
                <button type="submit" class="btn btn-dark fw-bold">Apply</button>
              </div>
            </form>
            <div class="d-flex gap-2 flex-wrap mt-2">
              <span class="badge bg-light text-dark border p-2 cursor-pointer" onclick="document.querySelector('input[name=coupon_code]').value='KRISHNA10';">
                <i class="fa-solid fa-tag text-warning me-1"></i> KRISHNA10 (10% off)
              </span>
              <span class="badge bg-light text-dark border p-2 cursor-pointer" onclick="document.querySelector('input[name=coupon_code]').value='WELCOME50';">
                <i class="fa-solid fa-tag text-success me-1"></i> WELCOME50 (₹50 off)
              </span>
            </div>
          <?php endif; ?>
        </div>

        <!-- Summary Calculation Box -->
        <div class="p-4 bg-white rounded shadow-sm border">
          <h5 class="fw-bold text-dark border-bottom pb-3 mb-3">Order Summary</h5>
          
          <div class="d-flex justify-content-between mb-2">
            <span class="text-secondary">Price (<?= $totalItems ?> items)</span>
            <span class="fw-semibold"><?= format_price($subtotal) ?></span>
          </div>

          <?php if ($couponDiscount > 0): ?>
            <div class="d-flex justify-content-between mb-2 text-success">
              <span>Coupon Discount</span>
              <span>-<?= format_price($couponDiscount) ?></span>
            </div>
          <?php endif; ?>

          <div class="d-flex justify-content-between mb-2">
            <span class="text-secondary">Delivery Charges</span>
            <?php if ($shippingFee == 0): ?>
              <span class="text-success fw-bold">FREE</span>
            <?php else: ?>
              <span class="fw-semibold"><?= format_price($shippingFee) ?></span>
            <?php endif; ?>
          </div>

          <hr class="my-3">

          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="fs-5 fw-bold text-dark">Grand Total</span>
            <span class="fs-4 fw-bolder text-primary"><?= format_price($grandTotal) ?></span>
          </div>

          <?php if ($totalSavings > 0): ?>
            <div class="alert alert-success py-2 px-3 small mb-3">
              <i class="fa-solid fa-piggy-bank me-1"></i> You will save <strong><?= format_price($totalSavings) ?></strong> on this order!
            </div>
          <?php endif; ?>

          <a href="<?= url('checkout/index.php') ?>" class="btn btn-warning w-100 py-3 fw-bold fs-6 shadow-sm mb-2" style="background-color: #fb641b; border-color: #fb641b; color: #ffffff;">
            <i class="fa-solid fa-lock me-2"></i> Proceed to Checkout
          </a>

          <div class="text-center text-muted small mt-3">
            <i class="fa-solid fa-shield-halved text-success me-1"></i> Safe and Secure 256-Bit SSL Checkout
          </div>
        </div>

      </div>

    </div>

  <?php endif; ?>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
