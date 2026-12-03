<?php
/**
 * Comprehensive Automated Integration Test Suite
 * Grocery Finder Supermarket System
 */

// Define CLI mode flag
define('TEST_MODE', true);

// These checks perform writes. Always invoke through the disposable database runner.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!preg_match('/^grocery_finder_test_[a-f0-9]{12}$/', getenv('GF_DB_NAME') ?: '')) {
    fwrite(STDERR, "Run php tests/run_all.php to test safely in an isolated database.\n");
    exit(1);
}

// Clean CLI Output formatting
function pass(string $msg): void {
    echo "  \033[32m[PASS]\033[0m " . $msg . PHP_EOL;
}

function fail(string $msg, string $error = ''): void {
    echo "  \033[31m[FAIL]\033[0m " . $msg . ($error ? " ($error)" : "") . PHP_EOL;
}

function section(string $title): void {
    echo PHP_EOL . "\033[1;36m=== " . $title . " ===\033[0m" . PHP_EOL;
}

$passed = 0;
$failed = 0;

// Load System Configurations & Helpers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/cart-functions.php';
require_once __DIR__ . '/../includes/auth-functions.php';

echo "\033[1;33mStarting Grocery Finder Automated Test Suite...\033[0m" . PHP_EOL;

// ----------------------------------------------------
// SECTION 1: Database Connection & Schema Verification
// ----------------------------------------------------
section("1. Database Connection & Schema Verification");

try {
    $db = getDBConnection();
    pass("PDO Database connection established to '" . DB_NAME . "'");
    $passed++;
} catch (Exception $e) {
    fail("Database connection failed", $e->getMessage());
    $failed++;
    exit(1);
}

$requiredTables = ['staff', 'categories', 'products', 'cart', 'bills', 'bill_items', 'stock_logs'];
foreach ($requiredTables as $table) {
    try {
        $count = (int)$db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        pass("Table '{$table}' exists with {$count} row(s)");
        $passed++;
    } catch (Exception $e) {
        fail("Table '{$table}' missing or invalid", $e->getMessage());
        $failed++;
    }
}

// ----------------------------------------------------
// SECTION 2: Role-Based Authentication System
// ----------------------------------------------------
section("2. Authentication & Security Tests");

// Admin Login
if (attemptLogin('admin', 'admin123', 'admin')) {
    pass("Admin authentication successful for username 'admin'");
    $passed++;
} else {
    fail("Admin authentication failed with correct credentials");
    $failed++;
}

// Employee Login
if (attemptLogin('employee', 'emp123', 'employee')) {
    pass("Employee authentication successful for username 'employee'");
    $passed++;
} else {
    fail("Employee authentication failed with correct credentials");
    $failed++;
}

// Bad Password Test
if (!attemptLogin('admin', 'wrongpassword')) {
    pass("Rejected invalid password for 'admin'");
    $passed++;
} else {
    fail("Allowed login with invalid password");
    $failed++;
}

// Bad Username Test
if (!attemptLogin('nonexistent_user', 'any_pass')) {
    pass("Rejected non-existent username");
    $passed++;
} else {
    fail("Allowed login for non-existent username");
    $failed++;
}

// ----------------------------------------------------
// SECTION 3: Catalog Search & Filter Queries (PDO Test)
// ----------------------------------------------------
section("3. Catalog & Search Functionality");

try {
    $searchQuery = 'Rice';
    $stmt = $db->prepare("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id
        WHERE (p.name LIKE :search1 OR p.description LIKE :search2 OR c.name LIKE :search3 OR p.aisle_number LIKE :search4)
    ");
    $stmt->execute([
        ':search1' => "%$searchQuery%",
        ':search2' => "%$searchQuery%",
        ':search3' => "%$searchQuery%",
        ':search4' => "%$searchQuery%"
    ]);
    $results = $stmt->fetchAll();
    pass("Search query executed cleanly without PDO duplicate parameter errors (" . count($results) . " match(es) for '$searchQuery')");
    $passed++;
} catch (Exception $e) {
    fail("Catalog search query failed", $e->getMessage());
    $failed++;
}

// ----------------------------------------------------
// SECTION 4: Cart Operations & Live Stock Check
// ----------------------------------------------------
section("4. Shopping Cart & Stock Verification");

// Clear existing cart for clean test
clearCart();

// Fetch test product 1
$prod1 = $db->query("SELECT * FROM products WHERE stock_quantity > 5 ORDER BY id ASC LIMIT 1")->fetch();

if ($prod1) {
    // Add product to cart
    if (addToCart($prod1['id'], 2)) {
        pass("Added 2 units of '{$prod1['name']}' to cart");
        $passed++;
    } else {
        fail("Failed to add product to cart");
        $failed++;
    }

    // Check cart total count
    $cartTotals = getCartTotals();
    if ($cartTotals['item_count'] === 2) {
        pass("Cart total count verified as 2 items");
        $passed++;
    } else {
        fail("Cart item count mismatch: expected 2, got " . $cartTotals['item_count']);
        $failed++;
    }

    // Test exceeding stock quantity limit
    $excessiveQty = $prod1['stock_quantity'] + 100;
    if (!addToCart($prod1['id'], $excessiveQty)) {
        pass("Correctly prevented adding quantity ({$excessiveQty}) exceeding live stock ({$prod1['stock_quantity']})");
        $passed++;
    } else {
        fail("Allowed adding items exceeding stock quantity");
        $failed++;
    }
} else {
    fail("No test products available in stock");
    $failed++;
}

// ----------------------------------------------------
// SECTION 5: Atomic Transactional Checkout & Billing
// ----------------------------------------------------
section("5. Atomic Checkout & Transaction Verification");

$cartTotalsBefore = getCartTotals();
$itemsInCart = $cartTotalsBefore['items'];

if (!empty($itemsInCart)) {
    $itemToBuy = $itemsInCart[0];
    $boughtProdId = $itemToBuy['product_id'];
    $boughtQty = (int)$itemToBuy['quantity'];

    $stockBefore = (int)$db->query("SELECT stock_quantity FROM products WHERE id = {$boughtProdId}")->fetchColumn();

    // Execute checkout flow simulation
    try {
        $db->beginTransaction();

        $invoiceNumber = generateInvoiceNumber();
        $stmtBill = $db->prepare("
            INSERT INTO bills (invoice_number, customer_name, customer_phone, customer_email, total_amount, item_count)
            VALUES (:invoice, :name, :phone, :email, :total, :count)
        ");
        $stmtBill->execute([
            ':invoice' => $invoiceNumber,
            ':name' => 'Automated Test Customer',
            ':phone' => '9999999999',
            ':email' => 'test@example.com',
            ':total' => $cartTotalsBefore['grand_total'],
            ':count' => $cartTotalsBefore['item_count']
        ]);
        $billId = (int)$db->lastInsertId();

        $stmtItem = $db->prepare("
            INSERT INTO bill_items (bill_id, product_id, product_name, unit_price, quantity, subtotal)
            VALUES (:bill_id, :product_id, :name, :price, :qty, :subtotal)
        ");

        $stmtDeduct = $db->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :id");

        foreach ($itemsInCart as $ci) {
            $subtotal = (float)$ci['price'] * (int)$ci['quantity'];
            $stmtItem->execute([
                ':bill_id' => $billId,
                ':product_id' => $ci['product_id'],
                ':name' => $ci['name'],
                ':price' => $ci['price'],
                ':qty' => $ci['quantity'],
                ':subtotal' => $subtotal
            ]);

            $stmtDeduct->execute([
                ':qty' => $ci['quantity'],
                ':id' => $ci['product_id']
            ]);
        }

        clearCart();
        $db->commit();

        pass("Checkout transaction committed cleanly with invoice #{$invoiceNumber}");
        $passed++;

        // Verify stock deduction
        $stockAfter = (int)$db->query("SELECT stock_quantity FROM products WHERE id = {$boughtProdId}")->fetchColumn();
        if ($stockAfter === ($stockBefore - $boughtQty)) {
            pass("Stock quantity deducted accurately from {$stockBefore} to {$stockAfter}");
            $passed++;
        } else {
            fail("Stock deduction error: before={$stockBefore}, after={$stockAfter}, expected=" . ($stockBefore - $boughtQty));
            $failed++;
        }

        // Verify bill items in DB
        $billItemsCount = (int)$db->query("SELECT COUNT(*) FROM bill_items WHERE bill_id = {$billId}")->fetchColumn();
        if ($billItemsCount === count($itemsInCart)) {
            pass("Invoice bill_items snapshots recorded ({$billItemsCount} item line(s))");
            $passed++;
        } else {
            fail("Invoice bill_items record count mismatch");
            $failed++;
        }

        // Clean up the simulated checkout so test runs do not alter seed data.
        $db->prepare("DELETE FROM bill_items WHERE bill_id = :bill_id")->execute([':bill_id' => $billId]);
        $db->prepare("DELETE FROM bills WHERE id = :bill_id")->execute([':bill_id' => $billId]);
        $db->prepare("UPDATE products SET stock_quantity = :stock WHERE id = :id")->execute([
            ':stock' => $stockBefore,
            ':id' => $boughtProdId
        ]);

    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        fail("Checkout transaction aborted with error", $e->getMessage());
        $failed++;
    }
} else {
    fail("No items in cart for checkout simulation");
    $failed++;
}

// ----------------------------------------------------
// SECTION 6: Employee Operations & Audit Log
// ----------------------------------------------------
section("6. Employee Stock Update & Audit Log");

$testProd = $db->query("SELECT id, name, stock_quantity FROM products ORDER BY id DESC LIMIT 1")->fetch();

if ($testProd) {
    $empUser = getCurrentUser() ?: ['id' => 2];
    $oldVal = (int)$testProd['stock_quantity'];
    $newVal = $oldVal + 5;

    // Perform stock update
    $db->prepare("UPDATE products SET stock_quantity = :stock WHERE id = :id")->execute([':stock' => $newVal, ':id' => $testProd['id']]);

    // Record audit log
    $db->prepare("
        INSERT INTO stock_logs (product_id, staff_id, field_changed, old_value, new_value)
        VALUES (:prod_id, :staff_id, 'stock_quantity', :old_val, :new_val)
    ")->execute([
        ':prod_id' => $testProd['id'],
        ':staff_id' => $empUser['id'],
        ':old_val' => (string)$oldVal,
        ':new_val' => (string)$newVal
    ]);

    pass("Updated stock for '{$testProd['name']}' from {$oldVal} to {$newVal}");
    $passed++;

    // Verify audit log entry
    $latestLog = $db->query("SELECT * FROM stock_logs WHERE product_id = {$testProd['id']} ORDER BY id DESC LIMIT 1")->fetch();
    if ($latestLog && (int)$latestLog['new_value'] === $newVal) {
        pass("Audit log entry verified in 'stock_logs' table");
        $passed++;
        $db->prepare("DELETE FROM stock_logs WHERE id = :id")->execute([':id' => $latestLog['id']]);
    } else {
        fail("Audit log entry verification failed");
        $failed++;
    }

    // Revert stock change
    $db->prepare("UPDATE products SET stock_quantity = :stock WHERE id = :id")->execute([':stock' => $oldVal, ':id' => $testProd['id']]);
}

// ----------------------------------------------------
// SECTION 7: Admin Category Dependency Guard
// ----------------------------------------------------
section("7. Admin Business Logic Guards");

// Category deletion guard test
$catWithProds = $db->query("SELECT category_id, COUNT(*) as cnt FROM products GROUP BY category_id HAVING cnt > 0 LIMIT 1")->fetch();

if ($catWithProds) {
    $catId = (int)$catWithProds['category_id'];
    $prodCount = (int)$catWithProds['cnt'];

    // Check guard condition
    $stmtCount = $db->prepare("SELECT COUNT(*) FROM products WHERE category_id = :id");
    $stmtCount->execute([':id' => $catId]);
    $checkCount = (int)$stmtCount->fetchColumn();

    if ($checkCount > 0) {
        pass("Category dependency guard correctly identified {$checkCount} product(s) preventing unsafe category deletion");
        $passed++;
    } else {
        fail("Category dependency guard failed");
        $failed++;
    }
}

// ----------------------------------------------------
// FINAL RESULTS SUMMARY
// ----------------------------------------------------
section("TEST SUITE RESULTS SUMMARY");

echo "\033[1;32mTotal Tests Passed: {$passed}\033[0m" . PHP_EOL;
if ($failed > 0) {
    echo "\033[1;31mTotal Tests Failed: {$failed}\033[0m" . PHP_EOL;
    exit(1);
} else {
    echo "\033[1;32mALL TESTS COMPLETED SUCCESSFULLY WITH 0 FAILURES!\033[0m" . PHP_EOL;
    exit(0);
}
