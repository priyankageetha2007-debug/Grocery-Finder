<?php
/**
 * Administrator Layout Header
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/auth.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - Grocery Finder</title>

  <!-- Google Fonts & FontAwesome -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Custom Claymorphism Stylesheet -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container pb-4">

  <!-- Admin Claymorphism Navbar Header -->
  <nav class="navbar navbar-expand-lg clay-navbar bg-white">
    <div class="container-fluid px-0">
      
      <a class="brand-logo" href="dashboard.php">
        <i class="fa-solid fa-user-shield text-danger"></i> Admin Control Panel
      </a>

      <button class="navbar-toggler btn-clay btn-clay-secondary p-2" type="button" data-bs-toggle="collapse" data-bs-target="#adminTopNav">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="collapse navbar-collapse" id="adminTopNav">
        <div class="ms-auto d-flex align-items-center gap-3">
          <a href="../index.php" class="btn-clay btn-clay-secondary btn-clay-sm" target="_blank">
            <i class="fa-solid fa-store"></i> View Storefront
          </a>

          <a href="../logout.php" class="btn-clay btn-clay-danger btn-clay-sm">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
          </a>

          <div class="dropdown">
            <button class="btn-clay btn-clay-danger btn-clay-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa-solid fa-user-gear me-1"></i> Administrator (<?= e($currentUser['name']) ?>)
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 16px;">
              <li><a class="dropdown-item text-danger fw-semibold" href="../logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
            </ul>
          </div>
        </div>
      </div>

    </div>
  </nav>

  <!-- Flash Notification Container -->
  <?= displayFlashMessages() ?>

  <!-- Admin 2-Column Sidebar Layout -->
  <div class="admin-layout">
    
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
      <h6 class="fw-bold text-uppercase text-muted px-3 mb-3 small">Main Menu</h6>
      <ul class="admin-sidebar-nav">
        <li>
          <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i> Dashboard
          </a>
        </li>
        <li>
          <a href="products.php" class="<?= in_array($currentPage, ['products.php', 'add-product.php', 'edit-product.php']) ? 'active' : '' ?>">
            <i class="fa-solid fa-boxes-stacked"></i> Products Catalog
          </a>
        </li>
        <li>
          <a href="categories.php" class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-layer-group"></i> Categories
          </a>
        </li>
        <li>
          <a href="aisles.php" class="<?= $currentPage === 'aisles.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-map-location-dot"></i> Supermarket Aisles
          </a>
        </li>
        <li>
          <a href="staff.php" class="<?= $currentPage === 'staff.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-users-gear"></i> Employee Accounts
          </a>
        </li>
        <li>
          <a href="bills.php" class="<?= $currentPage === 'bills.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-file-invoice"></i> Sales Invoices
          </a>
        </li>
        <li>
          <a href="reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-chart-line"></i> Analytics &amp; Logs
          </a>
        </li>
      </ul>
    </aside>

    <!-- Main Content Area -->
    <main class="admin-main-content">
