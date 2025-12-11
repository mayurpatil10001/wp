<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// ✅ FIXED: Consistent session check
if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_logged_in'])){
    echo json_encode(['success'=>false,'message'=>'❌ Access denied!']);
    exit;
}

$resellerId = (int)$_SESSION['user_id'];

// ✅ FIXED: Use prepared statement
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$reseller = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$reseller || (int)$reseller['user_role'] !== 1){
    echo json_encode(['success'=>false,'message'=>'❌ Unauthorized']); 
    exit;
}

$action = $_POST['action'] ?? '';

if($action == 'display_all'){
    // ✅ FIXED: Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("
        SELECT c.credit_id, u.user_username, c.credit_balance_type,
               c.credit_current_balance, c.credit_note, c.credit_date
        FROM wa_manage_credit c
        JOIN wa_user u ON u.user_id = c.credit_user_id
        WHERE u.user_parent_id = ?
        ORDER BY c.credit_id DESC
    ");
    $stmt->bind_param("i", $resellerId);
    $stmt->execute();
    $res = $stmt->get_result();
    
    $result = [];
    while($row = $res->fetch_assoc()){
        $result[] = $row;
    }
    $stmt->close();
    
    echo json_encode($result);
    exit;
}

// --- Add/Deduct Credit ---
$user_id = (int)($_POST['user_id'] ?? 0);
$credit_action = $_POST['action'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$note = trim($_POST['note'] ?? '');

if($user_id <= 0 || $amount <= 0){ 
    echo json_encode(['success'=>false,'message'=>'Invalid input']); 
    exit; 
}

// ✅ FIXED: Verify user belongs to reseller
$user_stmt = $conn->prepare("SELECT user_parent_id FROM wa_user WHERE user_id=? LIMIT 1");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();

if($user_result->num_rows == 0){ 
    echo json_encode(['success'=>false,'message'=>'User not found']); 
    exit; 
}

$userParentId = (int)$user_result->fetch_assoc()['user_parent_id'];
$user_stmt->close();

if($userParentId != $resellerId){ 
    echo json_encode(['success'=>false,'message'=>'You can only manage credit for your own users']); 
    exit; 
}

// ✅ FIXED: Get reseller balance using prepared statement
$stmt = $conn->prepare("SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id=? ORDER BY credit_id DESC LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$reseller_balance_res = $stmt->get_result();
$reseller_credit = ($reseller_balance_res->num_rows > 0) ? (float)$reseller_balance_res->fetch_assoc()['credit_current_balance'] : 10000.0;
$stmt->close();

// ✅ FIXED: Get user balance using prepared statement
$stmt = $conn->prepare("SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id=? ORDER BY credit_id DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_balance_res = $stmt->get_result();
$old_user_balance = ($user_balance_res->num_rows > 0) ? (float)$user_balance_res->fetch_assoc()['credit_current_balance'] : 0.0;
$stmt->close();

$date = date("Y-m-d H:i:s");
$time = date("H:i:s");

if($credit_action == 'add'){
    if($reseller_credit < $amount){
        echo json_encode(['success'=>false,'message'=>'❌ Insufficient credit! You have only '.$reseller_credit.' credits available.']);
        exit;
    }
    
    $new_user_balance = $old_user_balance + $amount;
    $balance_type = 'Add';
    $new_reseller_balance = $reseller_credit - $amount;
    $reseller_balance_type = 'Deduct';
    
} elseif($credit_action == 'deduct'){
    if($old_user_balance < $amount){
        echo json_encode(['success'=>false,'message'=>'❌ User has only '.$old_user_balance.' credits. Cannot deduct '.$amount]);
        exit;
    }
    
    $new_user_balance = $old_user_balance - $amount;
    $balance_type = 'Deduct';
    $new_reseller_balance = $reseller_credit + $amount;
    $reseller_balance_type = 'Add';
    
} else { 
    echo json_encode(['success'=>false,'message'=>'Invalid action']); 
    exit; 
}

// Start transaction
$conn->begin_transaction();

try {
    // 1. Insert user transaction
    $stmt = $conn->prepare("INSERT INTO wa_manage_credit
    (credit_user_id, credit_balance_type, credit_old_balance, credit_balance, credit_current_balance, credit_note, credit_date, credit_time, credit_parent_id)
    VALUES(?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("issddsssi", $user_id, $balance_type, $old_user_balance, $amount, $new_user_balance, $note, $date, $time, $resellerId);
    $stmt->execute();
    $stmt->close();

    // 2. Insert reseller transaction
    $reseller_note = $balance_type . " credit for user ID: " . $user_id . ($note ? " | " . $note : "");
    $stmt2 = $conn->prepare("INSERT INTO wa_manage_credit
    (credit_user_id, credit_balance_type, credit_old_balance, credit_balance, credit_current_balance, credit_note, credit_date, credit_time, credit_parent_id)
    VALUES(?,?,?,?,?,?,?,?,?)");
    $parent_id = 0;
    $stmt2->bind_param("issddsssi", $resellerId, $reseller_balance_type, $reseller_credit, $amount, $new_reseller_balance, $reseller_note, $date, $time, $parent_id);
    $stmt2->execute();
    $stmt2->close();

    $conn->commit();

    echo json_encode([
        'success'=>true,
        'message'=>"✅ Credit $balance_type successful!",
        'user_balance'=>$new_user_balance,
        'reseller_credit'=>$new_reseller_balance
    ]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success'=>false,'message'=>'❌ Error: ' . $e->getMessage()]);
}
?>