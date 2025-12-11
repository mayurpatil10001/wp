<?php
session_start();
include(__DIR__ . "/connection/connection.php"); // DB connection

$login_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $captcha  = trim($_POST['captcha'] ?? '');

    // CAPTCHA validation (case-insensitive)
    if (!isset($_SESSION["captcha"]) || strtolower($captcha) !== strtolower($_SESSION["captcha"])) {
        $login_error = "❌ Wrong CAPTCHA. Please try again.";
    } else {
        // Fetch user from DB - ALLOWS ALL USER TYPES
        $sql = "SELECT user_id, user_password, user_role, user_parent_id FROM wa_user WHERE user_username = ? LIMIT 1";
        $stmt = $connection->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $stmt->bind_result($user_id, $hashedPassword, $user_role, $user_parent_id);
            $stmt->fetch();
            $stmt->close();

            // Validate username/password
            if (!$hashedPassword) {
                $login_error = "❌ Invalid username!";
            } elseif (!password_verify($password, $hashedPassword)) {
                $login_error = "❌ Invalid password!";
            } else {
                // Successful login - base session for ALL user types
                $_SESSION['user_logged_in']  = $username;
                $_SESSION['user_id']         = (int)$user_id;
                $_SESSION['user_parent_id']  = (int)$user_parent_id;
                $_SESSION['user_role']       = (int)$user_role;
                
                // Legacy admin flags ONLY for real admins (role 4)
                $role = (int)$user_role;
                if ($role === 4) {
                    $_SESSION['admin_logged_in'] = $user_id;
                    $_SESSION['admin_username']  = $username;
                }
                
                // Redirect based on user_role
                
                // User (role 0)
                if ($role === 0) {
                    header("Location: /user_client/Dashboard.php");
                    exit;
                }
                
                // Reseller (role 1)
                if ($role === 1) {
                    header("Location: /reseller_panel/reseller_dashboard.php");
                    exit;
                }
                
                // Miniadmin (role 2 or 3)
                if ($role === 2 || $role === 3) {
                    header("Location: /miniadmin_panel/miniadmin_run_campaign.php");
                    exit;
                }
                
                // Admin (role 4)
                if ($role === 4) {
                    header("Location: /dashboard.php");
                    exit;
                }
                
                // Fallback to dashboard
                header("Location: /dashboard.php");
                exit();
            }
        } else {
            $login_error = "Server error. Try again later.";
            error_log("Prepare failed: " . $connection->error);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login | Bulk Marketing</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Fonts & Icons -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/line-awesome/1.3.0/line-awesome/css/line-awesome.min.css"/>

  <style>
    *{
      box-sizing:border-box;
      margin:0;
      padding:0;
      font-family:'Poppins',sans-serif;
    }

    /* ==== FULL PAGE BACKGROUND (bgnew.jpg) ==== */
    body{
      min-height:100vh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:20px;
      background:url("bgnew.jpg") center center/cover no-repeat fixed;
      position:relative;
      overflow:hidden;
    }
    body::before{
      content:"";
      position:fixed;
      inset:0;
      background:linear-gradient(120deg,
                  rgba(0,0,0,0.30),
                  rgba(0,0,0,0.10));
      pointer-events:none;
      z-index:0;
    }

    /* ===== HORIZONTAL RECTANGULAR BOX ===== */
    .login-wrapper{
      position:relative;
      z-index:1;
      width:100%;
      max-width:1100px;
      display:flex;
      justify-content:center;
    }

    .login-box{
      width:100%;
      height:630px;
      border-radius:30px;
      display:flex;
      overflow:hidden;

      background:rgba(255,255,255,0.08);
      backdrop-filter:blur(20px) saturate(170%);
      -webkit-backdrop-filter:blur(20px) saturate(170%);
      border:1px solid rgba(255,255,255,0.4);
      box-shadow:0 18px 55px rgba(0,0,0,0.6);
    }

    /* LEFT SIDE – light transparent maroon with image */
    .login-left{
      flex:1;
      background:linear-gradient(135deg,
                 rgba(128,0,0,0.45),
                 rgba(128,0,0,0.15));
      backdrop-filter:blur(18px);
      -webkit-backdrop-filter:blur(18px);
      display:flex;
      align-items:center;
      justify-content:center;
      padding:40px;
    }
    
    .image-card{
      background:rgba(255,182,193,0.5);
      border-radius:25px;
      padding:30px;
      box-shadow:0 15px 45px rgba(0,0,0,0.3);
      transition:transform 0.3s ease, box-shadow 0.3s ease;
      cursor:pointer;
    }
    
    .image-card:hover{
      transform:translateY(-8px) scale(1.02);
      box-shadow:0 25px 60px rgba(0,0,0,0.5);
    }
    
    .image-card img{
      max-width:100%;
      height:auto;
      display:block;
      mix-blend-mode:darken;
    }

    /* RIGHT SIDE – transparent white where form sits */
    .login-right{
      flex:1.1;
      background:linear-gradient(135deg,
                 rgba(255,255,255,0.55),
                 rgba(255,255,255,0.10));
      padding:28px 40px;
      display:flex;
      flex-direction:column;
      align-items:center;
      justify-content:center;
      position:relative;
    }

    .logo img{
      width:120px;
      display:block;
      margin:0 auto 12px;
      filter:drop-shadow(0 10px 30px rgba(0,0,0,0.5));
    }

    h2{
      color:#5b0000;
      font-size:22px;
      font-weight:600;
      margin-bottom:4px;
      text-align:center;
    }
    .tagline{
      font-size:13px;
      color:#7b1f1f;
      margin-bottom:18px;
      text-align:center;
    }

    .form-area{
      width:100%;
      max-width:430px;
    }

    .form-row{
      position:relative;
      margin-bottom:16px;
      overflow:visible;
    }

    .form-row input{
      width:100%;
      padding:13px 46px 13px 14px;
      border-radius:12px;
      border:1px solid rgba(255,255,255,0.6);
      background:linear-gradient(180deg,
                  rgba(255,255,255,0.85),
                  rgba(255,235,235,0.85));
      color:#5b0000;
      font-size:14px;
      outline:none;
      transition:border-color .2s ease, box-shadow .2s ease, transform .1s ease;
      overflow:visible;
    }
    .form-row input::placeholder{
      color:#c57c7c;
    }
    .form-row input:focus{
      border-color:#ff7878;
      box-shadow:0 8px 25px rgba(0,0,0,0.35);
      transform:translateY(-1px);
    }

    .form-row i{
      position:absolute;
      right:14px;
      top:50%;
      transform:translateY(-50%);
      font-size:18px;
      color:#c05757;
      cursor:pointer;
    }
    .form-row .la-eye{
      right:44px;
    }

    .form-options{
      display:flex;
      align-items:center;
      gap:8px;
      font-size:13px;
      color:#7b1f1f;
      margin:4px 0 14px;
    }
    .form-options input[type="checkbox"]{
      width:16px;
      height:16px;
      accent-color:#ff6b6b;
      cursor:pointer;
    }

    /* CAPTCHA image center me */
    .form-row img{
      margin:10px auto 0;
      border-radius:10px;
      width:150px;
      border:1px solid rgba(255,255,255,0.7);
      box-shadow:0 10px 30px rgba(0,0,0,0.55);
      display:block;
    }

    .btn-login{
      width:100%;
      padding:13px;
      border:none;
      border-radius:26px;
      font-size:15px;
      font-weight:700;
      cursor:pointer;
      background:linear-gradient(90deg,#ffd8d8,#ffb3b3);
      color:#5b0000;
      box-shadow:0 14px 35px rgba(0,0,0,0.55);
      transition:transform .15s ease, box-shadow .15s ease;
      margin-top:10px;
    }
    .btn-login:hover{
      transform:translateY(-3px);
      box-shadow:0 20px 50px rgba(0,0,0,0.7);
    }

    .footer{
      margin-top:18px;
      font-size:12px;
      color:#000000;
      text-align:center;
    }

    @media (max-width:900px){
      .login-box{
        flex-direction:column;
        height:auto;
      }
      .login-left{
        display:none;
      }
      .login-right{
        flex:1;
        padding:24px 20px 28px;
      }
    }
  </style>
</head>
<body>

  <div class="login-wrapper">
    <div class="login-box">
      <!-- LEFT half with image in card -->
      <div class="login-left">
        <div class="image-card">
          <img src="sideimage.png" alt="Person working">
        </div>
      </div>

      <!-- RIGHT half – login form -->
      <div class="login-right">
        <div class="logo">
          <img src="whlogo.png" alt="Logo">
        </div>

        <h2>Welcome Back</h2>
        <p class="tagline">Bulk Whatsapp Marketing</p>

        <div class="form-area">
          <form action="admin_login.php" method="post">
            <div class="form-row">
              <input type="text" name="username" id="username" placeholder="Username" required>
              <i class="las la-user"></i>
            </div>

            <div class="form-row">
              <input type="password" name="password" id="password" placeholder="Password" required>
              <i class="las la-lock"></i>
              <i class="las la-eye" id="togglePassword"></i>
            </div>

            <div class="form-options">
              <label><input type="checkbox" name="remember"> Remember me</label>
            </div>

            <div class="form-row">
              <input type="text" name="captcha" id="captcha" placeholder="Enter CAPTCHA" required>
              <i class="las la-shield-alt"></i>
              <img src="captcha.php" alt="CAPTCHA">
            </div>

            <button type="submit" class="btn-login">Login</button>
          </form>

          <p class="footer">© 2025 Bulk Marketing. All Rights Reserved.</p>
        </div>
      </div>
    </div>
  </div>

  <script>
    // password show / hide
    const togglePassword = document.getElementById("togglePassword");
    const password = document.getElementById("password");

    togglePassword.addEventListener("click", () => {
      const type = password.getAttribute("type") === "password" ? "text" : "password";
      password.setAttribute("type", type);
      togglePassword.classList.toggle("la-eye-slash");
    });
  </script>

</body>
</html>

