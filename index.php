<?php
session_start();

// Agar admin login hai to dashboard me bhej do
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}

// Warna login page me bhej do
header("Location: admin_login.php");
exit;
?>