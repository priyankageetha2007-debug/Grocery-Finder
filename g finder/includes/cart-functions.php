<?php
/**
 * Shopping Cart Management Functions
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Retrieves or generates the persistent cart session ID
 */
function getCartSessionId(): string {
    if (empty($_SESSION['cart_session_id'])) {
        $_SESSION['cart_session_id'] = session_id() ?: bin2hex(random_bytes(16));
    }
    return $_SESSION['cart_session_id'];
}

/**
 * Adds a product to the cart with strict live stock re-checks
 */
function addToCart(int $productId, int $quantity = 1): bool {
    if ($quantity < 1) {
        setFlash('warning', 'Please enter a positive whole number for the quantity.');
        return false;
    }
    $db = getDBConnection();
    $sessionId = getCartSessionId();

    // Fetch product and live stock count
    $stmt = $db->prepare("SELECT p.id, p.name, p.stock_quantity, p.price FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = :id AND c.status = 'active'");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product) {
        setFlash('danger', 'Product not found.');
        return false;
    }

    if ($product['stock_quantity'] <= 0) {
        setFlash('danger', 'Sorry, "' . $product['name'] . '" is currently out of stock.');
        return false;
    }

    // Check existing cart quantity
    $stmt = $db->prepare("SELECT quantity FROM cart WHERE session_id = :session_id AND product_id = :product_id");
    $stmt->execute([':session_id' => $sessionId, ':product_id' => $productId]);
    $existing = $stmt->fetch();

    $currentQtyInCart = $existing ? (int)$existing['quantity'] : 0;
    $newTotalQty = $currentQtyInCart + $quantity;

    if ($newTotalQty > $product['stock_quantity']) {
        setFlash('warning', 'Cannot add requested quantity. Only ' . $product['stock_quantity'] . ' unit(s) of "' . $product['name'] . '" available in stock.');
        return false;
    }

    if ($existing) {
        $updateStmt = $db->prepare("UPDATE cart SET quantity = :qty WHERE session_id = :session_id AND product_id = :product_id");
        $updateStmt->execute([
            ':qty' => $newTotalQty,
            ':session_id' => $sessionId,
            ':product_id' => $productId
        ]);
    } else {
        $insertStmt = $db->prepare("INSERT INTO cart (session_id, product_id, quantity) VALUES (:session_id, :product_id, :qty)");
        $insertStmt->execute([
            ':session_id' => $sessionId,
            ':product_id' => $productId,
            ':qty' => $quantity
        ]);
    }

    setFlash('success', 'Added "' . $product['name'] . '" to your cart.');
    return true;
}

/**
 * Updates cart quantity for a specific product
 */
function updateCartQuantity(int $productId, int $quantity): bool {
    if ($quantity < 0) {
        setFlash('warning', 'Please enter a non-negative whole number for the quantity.');
        return false;
    }
    $db = getDBConnection();
    $sessionId = getCartSessionId();

    if ($quantity <= 0) {
        return removeFromCart($productId);
    }

    // Re-verify stock
    $stmt = $db->prepare("SELECT p.name, p.stock_quantity FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = :id AND c.status = 'active'");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    if (!$product || (int)$product['stock_quantity'] <= 0) {
        return removeFromCart($productId);
    }

    if ($quantity > $product['stock_quantity']) {
        setFlash('warning', 'Only ' . $product['stock_quantity'] . ' unit(s) of "' . $product['name'] . '" left in stock.');
        $quantity = $product['stock_quantity'];
    }

    $updateStmt = $db->prepare("UPDATE cart SET quantity = :qty WHERE session_id = :session_id AND product_id = :product_id");
    $updateStmt->execute([
        ':qty' => $quantity,
        ':session_id' => $sessionId,
        ':product_id' => $productId
    ]);

    setFlash('info', 'Cart quantity updated.');
    return true;
}

/**
 * Removes a product line from cart
 */
function removeFromCart(int $productId): bool {
    $db = getDBConnection();
    $sessionId = getCartSessionId();

    $stmt = $db->prepare("DELETE FROM cart WHERE session_id = :session_id AND product_id = :product_id");
    $stmt->execute([':session_id' => $sessionId, ':product_id' => $productId]);

    setFlash('info', 'Item removed from cart.');
    return true;
}

/**
 * Fetches all items in the current cart with joined product info
 */
function getCartItems(): array {
    $db = getDBConnection();
    $sessionId = getCartSessionId();

    $stmt = $db->prepare("
        SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.price, 
               p.stock_quantity, p.aisle_number, p.section_name, p.shelf_number, p.image,
               cat.name AS category_name
        FROM cart c
        JOIN products p ON c.product_id = p.id
        JOIN categories cat ON p.category_id = cat.id
        WHERE c.session_id = :session_id
        ORDER BY c.id ASC
    ");
    $stmt->execute([':session_id' => $sessionId]);
    $items = $stmt->fetchAll();

    foreach ($items as &$item) {
        $item['subtotal'] = (float)$item['price'] * (int)$item['quantity'];
    }

    return $items;
}

/**
 * Computes subtotal, tax/discount (if any), and total item count
 */
function getCartTotals(): array {
    $items = getCartItems();
    $subtotal = 0.0;
    $totalCount = 0;

    foreach ($items as $item) {
        $subtotal += $item['subtotal'];
        $totalCount += (int)$item['quantity'];
    }

    return [
        'subtotal' => $subtotal,
        'grand_total' => $subtotal,
        'item_count' => $totalCount,
        'items' => $items
    ];
}

/**
 * Returns total count of distinct or sum items for navbar badge
 */
function getCartItemCount(): int {
    $totals = getCartTotals();
    return $totals['item_count'];
}

/**
 * Empties the current session cart
 */
function clearCart(): void {
    $db = getDBConnection();
    $sessionId = getCartSessionId();

    $stmt = $db->prepare("DELETE FROM cart WHERE session_id = :session_id");
    $stmt->execute([':session_id' => $sessionId]);
}
