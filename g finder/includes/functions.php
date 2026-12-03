<?php
/**
 * Global Utility Helpers & Shared Functions
 * Grocery Finder Supermarket System
 */

// Start session & output buffering if not already active
if (session_status() === PHP_SESSION_NONE) {
    $sessionPath = session_save_path();

    if ($sessionPath === '' || !is_writable($sessionPath)) {
        $fallbackPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'grocery_finder_sessions';

        if (!is_dir($fallbackPath)) {
            mkdir($fallbackPath, 0777, true);
        }

        session_save_path($fallbackPath);
    }

    session_start();
}
// Keep a separate unbounded application buffer. PHP's configured output buffer
// may flush at 4096 bytes, before page handlers send redirects or error codes.
ob_start();

/**
 * Escapes HTML characters for security (XSS prevention)
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Formats price in Indian Rupees (₹)
 */
function formatPrice(float $amount): string {
    return '₹' . number_format($amount, 2);
}

/**
 * Returns valid product image URL or fallback placeholder
 */
function getProductImage(?string $image, string $basePrefix = ''): string {
    if (empty($image)) {
        return $basePrefix . 'assets/images/default-product.png';
    }
    if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://')) {
        return $image;
    }
    if (file_exists(__DIR__ . '/../uploads/' . $image)) {
        return $basePrefix . 'uploads/' . $image;
    }
    if (file_exists(__DIR__ . '/../assets/images/' . $image)) {
        return $basePrefix . 'assets/images/' . $image;
    }
    return $basePrefix . 'assets/images/default-product.png';
}

/**
 * Renders HTML stock badge with Claymorphism styling
 */
function getStockBadge(int $stock): string {
    if ($stock <= 0) {
        return '<span class="clay-badge badge-out-stock"><i class="fa-solid fa-circle-xmark"></i> Out of Stock</span>';
    } elseif ($stock <= 10) {
        return '<span class="clay-badge badge-low-stock"><i class="fa-solid fa-triangle-exclamation"></i> Low Stock (' . $stock . ' left)</span>';
    } else {
        return '<span class="clay-badge badge-in-stock"><i class="fa-solid fa-circle-check"></i> In Stock (' . $stock . ')</span>';
    }
}

/**
 * Generates or retrieves the session CSRF token
 */
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Returns a hidden HTML input field for CSRF verification
 */
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

/**
 * Verifies submitted CSRF token against session
 */
function verifyCsrf(): bool {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || $token === '' || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $homeHref = (str_contains($scriptPath, '/admin/') || str_contains($scriptPath, '/employee/')) ? '../index.php' : 'index.php';
            http_response_code(400);
            die("<div style='font-family:sans-serif; text-align:center; padding:40px;'>
                <h3>400 Bad Request - Invalid CSRF Token</h3>
                <p>Security validation failed. Please refresh the page and try submitting again.</p>
                <a href='" . e($homeHref) . "'>Return to Home</a>
            </div>");
        }
    }
    return true;
}

/**
 * Generates unique Invoice Number (e.g. GF-2026-8492)
 */
function generateInvoiceNumber(): string {
    return 'GF-' . date('Y') . '-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
}

/**
 * Sets a flash message to display on the next request
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Fetches and clears flash messages
 */
function getFlash(): array {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

/**
 * Renders flash alert HTML messages
 */
function displayFlashMessages(): string {
    $messages = getFlash();
    if (empty($messages)) return '';

    $html = '<div class="flash-container my-3">';
    foreach ($messages as $msg) {
        $typeClass = e($msg['type']);
        $icon = match($typeClass) {
            'success' => 'fa-circle-check',
            'danger' => 'fa-circle-exclamation',
            'warning' => 'fa-triangle-exclamation',
            default => 'fa-circle-info'
        };

        $html .= '
        <div class="clay-alert alert-' . $typeClass . ' alert-dismissible fade show" role="alert">
            <i class="fa-solid ' . $icon . ' me-2"></i> ' . e($msg['message']) . '
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>';
    }
    $html .= '</div>';

    return $html;
}

/**
 * Handles product image file upload safely
 */
function uploadProductImage(array $file, string $targetDir = 'uploads/'): ?string {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    // Validate size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        setFlash('danger', 'Image size must be less than 2MB.');
        return null;
    }

    // Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!array_key_exists($mimeType, $allowedTypes)) {
        setFlash('danger', 'Invalid image format. Allowed formats: JPG, PNG, WEBP.');
        return null;
    }

    $ext = $allowedTypes[$mimeType];
    $filename = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = rtrim($targetDir, '/') . '/' . $filename;

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $filename;
    }

    return null;
}
