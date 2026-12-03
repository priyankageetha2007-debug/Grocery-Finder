<?php
/**
 * Employee Dashboard
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch Inventory Summary Stats
$lowStockCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_quantity > 0 AND stock_quantity <= 10")->fetchColumn();
$outOfStockCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 0")->fetchColumn();
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Fetch Urgent Restock Needed Items (Out of Stock or Low Stock <= 10)
$stmtUrgent = $db->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock_quantity <= 10 
    ORDER BY p.stock_quantity ASC 
    LIMIT 10
");
$urgentItems = $stmtUrgent->fetchAll();

// Fetch Recent Audit Log Entries made by current employee
$currentUser = getCurrentUser();
$stmtLogs = $db->prepare("
    SELECT sl.*, p.name AS product_name 
    FROM stock_logs sl 
    JOIN products p ON sl.product_id = p.id 
    WHERE sl.staff_id = :staff_id 
    ORDER BY sl.created_at DESC 
    LIMIT 5
");
$stmtLogs->execute([':staff_id' => $currentUser['id']]);
$recentLogs = $stmtLogs->fetchAll();
?>

<div class="row align-items-center mb-4">
  <div class="col-md-8">
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-clipboard-user text-warning me-2"></i> Employee Operations Dashboard</h2>
    <p class="text-muted mb-0">Manage floor inventory levels, update aisle placements, and review stock alerts.</p>
  </div>
  <div class="col-md-4 text-md-end mt-3 mt-md-0">
    <a href="stock-update.php" class="btn-clay btn-clay-accent"><i class="fa-solid fa-pen-to-square"></i> Quick Stock Update</a>
  </div>
</div>

<!-- Key Inventory Metrics Grid -->
<div class="row g-4 mb-5">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fee2e2; color:#ef4444;"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <h3 class="text-danger"><?= number_format($outOfStockCount) ?></h3>
      <p class="text-muted fw-semibold mb-0">Out of Stock Items</p>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fef3c7; color:#d97706;"><i class="fa-solid fa-circle-exclamation"></i></div>
      <h3 class="text-warning"><?= number_format($lowStockCount) ?></h3>
      <p class="text-muted fw-semibold mb-0">Low Stock Warnings (&le; 10)</p>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
      <h3><?= number_format($totalProducts) ?></h3>
      <p class="text-muted fw-semibold mb-0">Total Supermarket Products</p>
    </div>
  </div>
</div>

<div class="row g-4">
  
  <!-- Restock Needed Column -->
  <div class="col-lg-8">
    <div class="clay-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-bell text-danger me-2"></i> Items Requiring Restock</h4>
        <a href="stock-update.php" class="btn-clay btn-clay-secondary btn-clay-sm">Update Inventory</a>
      </div>

      <?php if (empty($urgentItems)): ?>
        <div class="alert alert-success my-3">
          <i class="fa-solid fa-circle-check me-2"></i> All product inventory levels are healthy!
        </div>
      <?php else: ?>
        <div class="clay-table-container">
          <table class="clay-table">
            <thead>
              <tr>
                <th>Product Name</th>
                <th>Category</th>
                <th>Aisle Location</th>
                <th>Stock</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($urgentItems as $item): ?>
                <tr>
                  <td class="fw-bold"><?= e($item['name']) ?></td>
                  <td><?= e($item['category_name']) ?></td>
                  <td>
                    <span class="clay-badge badge-aisle"><i class="fa-solid fa-location-dot"></i> <?= e($item['aisle_number']) ?></span>
                  </td>
                  <td><?= getStockBadge((int)$item['stock_quantity']) ?></td>
                  <td>
                    <a href="stock-update.php?id=<?= $item['id'] ?>" class="btn-clay btn-clay-sm btn-clay-accent">Update</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <!-- Employee Audit History Column -->
  <div class="col-lg-4">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Your Recent Logs</h4>
      
      <?php if (empty($recentLogs)): ?>
        <p class="text-muted small">No recent stock edits recorded for your session today.</p>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($recentLogs as $log): ?>
            <div class="list-group-item bg-transparent px-0">
              <div class="d-flex justify-content-between align-items-start">
                <h6 class="fw-bold text-dark mb-1"><?= e($log['product_name']) ?></h6>
                <small class="text-muted"><?= date('H:i', strtotime($log['created_at'])) ?></small>
              </div>
              <small class="text-secondary d-block">
                Field: <code><?= e($log['field_changed']) ?></code> 
                (<?= e($log['old_value']) ?> &rarr; <strong class="text-success"><?= e($log['new_value']) ?></strong>)
              </small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
