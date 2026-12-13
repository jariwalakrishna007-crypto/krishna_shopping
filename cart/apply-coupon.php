<?php
/**
 * Krishna Shopping - Apply Coupon Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart/index.php');
}

$code = strtoupper(trim(sanitize($_POST['coupon_code'] ?? '')));

if (empty($code)) {
    set_flash('danger', 'Please enter a coupon code.');
    redirect('cart/index.php');
}

$db = Database::getConnection();
$stmt = $db->prepare("
    SELECT * FROM coupons 
    WHERE code = ? AND is_active = 1 
      AND (valid_from IS NULL OR valid_from <= CURDATE())
      AND (valid_to IS NULL OR valid_to >= CURDATE())
");
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    set_flash('danger', 'Invalid or expired coupon code.');
    redirect('cart/index.php');
}

if ($coupon['times_used'] >= $coupon['usage_limit']) {
    set_flash('danger', 'Coupon usage limit has been reached.');
    redirect('cart/index.php');
}

// Calculate current subtotal to verify minimum order amount
$userId = is_logged_in() ? $_SESSION['user_id'] : null;
$sessionId = $_SESSION['session_id'];

if ($userId) {
    $cartStmt = $db->prepare("
        SELECT SUM(c.quantity * COALESCE(p.discount_price, p.price)) as subtotal
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?
    ");
    $cartStmt->execute([$userId]);
} else {
    $cartStmt = $db->prepare("
        SELECT SUM(c.quantity * COALESCE(p.discount_price, p.price)) as subtotal
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ?
    ");
    $cartStmt->execute([$sessionId]);
}
$cartData = $cartStmt->fetch();
$subtotal = (float)($cartData['subtotal'] ?? 0);

if ($subtotal < $coupon['min_order_amount']) {
    set_flash('warning', 'Coupon requires a minimum order value of ' . format_price($coupon['min_order_amount']) . '. Current order: ' . format_price($subtotal));
    redirect('cart/index.php');
}

// Save valid coupon in session
$_SESSION['coupon'] = [
    'code' => $coupon['code'],
    'discount_type' => $coupon['discount_type'],
    'discount_value' => (float)$coupon['discount_value'],
    'max_discount' => $coupon['max_discount'] ? (float)$coupon['max_discount'] : null,
    'min_order_amount' => (float)$coupon['min_order_amount']
];

set_flash('success', 'Coupon "' . $coupon['code'] . '" applied successfully!');
redirect('cart/index.php');
