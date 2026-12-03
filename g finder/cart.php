<?php
/**
 * Shopping Cart Interface
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/includes/header.php';

// Handle POST Cart Mutations safely
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
    $productId = filter_var($_POST['product_id'] ?? 0, FILTER_VALIDATE_INT);
    $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);

    if (($action !== 'clear' && ($productId === false || $productId < 1)) ||
        (in_array($action, ['add', 'update'], true) && ($quantity === false || $quantity < 0))) {
        setFlash('warning', 'Please enter a valid product and whole-number quantity.');
        header('Location: cart.php');
        exit;
    }

    switch ($action) {
        case 'add':
            addToCart($productId, $quantity);
            break;
        case 'update':
            updateCartQuantity($productId, $quantity);
            break;
        case 'remove':
            removeFromCart($productId);
            break;
        case 'clear':
            clearCart();
            setFlash('info', 'Your cart has been cleared.');
            break;
    }

    header('Location: cart.php');
    exit;
}

$cartTotals = getCartTotals();
$cartItems = $cartTotals['items'];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div>
    <h2 class="fw-bold text-dark mb-1"><i class="fa-solid fa-cart-shopping text-warning me-2"></i> Your Shopping Cart</h2>
    <p class="text-muted mb-0">Review your selected grocery items, check aisle locations, and adjust quantities.</p>
  </div>
  <?php if (!empty($cartItems)): ?>
    <form action="cart.php" method="POST" class="confirm-action" data-confirm="Are you sure you want to clear your cart?">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="clear">
      <button type="submit" class="btn-clay btn-clay-secondary btn-clay-sm text-danger">
        <i class="fa-solid fa-trash-can"></i> Clear Cart
      </button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($cartItems)): ?>
  <div class="clay-card text-center py-5">
    <div class="stat-icon mb-3" style="width: 80px; height: 80px; font-size: 2rem; background:#fef3c7; color:#d97706;">
      <i class="fa-solid fa-basket-shopping"></i>
    </div>
    <h3 class="fw-bold">Your shopping cart is currently empty</h3>
    <p class="text-muted mb-4">Add products from our supermarket catalog to build your order.</p>
    <a href="products.php" class="btn-clay btn-clay-accent py-3 px-4">
      <i class="fa-solid fa-magnifying-glass me-1"></i> Start Shopping
    </a>
  </div>
<?php else: ?>

  <div class="row g-4">
    
    <!-- Cart Table Column -->
    <div class="col-lg-8">
      <div class="clay-table-container mb-4">
        <table class="clay-table">
          <thead>
            <tr>
              <th>Product Info</th>
              <th>Location</th>
              <th>Price</th>
              <th style="width: 140px;">Quantity</th>
              <th class="text-end">Subtotal</th>
              <th style="width: 50px;"></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cartItems as $item): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <img src="<?= e(getProductImage($item['image'] ?? null)) ?>" alt="<?= e($item['name']) ?>" style="width: 50px; height: 50px; object-fit: contain;">
                    <div>
                      <h6 class="fw-bold mb-0">
                        <a href="product-details.php?id=<?= $item['product_id'] ?>" class="text-dark text-decoration-none">
                          <?= e($item['name']) ?>
                        </a>
                      </h6>
                      <small class="text-muted"><?= e($item['category_name']) ?></small>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="clay-badge badge-aisle">
                    <i class="fa-solid fa-location-dot"></i> <?= e($item['aisle_number']) ?>
                  </span>
                </td>
                <td class="fw-semibold"><?= formatPrice((float)$item['price']) ?></td>
                <td>
                  <form action="cart.php" method="POST" class="auto-submit-qty">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                    
                    <div class="input-group input-group-sm" style="width: 110px;">
                      <button type="button" class="btn btn-outline-secondary qty-btn-minus">-</button>
                      <input type="number" name="quantity" class="form-control text-center qty-input fw-bold px-1" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= (int)$item['stock_quantity'] ?>">
                      <button type="button" class="btn btn-outline-secondary qty-btn-plus">+</button>
                    </div>
                  </form>
                </td>
                <td class="text-end fw-bold text-success fs-5"><?= formatPrice($item['subtotal']) ?></td>
                <td class="text-center">
                  <form action="cart.php" method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove Item">
                      <i class="fa-solid fa-xmark fa-lg"></i>
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Order Summary & Checkout Card -->
    <div class="col-lg-4">
      <div class="clay-card">
        <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-receipt text-success me-2"></i> Order Summary</h4>
        
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Total Items:</span>
          <span class="fw-bold text-dark"><?= $cartTotals['item_count'] ?> item(s)</span>
        </div>

        <div class="d-flex justify-content-between mb-3">
          <span class="text-muted">Subtotal:</span>
          <span class="fw-bold text-dark"><?= formatPrice($cartTotals['subtotal']) ?></span>
        </div>

        <hr class="my-3">

        <div class="d-flex justify-content-between mb-4">
          <span class="fs-5 fw-bold text-dark">Grand Total:</span>
          <span class="fs-4 fw-bold text-success"><?= formatPrice($cartTotals['grand_total']) ?></span>
        </div>

        <a href="checkout.php" class="btn-clay btn-clay-accent w-100 py-3 fs-5 justify-content-center mb-3">
          Proceed to Checkout <i class="fa-solid fa-arrow-right ms-2"></i>
        </a>

        <a href="products.php" class="btn-clay btn-clay-secondary w-100 justify-content-center">
          <i class="fa-solid fa-basket-shopping me-1"></i> Continue Shopping
        </a>
      </div>
    </div>

  </div>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
