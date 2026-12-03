<?php
/**
 * Unified Login Portal (Customer / Staff / Admin)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

if (isLoggedIn()) {
    $user = getCurrentUser();
    if ($user['role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: employee/dashboard.php');
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (attemptLogin($username, $password)) {
        $user = getCurrentUser();
        if ($user['role'] === 'admin') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: employee/dashboard.php');
        }
        exit;
    }
}
?>

<?= displayFlashMessages() ?>

<div class="row justify-content-center py-4">
  <div class="col-md-6 col-lg-5">
    <div class="clay-card">
      
      <div class="text-center mb-4">
        <div class="stat-icon mb-3" style="width: 70px; height: 70px; font-size: 1.8rem; background:#dcfce7; color:#15803d;">
          <i class="fa-solid fa-user-shield"></i>
        </div>
        <h3 class="fw-bold text-dark mb-1">Staff &amp; Admin Portal</h3>
        <p class="text-muted small">Sign in to manage supermarket products, stock levels, or system settings.</p>
      </div>

      <form action="login.php" method="POST">
        <?= csrfField() ?>

        <div class="mb-3">
          <label class="form-label fw-semibold">Username or Email</label>
          <input type="text" name="username" class="form-control clay-input" placeholder="e.g. admin or employee" required autofocus>
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold">Password</label>
          <input type="password" name="password" class="form-control clay-input" placeholder="Enter password" required>
        </div>

        <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center mb-3">
          <i class="fa-solid fa-right-to-bracket me-2"></i> Log In
        </button>
      </form>

      <div class="p-3 rounded-4 bg-light text-center border">
        <small class="text-muted d-block fw-semibold mb-1">Default Demo Credentials:</small>
        <div class="d-flex justify-content-center gap-3 small">
          <span><strong>Admin:</strong> admin / admin123</span>
          <span><strong>Staff:</strong> employee / emp123</span>
        </div>
      </div>

    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
