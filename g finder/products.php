<?php
/**
 * Products Search & Catalog Page
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$selectedCategory = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
$aisleFilter = is_string($_GET['aisle'] ?? null) ? trim($_GET['aisle']) : '';
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$perPage = 24;

// Fetch Categories for Filter Pills
$categories = $db->query("SELECT id, name, icon FROM categories WHERE status = 'active' ORDER BY name ASC")->fetchAll();

// Build Dynamic SQL Query with Prepared Statements
$whereClauses = ["c.status = 'active'"];
$params = [];

if ($searchQuery !== '') {
    $whereClauses[] = "(p.name LIKE :search1 OR p.description LIKE :search2 OR c.name LIKE :search3 OR p.aisle_number LIKE :search4)";
    $params[':search1'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
    $params[':search3'] = '%' . $searchQuery . '%';
    $params[':search4'] = '%' . $searchQuery . '%';
}

if ($selectedCategory > 0) {
    $whereClauses[] = "p.category_id = :category_id";
    $params[':category_id'] = $selectedCategory;
}

if ($aisleFilter !== '') {
    $whereClauses[] = "p.aisle_number = :aisle";
    $params[':aisle'] = $aisleFilter;
}

$whereSql = !empty($whereClauses) ? " WHERE " . implode(' AND ', $whereClauses) : "";

// Count Total Products
$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id" . $whereSql;
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch Paginated Products
$sql = "
    SELECT p.*, c.name AS category_name, c.icon AS category_icon 
    FROM products p 
    JOIN categories c ON p.category_id = c.id
    {$whereSql}
    ORDER BY p.name ASC
    LIMIT :limit OFFSET :offset
";

$stmt = $db->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

// Build Query String for Pagination Links
$queryParams = ['q' => $searchQuery, 'category' => $selectedCategory, 'aisle' => $aisleFilter];
$queryString = http_build_query($queryParams);
$paginationBaseUrl = 'products.php?' . ($queryString ? $queryString . '&' : '');
?>

<div class="row align-items-center mb-4">
  <div class="col-md-6">
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-store text-success me-2"></i> Grocery Product Catalog</h2>
    <p class="text-muted mb-0">Browse 1,000+ items, find aisle locations, or search by keyword.</p>
  </div>
  <div class="col-md-6 text-md-end mt-3 mt-md-0">
    <span class="clay-badge badge-in-stock fs-6 px-3 py-2">
      <i class="fa-solid fa-box"></i> <?= number_format($totalProducts) ?> Products Found
    </span>
  </div>
</div>

<!-- Search Bar & Filters Card -->
<div class="clay-card mb-4">
  <form action="products.php" method="GET" class="row g-3 align-items-center">
    <?php if ($aisleFilter !== ''): ?>
      <input type="hidden" name="aisle" value="<?= e($aisleFilter) ?>">
    <?php endif; ?>
    
    <div class="col-md-6">
      <div class="input-group">
        <span class="input-group-text bg-white border-0 ps-3 rounded-start-pill"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
        <input type="text" name="q" class="form-control clay-input live-search-input rounded-start-0" placeholder="Search by product name, aisle, or category..." value="<?= e($searchQuery) ?>">
      </div>
    </div>

    <div class="col-md-4">
      <select name="category" class="form-select clay-input" onchange="this.form.submit()">
        <option value="0">-- All Categories --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $selectedCategory === (int)$cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-md-2 d-flex gap-2">
      <button type="submit" class="btn-clay w-100 justify-content-center">Filter</button>
      <?php if ($searchQuery !== '' || $selectedCategory > 0 || $aisleFilter !== ''): ?>
        <a href="products.php" class="btn-clay btn-clay-secondary px-3" title="Clear Filters"><i class="fa-solid fa-rotate-left"></i></a>
      <?php endif; ?>
    </div>

  </form>
</div>

<!-- Category Quick Filter Pills -->
<div class="d-flex flex-wrap gap-2 mb-4">
  <a href="products.php" class="clay-pill <?= $selectedCategory === 0 ? 'active' : '' ?>">
    <i class="fa-solid fa-border-all"></i> All Products
  </a>
  <?php foreach ($categories as $cat): ?>
    <a href="products.php?category=<?= $cat['id'] ?>" class="clay-pill <?= $selectedCategory === (int)$cat['id'] ? 'active' : '' ?>">
      <i class="fa-solid <?= e($cat['icon']) ?>"></i> <?= e($cat['name']) ?>
    </a>
  <?php endforeach; ?>
</div>

<!-- Product Cards Grid -->
<?php if (empty($products)): ?>
  <div class="clay-card text-center py-5">
    <i class="fa-solid fa-basket-shopping fa-3x text-muted mb-3"></i>
    <h4>No products found matching your search</h4>
    <p class="text-muted mb-4">Try searching with a different keyword or select another category.</p>
    <a href="products.php" class="btn-clay btn-clay-secondary">Reset Search Filters</a>
  </div>
<?php else: ?>
  <div class="row g-4 mb-4">
    <?php foreach ($products as $prod): ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="clay-card product-card h-100 d-flex flex-column">
          
          <div class="product-img-wrapper mb-3" style="height: 180px; overflow: hidden; border-radius: 12px;">
            <img src="<?= e(getProductImage($prod['image'] ?? null)) ?>" alt="<?= e($prod['name']) ?>" class="w-100 h-100" style="object-fit: cover;">
          </div>

          <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="badge bg-light text-dark fw-normal border"><i class="fa-solid fa-tag text-muted me-1"></i> <?= e($prod['category_name']) ?></span>
            <span class="clay-badge badge-aisle"><i class="fa-solid fa-location-dot"></i> <?= e($prod['aisle_number']) ?></span>
          </div>

          <h5 class="product-title fs-6 fw-bold text-dark mb-2"><?= e($prod['name']) ?></h5>

          <div class="mt-auto">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <span class="product-price fw-bold text-success fs-5"><?= formatPrice((float)$prod['price']) ?></span>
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
                <button type="submit" class="btn-clay btn-clay-sm w-100 justify-content-center" <?= (int)$prod['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                  <i class="fa-solid fa-cart-plus"></i> Add to Cart
                </button>
              </form>
            </div>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination Controls -->
  <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-between align-items-center flex-wrap my-4 gap-2">
      <div class="text-muted small">
        Showing Page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong> (<?= number_format($totalProducts) ?> total items)
      </div>
      <nav aria-label="Product Catalog Pagination">
        <ul class="pagination pagination-sm mb-0">
          <?php if ($page > 1): ?>
            <li class="page-item">
              <a class="page-link" href="<?= e($paginationBaseUrl) ?>page=1">&laquo; First</a>
            </li>
            <li class="page-item">
              <a class="page-link" href="<?= e($paginationBaseUrl) ?>page=<?= $page - 1 ?>">Previous</a>
            </li>
          <?php endif; ?>

          <?php 
          $startP = max(1, $page - 3);
          $endP = min($totalPages, $page + 3);
          for ($p = $startP; $p <= $endP; $p++): 
          ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= e($paginationBaseUrl) ?>page=<?= $p ?>"><?= $p ?></a>
            </li>
          <?php endfor; ?>

          <?php if ($page < $totalPages): ?>
            <li class="page-item">
              <a class="page-link" href="<?= e($paginationBaseUrl) ?>page=<?= $page + 1 ?>">Next</a>
            </li>
            <li class="page-item">
              <a class="page-link" href="<?= e($paginationBaseUrl) ?>page=<?= $totalPages ?>">Last &raquo;</a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
  <?php endif; ?>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
