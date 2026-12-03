<?php
/**
 * Supermarket Home Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

// Fetch Live Supermarket Statistics
$totalProducts = (int)$db->query("SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id WHERE c.status = 'active'")->fetchColumn();
$totalCategories = (int)$db->query("SELECT COUNT(*) FROM categories WHERE status = 'active'")->fetchColumn();
$totalAisles = (int)$db->query("SELECT COUNT(DISTINCT p.aisle_number) FROM products p JOIN categories c ON p.category_id = c.id WHERE c.status = 'active'")->fetchColumn();
$inStockProducts = (int)$db->query("SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id WHERE c.status = 'active' AND p.stock_quantity > 0")->fetchColumn();

// Fetch Popular Categories
$stmtCat = $db->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY product_count DESC 
    LIMIT 6
");
$popularCategories = $stmtCat->fetchAll();

// Fetch Featured Products (Random 8 products)
$stmtProd = $db->query("
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.stock_quantity > 0 AND c.status = 'active'
    ORDER BY RAND() 
    LIMIT 8
");
$featuredProducts = $stmtProd->fetchAll();
?>

<!-- Hero Banner Section -->
<div class="hero-section">
  <h1 class="hero-title"><i class="fa-solid fa-cart-flatbed-suitcases text-warning me-2"></i> Find Your Groceries Faster</h1>
  <p class="hero-subtitle">Search products, locate their exact supermarket aisle, check live stock availability, and build your cart seamlessly.</p>

  <div class="hero-search-box">
    <form action="products.php" method="GET" class="d-flex">
      <input type="text" name="q" class="form-control clay-input live-search-input" placeholder="Search rice, milk, apples, tea, biscuits..." required>
      <button type="submit" class="btn-clay btn-clay-accent">
        <i class="fa-solid fa-magnifying-glass"></i> Search
      </button>
    </form>
  </div>
</div>

<!-- Supermarket Live Statistics Metrics Cards -->
<div class="row g-4 mb-5">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
      <h3><?= number_format($totalProducts) ?></h3>
      <p class="text-muted fw-semibold mb-0">Total Products</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#fef3c7; color:#d97706;"><i class="fa-solid fa-layer-group"></i></div>
      <h3><?= number_format($totalCategories) ?></h3>
      <p class="text-muted fw-semibold mb-0">Active Categories</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#e0f2fe; color:#0284c7;"><i class="fa-solid fa-map-location-dot"></i></div>
      <h3><?= number_format($totalAisles) ?></h3>
      <p class="text-muted fw-semibold mb-0">Supermarket Aisles</p>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon" style="background:#dcfce7; color:#16a34a;"><i class="fa-solid fa-square-check"></i></div>
      <h3><?= number_format($inStockProducts) ?></h3>
      <p class="text-muted fw-semibold mb-0">Items Ready in Stock</p>
    </div>
  </div>
</div>

<!-- Popular Categories Section -->
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-grip text-success me-2"></i> Popular Categories</h3>
  <a href="categories.php" class="btn-clay btn-clay-secondary btn-clay-sm">View All Categories <i class="fa-solid fa-arrow-right"></i></a>
</div>

<div class="row g-3 mb-5">
  <?php foreach ($popularCategories as $cat): ?>
    <div class="col-6 col-md-4 col-lg-2">
      <a href="products.php?category=<?= $cat['id'] ?>" class="clay-pill w-100 justify-content-center text-center flex-column py-3 h-100">
        <i class="fa-solid <?= e($cat['icon']) ?> fa-2x text-success mb-1"></i>
        <span><?= e($cat['name']) ?></span>
        <small class="text-muted fw-normal"><?= $cat['product_count'] ?> items</small>
      </a>
    </div>
  <?php endforeach; ?>
</div>

<!-- Featured Products Section -->
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="fw-bold text-dark mb-0"><i class="fa-solid fa-star text-warning me-2"></i> Featured Products</h3>
  <a href="products.php" class="btn-clay btn-clay-secondary btn-clay-sm">Browse Full Catalog <i class="fa-solid fa-arrow-right"></i></a>
</div>

<div class="row g-4">
  <?php foreach ($featuredProducts as $prod): ?>
    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
      <div class="clay-card product-card">
        
        <div class="product-img-wrapper">
          <img src="<?= e(getProductImage($prod['image'] ?? null)) ?>" alt="<?= e($prod['name']) ?>">
        </div>

        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="badge bg-light text-dark fw-normal border"><i class="fa-solid fa-tag text-muted me-1"></i> <?= e($prod['category_name']) ?></span>
          <span class="clay-badge badge-aisle"><i class="fa-solid fa-location-dot"></i> <?= e($prod['aisle_number']) ?></span>
        </div>

        <h5 class="product-title"><?= e($prod['name']) ?></h5>

        <div class="mt-auto">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="product-price"><?= formatPrice((float)$prod['price']) ?></span>
            <?= getStockBadge((int)$prod['stock_quantity']) ?>
          </div>

          <div class="d-grid gap-2">
            <a href="product-details.php?id=<?= $prod['id'] ?>" class="btn-clay btn-clay-secondary btn-clay-sm justify-content-center">
              <i class="fa-solid fa-location-crosshairs"></i> View &amp; Locate
            </a>

            <form action="cart.php" method="POST">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
              <input type="hidden" name="quantity" value="1">
              <button type="submit" class="btn-clay btn-clay-sm w-100 justify-content-center">
                <i class="fa-solid fa-cart-plus"></i> Add to Cart
              </button>
            </form>
          </div>
        </div>

      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
