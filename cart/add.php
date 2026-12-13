<?php
/**
 * Krishna Shopping - Add to Cart Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart/index.php');
}

$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
$buyNow = !empty($_POST['buy_now']);

$db = Database::getConnection();

// Check product exists and has stock
$stmt = $db->prepare("SELECT id, name, price, discount_price, stock_quantity, is_active FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product || !$product['is_active']) {
    set_flash('danger', 'Product is no longer available.');
    redirect('products/index.php');
}

if ($product['stock_quantity'] < 1) {
    set_flash('danger', 'Sorry, ' . htmlspecialchars($product['name']) . ' is currently out of stock.');
    redirect('products/detail.php?id=' . $productId);
}

$userId = is_logged_in() ? $_SESSION['user_id'] : null;
$sessionId = $_SESSION['session_id'];

// Check if item already in cart
if ($userId) {
    $cStmt = $db->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $cStmt->execute([$userId, $productId]);
} else {
    $cStmt = $db->prepare("SELECT id, quantity FROM cart WHERE session_id = ? AND product_id = ?");
    $cStmt->execute([$sessionId, $productId]);
}
$existingCartItem = $cStmt->fetch();

if ($existingCartItem) {
    $newQty = $existingCartItem['quantity'] + $quantity;
    if ($newQty > $product['stock_quantity']) {
        $newQty = $product['stock_quantity'];
        set_flash('warning', 'Only ' . $product['stock_quantity'] . ' units available in stock. Quantity adjusted.');
    }
    $upStmt = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $upStmt->execute([$newQty, $existingCartItem['id']]);
} else {
    if ($quantity > $product['stock_quantity']) {
        $quantity = $product['stock_quantity'];
    }
    $insStmt = $db->prepare("INSERT INTO cart (user_id, session_id, product_id, quantity) VALUES (?, ?, ?, ?)");
    $insStmt->execute([$userId, $sessionId, $productId, $quantity]);
}

if ($buyNow) {
    redirect('checkout/index.php');
} else {
    set_flash('success', 'Added "' . htmlspecialchars($product['name']) . '" to your shopping cart.');
    redirect('cart/index.php');
}
