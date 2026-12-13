<?php
/**
 * Krishna Shopping - Admin Logout
 */
require_once dirname(__DIR__) . '/config/app.php';

unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_role']);

set_flash('info', 'You have been logged out of the Admin Portal.');
redirect('admin/login.php');
