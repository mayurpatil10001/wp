<?php
session_start();
include(__DIR__ . "/../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php"); // ✅ Add this line
// Block direct access
if(!isset($_SESSION['user_logged_in'])){
    die(json_encode(['status'=>'error','msg'=>'Access denied!']));
}

$userId = $_SESSION['user_id'] ?? 0;
if($userId == 0){
    die(json_encode(['status'=>'error','msg'=>'Access denied!']));
}

// Check POST
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    die(json_encode(['status'=>'error','msg'=>'Invalid request']));
}

// Collect input
$user_mobile = trim($_POST['user_mobile'] ?? '');
$user_email = trim($_POST['user_email'] ?? '');
$user_city = trim($_POST['user_city'] ?? '');
$user_company = trim($_POST['user_company'] ?? '');
$user_password = trim($_POST['user_password'] ?? '');
$user_confirm_password = trim($_POST['user_confirm_password'] ?? '');

// Validation
if(empty($user_mobile) || empty($user_email)){
    die(json_encode(['status'=>'error','msg'=>'Mobile and Email are required!']));
}

$profile_name = '';
// Handle profile image upload
if(isset($_FILES['user_profile']) && $_FILES['user_profile']['error'] == 0){
    $fileTmp = $_FILES['user_profile']['tmp_name'];
    $fileName = time().'_'.basename($_FILES['user_profile']['name']);
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $allowed = ['jpg','jpeg','png','gif'];

    if(in_array($fileExt, $allowed)){
        $uploadDir = __DIR__ . "/../uploads/";
        if(move_uploaded_file($fileTmp, $uploadDir.$fileName)){
            $profile_name = $fileName;
        }
    }
}

// Handle password
$password_sql = '';
if(!empty($user_password)){
    if($user_password !== $user_confirm_password){
        die(json_encode(['status'=>'error','msg'=>'Password and Confirm Password do not match!']));
    } else {
        $hashedPassword = password_hash($user_password, PASSWORD_DEFAULT);
        $password_sql = ", user_password='$hashedPassword'";
    }
}

// Update query
$stmt = $conn->prepare("UPDATE wa_user SET user_mobile=?, user_email=?, user_city=?, user_company=?".($profile_name ? ", user_profile=?" : "")."$password_sql WHERE user_id=?");

if($profile_name){
    $stmt->bind_param("sssssi", $user_mobile, $user_email, $user_city, $user_company, $profile_name, $userId);
} else {
    $stmt->bind_param("ssssi", $user_mobile, $user_email, $user_city, $user_company, $userId);
}

if($stmt->execute()){
    echo json_encode(['status'=>'success','msg'=>'Profile updated successfully!']);
} else {
    echo json_encode(['status'=>'error','msg'=>'Something went wrong!']);
}
$stmt->close();
?>