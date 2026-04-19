<?php
require_once __DIR__ . '/config/config.php';
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . $_SESSION['role'] . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . 'auth/login.php');
}
exit;
