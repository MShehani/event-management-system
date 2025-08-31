<?php
/**
 * Session Helper Functions
 * Utility functions to safely handle PHP sessions
 */

/**
 * Safely start a session only if one is not already active
 * @return bool True if session started or already active, false on failure
 */
function safe_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        return session_start();
    }
    return true; // Session already active
}

/**
 * Check if session is active
 * @return bool True if session is active
 */
function is_session_active() {
    return session_status() === PHP_SESSION_ACTIVE;
}

/**
 * Get session status as human-readable string
 * @return string Session status description
 */
function get_session_status() {
    switch (session_status()) {
        case PHP_SESSION_DISABLED:
            return 'Sessions are disabled';
        case PHP_SESSION_NONE:
            return 'Sessions are enabled, but none exists';
        case PHP_SESSION_ACTIVE:
            return 'Sessions are enabled, and one exists';
        default:
            return 'Unknown session status';
    }
}

/**
 * Safely destroy session
 * @return bool True on success, false on failure
 */
function safe_session_destroy() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
        return true;
    }
    return false; // No active session to destroy
}

/**
 * Initialize session for authenticated user
 * @param array $userData User data to store in session
 * @return bool True on success
 */
function init_user_session($userData) {
    if (safe_session_start()) {
        $_SESSION['user_id'] = $userData['id'] ?? null;
        $_SESSION['username'] = $userData['username'] ?? null;
        $_SESSION['user_type'] = $userData['user_type'] ?? 'user';
        $_SESSION['first_name'] = $userData['first_name'] ?? null;
        $_SESSION['last_name'] = $userData['last_name'] ?? null;
        $_SESSION['email'] = $userData['email'] ?? null;
        $_SESSION['login_time'] = time();
        return true;
    }
    return false;
}

/**
 * Check if user is logged in
 * @return bool True if user is logged in
 */
function is_user_logged_in() {
    safe_session_start();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user is admin
 * @return bool True if user is admin
 */
function is_user_admin() {
    safe_session_start();
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

/**
 * Get current user ID
 * @return int|null User ID or null if not logged in
 */
function get_current_user_id() {
    safe_session_start();
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current user type
 * @return string|null User type or null if not logged in
 */
function get_current_user_type() {
    safe_session_start();
    return $_SESSION['user_type'] ?? null;
}

/**
 * Clear user session
 * @return bool True on success
 */
function clear_user_session() {
    if (safe_session_start()) {
        // Clear all session variables
        $_SESSION = array();
        
        // If using session cookies, delete the session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destroy the session
        session_destroy();
        return true;
    }
    return false;
}
?>
