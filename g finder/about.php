<?php
/**
 * About Supermarket System Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';
?>

<div class="row align-items-center mb-5">
  <div class="col-lg-6">
    <div class="clay-card">
      <h2 class="fw-bold text-dark mb-3"><i class="fa-solid fa-basket-shopping text-success me-2"></i> About Grocery Finder</h2>
      <p class="lead text-secondary">Grocery Finder is an intelligent, modern supermarket navigation and shopping assistant designed to simplify in-store product discovery and cart management.</p>
      <p class="text-muted">Built for modern supermarket environments, Grocery Finder maps every item in the inventory to specific Aisles, Sections, and Shelves so customers can easily locate goods on floor plans, view stock availability in real time, and generate itemized billing receipts.</p>
      <div class="d-flex gap-2 mt-4">
        <a href="products.php" class="btn-clay btn-clay-accent"><i class="fa-solid fa-magnifying-glass"></i> Explore Catalog</a>
        <a href="contact.php" class="btn-clay btn-clay-secondary">Get in Touch</a>
      </div>
    </div>
  </div>

  <div class="col-lg-6 mt-4 mt-lg-0">
    <div class="clay-card bg-white">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-cubes text-primary me-2"></i> Key System Capabilities</h4>
      <ul class="list-group list-group-flush">
        <li class="list-group-item bg-transparent px-0"><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Aisle Location Tracking:</strong> Direct mapping to Aisles 01-08 with shelf indicators.</li>
        <li class="list-group-item bg-transparent px-0"><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Live Stock Checks:</strong> Real-time inventory status with automatic out-of-stock guards.</li>
        <li class="list-group-item bg-transparent px-0"><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Multi-Role Access Control:</strong> Dedicated portals for Customers, Floor Employees, and Administrators.</li>
        <li class="list-group-item bg-transparent px-0"><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Audit Trail Logging:</strong> Immutable `stock_logs` recording all inventory changes made by staff.</li>
        <li class="list-group-item bg-transparent px-0"><i class="fa-solid fa-check-circle text-success me-2"></i> <strong>Printable Billing:</strong> Transactional order processing with unique invoice numbers.</li>
      </ul>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
