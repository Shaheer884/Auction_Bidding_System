<?php
// Start output buffering to prevent "headers already sent" redirect issues
if (ob_get_level() === 0) {
    ob_start();
}

// PHP Error Reporting (Development Mode)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Environment Detection
$is_localhost = in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1', '::1']) || stripos($_SERVER['HTTP_HOST'] ?? '', '192.168.') === 0;

if ($is_localhost) {
    // Localhost Database configuration
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'auction_db');
} else {
    // Production Database configuration (e.g. InfinityFree)
    // IMPORTANT: Replace the placeholders below with your actual production database credentials
    define('DB_HOST', 'your_production_host');  // e.g., sql308.infinityfree.com
    define('DB_USER', 'your_production_user');  // e.g., epiz_34123456
    define('DB_PASS', 'your_production_password'); // e.g., your database password
    define('DB_NAME', 'your_production_db');    // e.g., epiz_34123456_auction_db
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection using PDO
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "<br>Please ensure MySQL is running and the database is imported.");
}

// Site settings
define('SITE_NAME', 'Auction Bidding System');

// Define root path for includes
define('BASE_PATH', __DIR__ . '/');

// Auto-detect base URL dynamically
$doc_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
$config_dir = str_replace('\\', '/', __DIR__);
if (!empty($doc_root) && stripos($config_dir, $doc_root) === 0) {
    $relative_path = substr($config_dir, strlen($doc_root));
} else {
    $relative_path = '';
}
$relative_path = '/' . ltrim($relative_path, '/');
if ($relative_path !== '/') {
    $relative_path = rtrim($relative_path, '/') . '/';
}
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . $host . $relative_path);

// Define Uploads Directory and URL
define('UPLOAD_DIR', BASE_PATH . 'uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

// Automatically create uploads folder if not exists
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
?>
