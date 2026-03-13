<?php
// ============================================
// DATABASE CONFIGURATION
// ============================================

define('DB_HOST', 'sql305.infinityfree.com');        // MySQL Host from hosting
define('DB_USER', 'if0_41354912');        // MySQL Username
define('DB_PASS', 'ZSPikbGBbIb'); // Database password
define('DB_NAME', 'if0_41354912_examsystem');     // Database name created in panel

define('SITE_NAME', 'ExamPortal Pro');
define('SITE_URL', 'http://examsystem.wuaze.com');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('SESSION_TIMEOUT', 1800); // 30 minutes


// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset("utf8mb4");

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout check
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    header("Location: " . SITE_URL . "/index.php?timeout=1");
    exit();
}

if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

// Helper functions
function sanitize($data) {
    global $conn;
    return $conn->real_escape_string(htmlspecialchars(strip_tags(trim($data))));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

?>