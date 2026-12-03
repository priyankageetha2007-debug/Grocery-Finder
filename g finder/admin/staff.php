<?php
/**
 * Staff & Employee Account Management (Admin Portal)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';

$db = getDBConnection();
$currentUser = getCurrentUser();

// Handle Staff Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'employee';
        $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

        if ($name !== '' && $username !== '' && $password !== '' && ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $passHash = password_hash($password, PASSWORD_BCRYPT);
            try {
                $stmt = $db->prepare("INSERT INTO staff (name, username, email, password_hash, role, status) VALUES (:name, :user, :email, :pass, :role, :status)");
                $stmt->execute([':name' => $name, ':user' => $username, ':email' => $email, ':pass' => $passHash, ':role' => $role, ':status' => $status]);
                setFlash('success', 'Created staff account for "' . $name . '".');
            } catch (Exception $e) {
                setFlash('danger', 'Username or email already exists.');
            }
        } else {
            setFlash('danger', 'Enter a name, username, password, and a valid email address if provided.');
        }
    } elseif ($action === 'edit') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'employee';
        $status = ($_POST['status'] ?? '') === 'inactive' ? 'inactive' : 'active';

        if ($id === (int)$currentUser['id'] && ($role !== 'admin' || $status !== 'active')) {
            setFlash('danger', 'You cannot remove administrator access from your own logged-in account.');
        } elseif ($id > 0 && $name !== '' && ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL))) {
            try {
                if ($password !== '') {
                    $passHash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $db->prepare("UPDATE staff SET name = :name, email = :email, password_hash = :pass, role = :role, status = :status WHERE id = :id");
                    $stmt->execute([':name' => $name, ':email' => $email, ':pass' => $passHash, ':role' => $role, ':status' => $status, ':id' => $id]);
                } else {
                    $stmt = $db->prepare("UPDATE staff SET name = :name, email = :email, role = :role, status = :status WHERE id = :id");
                    $stmt->execute([':name' => $name, ':email' => $email, ':role' => $role, ':status' => $status, ':id' => $id]);
                }
                setFlash('success', 'Updated staff details for "' . $name . '".');
            } catch (PDOException $error) {
                setFlash('danger', 'Could not update staff details. Check that the email address is not already in use.');
            }
        } else {
            setFlash('danger', 'Enter a valid staff account, name, and email address if provided.');
        }
    } elseif ($action === 'delete') {
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === (int)$currentUser['id']) {
            setFlash('danger', 'You cannot delete your own logged-in admin account!');
        } elseif ($id > 0) {
            $stmt = $db->prepare("DELETE FROM staff WHERE id = :id");
            $stmt->execute([':id' => $id]);
            setFlash('info', 'Staff account deleted.');
        }
    }

    header('Location: staff.php');
    exit;
}

// Fetch All Staff Members
$staffList = $db->query("SELECT * FROM staff ORDER BY id ASC")->fetchAll();

$editStaff = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($staffList as $s) {
        if ((int)$s['id'] === $editId) {
            $editStaff = $s;
            break;
        }
    }
}
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-users-gear text-success me-2"></i> Employee Accounts</h2>
    <p class="text-muted mb-0">Create and manage employee logins with password hashing and role assignments.</p>
  </div>
  <a href="dashboard.php" class="btn-clay btn-clay-secondary"><i class="fa-solid fa-arrow-left"></i> Dashboard</a>
</div>

<div class="row g-4">
  
  <!-- Staff Form Column -->
  <div class="col-lg-5">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3">
        <i class="fa-solid <?= $editStaff ? 'fa-user-pen text-warning' : 'fa-user-plus text-success' ?> me-2"></i>
        <?= $editStaff ? 'Edit Staff Account' : 'Create New Employee Account' ?>
      </h4>

      <form action="staff.php" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="<?= $editStaff ? 'edit' : 'add' ?>">
        <?php if ($editStaff): ?>
          <input type="hidden" name="id" value="<?= $editStaff['id'] ?>">
        <?php endif; ?>

        <div class="mb-3">
          <label class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
          <input type="text" name="name" class="form-control clay-input" value="<?= e($editStaff['name'] ?? '') ?>" placeholder="e.g. Sarah Connor" required>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Username <?= $editStaff ? '(Read Only)' : '<span class="text-danger">*</span>' ?></label>
          <input type="text" name="username" class="form-control clay-input" value="<?= e($editStaff['username'] ?? '') ?>" placeholder="e.g. sarah_staff" <?= $editStaff ? 'readonly' : 'required' ?>>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Email Address</label>
          <input type="email" name="email" class="form-control clay-input" value="<?= e($editStaff['email'] ?? '') ?>" placeholder="e.g. sarah@groceryfinder.com">
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Password <?= $editStaff ? '(Leave blank to keep unchanged)' : '<span class="text-danger">*</span>' ?></label>
          <input type="password" name="password" class="form-control clay-input" placeholder="Enter password" <?= $editStaff ? '' : 'required' ?>>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label fw-semibold">User Role</label>
            <select name="role" class="form-select clay-input">
              <option value="employee" <?= ($editStaff['role'] ?? 'employee') === 'employee' ? 'selected' : '' ?>>Employee</option>
              <option value="admin" <?= ($editStaff['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrator</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold">Account Status</label>
            <select name="status" class="form-select clay-input">
              <option value="active" <?= ($editStaff['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
              <option value="inactive" <?= ($editStaff['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
          </div>
        </div>

        <div class="d-flex gap-2">
          <button type="submit" class="btn-clay btn-clay-accent w-100 justify-content-center py-2">
            <i class="fa-solid fa-floppy-disk me-1"></i> <?= $editStaff ? 'Save Changes' : 'Create Account' ?>
          </button>
          <?php if ($editStaff): ?>
            <a href="staff.php" class="btn-clay btn-clay-secondary">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- Staff Members Table -->
  <div class="col-lg-7">
    <div class="clay-card">
      <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-users text-primary me-2"></i> Staff Directory (<?= count($staffList) ?>)</h4>

      <div class="clay-table-container">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Staff Member</th>
              <th>Role</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($staffList as $s): ?>
              <tr>
                <td>
                  <div class="fw-bold"><?= e($s['name']) ?></div>
                  <small class="text-muted">@<?= e($s['username']) ?> (<?= e($s['email']) ?>)</small>
                </td>
                <td>
                  <span class="badge <?= $s['role'] === 'admin' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= ucfirst($s['role']) ?></span>
                </td>
                <td>
                  <span class="badge <?= $s['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($s['status']) ?></span>
                </td>
                <td class="text-end">
                  <a href="staff.php?edit=<?= $s['id'] ?>" class="btn-clay btn-clay-sm btn-clay-secondary me-1"><i class="fa-solid fa-pen-to-square"></i></a>
                  
                  <?php if ((int)$s['id'] !== (int)$currentUser['id']): ?>
                    <form action="staff.php" method="POST" class="d-inline confirm-action" data-confirm="Delete staff account for '<?= e($s['name']) ?>'?">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= $s['id'] ?>">
                      <button type="submit" class="btn-clay btn-clay-sm btn-clay-danger"><i class="fa-solid fa-trash-can"></i></button>
                    </form>
                  <?php endif; ?>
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
