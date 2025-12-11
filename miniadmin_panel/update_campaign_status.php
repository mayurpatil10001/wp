<?php
// update_campaign_status.php
session_start();
if(!isset($_SESSION['user_logged_in'])){
    echo "❌ Not authorized!";
    exit;
}

include(__DIR__ . "/../connection/connection.php");

$campaign_id = intval($_POST['campaign_id']);
$new_status = $_POST['campaign_report'] ?? '';


// Only allow pending or process
if(!in_array($new_status, ['Pending', 'Process'])){
    echo "❌ Invalid status!";
    exit;
}

// Update query
$stmt = $conn->prepare("UPDATE campaigns SET campaign_report=? WHERE id=?");
$stmt->bind_param("si", $new_status, $campaign_id);

if($stmt->execute()){
    echo "✅ Status updated!";
}else{
    echo "❌ Error: ".$stmt->error;
}

$stmt->close();
$conn->close();
?>