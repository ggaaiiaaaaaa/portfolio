<?php
/**
 * Application Configuration & Environment Settings
 * Rhon James Barcelona - Portfolio & Resume CMS System
 */

declare(strict_types=1);

// Error Reporting (Development Mode - adjust for Production)
error_reporting(E_ALL);
ini_set('display_errors', '0'); // Return JSON errors in API, graceful display in views
ini_set('log_errors', '1');

// Database Connection Settings
defined('DB_HOST') or define('DB_HOST', '127.0.0.1');
defined('DB_PORT') or define('DB_PORT', 3306);
defined('DB_NAME') or define('DB_NAME', 'portfolio_db');
defined('DB_USER') or define('DB_USER', 'root');
defined('DB_PASS') or define('DB_PASS', '');
defined('DB_CHARSET') or define('DB_CHARSET', 'utf8mb4');

// App Metadata & Security Settings
defined('APP_NAME') or define('APP_NAME', 'Rhon James Barcelona | Portfolio & Resume CMS');
defined('APP_VERSION') or define('APP_VERSION', '2.0.0');
defined('BASE_URL') or define('BASE_URL', '/portfolio');
defined('SESSION_COOKIE_LIFETIME') or define('SESSION_COOKIE_LIFETIME', 86400); // 24 hours

// Session Initialization with secure cookie parameters
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_COOKIE_LIFETIME,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Generate CSRF Token if not present
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Autoloader for src/ classes
spl_autoload_register(function ($class) {
    $prefix = 'Portfolio\\';
    $baseDir = __DIR__ . '/../src/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});
