<?php
/**
 * Krishna Shopping - Cancel Order Handler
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

if (!in_array($order['order_status'], ['Pending', 'Processing'])) {
    set_flash('danger', 'This order is already ' . strtolower($order['order_status']) . ' and cannot be cancelled.');
    redirect('account/order-detail.php?id=' . $orderId);
}

try {
    $db->beginTransaction();

    // 1. Restore product inventory
    $itemStmt = $db->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $itemStmt->execute([$orderId]);
    $items = $itemStmt->fetchAll();

    $restoreStmt = $db->prepare("UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?");
    foreach ($items as $item) {
        if (!empty($item['product_id'])) {
            $restoreStmt->execute([$item['quantity'], $item['product_id']]);
        }
    }

    // 2. Set order status to Cancelled
    $upStmt = $db->prepare("UPDATE orders SET order_status = 'Cancelled' WHERE id = ?");
    $upStmt->execute([$orderId]);

    // 3. Update payment status if paid
    if ($order['payment_status'] === 'Paid') {
        $pUp = $db->prepare("UPDATE orders SET payment_status = 'Refunded' WHERE id = ?");
        $pUp->execute([$orderId]);

        $payUp = $db->prepare("UPDATE payments SET payment_status = 'Refunded' WHERE order_id = ?");
        $payUp->execute([$orderId]);
    }

    $db->commit();
    set_flash('success', 'Order #' . $order['order_number'] . ' has been cancelled successfully.');
} catch (Exception $e) {
    $db->rollBack();
    set_flash('danger', 'Failed to cancel order: ' . $e->getMessage());
}

redirect('account/order-detail.php?id=' . $orderId);
