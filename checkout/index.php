<?php
/**
 * Krishna Shopping - Checkout System
 */
require_once dirname(__DIR__) . '/config/app.php';

// Checkout requires logged-in user
require_login();

$pageTitle = 'Secure Checkout';
$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Fetch Cart Items
$stmt = $db->prepare("
    SELECT c.id as cart_id, c.quantity, p.*, cat.name as category_name
    FROM cart c
    JOIN products p ON c.product_id = p.id
    JOIN categories cat ON p.category_id = cat.id
    WHERE c.user_id = ?
");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    set_flash('warning', 'Your shopping cart is empty.');
    redirect('cart/index.php');
}

// Calculate Totals
$subtotal = 0.00;
$totalItems = 0;
foreach ($cartItems as $item) {
    $price = $item['discount_price'] ?? $item['price'];
    $subtotal += ($price * $item['quantity']);
    $totalItems += $item['quantity'];
}

// Coupon Discount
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
}

$shippingFee = ($subtotal >= 499) ? 0.00 : 49.00;
$grandTotal = max(0, ($subtotal - $couponDiscount) + $shippingFee);

// Fetch Saved Addresses
$addrStmt = $db->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$addrStmt->execute([$userId]);
$savedAddresses = $addrStmt->fetchAll();

require_once ROOT_PATH . '/includes/header.php';
?>

<div class="container py-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
      <li class="breadcrumb-item"><a href="<?= url() ?>">Home</a></li>
      <li class="breadcrumb-item"><a href="<?= url('cart/index.php') ?>">Cart</a></li>
      <li class="breadcrumb-item active" aria-current="page">Checkout</li>
    </ol>
  </nav>

  <h1 class="fs-4 fw-bold mb-4"><i class="fa-solid fa-lock text-success me-2"></i>Secure Checkout</h1>

  <form action="<?= url('checkout/process.php') ?>" method="POST" id="checkoutForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

    <div class="row g-4">
      
      <!-- Checkout Steps (Left Column) -->
      <div class="col-12 col-lg-8">
        
        <!-- Step 1: Delivery Address -->
        <div class="card shadow-sm border mb-4">
          <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-primary">
              <span class="badge bg-primary rounded-circle me-2">1</span> Select Delivery Address
            </h5>
          </div>
          <div class="card-body p-4">
            
            <?php if (!empty($savedAddresses)): ?>
              <div class="mb-3">
                <label class="form-label fw-bold small text-muted text-uppercase">Choose from Saved Addresses:</label>
                <div class="row g-3">
                  <?php foreach ($savedAddresses as $index => $addr): ?>
                    <div class="col-12 col-md-6">
                      <div class="p-3 border rounded h-100 position-relative <?= $addr['is_default'] ? 'border-primary bg-light' : '' ?>">
                        <div class="form-check">
                          <input class="form-check-input" type="radio" name="address_id" id="addr_<?= $addr['id'] ?>" value="<?= $addr['id'] ?>" <?= ($index === 0 || $addr['is_default']) ? 'checked' : '' ?>>
                          <label class="form-check-label w-100 cursor-pointer" for="addr_<?= $addr['id'] ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                              <span class="fw-bold text-dark"><?= htmlspecialchars($addr['full_name']) ?></span>
                              <span class="badge bg-secondary small"><?= htmlspecialchars($addr['address_type']) ?></span>
                            </div>
                            <div class="small text-muted mb-1"><?= htmlspecialchars($addr['address_line1']) ?><?= $addr['address_line2'] ? ', ' . htmlspecialchars($addr['address_line2']) : '' ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($addr['city']) ?>, <?= htmlspecialchars($addr['state']) ?> - <?= htmlspecialchars($addr['postal_code']) ?></div>
                            <div class="small fw-semibold mt-2"><i class="fa-solid fa-phone me-1"></i><?= htmlspecialchars($addr['phone']) ?></div>
                          </label>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <!-- Add New Address Toggle -->
            <div class="mt-3">
              <div class="form-check">
                <input class="form-check-input" type="radio" name="address_id" id="addr_new" value="new" <?= empty($savedAddresses) ? 'checked' : '' ?> onchange="toggleNewAddress(this.checked)">
                <label class="form-check-label fw-bold cursor-pointer" for="addr_new">
                  <i class="fa-solid fa-plus-circle text-primary me-1"></i> Deliver to a New Address
                </label>
              </div>

              <!-- New Address Form Fields -->
              <div id="newAddressForm" class="p-3 bg-light border rounded mt-3" style="<?= !empty($savedAddresses) ? 'display: none;' : '' ?>">
                <h6 class="fw-bold mb-3">Enter New Delivery Address</h6>
                <div class="row g-3">
                  <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Full Name *</label>
                    <input type="text" name="new_full_name" class="form-control form-control-sm" placeholder="Recipient's Name">
                  </div>
                  <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">10-Digit Mobile Number *</label>
                    <input type="text" name="new_phone" class="form-control form-control-sm" placeholder="9876543210">
                  </div>
                  <div class="col-12">
                    <label class="form-label small fw-semibold">Flat, House no., Building, Apartment *</label>
                    <input type="text" name="new_address_line1" class="form-control form-control-sm" placeholder="Street Address">
                  </div>
                  <div class="col-12">
                    <label class="form-label small fw-semibold">Area, Colony, Street, Sector, Landmark</label>
                    <input type="text" name="new_address_line2" class="form-control form-control-sm" placeholder="Landmark (Optional)">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">Town / City *</label>
                    <input type="text" name="new_city" class="form-control form-control-sm" placeholder="City">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">State *</label>
                    <input type="text" name="new_state" class="form-control form-control-sm" placeholder="State">
                  </div>
                  <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold">PIN Code *</label>
                    <input type="text" name="new_postal_code" class="form-control form-control-sm" placeholder="6-digit PIN code">
                  </div>
                  <div class="col-12 col-md-6">
                    <label class="form-label small fw-semibold">Address Type</label>
                    <select name="new_address_type" class="form-select form-select-sm">
                      <option value="Home">Home (7 AM - 9 PM delivery)</option>
                      <option value="Work">Office / Commercial (10 AM - 6 PM delivery)</option>
                      <option value="Other">Other</option>
                    </select>
                  </div>
                  <div class="col-12 col-md-6 d-flex align-items-end">
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="checkbox" name="save_address" value="1" id="saveAddrCheck" checked>
                      <label class="form-check-label small" for="saveAddrCheck">Save to my Address Book for future orders</label>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>

        <!-- Step 2: Payment Method -->
        <div class="card shadow-sm border mb-4">
          <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-primary">
              <span class="badge bg-primary rounded-circle me-2">2</span> Payment Method
            </h5>
          </div>
          <div class="card-body p-4">
            
            <div class="list-group">
              <!-- Cash on Delivery -->
              <label class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3">
                <input class="form-check-input mt-1" type="radio" name="payment_method" value="Cash on Delivery" checked>
                <div>
                  <div class="fw-bold text-dark"><i class="fa-solid fa-hand-holding-dollar text-success me-2"></i>Cash on Delivery (COD)</div>
                  <div class="small text-muted">Pay in cash or UPI QR at your doorstep upon receiving the parcel.</div>
                </div>
              </label>

              <!-- Online Card Payment -->
              <label class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3">
                <input class="form-check-input mt-1" type="radio" name="payment_method" value="Credit/Debit Card">
                <div>
                  <div class="fw-bold text-dark"><i class="fa-solid fa-credit-card text-primary me-2"></i>Credit / Debit Card (Visa, MasterCard, RuPay)</div>
                  <div class="small text-muted">Simulated instant gateway transaction. No actual charges deducted.</div>
                </div>
              </label>

              <!-- UPI -->
              <label class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3">
                <input class="form-check-input mt-1" type="radio" name="payment_method" value="UPI">
                <div>
                  <div class="fw-bold text-dark"><i class="fa-solid fa-mobile-screen-button text-warning me-2"></i>Instant UPI (Google Pay, PhonePe, Paytm, BHIM)</div>
                  <div class="small text-muted">Fast and secure direct UPI verification.</div>
                </div>
              </label>

              <!-- Net Banking -->
              <label class="list-group-item list-group-item-action p-3 d-flex align-items-start gap-3">
                <input class="form-check-input mt-1" type="radio" name="payment_method" value="Net Banking">
                <div>
                  <div class="fw-bold text-dark"><i class="fa-solid fa-building-columns text-info me-2"></i>Net Banking (All Indian Banks)</div>
                  <div class="small text-muted">SBI, HDFC, ICICI, Axis, Kotak & more.</div>
                </div>
              </label>
            </div>

            <!-- Optional Delivery Notes -->
            <div class="mt-4">
              <label class="form-label small fw-bold text-muted text-uppercase">Delivery Instructions (Optional)</label>
              <textarea name="order_notes" rows="2" class="form-control form-control-sm" placeholder="e.g. Please leave package at reception or call before arriving."></textarea>
            </div>

          </div>
        </div>

      </div>

      <!-- Step 3: Order Review & Confirmation (Right Column) -->
      <div class="col-12 col-lg-4">
        <div class="card shadow-sm border sticky-top" style="top: 80px;">
          <div class="card-header bg-white py-3">
            <h5 class="fw-bold mb-0 text-dark">Order Items (<?= $totalItems ?>)</h5>
          </div>
          <div class="card-body p-3">
            
            <!-- Items Scrollable Box -->
            <div class="mb-3 overflow-auto" style="max-height: 240px;">
              <?php foreach ($cartItems as $item): ?>
                <?php $iPrice = $item['discount_price'] ?? $item['price']; ?>
                <div class="d-flex align-items-center gap-2 mb-2 pb-2 border-bottom">
                  <img src="<?= upload_url('products', $item['featured_image']) ?>" class="img-fluid rounded border flex-shrink-0" style="width: 45px; height: 45px; object-fit: contain;">
                  <div class="flex-grow-1 small">
                    <div class="text-truncate fw-semibold text-dark" style="max-width: 170px;" title="<?= htmlspecialchars($item['name']) ?>">
                      <?= htmlspecialchars($item['name']) ?>
                    </div>
                    <div class="text-muted">Qty: <?= $item['quantity'] ?> &times; <?= format_price($iPrice) ?></div>
                  </div>
                  <div class="fw-bold small text-end"><?= format_price($iPrice * $item['quantity']) ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Price Breakdown -->
            <div class="d-flex justify-content-between mb-2 small">
              <span class="text-secondary">Items Subtotal:</span>
              <span class="fw-semibold"><?= format_price($subtotal) ?></span>
            </div>

            <?php if ($couponDiscount > 0): ?>
              <div class="d-flex justify-content-between mb-2 small text-success">
                <span>Coupon (<?= htmlspecialchars($appliedCoupon['code']) ?>):</span>
                <span>-<?= format_price($couponDiscount) ?></span>
              </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between mb-2 small">
              <span class="text-secondary">Shipping & Handling:</span>
              <span class="fw-semibold <?= $shippingFee == 0 ? 'text-success' : '' ?>">
                <?= $shippingFee == 0 ? 'FREE' : format_price($shippingFee) ?>
              </span>
            </div>

            <hr class="my-2">

            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="fw-bold text-dark fs-6">Order Grand Total:</span>
              <span class="fs-4 fw-bolder text-primary"><?= format_price($grandTotal) ?></span>
            </div>

            <button type="submit" class="btn btn-warning w-100 py-3 fw-bold fs-6 shadow-sm" style="background-color: #fb641b; border-color: #fb641b; color: #ffffff;">
              <i class="fa-solid fa-circle-check me-2"></i> Confirm & Place Order
            </button>

            <div class="text-center text-muted small mt-3">
              By placing your order, you agree to Krishna Shopping's <a href="#" class="text-primary">Conditions of Use</a>.
            </div>

          </div>
        </div>
      </div>

    </div>
  </form>
</div>

<script>
function toggleNewAddress(show) {
  const form = document.getElementById('newAddressForm');
  if (form) {
    form.style.display = show ? 'block' : 'none';
  }
}
document.querySelectorAll('input[name="address_id"]').forEach(radio => {
  radio.addEventListener('change', function() {
    toggleNewAddress(this.value === 'new');
  });
});
</script>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
