<?php
/**
 * Read-only Stock Inventory Reports (Employee Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch Category Breakdown
$stmtCat = $db->query("
    SELECT c.name, COUNT(p.id) AS total_products, SUM(p.stock_quantity) AS total_stock 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY total_stock ASC
");
$catBreakdown = $stmtCat->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-chart-pie text-warning me-2"></i> Inventory Status Reports</h2>
    <p class="text-muted mb-0">Read-only overview of current supermarket category stock levels.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="clay-card">
  <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-boxes-stacked text-success me-2"></i> Category Stock Inventory Levels</h4>

  <div class="clay-table-container">
    <table class="clay-table">
      <thead>
        <tr>
          <th>Category Name</th>
          <th class="text-center">Total Products</th>
          <th class="text-end">Total Stock Units</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($catBreakdown as $row): ?>
          <tr>
            <td class="fw-bold"><?= e($row['name']) ?></td>
            <td class="text-center fw-semibold"><?= (int)$row['total_products'] ?></td>
            <td class="text-end fw-bold text-primary fs-6"><?= number_format((int)$row['total_stock']) ?> units</td>
            <td>
              <?php if ((int)$row['total_stock'] <= 20): ?>
                <span class="clay-badge badge-low-stock"><i class="fa-solid fa-triangle-exclamation"></i> Low Category Volume</span>
              <?php else: ?>
                <span class="clay-badge badge-in-stock"><i class="fa-solid fa-circle-check"></i> Healthy Stock</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
