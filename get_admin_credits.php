<?php
ini_set('display_errors', 0);
error_reporting(0);
session_start();
header('Content-Type: application/json'); // Ensure JSON response

include(__DIR__ . "/connection/connection.php");

if(!isset($_SESSION['admin_logged_in'])){
   echo json_encode(['success'=>true, 'admin_credit' => $total_credit]);

    exit;
}

$total_credit_row = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT SUM(admin_credit_balance) as total_credit FROM admin_credit_logs")
);
$total_credit = $total_credit_row['total_credit'] ?? 0;

echo json_encode(['success'=>true, 'admin_credit' => $total_credit]);
exit;