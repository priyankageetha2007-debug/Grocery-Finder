<?php
/**
 * Employee Dedicated Login Portal
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/../includes/auth-functions.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn() && hasRole(['employee', 'admin'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (attemptLogin($username, $password, 'employee')) {
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Employee Login - Grocery Finder</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 py-4">

<div class="container" style="max-width: 480px;">
  <?= displayFlashMessages() ?>

  <div class="clay-card">
    <div class="text-center mb-4">
      <div class="stat-icon mb-3" style="width: 70px; height: 70px; font-size: 1.8rem; background:#fef3c7; color:#d97706;">
        <i class="fa-solid fa-user-clock"></i>
      </div>
      <h3 class="fw-bold text-dark mb-1">Employee Portal Login</h3>
      <p class="text-muted small">Sign in with your staff account to update stock and aisle placement.</p>
    </div>

    <form action="login.php" method="POST">
      <?= csrfField() ?>

      <div class="mb-3">
        <label class="form-label fw-semibold">Employee Username</label>
        <input type="text" name="username" class="form-control clay-input" placeholder="e.g. employee" value="employee" required autofocus>
      </div>

      <div class="mb-4">
        <label class="form-label fw-semibold">Password</label>
        <input type="password" name="password" class="form-control clay-input" placeholder="Enter employee password" value="emp123" required>
      </div>

      <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center mb-3">
        <i class="fa-solid fa-right-to-bracket me-2"></i> Employee Sign In
      </button>
    </form>

    <div class="text-center mt-3">
      <a href="../index.php" class="text-muted text-decoration-none small"><i class="fa-solid fa-arrow-left"></i> Return to Main Website</a>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/script.js"></script>
</body>
</html>
