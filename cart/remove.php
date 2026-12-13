<?php
/**
 * Krishna Shopping - Remove Item from Cart Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

$cartId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getConnection();

$userId = is_logged_in() ? $_SESSION['user_id'] : null;
$sessionId = $_SESSION['session_id'];

if ($userId) {
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$cartId, $userId]);
} else {
    $stmt = $db->prepare("DELETE FROM cart WHERE id = ? AND session_id = ?");
    $stmt->execute([$cartId, $sessionId]);
}

set_flash('success', 'Item removed from your shopping cart.');
redirect('cart/index.php');
