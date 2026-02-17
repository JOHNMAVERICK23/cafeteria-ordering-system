<?php
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Check if user has specific role
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}

// Check if user has any of the specified roles
function hasAnyRole($roles) {
    if (!isLoggedIn()) return false;
    return in_array($_SESSION['role'], $roles);
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /cafeteria-ordering-system/pages/login.php');
        exit();
    }
}

// Redirect to specific role page if not authorized
function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header('Location: /cafeteria-ordering-system/pages/error.php?msg=Unauthorized');
        exit();
    }
}

// Logout function
function logout() {
    session_destroy();
    header('Location: /cafeteria-ordering-system/pages/login.php');
    exit();
}

// Get current user info
function getCurrentUser() {
    if (isLoggedIn()) {
        return [
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role']
        ];
    }
    return null;
}

?>