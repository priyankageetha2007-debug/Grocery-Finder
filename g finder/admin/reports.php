<?php
/**
 * Reports, Business Analytics & Audit Trail Logs (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch Category Revenue & Product Distribution
$stmtCatSales = $db->query("
    SELECT c.name, COUNT(p.id) AS total_products,
           COALESCE(SUM(p.stock_quantity), 0) AS current_stock,
           COALESCE(SUM(sales.revenue), 0) AS category_revenue
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    LEFT JOIN (
        SELECT product_id, SUM(subtotal) AS revenue
        FROM bill_items
        GROUP BY product_id
    ) sales ON p.id = sales.product_id
    GROUP BY c.id, c.name
    ORDER BY category_revenue DESC
");
$catSales = $stmtCatSales->fetchAll();

// Fetch Top Selling Products
$stmtTopSold = $db->query("
    SELECT bi.product_name, SUM(bi.quantity) AS total_sold, SUM(bi.subtotal) AS total_revenue
    FROM bill_items bi
    GROUP BY bi.product_name
    ORDER BY total_sold DESC
    LIMIT 5
");
$topSold = $stmtTopSold->fetchAll();

// Fetch Full Audit Trail from stock_logs
$stmtAudit = $db->query("
    SELECT sl.*, p.name AS product_name, s.name AS staff_name, s.role AS staff_role 
    FROM stock_logs sl 
    JOIN products p ON sl.product_id = p.id 
    JOIN staff s ON sl.staff_id = s.id 
    ORDER BY sl.created_at DESC 
    LIMIT 50
");
$auditLogs = $stmtAudit->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-chart-line text-success me-2"></i> System Analytics &amp; Audit Logs</h2>
    <p class="text-muted mb-0">Sales breakdown by category, top-performing items, and immutable inventory audit history.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="row g-4 mb-4">
  
  <!-- Category Performance Table -->
  <div class="col-lg-7">
    <div class="clay-card h-100">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-layer-group text-primary me-2"></i> Category Revenue Breakdown</h4>
      
      <div class="clay-table-container">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Category</th>
              <th class="text-center">Products</th>
              <th class="text-center">Current Stock</th>
              <th class="text-end">Total Revenue</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($catSales as $cs): ?>
              <tr>
                <td class="fw-bold"><?= e($cs['name']) ?></td>
                <td class="text-center"><?= (int)$cs['total_products'] ?></td>
                <td class="text-center"><?= (int)$cs['current_stock'] ?></td>
                <td class="text-end fw-bold text-success"><?= formatPrice((float)$cs['category_revenue']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Performing Products Column -->
  <div class="col-lg-5">
    <div class="clay-card h-100">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-trophy text-warning me-2"></i> Top Selling Grocery Items</h4>
      
      <?php if (empty($topSold)): ?>
        <p class="text-muted">No checkout sales data available yet.</p>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($topSold as $top): ?>
            <div class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
              <div>
                <h6 class="fw-bold mb-0 text-dark"><?= e($top['product_name']) ?></h6>
                <small class="text-muted"><?= (int)$top['total_sold'] ?> units sold</small>
              </div>
              <span class="fw-bold text-success"><?= formatPrice((float)$top['total_revenue']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>

</div>

<!-- Full Inventory Audit Trail Logs -->
<div class="clay-card">
  <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left text-danger me-2"></i> Immutable Inventory Audit Trail (`stock_logs`)</h4>

  <?php if (empty($auditLogs)): ?>
    <div class="alert alert-info text-center my-3">No inventory modification audit logs recorded yet.</div>
  <?php else: ?>
    <div class="clay-table-container">
      <table class="clay-table">
        <thead>
          <tr>
            <th>Timestamp</th>
            <th>Staff Member</th>
            <th>Role</th>
            <th>Product Changed</th>
            <th>Field</th>
            <th>Old Value</th>
            <th>New Value</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($auditLogs as $log): ?>
            <tr>
              <td><small class="text-muted"><?= date('d M Y, H:i:s', strtotime($log['created_at'])) ?></small></td>
              <td class="fw-bold"><?= e($log['staff_name']) ?></td>
              <td><span class="badge <?= $log['staff_role'] === 'admin' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= ucfirst($log['staff_role']) ?></span></td>
              <td class="fw-semibold"><?= e($log['product_name']) ?></td>
              <td><code><?= e($log['field_changed']) ?></code></td>
              <td><span class="text-danger"><?= e($log['old_value']) ?></span></td>
              <td><span class="text-success fw-bold"><?= e($log['new_value']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
