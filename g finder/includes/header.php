<?php
/**
 * Customer Storefront Header Layout
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart-functions.php';
require_once __DIR__ . '/auth-functions.php';

$cartCount = getCartItemCount();
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Grocery Finder in Supermarket</title>

  <!-- Google Fonts & FontAwesome -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Custom Claymorphism Styles -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container pb-4">

  <!-- Claymorphism Navbar Header -->
  <nav class="navbar navbar-expand-lg clay-navbar">
    <div class="container-fluid px-0">
      
      <a class="brand-logo" href="index.php">
        <i class="fa-solid fa-basket-shopping"></i> Grocery Finder
      </a>

      <button class="navbar-toggler btn-clay btn-clay-secondary p-2" type="button" data-bs-toggle="collapse" data-bs-target="#storefrontNav">
        <i class="fa-solid fa-bars"></i>
      </button>

      <div class="collapse navbar-collapse" id="storefrontNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-1">
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="index.php"><i class="fa-solid fa-house text-success me-1"></i> Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="products.php"><i class="fa-solid fa-magnifying-glass text-success me-1"></i> Products</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="categories.php"><i class="fa-solid fa-border-all text-success me-1"></i> Categories</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="about.php"><i class="fa-solid fa-circle-info text-success me-1"></i> About</a>
          </li>
          <li class="nav-item">
            <a class="nav-link fw-semibold px-3 text-dark" href="contact.php"><i class="fa-solid fa-envelope text-success me-1"></i> Contact</a>
          </li>
        </ul>

        <div class="d-flex align-items-center gap-3">
          <!-- Cart Button with Counter Badge -->
          <a href="cart.php" class="btn-clay btn-clay-accent text-white">
            <i class="fa-solid fa-cart-shopping"></i> Cart
            <span class="badge rounded-pill bg-white text-dark ms-1" id="cart-count-badge"><?= $cartCount ?></span>
          </a>

          <!-- User Role Status / Account Portal Dropdown -->
          <?php if ($currentUser): ?>
            <div class="dropdown">
              <button class="btn-clay btn-clay-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-user-gear me-1"></i> <?= e($currentUser['name']) ?>
              </button>
              <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 16px;">
                <?php if ($currentUser['role'] === 'admin'): ?>
                  <li><a class="dropdown-menu-item dropdown-item fw-semibold" href="admin/dashboard.php"><i class="fa-solid fa-gauge text-success me-2"></i> Admin Portal</a></li>
                <?php elseif ($currentUser['role'] === 'employee'): ?>
                  <li><a class="dropdown-menu-item dropdown-item fw-semibold" href="employee/dashboard.php"><i class="fa-solid fa-clipboard-check text-success me-2"></i> Employee Portal</a></li>
                <?php endif; ?>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-menu-item dropdown-item text-danger fw-semibold" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a></li>
              </ul>
            </div>
          <?php else: ?>
            <div class="dropdown">
              <a href="login.php" class="btn-clay btn-clay-secondary dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Staff Login
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 16px;">
                <li><a class="dropdown-item fw-semibold" href="employee/login.php"><i class="fa-solid fa-user-clock text-warning me-2"></i> Employee Login</a></li>
                <li><a class="dropdown-item fw-semibold" href="admin/login.php"><i class="fa-solid fa-user-shield text-danger me-2"></i> Admin Login</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item fw-semibold text-primary" href="login.php"><i class="fa-solid fa-right-to-bracket me-2"></i> Staff Portal Login</a></li>
              </ul>
            </div>
          <?php endif; ?>

        </div>
      </div>

    </div>
  </nav>

  <!-- Flash Notification Container -->
  <?= displayFlashMessages() ?>
