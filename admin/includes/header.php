<?php
/**
 * Krishna Shopping - Admin Header Component
 */
if (!defined('ROOT_PATH')) {
    require_once dirname(dirname(__DIR__)) . '/config/app.php';
}

require_admin();

$adminTitle = isset($adminTitle) ? $adminTitle . ' | Admin - ' . APP_NAME : 'Admin Dashboard - ' . APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($adminTitle) ?></title>
  
  <link rel="icon" type="image/svg+xml" href="<?= asset('images/logo.svg') ?>">
  
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  
  <!-- Font Awesome 6 Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
  
  <!-- Custom Admin Styles -->
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
<div class="admin-wrapper">
  <?php require_once __DIR__ . '/sidebar.php'; ?>
  <div class="admin-main">
    <?php require_once __DIR__ . '/navbar.php'; ?>
    <div class="admin-content-body">
      <?php require_once ROOT_PATH . '/includes/alerts.php'; ?>
