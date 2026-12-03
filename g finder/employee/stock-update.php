<?php
/**
 * Stock Update Tool & Audit Trail Recorder
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';

$db = getDBConnection();
$currentUser = getCurrentUser();
$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Stock Quantity Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStock = filter_var($_POST['stock_quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);

    if ($productId === false || $newStock === false) {
        setFlash('danger', 'Invalid stock quantity. Stock must be a non-negative integer.');
    } else {
        try {
            $db->beginTransaction();
            // Lock stock while updating and recording its audit entry.
            $stmt = $db->prepare("SELECT id, name, stock_quantity FROM products WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();

            if ($product) {
                $oldStock = (int)$product['stock_quantity'];

                if ($oldStock !== $newStock) {
                    // Update stock in products table
                    $updateStmt = $db->prepare("UPDATE products SET stock_quantity = :stock WHERE id = :id");
                    $updateStmt->execute([':stock' => $newStock, ':id' => $productId]);

                    // Insert audit log in stock_logs
                    $logStmt = $db->prepare("
                        INSERT INTO stock_logs (product_id, staff_id, field_changed, old_value, new_value)
                        VALUES (:prod_id, :staff_id, 'stock_quantity', :old_val, :new_val)
                    ");
                    $logStmt->execute([
                        ':prod_id' => $productId,
                        ':staff_id' => $currentUser['id'],
                        ':old_val' => (string)$oldStock,
                        ':new_val' => (string)$newStock
                    ]);

                    setFlash('success', 'Updated stock for "' . $product['name'] . '" from ' . $oldStock . ' to ' . $newStock . '. Log recorded.');
                } else {
                    setFlash('info', 'No change made to stock quantity.');
                }
            } else {
                setFlash('danger', 'Product not found.');
            }
            $db->commit();
        } catch (PDOException $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Stock update failed: ' . $error->getMessage());
            setFlash('danger', 'Could not update stock. Please try again.');
        }
    }

    header('Location: stock-update.php?id=' . $productId);
    exit;
}

// Fetch All Products for Selection Dropdown
$products = $db->query("
    SELECT p.id, p.name, p.stock_quantity, p.aisle_number, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    ORDER BY p.name ASC
")->fetchAll();

$selectedProduct = null;
if ($selectedId > 0) {
    foreach ($products as $p) {
        if ((int)$p['id'] === $selectedId) {
            $selectedProduct = $p;
            break;
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="row align-items-center mb-4">
  <div class="col-md-8">
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-boxes-packing text-warning me-2"></i> Fast Stock Update Tool</h2>
    <p class="text-muted mb-0">Update item inventory counts. Every change is logged to the audit log with your employee ID.</p>
  </div>
  <div class="col-md-4 text-md-end">
    <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
  </div>
</div>

<div class="row g-4">
  
  <!-- Left Column: Update Form -->
  <div class="col-lg-6">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-pen-to-square text-success me-2"></i> Update Product Quantity</h4>

      <form action="stock-update.php" method="POST">
        <?= csrfField() ?>

        <div class="mb-4">
          <label class="form-label fw-semibold">Select Grocery Product</label>
          <select name="product_id" class="form-select clay-input" onchange="window.location.href='stock-update.php?id='+this.value" required>
            <option value="">-- Choose Product --</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= $p['id'] ?>" <?= $selectedId === (int)$p['id'] ? 'selected' : '' ?>>
                <?= e($p['name']) ?> (Current: <?= $p['stock_quantity'] ?> left - <?= e($p['aisle_number']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($selectedProduct): ?>
          <div class="p-3 rounded-4 bg-light mb-4 border">
            <h6 class="fw-bold text-dark mb-1"><?= e($selectedProduct['name']) ?></h6>
            <small class="text-muted d-block mb-2">Category: <?= e($selectedProduct['category_name']) ?> | Location: <?= e($selectedProduct['aisle_number']) ?></small>
            <?= getStockBadge((int)$selectedProduct['stock_quantity']) ?>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">New Stock Quantity <span class="text-danger">*</span></label>
            <input type="number" name="stock_quantity" class="form-control clay-input fs-4 text-center fw-bold" value="<?= (int)$selectedProduct['stock_quantity'] ?>" min="0" required>
            <small class="text-muted d-block mt-1">Must be an integer &ge; 0.</small>
          </div>

          <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
            <i class="fa-solid fa-floppy-disk me-2"></i> Save New Stock Count
          </button>
        <?php else: ?>
          <div class="alert alert-info">Please select a product from the dropdown above to edit its stock.</div>
        <?php endif; ?>

      </form>
    </div>
  </div>

  <!-- Right Column: Quick Stock List Table -->
  <div class="col-lg-6">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list-check text-primary me-2"></i> Quick Stock List</h4>

      <div class="clay-table-container" style="max-height: 460px; overflow-y: auto;">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Aisle</th>
              <th>Current Stock</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td class="fw-bold"><?= e($p['name']) ?></td>
                <td><small class="text-muted"><?= e($p['aisle_number']) ?></small></td>
                <td><?= getStockBadge((int)$p['stock_quantity']) ?></td>
                <td>
                  <a href="stock-update.php?id=<?= $p['id'] ?>" class="btn-clay btn-clay-sm btn-clay-secondary">Select</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
