<?php
/**
 * PHP Polling System Configuration
 * 
 * This file contains all the configuration settings for the polling system.
 * Modify these settings according to your environment.
 */

// Prevent direct access
if (!defined('POLLING_SYSTEM')) {
    die('Direct access not permitted');
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'polling_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Settings
define('APP_NAME', 'PHP Polling System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/polling-system');

// Security Settings
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutes in seconds

// Voting Settings
define('ALLOW_MULTIPLE_VOTES_PER_IP', false);
define('VOTE_COOLDOWN_MINUTES', 0); // 0 = no cooldown

// Admin Settings
define('ADMIN_SESSION_NAME', 'polling_admin_session');
define('CSRF_TOKEN_NAME', 'csrf_token');

// File Upload Settings (for future features)
define('MAX_UPLOAD_SIZE', 2097152); // 2MB in bytes
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif']);

// Error Reporting (set to false in production)
define('DEBUG_MODE', true);

// Timezone
date_default_timezone_set('UTC');

// Error reporting based on debug mode
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session cookie path to root to ensure it works across all subdirectories
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'secure' => false, // Set to true in production with HTTPS
        'samesite' => 'Lax'
    ]);
    session_start();
}
?>

