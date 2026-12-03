<?php
/**
 * Role-Based Authentication & Session Management
 * Grocery Finder Supermarket System
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Attempts user login against the staff table
 */
function attemptLogin(string $username, string $password, ?string $expectedRole = null): bool {
    $db = getDBConnection();

    $stmt = $db->prepare("SELECT id, name, username, email, password_hash, role, status FROM staff WHERE (username = :user1 OR email = :user2) AND status = 'active'");
    $stmt->execute([':user1' => trim($username), ':user2' => trim($username)]);
    $user = $stmt->fetch();

    if (!$user) {
        setFlash('danger', 'Invalid username or password.');
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        setFlash('danger', 'Invalid username or password.');
        return false;
    }

    // Role check if specified
    if ($expectedRole !== null && $user['role'] !== $expectedRole && $user['role'] !== 'admin') {
        setFlash('danger', 'Access denied. Account does not have permission for this portal.');
        return false;
    }

    // Prevent Session Fixation
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];

    setFlash('success', 'Welcome back, ' . $user['name'] . '!');
    return true;
}

/**
 * Gets currently logged in user info
 */
function getCurrentUser(): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    // Check the stored account so disabling, deleting, or changing its role
    // takes effect for sessions that are already signed in.
    $stmt = getDBConnection()->prepare("SELECT id, name, role, email FROM staff WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => (int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role'], $_SESSION['user_email']);
        return null;
    }

    $user['id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_email'] = $user['email'];
    return $user;
}

/**
 * Checks if user is logged in
 */
function isLoggedIn(): bool {
    return getCurrentUser() !== null;
}

/**
 * Checks if current user possesses one of the required roles
 */
function hasRole(array|string $roles): bool {
    $user = getCurrentUser();
    if (!$user) return false;

    if (is_string($roles)) {
        $roles = [$roles];
    }

    return in_array($user['role'], $roles, true);
}

/**
 * Enforces role access guard on protected pages
 */
function requireRole(array|string $roles, string $redirectUrl = '../login.php'): void {
    if (!hasRole($roles)) {
        setFlash('warning', 'Please log in with appropriate credentials to access this page.');
        header('Location: ' . $redirectUrl);
        exit;
    }
}

/**
 * Destroys session and logs out user
 */
function logout(string $redirectUrl = 'index.php'): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();

    // Start fresh session for flash message
    session_start();
    setFlash('info', 'You have been logged out successfully.');
    header('Location: ' . $redirectUrl);
    exit;
}
