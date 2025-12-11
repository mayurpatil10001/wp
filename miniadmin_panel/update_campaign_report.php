<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// 🛡️ Security check
if(!isset($_SESSION['user_logged_in'])){
    echo "❌ Not authorized!";
    exit;
}

// POST check
if(!isset($_POST['campaign_id'], $_POST['campaign_report'])){
    echo "❌ Missing parameters!";
    exit;
}

$campaign_id = intval($_POST['campaign_id']);
$report = $_POST['campaign_report'];

// Only allow 'Pending' or 'Process'
if(!in_array($report, ['Pending','Process'])){
    echo "❌ Invalid status!";
    exit;
}

// Update DB
$stmt = $conn->prepare("UPDATE campaigns SET campaign_report=? WHERE id=?");
$stmt->bind_param("si",$report,$campaign_id);

if($stmt->execute()){
    echo "success";
}else{
    echo "❌ DB Error: ".$stmt->error;
}

$stmt->close();
$conn->close();