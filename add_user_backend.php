<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    echo "❌ Not authorized!";
    exit;
}
include(__DIR__ . "/connection/connection.php");

$formType = isset($_POST['form_type']) ? $_POST['form_type'] : 'virtual';
$isEdit = isset($_POST['edit_user_id']);

// ✅ Handle image upload for DP Campaign
$uploadedImagePath = null;
if($formType == 'dp' && isset($_FILES['dp_image']) && $_FILES['dp_image']['error'] == 0){
    $uploadDir = __DIR__ . "/uploads/dp_images/";
    if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $fileExt = strtolower(pathinfo($_FILES['dp_image']['name'], PATHINFO_EXTENSION));
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if(in_array($fileExt, $allowedExts)){
        $newFileName = uniqid('dp_', true) . '.' . $fileExt;
        $targetPath = $uploadDir . $newFileName;
        
        if(move_uploaded_file($_FILES['dp_image']['tmp_name'], $targetPath)){
            $uploadedImagePath = "/uploads/dp_images/" . $newFileName;
        } else {
            echo "❌ Image upload failed!";
            exit;
        }
    } else {
        echo "❌ Invalid image format! Use JPG, PNG, GIF or WEBP";
        exit;
    }
}

if($isEdit) {
    // ✅ EDIT USER - ALL FIELDS COMMON + EXTRA FIELD
    $user_id = intval($_POST['edit_user_id']);
    $user_role = intval($_POST['user_role']);
    $name = trim($_POST['name']);
    $company = trim($_POST['company']);
    $email = trim($_POST['email']);
    $city = trim($_POST['city']);
    
    if($formType == 'virtual'){
        $stmt = $conn->prepare("UPDATE wa_user SET user_role=?, user_name=?, user_company=?, user_email=?, user_city=? WHERE user_id=?");
        $stmt->bind_param("issssi", $user_role, $name, $company, $email, $city, $user_id);
        
    } elseif($formType == 'dp'){
        if($uploadedImagePath){
            $stmt = $conn->prepare("UPDATE wa_user SET user_role=?, user_name=?, user_company=?, user_email=?, user_city=?, dp_image=? WHERE user_id=?");
            $stmt->bind_param("isssssi", $user_role, $name, $company, $email, $city, $uploadedImagePath, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE wa_user SET user_role=?, user_name=?, user_company=?, user_email=?, user_city=? WHERE user_id=?");
            $stmt->bind_param("issssi", $user_role, $name, $company, $email, $city, $user_id);
        }
        
    } elseif($formType == 'verified'){
        $verified_name = trim($_POST['verified_name']);
        $stmt = $conn->prepare("UPDATE wa_user SET user_role=?, user_name=?, user_company=?, user_email=?, user_city=?, verified_name=? WHERE user_id=?");
        $stmt->bind_param("isssssi", $user_role, $name, $company, $email, $city, $verified_name, $user_id);
    }
    
    if($stmt->execute()){
        echo "✅ User updated successfully!";
    } else {
        echo "❌ Error: " . $stmt->error;
    }
    $stmt->close();
    
} else {
    // ✅ ADD NEW USER - ALL FIELDS COMMON + EXTRA FIELD
    $username = trim($_POST['user_username']);
    $password = trim($_POST['user_password']);
    $user_role = intval($_POST['user_role']);
    $name = trim($_POST['name']);
    $company = trim($_POST['company']);
    $email = trim($_POST['email']);
    $city = trim($_POST['city']);
    
    // Check if username already exists
    $checkStmt = $conn->prepare("SELECT user_id FROM wa_user WHERE user_username=?");
    $checkStmt->bind_param("s", $username);
    $checkStmt->execute();
    $checkStmt->store_result();
    
    if($checkStmt->num_rows > 0){
        echo "❌ Username already exists!";
        $checkStmt->close();
        exit;
    }
    $checkStmt->close();
    
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    if($formType == 'virtual'){
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssissss", $username, $hashed_password, $user_role, $name, $company, $email, $city);
        
    } elseif($formType == 'dp'){
        if(!$uploadedImagePath){
            echo "❌ DP image is required!";
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, dp_image, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssisssss", $username, $hashed_password, $user_role, $name, $company, $email, $city, $uploadedImagePath);
        
    } elseif($formType == 'verified'){
        $verified_name = trim($_POST['verified_name']);
        
        $stmt = $conn->prepare("INSERT INTO wa_user (user_username, user_password, user_role, user_name, user_company, user_email, user_city, verified_name, user_status, user_created_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())");
        $stmt->bind_param("ssisssss", $username, $hashed_password, $user_role, $name, $company, $email, $city, $verified_name);
    }
    
    if($stmt->execute()){
        echo "✅ User added successfully!";
    } else {
        echo "❌ Error: " . $stmt->error;
    }
    $stmt->close();
}

$conn->close();
?>