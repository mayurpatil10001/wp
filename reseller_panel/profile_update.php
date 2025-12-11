<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// ❌ Block direct access
if(!isset($_SESSION['user_logged_in'])){
    die(json_encode(['status'=>'error','msg'=>'Access denied!']));
}

// Get logged-in user ID
$resellerId = (int)($_SESSION['user_logged_in'] ?? 0);
if($resellerId <= 0){
    die(json_encode(['status'=>'error','msg'=>'Access denied!']));
}

// Check POST
if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    die(json_encode(['status'=>'error','msg'=>'Invalid request']));
}

// Fetch reseller data & verify role
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if(!$user || (int)$user['user_role'] !== 1){
    die(json_encode(['status'=>'error','msg'=>'Unauthorized access!']));
}

// Collect input
$user_mobile = trim($_POST['user_mobile'] ?? '');
$user_email = trim($_POST['user_email'] ?? '');
$user_city = trim($_POST['user_city'] ?? '');
$user_company = trim($_POST['user_company'] ?? '');
$user_password = trim($_POST['user_password'] ?? '');
$user_confirm_password = trim($_POST['user_confirm_password'] ?? '');

// Validate required fields
if(empty($user_mobile) || empty($user_email)){
    die(json_encode(['status'=>'error','msg'=>'Mobile and Email are required!']));
}

// Handle profile image
$profile_name = '';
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
$params = [$user_mobile, $user_email, $user_city, $user_company];
$types = "ssss";

if(!empty($user_password)){
    if($user_password !== $user_confirm_password){
        die(json_encode(['status'=>'error','msg'=>'Password and Confirm Password do not match!']));
    }
    $hashedPassword = password_hash($user_password, PASSWORD_DEFAULT);
    $password_sql = ", user_password=?";
    $types .= "s";
    $params[] = $hashedPassword;
}

// If profile uploaded
if($profile_name){
    $password_sql = ", user_profile=?".$password_sql;
    $types = "s".$types;
    array_unshift($params, $profile_name); // add profile first
}

$params[] = $resellerId;
$types .= "i";

// Prepare statement
$sql = "UPDATE wa_user SET user_mobile=?, user_email=?, user_city=?, user_company=?".$password_sql." WHERE user_id=?";
$stmt = $conn->prepare($sql);

// Bind params dynamically
$stmt->bind_param($types, ...$params);

// Execute
if($stmt->execute()){
    echo json_encode(['status'=>'success','msg'=>'Profile updated successfully!']);
}else{
    echo json_encode(['status'=>'error','msg'=>'Something went wrong!']);
}
$stmt->close();
?>