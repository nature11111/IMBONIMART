<?php
// Load environment configuration
require_once __DIR__ . '/../.env.php';

// ---------------------------------------------------------------
// LOCAL DEVELOPMENT AUTO-DETECTION
// When running on localhost/127.0.0.1 (XAMPP), override whatever
// the .env says so the app always connects correctly — permanently.
// ---------------------------------------------------------------
if (isset($_SERVER['HTTP_HOST'])) {
    $http_host  = $_SERVER['HTTP_HOST'];          // e.g. "localhost" or "localhost:80"
    $bare_host  = strtolower(explode(':', $http_host)[0]);
    $is_local   = in_array($bare_host, ['localhost', '127.0.0.1', '::1']);

    if ($is_local) {
        $_ENV['APP_ENV']   = 'development';
        $_ENV['APP_DEBUG'] = 'true';
        $_ENV['BASE_URL']  = 'http://' . $http_host . '/naturemart';
        $_ENV['DB_HOST']   = 'localhost';
        $_ENV['DB_USER']   = 'root';
        $_ENV['DB_PASS']   = '';
    }
}
// ---------------------------------------------------------------

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure'   => ($_ENV['APP_ENV'] === 'production'),
        'cookie_samesite' => 'Lax',
        'gc_maxlifetime'  => (int)($_ENV['SESSION_TIMEOUT'] ?? 3600),
    ]);
}

// -- App
define('SITE_NAME',    $_ENV['SITE_NAME'] ?? 'ImboniMart');
define('SITE_TAGLINE', 'Beauty, Electronics &amp; Home Essentials in One Place');
define('BASE_URL',     $_ENV['BASE_URL']);
define('ASSETS_URL',   BASE_URL . '/assets');
define('UPLOADS_URL',  BASE_URL . '/uploads');

// -- Currency
define('CURRENCY',     $_ENV['CURRENCY'] ?? 'RWF');
define('CURRENCY_SYM', $_ENV['CURRENCY_SYM'] ?? 'RWF ');

// -- Shipping
define('SHIPPING_COST',      (int)($_ENV['SHIPPING_COST'] ?? 2000));
define('FREE_SHIPPING_MIN',  (int)($_ENV['FREE_SHIPPING_MIN'] ?? 100000));

// -- Contact
define('ADMIN_EMAIL',  $_ENV['ADMIN_EMAIL'] ?? 'admin@imbonimart.rw');
define('WHATSAPP',     $_ENV['WHATSAPP'] ?? '+250788000000');

// -- Security & Logging
define('APP_DEBUG',    $_ENV['APP_ENV'] !== 'production');
define('LOG_PATH',     __DIR__ . '/../logs/');

// Create logs directory if not exists
if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

// -- Error Handling
ini_set('display_errors', APP_DEBUG ? 1 : 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', LOG_PATH . 'php-errors.log');
