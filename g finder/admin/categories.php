<?php
/**
 * Category Management Page (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';

$db = getDBConnection();

// Handle Category Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $icon = is_string($_POST['icon'] ?? null) ? trim($_POST['icon']) : 'fa-box';
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

        if (!empty($name)) {
            try {
                $stmt = $db->prepare("INSERT INTO categories (name, icon, description, status) VALUES (:name, :icon, :desc, :status)");
                $stmt->execute([':name' => $name, ':icon' => $icon, ':desc' => $description, ':status' => $status]);
                setFlash('success', 'Created category "' . $name . '".');
            } catch (Exception $e) {
                setFlash('danger', 'Category name already exists.');
            }
        } else {
            setFlash('danger', 'Please enter a category name.');
        }
    } elseif ($action === 'edit') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $icon = is_string($_POST['icon'] ?? null) ? trim($_POST['icon']) : 'fa-box';
        $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
        $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

        if ($id > 0 && !empty($name)) {
            try {
                $stmt = $db->prepare("UPDATE categories SET name = :name, icon = :icon, description = :desc, status = :status WHERE id = :id");
                $stmt->execute([':name' => $name, ':icon' => $icon, ':desc' => $description, ':status' => $status, ':id' => $id]);
                setFlash('success', 'Updated category "' . $name . '".');
            } catch (PDOException $error) {
                setFlash('danger', 'Could not update the category. Check that its name is not already in use.');
            }
        } else {
            setFlash('danger', 'Please enter a valid category and name.');
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id > 0) {
            // Business Rule Guard: Check if products exist in category
            $stmtCount = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
            $stmtCount->execute([':id' => $id]);
            $productCount = (int)$stmtCount->fetchColumn();

            if ($productCount > 0) {
                setFlash('warning', 'Cannot delete category! There are ' . $productCount . ' product(s) currently assigned to it. Reassign or delete those products first.');
            } else {
                $stmtDel = $db->prepare("DELETE FROM categories WHERE id = :id");
                $stmtDel->execute([':id' => $id]);
                setFlash('info', 'Category deleted.');
            }
        }
    }

    header('Location: categories.php');
    exit;
}

// Fetch All Categories with product count
$categories = $db->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON c.id = p.category_id 
    GROUP BY c.id 
    ORDER BY c.name ASC
")->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($categories as $c) {
        if ((int)$c['id'] === $editId) {
            $editCat = $c;
            break;
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-layer-group text-success me-2"></i> Product Categories</h2>
    <p class="text-muted mb-0">Manage supermarket categories and icons with dependency protection.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="row g-4">
  
  <!-- Category Form (Add / Edit) -->
  <div class="col-lg-5">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3">
        <i class="fa-solid <?= $editCat ? 'fa-pen-to-square text-warning' : 'fa-plus text-success' ?> me-2"></i>
        <?= $editCat ? 'Edit Category' : 'Create New Category' ?>
      </h4>

      <form action="categories.php" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
        <?php if ($editCat): ?>
          <input type="hidden" name="id" value="<?= $editCat['id'] ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control clay-input" value="<?= e($editCat['name'] ?? '') ?>" placeholder="e.g. Organic Dairy" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">FontAwesome Icon Class</label>
          <input type="text" name="icon" class="form-control clay-input" value="<?= e($editCat['icon'] ?? 'fa-box') ?>" placeholder="e.g. fa-cheese, fa-carrot, fa-bread-slice">
          <small class="text-muted">Use FontAwesome 6 icon class strings.</small>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Description</label>
          <textarea name="description" class="form-control clay-input" rows="3" placeholder="Category summary..."><?= e($editCat['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-4">
          <label class="form-label fw-semibold">Status</label>
          <select name="status" class="form-select clay-input">
            <option value="active" <?= ($editCat['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= ($editCat['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
          </select>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn-clay btn-clay-accent w-100 justify-content-center py-2">
            <i class="fa-solid fa-floppy-disk me-1"></i> <?= $editCat ? 'Update Category' : 'Save Category' ?>
          </button>
          <?php if ($editCat): ?>
            <a href="categories.php" class="btn-clay btn-clay-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Categories Table -->
  <div class="col-lg-7">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-list text-primary me-2"></i> All Categories (<?= count($categories) ?>)</h4>

      <div class="clay-table-container">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Category</th>
              <th>Status</th>
              <th class="text-center">Products</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td>
                  <div class="fw-bold"><i class="fa-solid <?= e($c['icon']) ?> text-success me-2"></i> <?= e($c['name']) ?></div>
                  <small class="text-muted"><?= e($c['description']) ?></small>
                </td>
                <td>
                  <span class="badge <?= $c['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($c['status']) ?></span>
                </td>
                <td class="text-center fw-bold"><?= (int)$c['product_count'] ?></td>
                <td class="text-end">
                  <a href="categories.php?edit=<?= $c['id'] ?>" class="btn-clay btn-clay-sm btn-clay-secondary me-1"><i class="fa-solid fa-pen-to-square"></i></a>
                  
                  <form action="categories.php" method="POST" class="d-inline confirm-action" data-confirm="Delete category '<?= e($c['name']) ?>'?">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" class="btn-clay btn-clay-sm btn-clay-danger"><i class="fa-solid fa-trash-can"></i></button>
                  </form>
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
