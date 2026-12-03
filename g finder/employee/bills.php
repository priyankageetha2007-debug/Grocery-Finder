<?php
/**
 * Read-only Bills Viewer (Employee Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

$stmt = $db->query("SELECT * FROM bills ORDER BY id DESC LIMIT 50");
$bills = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-file-invoice text-warning me-2"></i> Read-Only Sales Invoices</h2>
    <p class="text-muted mb-0">View customer receipts and checkout order history.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="clay-card">
  <?php if (empty($bills)): ?>
    <div class="alert alert-info my-3 text-center">No bill invoices generated yet.</div>
  <?php else: ?>
    <div class="clay-table-container">
      <table class="clay-table">
        <thead>
          <tr>
            <th>Invoice #</th>
            <th>Customer</th>
            <th>Date &amp; Time</th>
            <th class="text-center">Items</th>
            <th class="text-end">Total Amount</th>
            <th class="text-center">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bills as $b): ?>
            <tr>
              <td><span class="badge bg-success font-monospace px-2 py-1">#<?= e($b['invoice_number']) ?></span></td>
              <td class="fw-bold"><?= e($b['customer_name']) ?></td>
              <td><small class="text-muted"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></small></td>
              <td class="text-center fw-bold"><?= (int)$b['item_count'] ?></td>
              <td class="text-end fw-bold text-success fs-6"><?= formatPrice((float)$b['total_amount']) ?></td>
              <td class="text-center">
                <a href="../bill.php?invoice=<?= urlencode($b['invoice_number']) ?>" class="btn-clay btn-clay-sm btn-clay-secondary" target="_blank">
                  <i class="fa-solid fa-eye"></i> View Receipt
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
