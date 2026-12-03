<?php
/**
 * Product Categories Browser Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

$stmt = $db->query("
    SELECT c.*, COUNT(p.id) AS product_count, SUM(p.stock_quantity) AS total_stock 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY c.name ASC
");
$categories = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-border-all text-success me-2"></i> Supermarket Categories</h2>
    <p class="text-muted mb-0">Select a category to view all available products and their supermarket locations.</p>
  </div>
  <a href="products.php" class="btn-clay btn-clay-secondary">View All Products</a>
</div>

<div class="row g-4">
  <?php foreach ($categories as $cat): ?>
    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
      <div class="clay-card text-center h-100 d-flex flex-column justify-content-between">
        
        <div>
          <div class="stat-icon mb-3" style="width: 70px; height: 70px; font-size: 1.8rem;">
            <i class="fa-solid <?= e($cat['icon']) ?>"></i>
          </div>
          <h4 class="fw-bold text-dark mb-2"><?= e($cat['name']) ?></h4>
          <p class="text-muted small mb-3"><?= e($cat['description'] ?: 'Fresh items stocked in this aisle section.') ?></p>
        </div>

        <div>
          <div class="d-flex justify-content-center gap-2 mb-3">
            <span class="badge bg-light text-dark border px-3 py-2">
              <i class="fa-solid fa-boxes-stacked text-success me-1"></i> <?= $cat['product_count'] ?> Products
            </span>
            <span class="badge bg-light text-dark border px-3 py-2">
              <i class="fa-solid fa-warehouse text-info me-1"></i> <?= (int)$cat['total_stock'] ?> Units
            </span>
          </div>

          <a href="products.php?category=<?= $cat['id'] ?>" class="btn-clay btn-clay-sm w-100 justify-content-center">
            Browse Category <i class="fa-solid fa-arrow-right"></i>
          </a>
        </div>

      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
