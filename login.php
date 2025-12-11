<?php
session_start();
include(__DIR__ . "/connection/connection.php");

if(isset($_POST['login'])){
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    // ✅ Check username, password AND user_status
    $stmt = $conn->prepare("SELECT user_id, user_password, user_role, user_status, user_name 
                           FROM wa_user 
                           WHERE user_username=?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0){
        $user = $result->fetch_assoc();
        
        // ✅ CHECK 1: Password verify
        if(password_verify($password, $user['user_password'])){
            
            // ✅ CHECK 2: User status must be 1 (active)
            if($user['user_status'] == 1){
                // Login successful
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_role'] = $user['user_role'];
                $_SESSION['user_name'] = $user['user_name'];
                $_SESSION['user_logged_in'] = true;
                
                // Redirect based on role
                if($user['user_role'] == 4){
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: user_client/dashboard.php");
                }
                exit;
                
            } else {
                // ❌ User is inactive
                $error = "⛔ Your account has been deactivated! Contact admin.";
            }
            
        } else {
            // ❌ Wrong password
            $error = "❌ Invalid username or password!";
        }
        
    } else {
        // ❌ Username not found
        $error = "❌ Invalid username or password!";
    }
    
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header text-center">
                    <h4>Login</h4>
                </div>
                <div class="card-body">
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary btn-block">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>