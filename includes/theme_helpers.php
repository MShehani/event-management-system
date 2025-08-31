<?php
/**
 * Helper functions for user themes and color management
 */

/**
 * Get user theme class based on user type
 */
function getUserThemeClass() {
    if (isset($_SESSION['user_type'])) {
        return $_SESSION['user_type'] . '-theme';
    }
    return 'guest-theme';
}

/**
 * Get user avatar initials
 */
function getUserInitials() {
    if (isset($_SESSION['first_name']) && isset($_SESSION['last_name'])) {
        return strtoupper(substr($_SESSION['first_name'], 0, 1) . substr($_SESSION['last_name'], 0, 1));
    } elseif (isset($_SESSION['username'])) {
        return strtoupper(substr($_SESSION['username'], 0, 2));
    }
    return 'G';
}

/**
 * Get role badge class
 */
function getRoleBadgeClass($userType) {
    return 'role-' . strtolower($userType);
}

/**
 * Get role icon
 */
function getRoleIcon($userType) {
    switch ($userType) {
        case 'admin':
            return 'fa-crown';
        case 'moderator':
            return 'fa-shield-alt';
        case 'user':
            return 'fa-user';
        default:
            return 'fa-user-circle';
    }
}

/**
 * Get category color class
 */
function getCategoryColorClass($category) {
    return 'category-' . strtolower($category);
}

/**
 * Get status color class
 */
function getStatusColorClass($status) {
    return 'status-' . strtolower($status);
}

/**
 * Get event category icon
 */
function getCategoryIcon($category) {
    switch (strtolower($category)) {
        case 'conference':
            return 'fa-users';
        case 'workshop':
            return 'fa-tools';
        case 'seminar':
            return 'fa-chalkboard-teacher';
        case 'meeting':
            return 'fa-handshake';
        case 'party':
            return 'fa-glass-cheers';
        default:
            return 'fa-calendar';
    }
}

/**
 * Format event date for display
 */
function formatEventDate($dateString) {
    $date = new DateTime($dateString);
    return [
        'day' => $date->format('d'),
        'month' => $date->format('M'),
        'full' => $date->format('M d, Y')
    ];
}

/**
 * Get priority level class
 */
function getPriorityClass($priority) {
    switch (strtolower($priority)) {
        case 'high':
            return 'priority-high';
        case 'medium':
            return 'priority-medium';
        case 'low':
            return 'priority-low';
        default:
            return 'priority-medium';
    }
}

/**
 * Generate random user color for non-logged users
 */
function getRandomUserColor() {
    $colors = [
        'var(--conference-color)',
        'var(--workshop-color)',
        'var(--seminar-color)',
        'var(--meeting-color)',
        'var(--other-color)'
    ];
    return $colors[array_rand($colors)];
}
?>
