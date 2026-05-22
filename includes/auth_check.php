<?php
/**
 * Authentication and Authorization Functions
 */

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current user data
 * @return array|null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("SELECT id, name, email, role, is_active FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        error_log("Get Current User Error: " . $e->getMessage());
        return null;
    }
}

/**
 * Get user role
 * @return string|null
 */
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

/**
 * Check if user has specific role
 * @param string|array $roles
 * @return bool
 */
function hasRole($roles) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $userRole = getUserRole();
    
    if (is_array($roles)) {
        return in_array($userRole, $roles);
    }
    
    return $userRole === $roles;
}

/**
 * Check if user is admin
 * @return bool
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Require authentication - redirect to login if not logged in
 */
function requireAuth() {
    if (!isLoggedIn()) {
        setFlashMessage('Please login to access this page.', 'warning');
        header('Location: /Crud/auth/login.php');
        exit;
    }
}

/**
 * Require specific role - redirect if user doesn't have required role
 * @param string|array $roles
 */
function requireRole($roles) {
    requireAuth();
    
    if (!hasRole($roles)) {
        setFlashMessage('You do not have permission to access this page.', 'danger');
        header('Location: /Crud/dashboard.php');
        exit;
    }
}

/**
 * Redirect if already logged in
 */
function redirectIfLoggedIn() {
    if (isLoggedIn()) {
        $role = getUserRole();
        
        if ($role === 'admin') {
            header('Location: /Crud/dashboard.php');
        } else {
            header('Location: /Crud/dashboard.php');
        }
        exit;
    }
}

/**
 * Check if user can perform action on entity
 * @param string $action - 'create', 'read', 'update', 'delete'
 * @return bool
 */
function canPerformAction($action) {
    $role = getUserRole();
    
    $permissions = [
        'admin' => ['create', 'read', 'update', 'delete'],
        'user' => ['create', 'read', 'update'],
        'guest' => ['read']
    ];
    
    if (!isset($permissions[$role])) {
        return false;
    }
    
    return in_array($action, $permissions[$role]);
}

/**
 * Require specific permission
 * @param string $action
 */
function requirePermission($action) {
    requireAuth();
    
    if (!canPerformAction($action)) {
        setFlashMessage('You do not have permission to perform this action.', 'danger');
        header('Location: /Crud/dashboard.php');
        exit;
    }
}
