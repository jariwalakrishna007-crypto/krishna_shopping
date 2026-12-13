<?php
/**
 * Krishna Shopping - Delete Product
 */
require_once dirname(__DIR__) . '/config/app.php';

require_admin();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = Database::getConnection();

$stmt = $db->prepare("SELECT name FROM products WHERE id = ?");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if ($product) {
    $del = $db->prepare("DELETE FROM products WHERE id = ?");
    $del->execute([$productId]);
    set_flash('success', 'Product "' . htmlspecialchars($product['name']) . '" deleted successfully.');
} else {
    set_flash('danger', 'Product not found.');
}

redirect('admin/products.php');
