<?php
/**
 * Aisle & Supermarket Location Manager (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch Aisle Summary Groups
$aisleSummary = $db->query("
    SELECT aisle_number, COUNT(*) AS product_count, GROUP_CONCAT(DISTINCT section_name SEPARATOR ', ') AS sections
    FROM products 
    GROUP BY aisle_number 
    ORDER BY aisle_number ASC
")->fetchAll();

// Fetch all products
$products = $db->query("SELECT id, name, aisle_number, section_name, shelf_number FROM products ORDER BY aisle_number ASC, name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-map-location-dot text-success me-2"></i> Supermarket Aisles Manager</h2>
    <p class="text-muted mb-0">Overview of store aisle distribution and physical product placement.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<!-- Aisle Summary Grid Cards -->
<div class="row g-4 mb-4">
  <?php foreach ($aisleSummary as $aisle): ?>
    <div class="col-md-3">
      <div class="clay-card">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="clay-badge badge-aisle fs-6"><i class="fa-solid fa-location-dot"></i> <?= e($aisle['aisle_number']) ?></span>
          <span class="badge bg-light text-dark border"><?= $aisle['product_count'] ?> products</span>
        </div>
        <small class="text-muted d-block">Sections: <strong><?= e($aisle['sections']) ?></strong></small>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Product Aisle Listing Table -->
<div class="clay-card">
  <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-table text-primary me-2"></i> Full Floor Map Matrix</h4>

  <div class="clay-table-container">
    <table class="clay-table">
      <thead>
        <tr>
          <th>Aisle Number</th>
          <th>Section</th>
          <th>Shelf Level</th>
          <th>Product Name</th>
          <th class="text-end">Edit Location</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><span class="clay-badge badge-aisle"><?= e($p['aisle_number']) ?></span></td>
            <td class="fw-bold"><?= e($p['section_name']) ?></td>
            <td><small class="text-muted"><?= e($p['shelf_number']) ?></small></td>
            <td class="fw-bold text-dark"><?= e($p['name']) ?></td>
            <td class="text-end">
              <a href="edit-product.php?id=<?= $p['id'] ?>" class="btn-clay btn-clay-sm btn-clay-secondary">
                <i class="fa-solid fa-pen-to-square"></i> Edit
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
