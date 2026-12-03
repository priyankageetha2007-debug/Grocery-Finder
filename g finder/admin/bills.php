<?php
/**
 * Full Bills Ledger (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

$stmt = $db->query("SELECT * FROM bills ORDER BY id DESC");
$bills = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-file-invoice text-success me-2"></i> Supermarket Bills Ledger</h2>
    <p class="text-muted mb-0">Full record of all customer checkout invoices and itemized sales transactions.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="clay-card">
  <?php if (empty($bills)): ?>
    <div class="alert alert-info text-center my-3">No bill invoices generated yet.</div>
  <?php else: ?>
    <div class="clay-table-container">
      <table class="clay-table">
        <thead>
          <tr>
            <th>Invoice #</th>
            <th>Customer Name</th>
            <th>Phone / Email</th>
            <th>Date &amp; Time</th>
            <th class="text-center">Items</th>
            <th class="text-end">Total Sales</th>
            <th class="text-center">Receipt Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bills as $b): ?>
            <tr>
              <td><span class="badge bg-success font-monospace fs-6 px-2 py-1">#<?= e($b['invoice_number']) ?></span></td>
              <td class="fw-bold"><?= e($b['customer_name']) ?></td>
              <td>
                <small class="text-muted">
                  <?= e($b['customer_phone'] ?: 'N/A') ?><br>
                  <?= e($b['customer_email']) ?>
                </small>
              </td>
              <td><small class="text-muted"><?= date('d M Y, h:i A', strtotime($b['created_at'])) ?></small></td>
              <td class="text-center fw-bold"><?= (int)$b['item_count'] ?> items</td>
              <td class="text-end fw-bold text-success fs-5"><?= formatPrice((float)$b['total_amount']) ?></td>
              <td class="text-center">
                <a href="../bill.php?invoice=<?= urlencode($b['invoice_number']) ?>" class="btn-clay btn-clay-sm btn-clay-accent" target="_blank">
                  <i class="fa-solid fa-print"></i> View / Print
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
