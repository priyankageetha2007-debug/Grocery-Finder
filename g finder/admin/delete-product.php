<?php
/**
 * Delete Product Handler (POST only)
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $productId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($productId > 0) {
        $db = getDBConnection();
        try {
            $stmt = $db->prepare("DELETE FROM products WHERE id = :id");
            $stmt->execute([':id' => $productId]);
            setFlash('info', 'Product deleted successfully.');
        } catch (Exception $e) {
            setFlash('danger', 'Could not delete product. It may be referenced in existing records.');
        }
    }
}

header('Location: products.php');
exit;
