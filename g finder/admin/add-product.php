<?php
/**
 * Add New Product Form (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/product-form.php';

$db = getDBConnection();
$categories = $db->query("SELECT id, name FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();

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
        $imageName = 'default-product.png';
        if (!empty($_FILES['image']['name'])) {
            $uploaded = uploadProductImage($_FILES['image'], '../uploads/');
            if ($uploaded) {
                $imageName = $uploaded;
            }
        }

        $stmt = $db->prepare("
            INSERT INTO products (category_id, name, description, price, stock_quantity, aisle_number, section_name, shelf_number, image)
            VALUES (:cat, :name, :desc, :price, :stock, :aisle, :section, :shelf, :img)
        ");
        $stmt->execute([
            ':cat' => $categoryId,
            ':name' => $name,
            ':desc' => $description,
            ':price' => $price,
            ':stock' => $stockQuantity,
            ':aisle' => $aisleNumber,
            ':section' => $sectionName,
            ':shelf' => $shelfNumber,
            ':img' => $imageName
        ]);

        setFlash('success', 'Created new product "' . $name . '" successfully!');
        header('Location: products.php');
        exit;
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-plus text-success me-2"></i> Add New Product</h2>
    <p class="text-muted mb-0">Add a new item to the supermarket catalog with store aisle mapping.</p>
  </div>
  <a href="products.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Products</a>
</div>

<div class="clay-card" style="max-width: 800px; margin: 0 auto;">
  <form action="add-product.php" method="POST" enctype="multipart/form-data">
    <?= csrfField() ?>

    <div class="row g-3 mb-3">
      <div class="col-md-8">
        <label class="form-label fw-semibold">Product Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control clay-input" placeholder="e.g. Royal Basmati Rice 5kg" required autofocus>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select clay-input" required>
          <option value="">-- Select Category --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label fw-semibold">Description</label>
      <textarea name="description" class="form-control clay-input" rows="3" placeholder="Enter product details and highlights..."></textarea>
    </div>

    <div class="row g-3 mb-3">
      <div class="col-md-6">
        <label class="form-label fw-semibold">Price (₹) <span class="text-danger">*</span></label>
        <input type="number" step="0.01" name="price" class="form-control clay-input" placeholder="0.00" required>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Initial Stock Quantity <span class="text-danger">*</span></label>
        <input type="number" name="stock_quantity" class="form-control clay-input" value="50" min="0" required>
      </div>
    </div>

    <h5 class="fw-bold text-dark mt-4 mb-3"><i class="fa-solid fa-map-pin text-primary me-2"></i> Supermarket Location Details</h5>

    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <label class="form-label fw-semibold">Aisle Number <span class="text-danger">*</span></label>
        <input type="text" name="aisle_number" class="form-control clay-input" placeholder="e.g. Aisle 01" required>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Section Name <span class="text-danger">*</span></label>
        <input type="text" name="section_name" class="form-control clay-input" placeholder="e.g. Grains &amp; Pulses" required>
      </div>
      <div class="col-md-4">
        <label class="form-label fw-semibold">Shelf Position <span class="text-danger">*</span></label>
        <input type="text" name="shelf_number" class="form-control clay-input" placeholder="e.g. Bottom Shelf" required>
      </div>
    </div>

    <div class="mb-4">
      <label class="form-label fw-semibold">Product Image (Optional, max 2MB)</label>
      <input type="file" name="image" class="form-control clay-input" accept="image/*">
    </div>

    <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center">
      <i class="fa-solid fa-floppy-disk me-2"></i> Create Product Record
    </button>

  </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
