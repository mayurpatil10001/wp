<?php
date_default_timezone_set('Asia/Kolkata');
$servername = "localhost";
$username = "wapanelpropro";   // local ke liye root
$password = "IP!kFhV@KLd~";       // root ka password blank hota hai
$db = "wapro";

// Create connection
$connection = new mysqli($servername, $username, $password, $db);

// Check connection
if ($connection->connect_error) {
    die("❌ Connection failed: " . $connection->connect_error);
} 

// Alias for compatibility
$conn = $connection;