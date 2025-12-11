<?php
// connection/check_user_status.php

// This file must be included AFTER session_start() and connection.php

if(!isset($_SESSION['user_id'])){
    die("❌ Access denied!");
}

$userId = $_SESSION['user_id'] ?? 0;
if($userId == 0){
    die("❌ Access denied!");
}

// ✅ Check if user is still ACTIVE
$statusCheck = $conn->query("SELECT user_status, user_role FROM wa_user WHERE user_id = $userId LIMIT 1");

if($statusCheck && $statusCheck->num_rows > 0){
    $statusRow = $statusCheck->fetch_assoc();
    
    if($statusRow['user_status'] != 1){
        // User has been deactivated
        session_destroy();
        
        echo "<script>
                alert('⛔ Your account has been deactivated by admin! Please contact support.');
                window.location.href = '/index.php';
              </script>";
        exit;
    }
} else {
    // User not found in database
    session_destroy();
    die("❌ User not found!");
}
?>