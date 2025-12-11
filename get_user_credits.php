<?php
session_start();
include(__DIR__ . "/connection/connection.php");

if(!isset($_SESSION['admin_logged_in'])) exit;

// Har user ka latest credit nikalne ke liye optimized query
$res = $conn->query("
    SELECT u.user_id, u.user_username,
           COALESCE(mc.credit_current_balance, 0) as current_balance
    FROM wa_user u
    LEFT JOIN (
        SELECT m1.credit_user_id, m1.credit_current_balance
        FROM wa_manage_credit m1
        INNER JOIN (
            SELECT credit_user_id, MAX(credit_id) as max_id
            FROM wa_manage_credit
            GROUP BY credit_user_id
        ) m2 ON m1.credit_user_id = m2.credit_user_id AND m1.credit_id = m2.max_id
    ) mc ON u.user_id = mc.credit_user_id
");

$data = [];
while($row = $res->fetch_assoc()){
    $data[] = [
        'user_id' => $row['user_id'],
        'username' => $row['user_username'],
        'credit' => $row['current_balance']
    ];
}

echo json_encode($data);