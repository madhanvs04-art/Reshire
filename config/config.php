<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'reshire_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// JWT Secret (change this in production!)
define('JWT_SECRET', 'reshire_secret_key_2024_change_this');

// Razorpay Keys
define('RAZORPAY_KEY_ID', 'rzp_test_xxxxxxxxxxxxx');
define('RAZORPAY_KEY_SECRET', 'your_razorpay_secret');

// File Upload Settings
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx']);
define('UPLOAD_DIR', __DIR__ . '/../uploads/');

// API Settings
define('API_VERSION', 'v1');
define('ITEMS_PER_PAGE', 20);

// Application URL
define('APP_URL', 'http://localhost/Reshire');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// CORS Headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}
?>
