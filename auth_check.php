<?php
// Centralized admin authentication check
// Include this at the TOP of every admin-only page.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// A valid admin must be logged in and have user_role = 4
$role = isset($_SESSION['user_role']) ? (int)$_SESSION['user_role'] : null;

if (empty($_SESSION['user_logged_in']) || $role !== 4) {
    // Not an admin or not logged in -> send to admin login page
    header('Location: admin_login.php');
    exit;
}

// Optional: legacy flag so existing checks (if any) keep working
if (!isset($_SESSION['admin_logged_in'])) {
    $_SESSION['admin_logged_in'] = $_SESSION['user_id'] ?? true;
}