<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
header('Content-Type: application/json');

include(__DIR__ . "/connection/connection.php");

if(!isset($_SESSION['admin_logged_in'])){
    echo json_encode(['success'=>false, 'message'=>'Not logged in']);
    exit;
}

$admin_id = $_SESSION['admin_logged_in'];
$action = $_POST['action'] ?? '';

/********** GET ADMIN CREDIT - SAME QUERY EVERYWHERE **********/
if($action == 'get_admin_credit'){
    // ✅ Include ALL entries (positive + negative)
    $res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                         FROM admin_credit_logs 
                         WHERE admin_payment_status IN (1,2)");
    
    $row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    $admin_credit = $row ? ($row['total_credit'] ?? 0) : 0;
    
    echo json_encode(['admin_credit' => floatval($admin_credit)]);
    exit;
}

/********** GET USERS WITH CREDITS (for dropdown reload) **********/
if($action == 'get_users_with_credits'){
    $users = [];
    
    // Get all users with their latest credit balance - NEW users first (DESC order)
    $result = $conn->query("
        SELECT 
            u.user_id, 
            u.user_username,
            COALESCE(
                (SELECT credit_current_balance 
                 FROM wa_manage_credit 
                 WHERE credit_user_id = u.user_id 
                 ORDER BY credit_id DESC 
                 LIMIT 1), 
                0
            ) as credit_balance
        FROM wa_user u
        ORDER BY u.user_id DESC
    ");
    
    if($result && $result->num_rows > 0){
        while($row = $result->fetch_assoc()){
            $users[] = [
                'user_id' => $row['user_id'],
                'user_username' => htmlspecialchars($row['user_username']),
                'credit_balance' => number_format($row['credit_balance'], 0)
            ];
        }
    }
    
    echo json_encode($users);
    exit;
}

/********** GET USER CURRENT CREDIT **********/
if ($action == 'get_user_credit') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    if ($user_id <= 0) {
        echo json_encode(['success' => false, 'credit' => 0, 'message' => 'Invalid user']);
        exit;
    }

    // Preferred source: latest wa_manage_credit entry for the user
    $q = $conn->query("SELECT credit_current_balance 
                       FROM wa_manage_credit 
                       WHERE credit_user_id = {$user_id}
                       ORDER BY credit_id DESC LIMIT 1");

    if ($q && $q->num_rows > 0) {
        $r = $q->fetch_assoc();
        $credit = floatval($r['credit_current_balance']);
    } else {
        // Fallback: maybe you store current credit on wa_user table (user_credit or similar)
        $q2 = $conn->query("SELECT IFNULL(user_credit,0) AS user_credit FROM wa_user WHERE user_id = {$user_id} LIMIT 1");
        $credit = 0;
        if ($q2 && $q2->num_rows > 0) {
            $r2 = $q2->fetch_assoc();
            $credit = floatval($r2['user_credit']);
        }
    }

    echo json_encode(['success' => true, 'credit' => $credit]);
    exit;
}

/********** DISPLAY TABLE **********/
if($action == 'display_all'){
    $credits = $conn->query("
        SELECT c.credit_id, u.user_username AS user_name, 
               c.credit_balance_type, c.credit_balance, 
               c.credit_note, CONCAT(c.credit_date,' ',c.credit_time) AS credit_datetime
        FROM wa_manage_credit c
        LEFT JOIN wa_user u ON u.user_id = c.credit_user_id
        ORDER BY c.credit_id DESC
    ");
    
    $result = [];
    if($credits){
        while($c = $credits->fetch_assoc()){
            $result[] = $c;
        }
    }
    
    echo json_encode($result);
    exit;
}

/********** ADD CREDIT (Admin → User) **********/
if($action == 'add'){
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $note = mysqli_real_escape_string($conn, $_POST['note'] ?? '');
    
    if($user_id <= 0 || $amount <= 0){
        echo json_encode(['success'=>false, 'message'=>'❌ Invalid input']);
        exit;
    }
    
    // ✅ Get admin's current credit (ALL entries)
    $res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                         FROM admin_credit_logs 
                         WHERE admin_payment_status IN (1,2)");
    
    $row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
    $admin_current_credit = $row ? ($row['total_credit'] ?? 0) : 0;
    
    // Check if admin has enough credit
    if($admin_current_credit < $amount){
        echo json_encode([
            'success'=>false, 
            'message'=>'❌ Insufficient admin credit! Available: ' . number_format($admin_current_credit, 2)
        ]);
        exit;
    }
    
    // Get user's current balance (latest wa_manage_credit entry)
    $res2 = $conn->query("SELECT credit_current_balance 
                          FROM wa_manage_credit 
                          WHERE credit_user_id='$user_id' 
                          ORDER BY credit_id DESC LIMIT 1");
    
    $user_old_balance = ($res2 && $res2->num_rows > 0) ? $res2->fetch_assoc()['credit_current_balance'] : 0;
    $new_user_balance = $user_old_balance + $amount;
    
    $date = date("Y-m-d");
    $time = date("H:i:s");
    
    // Get user parent_id
    $res3 = $conn->query("SELECT user_parent_id FROM wa_user WHERE user_id='$user_id' LIMIT 1");
    $parent_id = ($res3 && $res3->num_rows > 0) ? $res3->fetch_assoc()['user_parent_id'] : 0;
    
    // ✅ Insert NEGATIVE entry in admin_credit_logs (to reduce total)
    $negative_amount = -1 * $amount;
    $admin_deduct = $conn->query("INSERT INTO admin_credit_logs 
                                  (admin_credit_balance, admin_credit_note, admin_credit_date, 
                                   admin_credit_time, admin_credit_timestamp, admin_payment_status, admin_payment_doc)
                                  VALUES 
                                  ('$negative_amount', 'Deducted: Credit to user ID $user_id - $note', 
                                   CURDATE(), CURTIME(), NOW(), 2, '')");
    
    if(!$admin_deduct){
        echo json_encode(['success'=>false, 'message'=>'❌ Admin deduction failed: ' . $conn->error]);
        exit;
    }
    
    // Insert user credit record
    $stmt_user = $conn->prepare("INSERT INTO wa_manage_credit 
                                  (credit_user_id, credit_balance_type, credit_old_balance, 
                                   credit_balance, credit_current_balance, credit_note, 
                                   credit_date, credit_time, credit_parent_id, credit_timestamp) 
                                  VALUES (?,?,?,?,?,?,?,?,?,NOW())");
    
    $user_balance_type = 'credit';
    
    $stmt_user->bind_param("issddssis", 
        $user_id, 
        $user_balance_type, 
        $user_old_balance, 
        $amount, 
        $new_user_balance, 
        $note, 
        $date, 
        $time, 
        $parent_id
    );
    
    if(!$stmt_user->execute()){
        echo json_encode(['success'=>false, 'message'=>'❌ User credit failed: ' . $conn->error]);
        exit;
    }
    
    // ✅ Recalculate admin credit (will show reduced amount)
    $res_new = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                             FROM admin_credit_logs 
                             WHERE admin_payment_status IN (1,2)");
    
    $row_new = ($res_new && $res_new->num_rows > 0) ? $res_new->fetch_assoc() : null;
    $new_admin_balance = $row_new ? ($row_new['total_credit'] ?? 0) : 0;
    
    echo json_encode([
        'success'=>true, 
        'message'=>"✅ Successfully added " . number_format($amount, 2) . " credit to user!",
        'admin_credit'=>floatval($new_admin_balance),
        'user_balance'=>floatval($new_user_balance)
    ]);
    exit;
}

/********** DEDUCT CREDIT (User → Admin) **********/
if($action == 'deduct'){
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    $note = mysqli_real_escape_string($conn, $_POST['note'] ?? '');
    
    if($user_id <= 0 || $amount <= 0){
        echo json_encode(['success'=>false, 'message'=>'❌ Invalid input']);
        exit;
    }
    
    // Get user's current balance
    $res = $conn->query("SELECT credit_current_balance 
                         FROM wa_manage_credit 
                         WHERE credit_user_id='$user_id' 
                         ORDER BY credit_id DESC LIMIT 1");
    
    $user_old_balance = ($res && $res->num_rows > 0) ? $res->fetch_assoc()['credit_current_balance'] : 0;
    
    // Check if user has enough credit
    if($user_old_balance < $amount){
        echo json_encode([
            'success'=>false, 
            'message'=>'❌ User has insufficient credit! Available: ' . number_format($user_old_balance, 2)
        ]);
        exit;
    }
    
    $new_user_balance = $user_old_balance - $amount;
    
    $date = date("Y-m-d");
    $time = date("H:i:s");
    
    // Get user parent_id
    $res3 = $conn->query("SELECT user_parent_id FROM wa_user WHERE user_id='$user_id' LIMIT 1");
    $parent_id = ($res3 && $res3->num_rows > 0) ? $res3->fetch_assoc()['user_parent_id'] : 0;
    
    // Insert user debit record
    $stmt_user = $conn->prepare("INSERT INTO wa_manage_credit 
                                  (credit_user_id, credit_balance_type, credit_old_balance, 
                                   credit_balance, credit_current_balance, credit_note, 
                                   credit_date, credit_time, credit_parent_id, credit_timestamp) 
                                  VALUES (?,?,?,?,?,?,?,?,?,NOW())");
    
    $user_balance_type = 'debit';
    
    $stmt_user->bind_param("issddssis", 
        $user_id, 
        $user_balance_type, 
        $user_old_balance, 
        $amount, 
        $new_user_balance, 
        $note, 
        $date, 
        $time, 
        $parent_id
    );
    
    if(!$stmt_user->execute()){
        echo json_encode(['success'=>false, 'message'=>'❌ User deduction failed: ' . $conn->error]);
        exit;
    }
    
    // ✅ Add POSITIVE amount to admin_credit_logs (increases total)
    $admin_add = $conn->query("INSERT INTO admin_credit_logs 
                               (admin_credit_balance, admin_credit_note, admin_credit_date, 
                                admin_credit_time, admin_credit_timestamp, admin_payment_status, admin_payment_doc)
                               VALUES 
                               ('$amount', 'Added: Recovered from user ID $user_id - $note', 
                                CURDATE(), CURTIME(), NOW(), 2, '')");
    
    if(!$admin_add){
        echo json_encode(['success'=>false, 'message'=>'❌ Admin credit addition failed: ' . $conn->error]);
        exit;
    }
    
    // ✅ Recalculate admin credit (will show increased amount)
    $res_new = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                             FROM admin_credit_logs 
                             WHERE admin_payment_status IN (1,2)");
    
    $row_new = ($res_new && $res_new->num_rows > 0) ? $res_new->fetch_assoc() : null;
    $new_admin_balance = $row_new ? ($row_new['total_credit'] ?? 0) : 0;
    
    echo json_encode([
        'success'=>true, 
        'message'=>"✅ Successfully deducted " . number_format($amount, 2) . " credit from user!",
        'admin_credit'=>floatval($new_admin_balance),
        'user_balance'=>floatval($new_user_balance)
    ]);
    exit;
}

echo json_encode(['success'=>false, 'message'=>'Invalid request']);