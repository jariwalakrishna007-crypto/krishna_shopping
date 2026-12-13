<?php
/**
 * Krishna Shopping - Order Placement Processor
 */
require_once dirname(__DIR__) . '/config/app.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout/index.php');
}

// CSRF Check
$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($token)) {
    set_flash('danger', 'Security token mismatch. Please try again.');
    redirect('checkout/index.php');
}

$userId = $_SESSION['user_id'];
$db = Database::getConnection();

// Fetch Cart
$cartStmt = $db->prepare("
    SELECT c.quantity, p.id as product_id, p.name, p.price, p.discount_price, p.stock_quantity, p.featured_image
    FROM cart c
    JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$cartStmt->execute([$userId]);
$cartItems = $cartStmt->fetchAll();

if (empty($cartItems)) {
    set_flash('warning', 'Your shopping cart is empty.');
    redirect('cart/index.php');
}

// Handle Delivery Address
$addressId = sanitize($_POST['address_id'] ?? '');
$addressSnapshot = '';
$shippingAddressId = null;

if ($addressId === 'new') {
    $fullName = sanitize($_POST['new_full_name'] ?? '');
    $phone = sanitize($_POST['new_phone'] ?? '');
    $line1 = sanitize($_POST['new_address_line1'] ?? '');
    $line2 = sanitize($_POST['new_address_line2'] ?? '');
    $city = sanitize($_POST['new_city'] ?? '');
    $state = sanitize($_POST['new_state'] ?? '');
    $postal = sanitize($_POST['new_postal_code'] ?? '');
    $addrType = sanitize($_POST['new_address_type'] ?? 'Home');
    $saveAddr = !empty($_POST['save_address']);

    if (empty($fullName) || empty($phone) || empty($line1) || empty($city) || empty($state) || empty($postal)) {
        set_flash('danger', 'Please complete all required fields for your delivery address.');
        redirect('checkout/index.php');
    }

    $addressSnapshot = "$fullName | Phone: $phone | $line1" . ($line2 ? ", $line2" : "") . ", $city, $state - $postal, India ($addrType)";

    if ($saveAddr) {
        $insAddr = $db->prepare("
            INSERT INTO addresses (user_id, full_name, phone, address_line1, address_line2, city, state, postal_code, country, address_type, is_default)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'India', ?, 0)
        ");
        $insAddr->execute([$userId, $fullName, $phone, $line1, $line2, $city, $state, $postal, $addrType]);
        $shippingAddressId = $db->lastInsertId();
    }
} else {
    $savedStmt = $db->prepare("SELECT * FROM addresses WHERE id = ? AND user_id = ?");
    $savedStmt->execute([(int)$addressId, $userId]);
    $saved = $savedStmt->fetch();

    if (!$saved) {
        set_flash('danger', 'Please select a valid delivery address.');
        redirect('checkout/index.php');
    }

    $shippingAddressId = $saved['id'];
    $addressSnapshot = "{$saved['full_name']} | Phone: {$saved['phone']} | {$saved['address_line1']}" . 
                       ($saved['address_line2'] ? ", {$saved['address_line2']}" : "") . 
                       ", {$saved['city']}, {$saved['state']} - {$saved['postal_code']}, {$saved['country']} ({$saved['address_type']})";
}

// Payment Method & Status
$paymentMethod = sanitize($_POST['payment_method'] ?? 'Cash on Delivery');
$allowedMethods = ['Cash on Delivery', 'Credit/Debit Card', 'UPI', 'Net Banking'];
if (!in_array($paymentMethod, $allowedMethods)) {
    $paymentMethod = 'Cash on Delivery';
}

$paymentStatus = ($paymentMethod === 'Cash on Delivery') ? 'Pending' : 'Paid';
$orderNotes = sanitize($_POST['order_notes'] ?? '');

// Calculate Totals
$subtotal = 0.00;
foreach ($cartItems as $item) {
    $price = $item['discount_price'] ?? $item['price'];
    $subtotal += ($price * $item['quantity']);
}

// Apply Coupon
$couponCode = null;
$couponDiscount = 0.00;
$appliedCoupon = $_SESSION['coupon'] ?? null;
if ($appliedCoupon && $subtotal >= ($appliedCoupon['min_order_amount'] ?? 0)) {
    $couponCode = $appliedCoupon['code'];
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

// Transaction
try {
    $db->beginTransaction();

    // Unique Order Number
    $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

    // Insert Order
    $ordStmt = $db->prepare("
        INSERT INTO orders (order_number, user_id, shipping_address_id, address_snapshot, subtotal, discount_amount, shipping_fee, tax_amount, grand_total, coupon_code, order_status, payment_method, payment_status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, 0.00, ?, ?, 'Pending', ?, ?, ?)
    ");
    $ordStmt->execute([
        $orderNumber,
        $userId,
        $shippingAddressId,
        $addressSnapshot,
        $subtotal,
        $couponDiscount,
        $shippingFee,
        $grandTotal,
        $couponCode,
        $paymentMethod,
        $paymentStatus,
        $orderNotes
    ]);
    $orderId = $db->lastInsertId();

    // Insert Items & Decrement Stock
    $itemStmt = $db->prepare("
        INSERT INTO order_items (order_id, product_id, product_name, price, quantity, total_price, product_image)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stockStmt = $db->prepare("UPDATE products SET stock_quantity = GREATEST(0, stock_quantity - ?) WHERE id = ?");

    foreach ($cartItems as $item) {
        $unitPrice = $item['discount_price'] ?? $item['price'];
        $itemTotal = $unitPrice * $item['quantity'];

        $itemStmt->execute([
            $orderId,
            $item['product_id'],
            $item['name'],
            $unitPrice,
            $item['quantity'],
            $itemTotal,
            $item['featured_image']
        ]);

        $stockStmt->execute([$item['quantity'], $item['product_id']]);
    }

    // Insert Payment Record
    $txnId = 'TXN-' . strtoupper(substr($paymentMethod, 0, 3)) . '-' . strtoupper(bin2hex(random_bytes(4)));
    $payStmt = $db->prepare("
        INSERT INTO payments (order_id, transaction_id, payment_method, amount, payment_status, payment_details)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $payDetails = ($paymentMethod === 'Cash on Delivery') 
        ? "Doorstep cash / UPI collection upon delivery" 
        : "Simulated online transaction authorized successfully (Txn: $txnId)";

    $payStmt->execute([$orderId, $txnId, $paymentMethod, $grandTotal, $paymentStatus, $payDetails]);

    // Update coupon usage if applicable
    if ($couponCode) {
        $cUp = $db->prepare("UPDATE coupons SET times_used = times_used + 1 WHERE code = ?");
        $cUp->execute([$couponCode]);
    }

    // Clear Cart
    $clrStmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
    $clrStmt->execute([$userId]);

    // Commit
    $db->commit();

    // Clear session coupon
    unset($_SESSION['coupon']);

    set_flash('success', 'Your order ' . $orderNumber . ' has been placed successfully!');
    redirect('orders/success.php?id=' . $orderId);

} catch (Exception $e) {
    $db->rollBack();
    set_flash('danger', 'Failed to place order: ' . $e->getMessage());
    redirect('checkout/index.php');
}
