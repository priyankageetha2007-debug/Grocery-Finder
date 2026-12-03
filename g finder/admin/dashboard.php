<?php
/**
 * Administrator Control Panel Dashboard
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// System Analytics Counters
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();
$totalCategories = (int)$db->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalBills = (int)$db->query("SELECT COUNT(*) FROM bills")->fetchColumn();
$totalSales = (float)($db->query("SELECT SUM(total_amount) FROM bills")->fetchColumn() ?: 0);
$lowStockCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_quantity > 0 AND stock_quantity <= 10")->fetchColumn();
$outOfStockCount = (int)$db->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 0")->fetchColumn();

// Fetch Recent Sales Invoices
$recentBills = $db->query("SELECT * FROM bills ORDER BY id DESC LIMIT 5")->fetchAll();

// Fetch Recent Stock Audit Activity
$recentLogs = $db->query("
    SELECT sl.*, p.name AS product_name, s.name AS staff_name, s.role AS staff_role 
    FROM stock_logs sl 
    JOIN products p ON sl.product_id = p.id 
    JOIN staff s ON sl.staff_id = s.id 
    ORDER BY sl.created_at DESC 
    LIMIT 6
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-gauge text-danger me-2"></i> Master Dashboard</h2>
    <p class="text-muted mb-0">Overview of store revenue, product catalog metrics, and staff activity.</p>
  </div>
  <a href="add-product.php" class="btn-clay btn-clay-accent"><i class="fa-solid fa-plus"></i> Add New Product</a>
</div>

<!-- Admin Stat Cards Grid -->
<div class="row g-4 mb-4">
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#dcfce7; color:#15803d;"><i class="fa-solid fa-indian-rupee-sign"></i></div>
      <h3 class="text-success"><?= formatPrice($totalSales) ?></h3>
      <p class="text-muted fw-semibold mb-0">Total Store Revenue</p>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#dbeafe; color:#1d4ed8;"><i class="fa-solid fa-file-invoice"></i></div>
      <h3><?= number_format($totalBills) ?></h3>
      <p class="text-muted fw-semibold mb-0">Generated Invoices</p>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
      <h3><?= number_format($totalProducts) ?></h3>
      <p class="text-muted fw-semibold mb-0">Products in Catalog</p>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fee2e2; color:#b91c1c;"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <h3 class="text-danger"><?= number_format($outOfStockCount + $lowStockCount) ?></h3>
      <p class="text-muted fw-semibold mb-0">Stock Alerts</p>
    </div>
  </div>
</div>

<div class="row g-4">
  
  <!-- Recent Sales Invoices Column -->
  <div class="col-lg-7">
    <div class="clay-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-receipt text-success me-2"></i> Recent Checkout Bills</h4>
        <a href="bills.php" class="btn-clay btn-clay-secondary btn-clay-sm">View All Bills</a>
      </div>

      <?php if (empty($recentBills)): ?>
        <p class="text-muted">No bill transactions generated yet.</p>
      <?php else: ?>
        <div class="clay-table-container">
          <table class="clay-table">
            <thead>
              <tr>
                <th>Invoice</th>
                <th>Customer</th>
                <th>Items</th>
                <th class="text-end">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentBills as $b): ?>
                <tr>
                  <td><span class="badge bg-success font-monospace">#<?= e($b['invoice_number']) ?></span></td>
                  <td class="fw-bold"><?= e($b['customer_name']) ?></td>
                  <td class="fw-bold"><?= (int)$b['item_count'] ?> items</td>
                  <td class="text-end fw-bold text-success"><?= formatPrice((float)$b['total_amount']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

    </div>
  </div>

  <!-- Audit Logs Feed Column -->
  <div class="col-lg-5">
    <div class="clay-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-clock-rotate-left text-primary me-2"></i> Staff Audit Activity</h4>
        <a href="reports.php" class="btn-clay btn-clay-secondary btn-clay-sm">All Logs</a>
      </div>

      <?php if (empty($recentLogs)): ?>
        <p class="text-muted">No stock edit logs recorded yet.</p>
      <?php else: ?>
        <div class="list-group list-group-flush">
          <?php foreach ($recentLogs as $log): ?>
            <div class="list-group-item bg-transparent px-0">
              <div class="d-flex justify-content-between align-items-start">
                <h6 class="fw-bold text-dark mb-0"><?= e($log['product_name']) ?></h6>
                <small class="text-muted"><?= date('M d, H:i', strtotime($log['created_at'])) ?></small>
              </div>
              <small class="text-muted d-block mt-1">
                By: <strong class="text-dark"><?= e($log['staff_name']) ?></strong> (<?= e($log['staff_role']) ?>)<br>
                Field: <code><?= e($log['field_changed']) ?></code> (<?= e($log['old_value']) ?> &rarr; <span class="text-success fw-bold"><?= e($log['new_value']) ?></span>)
              </small>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
