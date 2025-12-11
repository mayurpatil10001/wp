<?php
session_start();
if(!isset($_SESSION['admin_logged_in'])){
    echo "❌ Not authorized!";
    exit;
}

include(__DIR__ . "/connection/connection.php");

// ✅ Get user_id and new status
$user_id = intval($_POST['user_id']);
$new_status = intval($_POST['user_status']);

// ✅ Validate status (0 or 1 only)
if(!in_array($new_status, [0, 1])){
    echo "❌ Invalid status!";
    exit;
}

// ✅ Update user status
$stmt = $conn->prepare("UPDATE wa_user SET user_status=? WHERE user_id=?");
$stmt->bind_param("ii", $new_status, $user_id);

if($stmt->execute()){
    echo $new_status == 1 ? "✅ User activated!" : "⛔ User deactivated!";
} else {
    echo "❌ Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>