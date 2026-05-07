<?php
// ── Database connection ───────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'zen_hotel_db');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('<h3 style="font-family:sans-serif;color:red;">Database connection failed: ' . $conn->connect_error . '</h3>');
}
$conn->set_charset('utf8mb4');

// ── Session ───────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Helper: redirect if not logged in ────────────────────────
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'auth/login.php');
        exit;
    }
}

// ── Helper: redirect if wrong role ───────────────────────────
function requireRole(string $role) {
    requireLogin();
    if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== $role) {
        header('Location: ' . BASE_URL . 'auth/login.php?error=access');
        exit;
    }
}

// ── Helper: unread notification count ────────────────────────
function unreadCount($conn): int {
    if (!isset($_SESSION['user_id'])) return 0;
    $uid = (int)$_SESSION['user_id'];
    $r = $conn->query("SELECT COUNT(*) c FROM notifications WHERE user_id=$uid AND is_read=0");
    return (int)$r->fetch_assoc()['c'];
}

// ── Base URL ─────────────────────────────────────────────────
define('BASE_URL', '/zen_hotel/');
define('HOTEL_NAME', 'Zen Hotel');
