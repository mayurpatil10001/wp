<?php
session_start();
include(__DIR__ . "/../connection/connection.php");
header('Content-Type: application/json');

// Verify login
if(!isset($_SESSION['user_logged_in'])){
    echo json_encode(['success'=>false,'message'=>'Access denied']);
    exit;
}

$resellerId = (int)($_SESSION['user_id'] ?? 0);

// Verify user is reseller
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$row || (int)$row['user_role'] !== 1){
    echo json_encode(['success'=>false,'message'=>'Unauthorized']);
    exit;
}

// Get latest credit balance
$stmt2 = $conn->prepare("
    SELECT credit_current_balance 
    FROM wa_manage_credit 
    WHERE credit_user_id = ? 
    ORDER BY credit_id DESC 
    LIMIT 1
");
$stmt2->bind_param("i", $resellerId);
$stmt2->execute();
$res = $stmt2->get_result();
$credit = $res->num_rows ? $res->fetch_assoc()['credit_current_balance'] : 0;
$stmt2->close();

echo json_encode(['success'=>true,'reseller_credit'=>(float)$credit]);
exit;
?>