<?php
/**
 * Master Products Management (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

$db = getDBConnection();

$searchQuery = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$selectedCat = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$perPage = 30;

$categories = $db->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();

$whereClauses = [];
$params = [];

if ($searchQuery !== '') {
    $whereClauses[] = "(p.name LIKE :search1 OR p.aisle_number LIKE :search2 OR c.name LIKE :search3)";
    $params[':search1'] = '%' . $searchQuery . '%';
    $params[':search2'] = '%' . $searchQuery . '%';
    $params[':search3'] = '%' . $searchQuery . '%';
}

if ($selectedCat > 0) {
    $whereClauses[] = "p.category_id = :cat_id";
    $params[':cat_id'] = $selectedCat;
}

$whereSql = !empty($whereClauses) ? " WHERE " . implode(' AND ', $whereClauses) : "";

// Count total
$countSql = "SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id = c.id" . $whereSql;
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$totalProducts = (int)$countStmt->fetchColumn();

$totalPages = max(1, ceil($totalProducts / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "
    SELECT p.*, c.name AS category_name 
    FROM products p 
    JOIN categories c ON p.category_id = c.id
    {$whereSql}
    ORDER BY p.id DESC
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

$queryParams = ['q' => $searchQuery, 'category' => $selectedCat];
$queryString = http_build_query($queryParams);
$paginationBaseUrl = 'products.php?' . ($queryString ? $queryString . '&' : '');
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-boxes-stacked text-success me-2"></i> Products Catalog CRUD</h2>
    <p class="text-muted mb-0">Managing <?= number_format($totalProducts) ?> supermarket products, prices, and aisle assignments.</p>
  </div>
  <a href="add-product.php" class="btn-clay btn-clay-accent"><i class="fa-solid fa-plus me-1"></i> Add New Product</a>
</div>

<!-- Search & Filter Controls -->
<div class="clay-card mb-4">
  <form action="products.php" method="GET" class="row g-3">
    <div class="col-md-6">
      <input type="text" name="q" class="form-control clay-input live-search-input" placeholder="Search by name, aisle, category..." value="<?= e($searchQuery) ?>">
    </div>
    <div class="col-md-4">
      <select name="category" class="form-select clay-input" onchange="this.form.submit()">
        <option value="0">-- All Categories --</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= $cat['id'] ?>" <?= $selectedCat === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-2">
      <button type="submit" class="btn-clay w-100 justify-content-center">Search</button>
    </div>
  </form>
</div>

<!-- Products Table -->
<div class="clay-card">
  <?php if (empty($products)): ?>
    <div class="alert alert-info text-center my-3">No products found.</div>
  <?php else: ?>
    <div class="clay-table-container">
      <table class="clay-table align-middle">
        <thead>
          <tr>
            <th>Image</th>
            <th>Product Name</th>
            <th>Category</th>
            <th>Location</th>
            <th>Price</th>
            <th>Stock</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
            <tr>
              <td>
                <img src="<?= e(getProductImage($p['image'] ?? null, '../')) ?>" alt="<?= e($p['name']) ?>" style="width: 48px; height: 48px; object-fit: cover; border-radius: 8px;">
              </td>
              <td>
                <div class="fw-bold text-dark"><?= e($p['name']) ?></div>
                <small class="text-muted">ID: #<?= $p['id'] ?></small>
              </td>
              <td><span class="badge bg-light text-dark border"><?= e($p['category_name']) ?></span></td>
              <td><span class="clay-badge badge-aisle"><i class="fa-solid fa-location-dot"></i> <?= e($p['aisle_number']) ?></span></td>
              <td class="fw-bold text-success"><?= formatPrice((float)$p['price']) ?></td>
              <td><?= getStockBadge((int)$p['stock_quantity']) ?></td>
              <td class="text-end">
                <a href="edit-product.php?id=<?= $p['id'] ?>" class="btn-clay btn-clay-sm btn-clay-secondary me-1" title="Edit Product">
                  <i class="fa-solid fa-pen-to-square"></i>
                </a>

                <form action="delete-product.php" method="POST" class="d-inline confirm-action" data-confirm="Are you sure you want to delete '<?= e($p['name']) ?>'?">
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= $p['id'] ?>">
                  <button type="submit" class="btn-clay btn-clay-sm btn-clay-danger" title="Delete Product">
                    <i class="fa-solid fa-trash-can"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination Controls -->
    <?php if ($totalPages > 1): ?>
      <div class="d-flex justify-content-between align-items-center flex-wrap mt-4 pt-3 border-top gap-2">
        <div class="text-muted small">
          Page <strong><?= $page ?></strong> of <strong><?= $totalPages ?></strong> (<?= number_format($totalProducts) ?> products total)
        </div>
        <nav aria-label="Admin Products Pagination">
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
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
