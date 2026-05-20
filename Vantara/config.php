<?php
/**
 * Vantara — Hotel Platform Configuration
 */

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'vantara');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application
define('APP_NAME', 'Vantara');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/Vantara');

// Timezone
date_default_timezone_set('America/Mexico_City');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
