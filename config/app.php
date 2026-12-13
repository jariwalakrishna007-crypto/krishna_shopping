<?php
/**
 * Krishna Shopping - Application Configuration & Global Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application Constants
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Krishna Shopping');
}

// Dynamic base URL detection (supports both local /krishna_shopping and Railway root /)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (($_SERVER['SERVER_PORT'] ?? 80) == 443);
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$basePath = (stripos($scriptName, '/krishna_shopping/') === 0 || $scriptName === '/krishna_shopping') ? '/krishna_shopping' : '';
$baseUrl = getenv('APP_URL') ?: ($protocol . $host . $basePath);

if (!defined('APP_URL')) {
    define('APP_URL', rtrim($baseUrl, '/'));
}

if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

require_once ROOT_PATH . '/config/database.php';

// Guest Session Identifier for Cart
if (!isset($_SESSION['session_id'])) {
    $_SESSION['session_id'] = bin2hex(random_bytes(16));
}

/**
 * URL Builder
 */
function url($path = '') {
    $path = ltrim($path, '/');
    return APP_URL . ($path ? '/' . $path : '');
}

/**
 * Asset URL
 */
function asset($path) {
    return url('assets/' . ltrim($path, '/'));
}

/**
 * Uploaded Media URL
 */
function upload_url($folder, $filename) {
    if (empty($filename)) {
        return asset('images/placeholder.svg');
    }
    // Check uploads directory first
    $filePath = ROOT_PATH . '/uploads/' . $folder . '/' . $filename;
    if (file_exists($filePath)) {
        return url('uploads/' . $folder . '/' . $filename);
    }
    return url('uploads/' . $folder . '/' . $filename);
}

/**
 * Currency Formatter (INR)
 */
function format_price($amount) {
    return '₹' . number_format((float)$amount, 2);
}

/**
 * Input Sanitizer
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Flash Message Setter
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Flash Message Getter
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect Helper
 */
function redirect($url) {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        $url = url($url);
    }
    header("Location: $url");
    exit();
}

/**
 * Customer Authentication Helpers
 */
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function current_user() {
    if (!is_logged_in()) return null;
    static $user = null;
    if ($user === null) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, name, email, phone, status, created_at FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
    return $user;
}

function require_login() {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? url();
        set_flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Admin Authentication Helpers
 */
function is_admin_logged_in() {
    return !empty($_SESSION['admin_id']);
}

function current_admin() {
    if (!is_admin_logged_in()) return null;
    static $admin = null;
    if ($admin === null) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, username, email, full_name, role FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();
    }
    return $admin;
}

function require_admin() {
    if (!is_admin_logged_in()) {
        set_flash('danger', 'Admin access required. Please sign in.');
        redirect('admin/login.php');
    }
}

/**
 * Cart Item Count Helper
 */
function get_cart_count() {
    $db = Database::getConnection();
    if (is_logged_in()) {
        $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        $stmt = $db->prepare("SELECT SUM(quantity) as total FROM cart WHERE session_id = ?");
        $stmt->execute([$_SESSION['session_id']]);
    }
    $res = $stmt->fetch();
    return (int)($res['total'] ?? 0);
}

/**
 * Wishlist Count Helper
 */
function get_wishlist_count() {
    if (!is_logged_in()) return 0;
    $db = Database::getConnection();
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $res = $stmt->fetch();
    return (int)($res['total'] ?? 0);
}

/**
 * Check if product is in wishlist
 */
function is_in_wishlist($product_id) {
    if (!is_logged_in()) return false;
    $db = Database::getConnection();
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $product_id]);
    return (bool)$stmt->fetch();
}

/**
 * CSRF Protection
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], (string)$token);
}

/**
 * Discount Percentage Calculator
 */
function calc_discount_pct($price, $discount_price) {
    if ($price > 0 && $discount_price > 0 && $discount_price < $price) {
        return round((($price - $discount_price) / $price) * 100);
    }
    return 0;
}
