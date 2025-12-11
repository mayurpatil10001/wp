<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

header('Content-Type: application/json');

if(!isset($_SESSION['user_logged_in'])){
    echo json_encode(['success' => false]);
    exit;
}

$resellerId = (int)$_SESSION['user_id'];

$users = $conn->query("SELECT u.user_id, u.user_username, 
    COALESCE((SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id=u.user_id ORDER BY credit_id DESC LIMIT 1), 0) as current_credit
    FROM wa_user u 
    WHERE u.user_parent_id=$resellerId 
    ORDER BY u.user_id DESC");

$userList = [];
while($u = $users->fetch_assoc()){
    $userList[] = [
        'user_id' => $u['user_id'],
        'user_username' => $u['user_username'],
        'current_credit' => (int)$u['current_credit']
    ];
}

echo json_encode([
    'success' => true,
    'users' => $userList
]);
?>