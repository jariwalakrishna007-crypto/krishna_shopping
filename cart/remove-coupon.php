<?php
/**
 * Krishna Shopping - Remove Applied Coupon Handler
 */
require_once dirname(__DIR__) . '/config/app.php';

unset($_SESSION['coupon']);
set_flash('info', 'Coupon removed.');
redirect('cart/index.php');
