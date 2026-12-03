<?php
/**
 * Transactional Checkout & Bill Generation Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$cartTotals = getCartTotals();
$cartItems = $cartTotals['items'];

if (empty($cartItems)) {
    setFlash('warning', 'Your cart is empty. Please add items before checking out.');
    header('Location: products.php');
    exit;
}

// Handle Checkout Form Submission (Database Transaction)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $db = getDBConnection();
    $sessionId = getCartSessionId();

    try {
        foreach (['customer_name', 'customer_phone', 'customer_email'] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                throw new Exception('Please enter valid customer details.');
            }
        }
        $customerName = trim($_POST['customer_name'] ?? '') ?: 'Guest Customer';
        $customerPhone = trim($_POST['customer_phone'] ?? '');
        $customerEmail = trim($_POST['customer_email'] ?? '');
        if (mb_strlen($customerName) > 100 || mb_strlen($customerPhone) > 20 || mb_strlen($customerEmail) > 100) {
            throw new Exception('Customer details exceed the allowed length.');
        }
        if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Please enter a valid email address.');
        }
        // Begin Transaction
        $db->beginTransaction();

        // 1. Lock and re-validate cart items & stock
        $stmtLock = $db->prepare("
            SELECT c.quantity, p.id AS product_id, p.name, p.price, p.stock_quantity, cat.status AS category_status
            FROM cart c
            JOIN products p ON c.product_id = p.id
            JOIN categories cat ON cat.id = p.category_id
            WHERE c.session_id = :session_id
            FOR UPDATE
        ");
        $stmtLock->execute([':session_id' => $sessionId]);
        $lockedItems = $stmtLock->fetchAll();

        if (empty($lockedItems)) {
            throw new Exception("Cart items are no longer available.");
        }

        $grandTotal = 0.0;
        $totalItemsCount = 0;

        foreach ($lockedItems as $item) {
            if ((int)$item['quantity'] < 1 || $item['category_status'] !== 'active') {
                throw new Exception('An item in your cart is no longer available. Please remove it and try again.');
            }
            if ($item['stock_quantity'] < $item['quantity']) {
                throw new Exception("Insufficient stock for \"" . $item['name'] . "\". Only " . $item['stock_quantity'] . " unit(s) left.");
            }
            $itemSubtotal = (float)$item['price'] * (int)$item['quantity'];
            $grandTotal += $itemSubtotal;
            $totalItemsCount += (int)$item['quantity'];
        }

        // 2. Generate unique Invoice Number
        $invoiceNumber = generateInvoiceNumber();

        // 3. Create Bill record
        $stmtBill = $db->prepare("
            INSERT INTO bills (invoice_number, customer_name, customer_phone, customer_email, total_amount, item_count)
            VALUES (:invoice, :name, :phone, :email, :total, :count)
        ");
        $stmtBill->execute([
            ':invoice' => $invoiceNumber,
            ':name' => $customerName,
            ':phone' => $customerPhone,
            ':email' => $customerEmail,
            ':total' => $grandTotal,
            ':count' => $totalItemsCount
        ]);
        $billId = (int)$db->lastInsertId();

        // 4. Create Bill Items snapshots & deduct product stock
        $stmtItem = $db->prepare("
            INSERT INTO bill_items (bill_id, product_id, product_name, unit_price, quantity, subtotal)
            VALUES (:bill_id, :product_id, :name, :price, :qty, :subtotal)
        ");

        $stmtDeduct = $db->prepare("
            UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :id
        ");

        foreach ($lockedItems as $item) {
            $subtotal = (float)$item['price'] * (int)$item['quantity'];

            // Insert line item snapshot
            $stmtItem->execute([
                ':bill_id' => $billId,
                ':product_id' => $item['product_id'],
                ':name' => $item['name'],
                ':price' => $item['price'],
                ':qty' => $item['quantity'],
                ':subtotal' => $subtotal
            ]);

            // Deduct stock quantity
            $stmtDeduct->execute([
                ':qty' => $item['quantity'],
                ':id' => $item['product_id']
            ]);
        }

        // 5. Clear cart for this session
        $stmtClear = $db->prepare("DELETE FROM cart WHERE session_id = :session_id");
        $stmtClear->execute([':session_id' => $sessionId]);

        // Commit Transaction
        $db->commit();

        setFlash('success', 'Checkout successful! Invoice ' . $invoiceNumber . ' generated.');
        header('Location: bill.php?invoice=' . urlencode($invoiceNumber));
        exit;

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        setFlash('danger', 'Checkout Failed: ' . $e->getMessage());
        header('Location: cart.php');
        exit;
    }
}
?>

<div class="mb-3">
  <a href="cart.php" class="btn-clay btn-clay-secondary btn-clay-sm"><i class="fa-solid fa-arrow-left"></i> Return to Cart</a>
</div>

<div class="row g-4">
  
  <!-- Customer Billing Form Column -->
  <div class="col-lg-7">
    <div class="clay-card">
      <h3 class="fw-bold text-dark mb-3"><i class="fa-solid fa-user-pen text-success me-2"></i> Customer Details</h3>
      <p class="text-muted mb-4">Enter customer information for invoice generation. Guest checkout is supported.</p>

      <form action="checkout.php" method="POST">
        <?= csrfField() ?>

        <div class="mb-3">
          <label class="form-label fw-semibold">Customer Full Name <span class="text-danger">*</span></label>
          <input type="text" name="customer_name" class="form-control clay-input" placeholder="e.g. John Doe" value="Guest Customer" maxlength="100" required>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label fw-semibold">Phone Number (Optional)</label>
            <input type="tel" name="customer_phone" class="form-control clay-input" placeholder="e.g. +91 9876543210" maxlength="20">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Email Address (Optional)</label>
            <input type="email" name="customer_email" class="form-control clay-input" placeholder="e.g. john@example.com" maxlength="100">
          </div>
        </div>

        <div class="p-3 rounded-4 bg-light mb-4 border">
          <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-circle-check text-success me-1"></i> Stock Re-Verification Guarantee</h6>
          <small class="text-muted">Prices and stock availability will be re-verified directly against the database inside an atomic transaction upon order placement.</small>
        </div>

        <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
          <i class="fa-solid fa-file-invoice-dollar me-2"></i> Generate Supermarket Bill
        </button>
      </form>

    </div>
  </div>

  <!-- Items Review Column -->
  <div class="col-lg-5">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-basket-shopping text-warning me-2"></i> Items to Purchase</h4>

      <div class="list-group list-group-flush mb-4">
        <?php foreach ($cartItems as $item): ?>
          <div class="list-group-item bg-transparent px-0 d-flex justify-content-between align-items-center">
            <div>
              <h6 class="fw-bold mb-0"><?= e($item['name']) ?></h6>
              <small class="text-muted"><?= (int)$item['quantity'] ?> × <?= formatPrice((float)$item['price']) ?> (Aisle: <?= e($item['aisle_number']) ?>)</small>
            </div>
            <span class="fw-bold text-success"><?= formatPrice($item['subtotal']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Total Quantity:</span>
        <span class="fw-bold text-dark"><?= $cartTotals['item_count'] ?> items</span>
      </div>

      <hr>

      <div class="d-flex justify-content-between">
        <span class="fs-5 fw-bold text-dark">Total Bill Amount:</span>
        <span class="fs-4 fw-bold text-success"><?= formatPrice($cartTotals['grand_total']) ?></span>
      </div>

    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
