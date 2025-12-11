<?php
session_start();
include(__DIR__ . "/../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php"); // ✅ Add this line

// Block direct access
if(!isset($_SESSION['user_logged_in'])){
    die("❌ Access denied!");
}

$userId = $_SESSION['user_id'] ?? 0;
if($userId == 0){
    die("❌ Access denied!");
}

// Fetch old data
$userResult = $conn->query("SELECT * FROM wa_user WHERE user_id=$userId LIMIT 1");
$user = $userResult->fetch_assoc();
$profile_name = $user['user_profile'] ?? '';

$msg = '';
$msg_type = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {

    $user_mobile = trim($_POST['user_mobile']);
    $user_email = trim($_POST['user_email']);
    $user_city = trim($_POST['user_city']);
    $user_company = trim($_POST['user_company']);
    $user_password = trim($_POST['user_password']);
    $user_confirm_password = trim($_POST['user_confirm_password']);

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

    // Validate password
    $password_sql = '';
    if(!empty($user_password)){
        if($user_password !== $user_confirm_password){
            $msg = "Password and Confirm Password do not match!";
            $msg_type = "error";
        } else {
            $hashedPassword = password_hash($user_password, PASSWORD_DEFAULT);
            $password_sql = ", user_password='$hashedPassword'";
        }
    }

    if($msg_type != "error"){
        $stmt = $conn->prepare("UPDATE wa_user SET user_mobile=?, user_email=?, user_city=?, user_company=?, user_profile=? $password_sql WHERE user_id=?");
        $stmt->bind_param("sssssi", $user_mobile, $user_email, $user_city, $user_company, $profile_name, $userId);
        if($stmt->execute()){
            $msg = "Profile updated successfully!";
            $msg_type = "success";
            // Refresh user data
            $userResult = $conn->query("SELECT * FROM wa_user WHERE user_id=$userId LIMIT 1");
            $user = $userResult->fetch_assoc();
        } else {
            $msg = "Something went wrong, try again!";
            $msg_type = "error";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Profile</title>

<!-- Bootstrap & Font Awesome -->
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
/* =========================
   USER PROFILE — MAROON THEME
   ========================= */

:root{
  --sidebar-w: 260px;
  --maroon-top: #5b0f0f;
  --maroon-mid: #7a1c1c;
  --maroon-bot: #4a0c0c;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
}

/* Reset */
*{box-sizing:border-box;}
html,body{
  height:100%; 
  margin:0; 
  padding:0; 
  font-family:"Segoe UI", Tahoma, sans-serif;
}

body {
  background: linear-gradient(135deg, #b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
  margin: 0;
  padding: 0;
  display: flex;
}

/* ================= SIDEBAR ================= */
.sidebar {
  width: var(--sidebar-w) !important;
  height: 100vh !important;
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  padding-top: 20px !important;
  overflow-y: auto !important;
  overflow-x: hidden !important;
  background: linear-gradient(180deg, #5b0f0f 0%, #7a1c1c 40%, #4a0c0c 100%) !important;
  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  color: #fff !important;
  z-index: 9999 !important;
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }
.sidebar { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04); }

/* Logo */
.logo-circle {
  width: 140px !important;
  height: 140px !important;
  background: #ffffff !important;
  border-radius: 50% !important;
  margin: 0 auto 18px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  overflow: hidden !important;
  box-shadow: 0 6px 20px rgba(0,0,0,0.45) !important;
}

.logo-circle img {
  width: 100% !important;
  height: 100% !important;
  object-fit: contain !important;
  border-radius: 50% !important;
}

/* Sidebar Links */
.sidebar ul{ list-style:none; padding:0; margin:0 12px; }
.sidebar ul li{ margin:8px 0; }
.sidebar ul li a{
  color: #fff !important;
  display:block !important;
  padding:12px 16px !important;
  text-decoration:none !important;
  border-radius:10px !important;
  transition: all .18s ease !important;
  font-weight:600 !important;
  background: transparent !important;
  border: none !important;
}
.sidebar ul li a:hover{ 
  background: rgba(255,255,255,0.04) !important; 
  transform: translateX(6px) !important; 
}
.sidebar ul li a.active {
  background: rgba(255,255,255,0.12) !important;
  border-left: 4px solid var(--beige-border);
}
.sidebar ul li a i {
  margin-right: 10px;
  width: 20px;
}

/* ================= TICKER ================= */
.ticker {
  position: fixed !important;
  top: 0 !important;
  left: var(--sidebar-w) !important;
  width: calc(100% - var(--sidebar-w)) !important;
  height: 60px !important;
  line-height: 60px !important;
  background: linear-gradient(90deg, #4a0c0c 0%, #7a1c1c 50%, #5b0f0f 100%) !important;
  color: #fff !important;
  font-weight: 700 !important;
  font-size: 20px !important;
  padding: 0 20px !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  z-index: 9000 !important;
}

.ticker span{ 
  display:inline-block !important; 
  padding-left:100% !important; 
  animation: ticker 16s linear infinite !important; 
}

@keyframes ticker { 
  0%{ transform: translateX(0%);} 
  100%{ transform: translateX(-100%);} 
}

/* ================= CONTENT ================= */
.content {
  margin-left: var(--sidebar-w) !important;
  padding: 95px 30px 40px !important;
  width: calc(100% - var(--sidebar-w)) !important;
  min-height: 100vh !important;
  flex: 1;
}

/* ================= PROFILE CARD ================= */
.container-fluid {
  max-width: 700px;
  margin: 0 auto;
}

h3 {
  color: #fff !important;
  font-weight: 800 !important;
  text-shadow: 2px 2px 8px rgba(0,0,0,0.3) !important;
  margin-bottom: 30px !important;
  text-transform: uppercase;
  letter-spacing: 1px;
}

/* Profile Circle */
.profile-circle {
  width: 150px !important;
  height: 150px !important;
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  border-radius: 50% !important;
  margin: 0 auto 20px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  color: #fff !important;
  font-size: 60px !important;
  font-weight: 800 !important;
  overflow: hidden !important;
  position: relative !important;
  box-shadow: 0 10px 30px rgba(122, 28, 28, 0.5) !important;
  border: 5px solid rgba(255,255,255,0.2) !important;
  transition: all 0.3s ease !important;
}

.profile-circle:hover {
  transform: scale(1.05) !important;
  box-shadow: 0 15px 40px rgba(122, 28, 28, 0.7) !important;
}

.profile-circle img {
  width: 100% !important;
  height: 100% !important;
  object-fit: cover !important;
  border-radius: 50% !important;
  display: block !important;
}

.profile-circle span {
  display: block !important;
}

/* Upload Button */
.upload-btn {
  display: block !important;
  margin: 10px auto 30px !important;
  max-width: 300px !important;
  padding: 10px !important;
  border: 2px dashed var(--beige-border) !important;
  border-radius: 12px !important;
  background: rgba(255,255,255,0.1) !important;
  color: #fff !important;
  font-weight: 600 !important;
  transition: all 0.3s !important;
  cursor: pointer !important;
}

.upload-btn:hover {
  background: rgba(255,255,255,0.2) !important;
  border-color: var(--maroon-mid) !important;
}

/* Form Styling */
form {
  background: var(--beige-base) !important;
  padding: 40px 30px !important;
  border-radius: 20px !important;
  box-shadow: 0 10px 30px rgba(80,50,30,0.3) !important;
  border: 2px solid var(--beige-border) !important;
}

.form-group {
  margin-bottom: 20px !important;
  text-align: left !important;
}

.form-control {
  border-radius: 12px !important;
  border: 2px solid var(--beige-border) !important;
  padding: 12px 18px !important;
  font-size: 15px !important;
  font-weight: 600 !important;
  background: #fff !important;
  color: var(--beige-text) !important;
  transition: all 0.3s !important;
}

.form-control:focus {
  outline: none !important;
  border-color: var(--maroon-mid) !important;
  box-shadow: 0 0 0 0.2rem rgba(122, 28, 28, 0.15) !important;
  background: #fffef8 !important;
}

.form-control::placeholder {
  color: #999 !important;
  font-weight: 500 !important;
}

.form-control[readonly] {
  background: #f0f0f0 !important;
  cursor: not-allowed !important;
  opacity: 0.7;
}

/* Save Button */
.btn-pastel.btn-save {
  background: linear-gradient(135deg, #c5e1a5, #aed581) !important;
  color: #2e7d32 !important;
  border: none !important;
  font-size: 16px !important;
  padding: 12px 40px !important;
  border-radius: 12px !important;
  font-weight: 800 !important;
  text-transform: uppercase !important;
  letter-spacing: 1px !important;
  transition: all 0.3s ease !important;
  box-shadow: 0 5px 15px rgba(174, 213, 129, 0.4) !important;
  margin-top: 10px !important;
}

.btn-pastel.btn-save:hover {
  background: linear-gradient(135deg, #aed581, #9ccc65) !important;
  color: #fff !important;
  transform: translateY(-3px) scale(1.05) !important;
  box-shadow: 0 8px 20px rgba(174, 213, 129, 0.6) !important;
}

/* ================= SUCCESS/ERROR POPUP ================= */
.popup-msg {
  position: fixed !important;
  top: 50% !important;
  left: 50% !important;
  transform: translate(-50%, -50%) scale(0.8) !important;
  padding: 30px 60px !important;
  border-radius: 20px !important;
  font-size: 24px !important;
  font-weight: 800 !important;
  text-align: center !important;
  color: #fff !important;
  z-index: 99999 !important;
  display: none !important;
  text-transform: uppercase !important;
  letter-spacing: 1px !important;
}

.popup-msg.show {
  display: block !important;
  animation: popupZoom 0.5s ease forwards !important;
}

#successMsg {
  background: linear-gradient(135deg, rgba(102, 187, 106, 0.98), rgba(76, 175, 80, 0.98)) !important;
  box-shadow: 0 0 40px rgba(102, 187, 106, 0.8) !important;
  animation: popupZoom 0.5s ease forwards, shineGreen 1.2s infinite alternate !important;
}

#formMsg {
  background: linear-gradient(135deg, rgba(220, 53, 69, 0.98), rgba(183, 28, 28, 0.98)) !important;
  box-shadow: 0 0 40px rgba(220, 53, 69, 0.8) !important;
  animation: popupZoom 0.5s ease forwards, shineRed 1.2s infinite alternate !important;
}

@keyframes popupZoom {
  0% {
    transform: translate(-50%, -50%) scale(0.5);
    opacity: 0;
  }
  80% {
    transform: translate(-50%, -50%) scale(1.1);
    opacity: 1;
  }
  100% {
    transform: translate(-50%, -50%) scale(1);
  }
}

@keyframes shineGreen {
  from {
    box-shadow: 0 0 20px rgba(102, 187, 106, 0.6);
  }
  to {
    box-shadow: 0 0 50px rgba(102, 187, 106, 1);
  }
}

@keyframes shineRed {
  from {
    box-shadow: 0 0 20px rgba(220, 53, 69, 0.6);
  }
  to {
    box-shadow: 0 0 50px rgba(220, 53, 69, 1);
  }
}

/* ================= LOGOUT BUTTON ================= */
.logout-float {
  position: fixed !important;
  bottom: 25px !important;
  right: 25px !important;
  z-index: 10000 !important;
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  padding: 16px 18px !important;
  border-radius: 50% !important;
  box-shadow: 0 8px 25px rgba(122, 28, 28, 0.5) !important;
  font-size: 22px !important;
  transition: all 0.3s ease !important;
  text-decoration: none !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  border: 2px solid rgba(255,255,255,0.2) !important;
  width: 54px !important;
  height: 54px !important;
}

.logout-float:hover {
  transform: translateY(-5px) scale(1.1) !important;
  box-shadow: 0 12px 30px rgba(122, 28, 28, 0.7) !important;
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  color: #fff !important;
  text-decoration: none !important;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px){
  .sidebar {
    width: 100% !important;
    position: relative !important;
    height: auto !important;
    border-radius: 0 !important;
  }
  .ticker {
    left: 0 !important;
    width: 100% !important;
    position: relative !important;
    font-size: 16px !important;
  }
  .content {
    margin-left: 0 !important;
    width: 100% !important;
    padding: 30px 15px !important;
  }
  form {
    padding: 25px 20px !important;
  }
  .profile-circle {
    width: 120px !important;
    height: 120px !important;
    font-size: 50px !important;
  }
}

@media (max-width: 576px){
  h3 {
    font-size: 20px !important;
  }
  .popup-msg {
    padding: 20px 40px !important;
    font-size: 18px !important;
  }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
  <ul>
    <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="user_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="user_credits.php"><i class="fas fa-credit-card"></i> Credits</a></li>
    <li><a href="profile.php" class="active"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

<!-- Ticker -->
<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span></div>

<!-- Logout Button -->
<a href="../logout.php" class="logout-float"><i class="fas fa-sign-out-alt"></i></a>

<!-- Content -->
<div class="content">
  <div class="container-fluid mt-4">
    <h3 class="text-center"><i class="fas fa-user-circle"></i> User Profile</h3>

    <!-- Profile Circle & Upload -->
    <div class="profile-circle" id="profileCircle">
      <?php if(!empty($user['user_profile'])): ?>
        <img src="../uploads/<?php echo htmlspecialchars($user['user_profile']); ?>" alt="Profile" id="profileImage">
      <?php else: ?>
        <span id="profileInitial"><?php echo strtoupper(substr($user['user_name'] ?? 'U', 0, 1)); ?></span>
      <?php endif; ?>
    </div>
    
    <form method="post" enctype="multipart/form-data">
      <input type="file" name="user_profile" id="profileFileInput" class="form-control-file upload-btn" accept="image/*">
    
      <div class="form-group">
        <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['user_username'] ?? ''); ?>" readonly placeholder="Username">
      </div>
      <div class="form-group">
        <input type="text" name="user_mobile" class="form-control" value="<?php echo htmlspecialchars($user['user_mobile'] ?? ''); ?>" placeholder="Mobile" required>
      </div>
      <div class="form-group">
        <input type="email" name="user_email" class="form-control" value="<?php echo htmlspecialchars($user['user_email'] ?? ''); ?>" placeholder="Email" required>
      </div>
      <div class="form-group">
        <input type="text" name="user_city" class="form-control" value="<?php echo htmlspecialchars($user['user_city'] ?? ''); ?>" placeholder="City">
      </div>
      <div class="form-group">
        <input type="text" name="user_company" class="form-control" value="<?php echo htmlspecialchars($user['user_company'] ?? ''); ?>" placeholder="Company">
      </div>
      <div class="form-group">
        <input type="password" name="user_password" class="form-control" placeholder="New Password">
      </div>
      <div class="form-group">
        <input type="password" name="user_confirm_password" class="form-control" placeholder="Confirm Password">
      </div>
      <div class="text-center">
        <button type="submit" class="btn btn-pastel btn-save">
          <i class="fas fa-save"></i> Save Changes
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Success/Error Popup -->
<?php if($msg_type === 'success'): ?>
<div class="popup-msg show" id="successMsg">✅ <?php echo htmlspecialchars($msg); ?></div>
<?php elseif($msg_type === 'error'): ?>
<div class="popup-msg show" id="formMsg">❌ <?php echo htmlspecialchars($msg); ?></div>
<?php endif; ?>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    // Auto-hide popup messages
    setTimeout(function(){
        $('.popup-msg').fadeOut();
    }, 3000);

    // Image Preview on File Select
    $('#profileFileInput').on('change', function(e){
        const file = e.target.files[0];
        
        if(file && file.type.startsWith('image/')){
            const reader = new FileReader();
            
            reader.onload = function(event){
                // Hide initial letter if exists
                $('#profileInitial').hide();
                
                // Check if image already exists
                let imgElement = $('#profileImage');
                
                if(imgElement.length === 0){
                    // Create new image element
                    imgElement = $('<img>', {
                        id: 'profileImage',
                        alt: 'Profile',
                        css: {
                            'width': '100%',
                            'height': '100%',
                            'object-fit': 'cover',
                            'border-radius': '50%',
                            'display': 'block'
                        }
                    });
                    $('#profileCircle').append(imgElement);
                } else {
                    // Show existing image
                    imgElement.show();
                }
                
                // Set new image source
                imgElement.attr('src', event.target.result);
            };
            
            reader.readAsDataURL(file);
        }
    });
});
</script>
</body>
</html>