<?php
/**
 * Customer Storefront Footer Layout
 * Grocery Finder Supermarket System
 */
?>
  <!-- Claymorphism Footer -->
  <footer class="mt-5 pt-4 pb-4">
    <div class="clay-card">
      <div class="row g-4 align-items-center">
        <div class="col-md-6 text-center text-md-start">
          <h5 class="fw-bold text-success mb-1">
            <i class="fa-solid fa-basket-shopping me-2"></i> Grocery Finder Supermarket
          </h5>
          <p class="text-muted small mb-0">Locate products by aisle, check live stock availability, and manage your grocery shopping with ease.</p>
        </div>
        <div class="col-md-6 text-center text-md-end">
          <div class="d-flex justify-content-center justify-content-md-end gap-2 mb-2">
            <a href="index.php" class="clay-pill small py-1 px-3">Home</a>
            <a href="products.php" class="clay-pill small py-1 px-3">Products</a>
            <a href="categories.php" class="clay-pill small py-1 px-3">Categories</a>
            <a href="about.php" class="clay-pill small py-1 px-3">About</a>
          </div>
          <small class="text-muted">&copy; <?= date('Y') ?> Grocery Finder System. Built with PHP 8 &amp; XAMPP.</small>
        </div>
      </div>
    </div>
  </footer>

</div> <!-- End .container -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Application Script -->
<script src="assets/js/script.js"></script>

</body>
</html>
