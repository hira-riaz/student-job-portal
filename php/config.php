<?php

// ============================================
// Database Configuration
// Student Job Portal - Web Engineering CEP
// ============================================

define("DB_HOST", "localhost");
define("DB_USER", "root");
define("DB_PASS", "");
define("DB_NAME", "student_job_portal");

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
define('SITE_URL', 'http://localhost/student-job-portal');

if(!$conn){
    die("Database connection failed: " . mysqli_connect_error());
}

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper: Check if logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper: Require login
function requireLogin($redirect = '/index.php') {
    if (!isLoggedIn()) {
        header("Location: " . SITE_URL . $redirect);
        exit;
    }
}

// Helper: Require role
function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        header("Location: " . SITE_URL . "/index.php?error=unauthorized");
        exit;
    }
}

// Helper: Sanitize output
function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// Helper: Flash messages
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Helper: Time ago
function timeAgo($datetime) {
    $now = new DateTime();
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d == 0) return 'Today';
    if ($diff->d == 1) return 'Yesterday';
    if ($diff->d < 7) return $diff->d . ' days ago';
    if ($diff->d < 30) return ceil($diff->d / 7) . ' weeks ago';
    return $ago->format('M j, Y');
}

// Helper: Is job expired?
function isExpired($deadline) {
    return strtotime($deadline) < strtotime(date('Y-m-d'));
}
