<?php
/**
 * Supermarket Location Editor Tool (Aisle / Section / Shelf)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';

$db = getDBConnection();
$currentUser = getCurrentUser();
$selectedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle Location Update Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $aisleNumber = is_string($_POST['aisle_number'] ?? null) ? trim($_POST['aisle_number']) : '';
    $sectionName = is_string($_POST['section_name'] ?? null) ? trim($_POST['section_name']) : '';
    $shelfNumber = is_string($_POST['shelf_number'] ?? null) ? trim($_POST['shelf_number']) : '';

    if ($productId === false || preg_match('/\A.{1,20}\z/us', $aisleNumber) !== 1 || preg_match('/\A.{1,50}\z/us', $sectionName) !== 1 || preg_match('/\A.{1,50}\z/us', $shelfNumber) !== 1) {
        setFlash('danger', 'Please provide valid Aisle, Section, and Shelf info.');
    } else {
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("SELECT * FROM products WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();

            if ($product) {
                $updateStmt = $db->prepare("
                    UPDATE products 
                    SET aisle_number = :aisle, section_name = :section, shelf_number = :shelf 
                    WHERE id = :id
                ");
                $updateStmt->execute([
                    ':aisle' => $aisleNumber,
                    ':section' => $sectionName,
                    ':shelf' => $shelfNumber,
                    ':id' => $productId
                ]);

                // Log location edit in stock_logs
                $logStmt = $db->prepare("
                    INSERT INTO stock_logs (product_id, staff_id, field_changed, old_value, new_value)
                    VALUES (:prod_id, :staff_id, 'location', :old_val, :new_val)
                ");
                $oldLocation = $product['aisle_number'] . ' | ' . $product['section_name'] . ' | ' . $product['shelf_number'];
                $newLocation = $aisleNumber . ' | ' . $sectionName . ' | ' . $shelfNumber;

                $logStmt->execute([
                    ':prod_id' => $productId,
                    ':staff_id' => $currentUser['id'],
                    ':old_val' => $oldLocation,
                    ':new_val' => $newLocation
                ]);

                setFlash('success', 'Updated location for "' . $product['name'] . '" to ' . $newLocation . '.');
            } else {
                setFlash('danger', 'Product not found.');
            }
            $db->commit();
        } catch (PDOException $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Location update failed: ' . $error->getMessage());
            setFlash('danger', 'Could not update the location. Please try again.');
        }
    }

    header('Location: location-editor.php?id=' . $productId);
    exit;
}

// Fetch All Products
$products = $db->query("SELECT id, name, aisle_number, section_name, shelf_number FROM products ORDER BY name ASC")->fetchAll();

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
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-map-location-dot text-warning me-2"></i> Aisle Location Editor</h2>
    <p class="text-muted mb-0">Update the physical shelf, section, and aisle placement of items in the supermarket floor layout.</p>
  </div>
  <div class="col-md-4 text-md-end">
    <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
  </div>
</div>

<div class="row g-4">
  
  <div class="col-lg-6">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-pen-to-square text-success me-2"></i> Edit Product Location</h4>

      <form action="location-editor.php" method="POST">
        <?= csrfField() ?>

        <div class="mb-4">
          <label class="form-label fw-semibold">Select Product</label>
          <select name="product_id" class="form-select clay-input" onchange="window.location.href='location-editor.php?id='+this.value" required>
            <option value="">-- Choose Product --</option>
            <?php foreach ($products as $p): ?>
              <option value="<?= $p['id'] ?>" <?= $selectedId === (int)$p['id'] ? 'selected' : '' ?>>
                <?= e($p['name']) ?> (Current: <?= e($p['aisle_number']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <?php if ($selectedProduct): ?>
          <div class="mb-3">
            <label class="form-label fw-semibold">Aisle Number (e.g. Aisle 01 to Aisle 08)</label>
            <input type="text" name="aisle_number" class="form-control clay-input" value="<?= e($selectedProduct['aisle_number']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label fw-semibold">Section Name (e.g. Dairy, Grains, Produce)</label>
            <input type="text" name="section_name" class="form-control clay-input" value="<?= e($selectedProduct['section_name']) ?>" required>
          </div>

          <div class="mb-4">
            <label class="form-label fw-semibold">Shelf Position (e.g. Top Shelf, Middle Shelf, Bottom Bin)</label>
            <input type="text" name="shelf_number" class="form-control clay-input" value="<?= e($selectedProduct['shelf_number']) ?>" required>
          </div>

          <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
            <i class="fa-solid fa-floppy-disk me-2"></i> Update Supermarket Location
          </button>
        <?php else: ?>
          <div class="alert alert-info">Please choose a product from the dropdown list to edit location parameters.</div>
        <?php endif; ?>

      </form>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-table text-primary me-2"></i> Current Floor Locations</h4>

      <div class="clay-table-container" style="max-height: 460px; overflow-y: auto;">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Aisle</th>
              <th>Section</th>
              <th>Shelf</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <tr>
                <td class="fw-bold"><?= e($p['name']) ?></td>
                <td><span class="clay-badge badge-aisle"><?= e($p['aisle_number']) ?></span></td>
                <td><?= e($p['section_name']) ?></td>
                <td><small class="text-muted"><?= e($p['shelf_number']) ?></small></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
