<?php
session_start();

// If a valid admin is logged in (role 4) send to dashboard
$role = isset($_SESSION['user_role']) ? (int)$_SESSION['user_role'] : null;
if (!empty($_SESSION['user_logged_in']) && $role === 4) {
    header("Location: dashboard.php");
    exit;
}

// Otherwise always send to admin login page
header("Location: admin_login.php");
exit;
?>
