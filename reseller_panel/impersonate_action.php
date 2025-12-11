<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// ❌ Block direct access
if(!isset($_GET['user_id'])){
    die("❌ No user specified!");
}

$userId = intval($_GET['user_id']);

// Fetch user from DB
$stmt = $conn->prepare("SELECT * FROM wa_user WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$userResult = $stmt->get_result();
if($userResult->num_rows == 0){
    die("❌ User not found!");
}
$user = $userResult->fetch_assoc();

// Fetch current reseller session info
$currentResellerId = $_SESSION['user_id'] ?? 0;
$currentResellerRole = $_SESSION['user_role'] ?? 0;

// Check if the user belongs under this reseller (multi-level)
function isUserUnderReseller($checkUserId, $resellerId, $conn){
    $stmt = $conn->prepare("SELECT user_parent_id FROM wa_user WHERE user_id = ?");
    $stmt->bind_param("i", $checkUserId);
    $stmt->execute();
    $result = $stmt->get_result();
    if($result->num_rows==0) return false;
    $row = $result->fetch_assoc();
    if($row['user_parent_id']==$resellerId) return true;
    // Recursive check for multi-level resellers
    return isUserUnderReseller($row['user_parent_id'], $resellerId, $conn);
}

// Only allow if user is under current reseller
if(!isUserUnderReseller($userId, $currentResellerId, $conn)){
    die("❌ Unauthorized access! This user is not under your control.");
}

// Set session as the impersonated user
$_SESSION['user_logged_in'] = $user['user_username'];
$_SESSION['user_id'] = $user['user_id'];
$_SESSION['user_parent_id'] = $user['user_parent_id'];
$_SESSION['user_role'] = $user['user_role'];

// Redirect based on role
if($user['user_role']==0){
    header("Location: /user_client/Dashboard.php");
}elseif($user['user_role']==1){
    header("Location: /reseller_panel/reseller_dashboard.php");
}else{
    die("❌ Invalid role!");
}
exit;
?>