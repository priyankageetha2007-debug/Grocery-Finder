<?php
/**
 * Edit Product Form (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/product-form.php';

$db = getDBConnection();
$productId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

$stmt = $db->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Product not found.');
    header('Location: products.php');
    exit;
}

$categoryStmt = $db->prepare("SELECT id, name FROM categories WHERE status = 'active' OR id = :current_category ORDER BY name ASC");
$categoryStmt->execute([':current_category' => $product['category_id']]);
$categories = $categoryStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    [$values, $valid] = readProductForm($_POST, $categories);
    $name = $values['name'];
    $categoryId = $values['category_id'];
    $description = $values['description'];
    $price = $values['price'];
    $stockQuantity = $values['stock_quantity'];
    $aisleNumber = $values['aisle_number'];
    $sectionName = $values['section_name'];
    $shelfNumber = $values['shelf_number'];

    if (!$valid) {
        setFlash('danger', 'Please provide a valid category, positive price, non-negative whole stock quantity, and all required product and location fields.');
    } else {
        $imageName = $product['image'];
        if (!empty($_FILES['image']['name'])) {
            $uploaded = uploadProductImage($_FILES['image'], '../uploads/');
            if ($uploaded) {
                $imageName = $uploaded;
            }
        }

        $updateStmt = $db->prepare("
            UPDATE products 
            SET category_id = :cat, name = :name, description = :desc, price = :price, 
                stock_quantity = :stock, aisle_number = :aisle, section_name = :section, 
                shelf_number = :shelf, image = :img 
            WHERE id = :id
        ");
        $updateStmt->execute([
            ':cat' => $categoryId,
            ':name' => $name,
            ':desc' => $description,
            ':price' => $price,
            ':stock' => $stockQuantity,
            ':aisle' => $aisleNumber,
            ':section' => $sectionName,
            ':shelf' => $shelfNumber,
            ':img' => $imageName,
            ':id' => $productId
        ]);

        setFlash('success', 'Product "' . $name . '" updated successfully!');
        header('Location: products.php');
        exit;
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-pen-to-square text-success me-2"></i> Edit Product #<?= $productId ?></h2>
    <p class="text-muted mb-0">Modify product pricing, description, stock count, or supermarket aisle location.</p>
  </div>
  <a href="products.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Products</a>
</div>

<div class="clay-card" style="max-width: 800px; margin: 0 auto;">
  <form action="edit-product.php?id=<?= $productId ?>" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>

    <div class="row g-3 mb-3">
      <div class="col-md-8">
        <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control clay-input" value="<?= e($product['name']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select clay-input" required>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Description</label>
      <textarea name="description" class="form-control clay-input" rows="3"><?= e($product['description']) ?></textarea>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label fw-semibold">Price (₹) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="price" class="form-control clay-input" value="<?= $product['price'] ?>" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
        <input type="number" name="stock_quantity" class="form-control clay-input" value="<?= $product['stock_quantity'] ?>" min="0" required>
      </div>
    </div>

    <h5 class="fw-bold text-dark mt-4 mb-3"><i class="fa-solid fa-map-pin text-primary me-2"></i> Supermarket Location Details</h5>

    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Aisle Number <span class="text-danger">*</span></label>
        <input type="text" name="aisle_number" class="form-control clay-input" value="<?= e($product['aisle_number']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Section Name <span class="text-danger">*</span></label>
        <input type="text" name="section_name" class="form-control clay-input" value="<?= e($product['section_name']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Shelf Position <span class="text-danger">*</span></label>
        <input type="text" name="shelf_number" class="form-control clay-input" value="<?= e($product['shelf_number']) ?>" required>
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label fw-semibold">Replace Product Image (Optional)</label>
      <input type="file" name="image" class="form-control clay-input" accept="image/*">
      <small class="text-muted">Current Image: <code><?= e($product['image']) ?></code></small>
    </div>

    <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
      <i class="fa-solid fa-floppy-disk me-2"></i> Save Product Changes
    </button>

  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
