<?php
/**
 * Application Bootstrap
 * 
 * This file initializes the application and includes all necessary files
 * Include this file at the top of every PHP page
 */

// Define application constant to prevent direct access to included files
define('POLLING_SYSTEM', true);

// Start output buffering
ob_start();

// Include configuration
require_once __DIR__ . '/config.php';

// Include utility functions
require_once __DIR__ . '/functions.php';

// Include core classes
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Admin.php';
require_once __DIR__ . '/Poll.php';
require_once __DIR__ . '/Vote.php';

// Initialize database connection (test connection)
try {
    $db = Database::getInstance();
    $db->getConnection();
} catch (Exception $e) {
    if (DEBUG_MODE) {
        die('Database connection failed: ' . $e->getMessage());
    }
    die('Database connection failed. Please check your configuration.');
}

// Clean up expired admin sessions periodically
if (rand(1, 100) <= 5) { // 5% chance
    try {
        $admin = new Admin();
        $admin->cleanupExpiredSessions();
    } catch (Exception $e) {
        // Silently fail
    }
}

// Set default timezone if not already set
if (!ini_get('date.timezone')) {
    date_default_timezone_set('UTC');
}

// Function to check if we're in admin area
function isAdminArea() {
    return strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;
}

// Function to require admin login
function requireAdminLogin() {
    $admin = new Admin();
    if (!$admin->isLoggedIn()) {
        if (isPost()) {
            // For AJAX requests, return JSON error
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Authentication required']);
            exit();
        } else {
            // Redirect to login page
            $loginUrl = url('admin/login.php');
            if (isset($_SERVER['REQUEST_URI']) && $_SERVER['REQUEST_URI'] !== $loginUrl) {
                $loginUrl .= '?redirect=' . urlencode($_SERVER['REQUEST_URI']);
            }
            redirect($loginUrl);
        }
    }
}

// Function to get base URL
function getBaseUrl() {
    // Use the configured BASE_URL if available
    if (defined('BASE_URL')) {
        return BASE_URL;
    }
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    
    // Remove trailing slash if not root
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }
    
    return $protocol . '://' . $host . $path;
}

// Function to include header
function includeHeader($title = '', $additionalCSS = [], $additionalJS = []) {
    $pageTitle = !empty($title) ? $title . ' - ' . APP_NAME : APP_NAME;
    $baseUrl = getBaseUrl();
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($pageTitle); ?></title>
        
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
        
        <!-- Custom CSS -->
        <link href="<?php echo url('assets/css/style.css'); ?>" rel="stylesheet">
        
        <?php foreach ($additionalCSS as $css): ?>
        <link href="<?php echo $css; ?>" rel="stylesheet">
        <?php endforeach; ?>
        
        <!-- Favicon -->
        <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
    </head>
    <body>
    <?php
}

// Function to include footer
function includeFooter($additionalJS = []) {
    $baseUrl = getBaseUrl();
    ?>
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom JS -->
        <script src="<?php echo url('assets/js/main.js'); ?>"></script>
        
        <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
        
        <!-- Public Footer -->
        <footer class="footer bg-light border-top mt-5">
            <div class="container">
                <div class="d-flex justify-content-between align-items-center py-3">
                    <div class="text-muted">
                        © 2025 PHP Polling System. Built with PHP & MySQL. Developed by RiverTheme.
                    </div>
                    <div>
                        <a href="https://rivertheme.com" class="text-decoration-none" target="_blank" rel="noopener">
                            <i class="bi bi-gear"></i> RiverTheme
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </body>
    </html>
    <?php
}

// Function to include admin header
function includeAdminHeader($title = '', $additionalCSS = [], $additionalJS = []) {
    $pageTitle = !empty($title) ? $title . ' - Admin - ' . APP_NAME : 'Admin - ' . APP_NAME;
    $baseUrl = getBaseUrl();
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($pageTitle); ?></title>
        
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        
        <!-- Bootstrap Icons -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
        
        <!-- Custom CSS -->
        <link href="<?php echo url('assets/css/style.css'); ?>" rel="stylesheet">
        <link href="<?php echo url('assets/css/admin.css'); ?>" rel="stylesheet">
        
        <?php foreach ($additionalCSS as $css): ?>
        <link href="<?php echo $css; ?>" rel="stylesheet">
        <?php endforeach; ?>
        
        <!-- Favicon -->
        <link rel="icon" type="image/x-icon" href="<?php echo url('assets/images/favicon.ico'); ?>">
        
        <style>
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .admin-header .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: white !important;
        }
        
        .admin-header .nav-link {
            color: rgba(255,255,255,0.9) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .admin-header .nav-link:hover {
            color: white !important;
            transform: translateY(-1px);
        }
        
        .admin-header .dropdown-menu {
            border: none;
            box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15);
            border-radius: 0.5rem;
        }
        
        .admin-footer {
            background: #f8f9fa;
            border-top: 1px solid #dee2e6;
            padding: 1rem 0;
            margin-top: auto;
        }
        
        .admin-footer a {
            color: #007bff;
            transition: color 0.3s ease;
        }
        
        .admin-footer a:hover {
            color: #0056b3;
        }
        </style>
    </head>
    <body class="d-flex flex-column min-vh-100">
    <?php
}

// Function to include admin navigation
function includeAdminNav() {
    $admin = new Admin();
    $currentAdmin = $admin->getCurrentAdmin();
    $baseUrl = getBaseUrl();
    
    // Use session data as fallback if getCurrentAdmin returns null
    $username = $currentAdmin['username'] ?? $_SESSION['admin_username'] ?? 'Admin';
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark admin-header">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo url('admin/'); ?>">
                <i class="bi bi-bar-chart-fill"></i> <?php echo APP_NAME; ?> Admin
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('admin/'); ?>">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('admin/polls.php'); ?>">
                            <i class="bi bi-list-ul"></i> Polls
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo url('admin/create-poll.php'); ?>">
                            <i class="bi bi-plus-circle"></i> Create Poll
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($username); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?php echo url('public/'); ?>" target="_blank">
                                <i class="bi bi-eye"></i> View Site
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo url('admin/logout.php'); ?>">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}

// Function to include admin footer
function includeAdminFooter($additionalJS = []) {
    ?>
        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Custom JS -->
        <script src="<?php echo url('assets/js/main.js'); ?>"></script>
        
        <?php foreach ($additionalJS as $js): ?>
        <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
        
        <!-- Admin Footer -->
        <footer class="admin-footer">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="text-muted">
                        © 2025 PHP Polling System. Built with PHP & MySQL. Developed by RiverTheme.
                    </div>
                    <div>
                        <a href="https://rivertheme.com" class="text-decoration-none" target="_blank" rel="noopener">
                            <i class="bi bi-gear"></i> RiverTheme
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    </body>
    </html>
    <?php
}
?>

