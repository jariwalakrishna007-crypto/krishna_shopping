<?php
/**
 * Krishna Shopping - Customer Logout
 */
require_once __DIR__ . '/config/app.php';

unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);
unset($_SESSION['coupon']);

set_flash('info', 'You have been signed out successfully.');
redirect('index.php');
