<?php
/**
 * Printable Invoice & Bill Viewer Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$invoiceNumber = is_string($_GET['invoice'] ?? null) ? trim($_GET['invoice']) : '';
$db = getDBConnection();

$stmtBill = $db->prepare("SELECT * FROM bills WHERE invoice_number = :invoice");
$stmtBill->execute([':invoice' => $invoiceNumber]);
$bill = $stmtBill->fetch();

if (!$bill) {
    setFlash('danger', 'Invoice not found.');
    header('Location: index.php');
    exit;
}

$stmtItems = $db->prepare("
    SELECT bi.*, p.aisle_number, p.section_name 
    FROM bill_items bi 
    LEFT JOIN products p ON bi.product_id = p.id 
    WHERE bi.bill_id = :bill_id 
    ORDER BY bi.id ASC
");
$stmtItems->execute([':bill_id' => $bill['id']]);
$billItems = $stmtItems->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-file-invoice text-success me-2"></i> Supermarket Bill / Receipt</h2>
    <p class="text-muted mb-0">Official purchase receipt generated for invoice #<?= e($bill['invoice_number']) ?></p>
  </div>
  <div class="d-flex gap-2">
    <button onclick="window.print()" class="btn-clay btn-clay-accent">
      <i class="fa-solid fa-print"></i> Print Receipt
    </button>
    <a href="products.php" class="btn-clay btn-clay-secondary">
      <i class="fa-solid fa-cart-plus"></i> New Shopping Session
    </a>
  </div>
</div>

<!-- Printable Receipt Paper -->
<div class="invoice-paper">
  
  <div class="row align-items-center mb-4 pb-3 border-bottom">
    <div class="col-6">
      <h3 class="fw-bold text-success mb-1">
        <i class="fa-solid fa-basket-shopping me-2"></i> Grocery Finder
      </h3>
      <p class="text-muted small mb-0">Supermarket Product &amp; Shopping System</p>
      <small class="text-muted">123 Supermarket Boulevard, City Center</small>
    </div>
    <div class="col-6 text-end">
      <h4 class="fw-bold text-dark mb-1">INVOICE</h4>
      <span class="badge bg-success fs-6 px-3 py-2">#<?= e($bill['invoice_number']) ?></span>
      <p class="text-muted small mt-2 mb-0">Date: <?= date('d M Y, h:i A', strtotime($bill['created_at'])) ?></p>
    </div>
  </div>

  <div class="row mb-4">
    <div class="col-6">
      <h6 class="fw-bold text-uppercase text-muted small">Customer Information</h6>
      <p class="fw-bold mb-0 text-dark"><?= e($bill['customer_name']) ?></p>
      <?php if (!empty($bill['customer_phone'])): ?>
        <small class="text-muted d-block">Phone: <?= e($bill['customer_phone']) ?></small>
      <?php endif; ?>
      <?php if (!empty($bill['customer_email'])): ?>
        <small class="text-muted d-block">Email: <?= e($bill['customer_email']) ?></small>
      <?php endif; ?>
    </div>
    <div class="col-6 text-end">
      <h6 class="fw-bold text-uppercase text-muted small">Payment Status</h6>
      <span class="badge bg-light text-success border border-success fw-bold px-3 py-2"><i class="fa-solid fa-circle-check"></i> PAID IN FULL</span>
    </div>
  </div>

  <table class="table table-bordered align-middle mb-4">
    <thead class="table-light">
      <tr>
        <th style="width: 50px;">#</th>
        <th>Item Description</th>
        <th>Supermarket Location</th>
        <th class="text-center">Qty</th>
        <th class="text-end">Unit Price</th>
        <th class="text-end">Subtotal</th>
      </tr>
    </thead>
    <tbody>
      <?php $count = 1; foreach ($billItems as $item): ?>
        <tr>
          <td><?= $count++ ?></td>
          <td class="fw-bold"><?= e($item['product_name']) ?></td>
          <td>
            <small class="text-muted"><?= e($item['aisle_number'] ?: 'Floor Shelf') ?></small>
          </td>
          <td class="text-center fw-bold"><?= (int)$item['quantity'] ?></td>
          <td class="text-end"><?= formatPrice((float)$item['unit_price']) ?></td>
          <td class="text-end fw-bold"><?= formatPrice((float)$item['subtotal']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
    <tfoot>
      <tr>
        <td colspan="4" class="border-0"></td>
        <td class="text-end fw-bold fs-6">Grand Total:</td>
        <td class="text-end fw-bold fs-5 text-success"><?= formatPrice((float)$bill['total_amount']) ?></td>
      </tr>
    </tfoot>
  </table>

  <div class="text-center pt-3 border-top">
    <p class="fw-bold text-dark mb-1">Thank you for shopping at Grocery Finder Supermarket!</p>
    <small class="text-muted">Please retain this receipt for any returns or exchanges within 7 days.</small>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
