<?php
/**
 * Krishna Shopping - Update Cart Quantity Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart/index.php');
}

$cartId = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

$db = Database::getConnection();
$userId = is_logged_in() ? $_SESSION['user_id'] : null;
$sessionId = $_SESSION['session_id'];

// Verify ownership of the cart item
if ($userId) {
    $stmt = $db->prepare("
        SELECT c.*, p.stock_quantity, p.name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.id = ? AND c.user_id = ?
    ");
    $stmt->execute([$cartId, $userId]);
} else {
    $stmt = $db->prepare("
        SELECT c.*, p.stock_quantity, p.name 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.id = ? AND c.session_id = ?
    ");
    $stmt->execute([$cartId, $sessionId]);
}
$cartItem = $stmt->fetch();

if ($cartItem) {
    if ($quantity <= 0) {
        $del = $db->prepare("DELETE FROM cart WHERE id = ?");
        $del->execute([$cartId]);
        set_flash('info', 'Item removed from your cart.');
    } else {
        if ($quantity > $cartItem['stock_quantity']) {
            $quantity = $cartItem['stock_quantity'];
            set_flash('warning', 'Only ' . $cartItem['stock_quantity'] . ' units available for ' . htmlspecialchars($cartItem['name']));
        }
        $up = $db->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $up->execute([$quantity, $cartId]);
        set_flash('success', 'Cart updated successfully.');
    }
}

redirect('cart/index.php');
