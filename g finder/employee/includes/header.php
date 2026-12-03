<?php
/**
 * Employee Portal Header Layout
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/auth.php';

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Employee Portal - Grocery Finder</title>

  <!-- Google Fonts & FontAwesome -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Custom Claymorphism Styles -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container pb-4">

  <!-- Employee Claymorphism Navbar Header -->
  <nav class="navbar navbar-expand-lg clay-navbar bg-white">
    <div class="container-fluid px-0">
      
      <a class="brand-logo" href="dashboard.php">
        <i class="fa-solid fa-clipboard-check text-warning"></i> Employee Portal
      </a>

      <button class="navbar-toggler btn-clay btn-clay-secondary p-2" type="button" data-bs-toggle="collapse" data-bs-target="#employeeNav">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="collapse navbar-collapse" id="employeeNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="dashboard.php"><i class="fa-solid fa-gauge text-warning me-1"></i> Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="stock-update.php"><i class="fa-solid fa-boxes-packing text-warning me-1"></i> Stock Update Tool</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="location-editor.php"><i class="fa-solid fa-map-location-dot text-warning me-1"></i> Aisle Location Editor</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="bills.php"><i class="fa-solid fa-file-invoice text-warning me-1"></i> View Sales Bills</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="reports.php"><i class="fa-solid fa-chart-pie text-warning me-1"></i> Stock Reports</a>
          </li>
        </ul>

        <div class="d-flex align-items-center gap-3">
          <a href="../index.php" class="btn-clay btn-clay-secondary btn-clay-sm" target="_blank" title="View Public Storefront">
            <i class="fa-solid fa-store"></i> Storefront
          </a>

          <a href="../logout.php" class="btn-clay btn-clay-danger btn-clay-sm">
            <i class="fa-solid fa-right-from-bracket"></i> Logout
          </a>

          <div class="dropdown">
            <button class="btn-clay btn-clay-accent btn-clay-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <i class="fa-solid fa-user-clock me-1"></i> <?= e($currentUser['name']) ?>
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
