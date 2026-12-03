<?php
/**
 * Product Details & Supermarket Location Finder Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$productId = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$db = getDBConnection();

$stmt = $db->prepare("
    SELECT p.*, c.name AS category_name, c.icon AS category_icon 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.id = :id AND c.status = 'active'
");
$stmt->execute([':id' => $productId]);
$product = $stmt->fetch();

if (!$product) {
    setFlash('danger', 'Product not found.');
    header('Location: products.php');
    exit;
}

// Fetch 4 related products in the same category
$stmtRelated = $db->prepare("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.category_id = :cat_id AND p.id != :prod_id AND c.status = 'active'
    LIMIT 4
");
$stmtRelated->execute([':cat_id' => $product['category_id'], ':prod_id' => $product['id']]);
$relatedProducts = $stmtRelated->fetchAll();

// Build the location guide from the store's actual aisle labels.
$aisles = $db->query("
    SELECT DISTINCT p.aisle_number
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE c.status = 'active'
    ORDER BY p.aisle_number ASC
")->fetchAll(PDO::FETCH_COLUMN);
?>

<div class="mb-3">
  <a href="products.php" class="btn-clay btn-clay-secondary btn-clay-sm"><i class="fa-solid fa-arrow-left"></i> Back to Products</a>
</div>

<div class="row g-4">
  
  <!-- Left Column: Product Image & Overview -->
  <div class="col-lg-6">
    <div class="clay-card h-100">
      <div class="product-img-wrapper mb-4" style="height: 320px;">
        <img src="<?= e(getProductImage($product['image'] ?? null)) ?>" alt="<?= e($product['name']) ?>" style="max-height: 280px;">
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="clay-badge badge-aisle fs-6"><i class="fa-solid fa-location-dot"></i> <?= e($product['aisle_number']) ?></span>
        <?= getStockBadge((int)$product['stock_quantity']) ?>
      </div>

      <h2 class="fw-bold text-dark mb-2"><?= e($product['name']) ?></h2>
      <p class="text-muted"><i class="fa-solid <?= e($product['category_icon']) ?> text-success me-1"></i> Category: <strong><?= e($product['category_name']) ?></strong></p>
      
      <p class="lead text-secondary mb-4"><?= e($product['description'] ?: 'Fresh supermarket quality item.') ?></p>

      <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-light mb-4">
        <div>
          <small class="text-muted d-block text-uppercase fw-bold">Retail Price</small>
          <span class="product-price fs-2"><?= formatPrice((float)$product['price']) ?></span>
        </div>
        <div>
          <small class="text-muted d-block text-uppercase fw-bold text-end">Available Inventory</small>
          <span class="fs-4 fw-bold text-dark float-end"><?= (int)$product['stock_quantity'] ?> units</span>
        </div>
      </div>

      <!-- Add to Cart Form -->
      <form action="cart.php" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

        <div class="row g-3 align-items-center mb-3">
          <div class="col-auto">
            <label class="fw-bold">Select Quantity:</label>
          </div>
          <div class="col-auto">
            <div class="input-group" style="width: 140px;">
              <button type="button" class="btn btn-outline-secondary qty-btn-minus" <?= (int)$product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>-</button>
              <input type="number" name="quantity" class="form-control text-center qty-input fw-bold" value="1" min="1" max="<?= (int)$product['stock_quantity'] ?>" <?= (int)$product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
              <button type="button" class="btn btn-outline-secondary qty-btn-plus" <?= (int)$product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>+</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center" <?= (int)$product['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
          <i class="fa-solid fa-cart-plus me-2"></i> Add Item to Cart
        </button>
      </form>

    </div>
  </div>

  <!-- Right Column: Where to Find This Product (Supermarket Floor Map) -->
  <div class="col-lg-6">
    <div class="location-card mb-4">
      <div class="location-card-title">
        <i class="fa-solid fa-map-pin fa-lg text-primary"></i> Supermarket Location Guide
      </div>
      <p class="text-dark fw-semibold mb-3">Follow the in-store navigation details below to locate this item directly on the supermarket shelf:</p>

      <div class="location-grid mb-4">
        <div class="location-item">
          <label><i class="fa-solid fa-road"></i> Aisle</label>
          <span><?= e($product['aisle_number']) ?></span>
        </div>
        <div class="location-item">
          <label><i class="fa-solid fa-layer-group"></i> Section</label>
          <span><?= e($product['section_name']) ?></span>
        </div>
        <div class="location-item">
          <label><i class="fa-solid fa-shelves"></i> Shelf Level</label>
          <span><?= e($product['shelf_number']) ?></span>
        </div>
      </div>

      <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-compass me-1"></i> Interactive Supermarket Aisle Map</h6>
      <div class="supermarket-map">
        <?php foreach ($aisles as $aisle): ?>
          <div class="map-aisle <?= $product['aisle_number'] === $aisle ? 'active-aisle' : '' ?>">
            <i class="fa-solid <?= $product['aisle_number'] === $aisle ? 'fa-location-dot text-danger me-1' : 'fa-store me-1' ?>"></i>
            <?= e($aisle) ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Product Location Summary Info Card -->
    <div class="clay-card">
      <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-question text-info me-2"></i> Need Help Finding This Item?</h5>
      <p class="text-muted mb-2">Show this location card on your phone to a store employee for assistance finding this item.</p>
      <div class="d-flex align-items-center gap-2 text-success fw-semibold">
        <i class="fa-solid fa-shield-check"></i> Stock verified live from store database.
      </div>
    </div>
  </div>

</div>

<!-- Related Products Section -->
<?php if (!empty($relatedProducts)): ?>
  <div class="mt-5">
    <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-boxes-packing text-success me-2"></i> More in <?= e($product['category_name']) ?></h4>
    <div class="row g-4">
      <?php foreach ($relatedProducts as $rel): ?>
        <div class="col-12 col-sm-6 col-md-3">
          <div class="clay-card product-card">
            <div class="product-img-wrapper" style="height: 140px;">
              <img src="<?= e(getProductImage($rel['image'] ?? null)) ?>" alt="<?= e($rel['name']) ?>">
            </div>
            <h6 class="product-title"><?= e($rel['name']) ?></h6>
            <div class="d-flex justify-content-between align-items-center mt-auto">
              <span class="fw-bold text-success"><?= formatPrice((float)$rel['price']) ?></span>
              <a href="product-details.php?id=<?= $rel['id'] ?>" class="btn-clay btn-clay-secondary btn-clay-sm">View</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
