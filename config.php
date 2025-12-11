<?php
// ==============================
// Error reporting (for debugging)
// ==============================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// ==============================
// Start session
// ==============================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==============================
// Timezone
// ==============================
date_default_timezone_set('Asia/Kolkata');

// ==============================
// Database connection
// ==============================
define('DB_SERVER', 'localhost');          // Usually localhost
define('DB_USERNAME', 'wapanelpropro');   // Replace with your DB username
define('DB_PASSWORD', 'IP!kFhV@KLd~');        // Replace with your DB password
define('DB_NAME', 'wapro');       // Replace with your DB name

$connection = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($connection->connect_error) {
    die("❌ Database Connection Failed: " . $connection->connect_error);
}

// Optional alias
$conn = $connection;
?>