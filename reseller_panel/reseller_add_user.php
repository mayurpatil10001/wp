<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// ---------- ACCESS CONTROL: only logged-in reseller ----------
if (!isset($_SESSION['user_logged_in']) || empty($_SESSION['user_id'])) {
    die("❌ Access denied!");
}
$resellerId = (int)($_SESSION['user_id'] ?? 0);

// verify role is reseller
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id = ? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$res0 = $stmt->get_result();
$row0 = $res0->fetch_assoc();
$stmt->close();
if (!$row0 || (int)$row0['user_role'] !== 1) {
    die("❌ Unauthorized access!");
}

// detect form type and edit
$formType = isset($_GET['type']) ? $_GET['type'] : 'virtual';
$isEdit = isset($_GET['edit_user_id']);
$editUserId = $isEdit ? intval($_GET['edit_user_id']) : 0;

// ----------------- recursive helper (so we can check edit ownership) -----------------
function getAllUsersUnderReseller($parentId, $conn) {
    $users = [];
    $stmt = $conn->prepare("SELECT * FROM wa_user WHERE user_parent_id = ? ORDER BY user_id DESC");
    $stmt->bind_param("i", $parentId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($r = $res->fetch_assoc()) {
        $users[] = $r;
        if ((int)$r['user_role'] === 1) {
            $children = getAllUsersUnderReseller($r['user_id'], $conn);
            $users = array_merge($users, $children);
        }
    }
    return $users;
}

// build id map for reseller subtree
$subtree = getAllUsersUnderReseller($resellerId, $conn);
$subtreeIds = array_map(function($u){ return (int)$u['user_id']; }, $subtree);

// ---------- prepare edit values (if editing) ----------
$readonlyUsername = "";
$usernameValue = "";
$nameValue = "";
$companyValue = "";
$emailValue = "";
$cityValue = "";
$user_role_value = "";
$dpImageValue = "";
$verifiedNameValue = "";

if ($isEdit) {
    // only allow edit if the target user belongs to reseller subtree OR parent is this reseller
    $allowed = false;
    // fetch the user first
    $stm = $conn->prepare("SELECT user_id, user_parent_id, user_username, user_name, user_company, user_email, user_city, user_role, dp_image, verified_name FROM wa_user WHERE user_id = ? LIMIT 1");
    $stm->bind_param("i", $editUserId);
    $stm->execute();
    $resE = $stm->get_result();
    if ($resE && $resE->num_rows) {
        $edata = $resE->fetch_assoc();
        // allowed if parent is reseller OR user is inside reseller subtree
        if ((int)$edata['user_parent_id'] === $resellerId || in_array((int)$edata['user_id'], $subtreeIds, true)) {
            $allowed = true;
            $usernameValue = $edata['user_username'];
            $nameValue = $edata['user_name'];
            $companyValue = $edata['user_company'];
            $emailValue = $edata['user_email'];
            $cityValue = $edata['user_city'];
            $user_role_value = $edata['user_role'];
            $dpImageValue = $edata['dp_image'];
            $verifiedNameValue = $edata['verified_name'];
        }
    }
    $stm->close();

    if (!$allowed) {
        die("❌ You are not authorized to edit this user.");
    }

    $readonlyUsername = "readonly";
}

// page title
$pageTitle = "Virtual Campaign";
if ($formType == 'dp') $pageTitle = "DP Campaign";
if ($formType == 'verified') $pageTitle = "Verified Name Campaign";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reseller - <?php echo htmlspecialchars($pageTitle); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">

<!-- Use the same admin maroon CSS - paste / include or inline here --><style>
/* =========================
   MAROON THEME FOR ADD USER PAGE
   ========================= */

:root {
  --maroon-1: #2f0404;
  --maroon-2: #3a0505;
  --maroon-3: #0a0000;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
}

* {
  box-sizing: border-box;
}

body {
  background: linear-gradient(
    135deg,
    #b56a6a 0%,
    #9e4f4f 35%,
    #7a2f2f 70%,
    #5a1a1a 100%
  ) !important;
  font-family: "Segoe UI", sans-serif;
  margin: 0;
  padding: 0;
  display: flex;
}

/* ================= SIDEBAR - MAROON ================= */
.sidebar {
  width: 260px !important;
  background: linear-gradient(
    180deg,
    #5b0f0f 0%,
    #7a1c1c 40%,
    #4a0c0c 100%
  ) !important;
  color: #fff !important;
  min-height: 100vh !important;
  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  padding-top: 20px !important;
  position: fixed !important;
  overflow-y: auto !important;
  z-index: 100 !important;
  scrollbar-width: auto;
  scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04);
}

.sidebar::-webkit-scrollbar {
  width: 10px;
}

.sidebar::-webkit-scrollbar-track {
  background: rgba(255,255,255,0.04);
  border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb {
  background: rgba(255,255,255,0.18);
  border-radius: 10px;
}

.sidebar::-webkit-scrollbar-thumb:hover {
  background: rgba(255,255,255,0.32);
}

/* Logo Circle */
.logo-circle {
  width: 140px !important;
  height: 140px !important;
  background: #fff !important;
  border-radius: 50% !important;
  margin: 0 auto 25px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  box-shadow: 0 6px 20px rgba(0,0,0,0.45) !important;
  overflow: hidden !important;
}

.logo-circle img {
  width: 100% !important;
  height: 100% !important;
  object-fit: cover !important;
  border-radius: 50% !important;
}

/* Sidebar Links */
.sidebar ul {
  list-style: none !important;
  padding: 0 !important;
}

.sidebar ul li {
  margin: 10px 0 !important;
}

.sidebar ul li a {
  color: #f8f8f8 !important;
  text-decoration: none !important;
  display: block !important;
  padding: 12px 20px !important;
  border-radius: 10px !important;
  transition: 0.3s !important;
}

.sidebar ul li a:hover {
  background: rgba(255,255,255,0.1) !important;
  transform: translateX(6px);
}

.sidebar ul li a.active {
  background: rgba(255,255,255,0.15) !important;
  color: #fff !important;
  font-weight: 600 !important;
  border-left: 4px solid #f3e5d8;
}

/* ================= TICKER - MAROON ================= */
.ticker {
  position: fixed !important;
  top: 0 !important;
  left: 260px !important;
  width: calc(100% - 260px) !important;
  background: linear-gradient(
    90deg,
    #4a0c0c 0%,
    #7a1c1c 50%,
    #5b0f0f 100%
  ) !important;
  color: #fff !important;
  font-weight: 700 !important;
  overflow: hidden !important;
  white-space: nowrap !important;
  padding: 20px 0 !important;
  font-size: 20px !important;
  z-index: 999 !important;
}

.ticker span {
  display: inline-block !important;
  padding-left: 100% !important;
  animation: ticker 15s linear infinite !important;
}

@keyframes ticker {
  0% { transform: translateX(0%); }
  100% { transform: translateX(-100%); }
}

/* ================= CONTENT AREA ================= */
.content {
  margin-left: 260px !important;
  margin-top: 80px !important;
  width: 100% !important;
  display: flex !important;
  justify-content: center !important;
  align-items: flex-start !important;
  padding: 20px !important;
}

/* ================= ADD USER FORM - MAROON ================= */
.add-user-form {
  background: #fff !important;
  padding: 35px !important;
  border-radius: 20px !important;
  box-shadow: 0 8px 25px rgba(90, 26, 26, 0.3) !important;
  width: 100% !important;
  max-width: 650px !important;
  position: relative;
  animation: slideIn 0.5s ease !important;
}

@keyframes slideIn {
  from { 
    opacity: 0;
    transform: translateY(-30px);
  }
  to { 
    opacity: 1;
    transform: translateY(0);
  }
}

.add-user-form h2 {
  margin-bottom: 25px !important;
  text-align: center !important;
  color: #4a0c0c !important;
  font-weight: 700 !important;
  font-size: 28px !important;
  text-shadow: 1px 1px 3px rgba(122, 28, 28, 0.1);
  padding-bottom: 15px;
  border-bottom: 3px solid #7a1c1c;
}

.add-user-form h2 i {
  margin-left: 8px;
}

/* ================= FORM GROUPS ================= */
.add-user-form .form-group {
  margin-bottom: 20px !important;
}

.add-user-form .form-group label {
  font-weight: 600 !important;
  color: #3e2f25 !important;
  margin-bottom: 8px !important;
  display: block !important;
  font-size: 15px !important;
}

.add-user-form .form-group label i {
  margin-right: 5px;
}

.add-user-form .form-group label small {
  font-weight: 400 !important;
  color: #9e4f4f !important;
  font-size: 12px !important;
}

/* ================= FORM CONTROLS ================= */
.add-user-form .form-control,
.add-user-form .form-control-file {
  border-radius: 10px !important;
  border: 2px solid #e2d3c2 !important;
  padding: 10px 15px !important;
  font-size: 15px !important;
  transition: all 0.3s !important;
  background: #fff !important;
}

.add-user-form .form-control:focus {
  border-color: #7a1c1c !important;
  box-shadow: 0 0 0 0.2rem rgba(122, 28, 28, 0.15) !important;
  outline: none !important;
}

.add-user-form .form-control[readonly] {
  background-color: #f8f9fa !important;
  cursor: not-allowed !important;
}

.add-user-form select.form-control {
  cursor: pointer !important;
  appearance: none !important;
  -webkit-appearance: none !important;
  -moz-appearance: none !important;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%237a1c1c' stroke-linecap='round' stroke-linejoin='round' stroke-width='2.5' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
  background-repeat: no-repeat !important;
  background-position: right 1rem center !important;
  background-size: 14px 14px !important;
  padding-right: 3rem !important;
}

.add-user-form select.form-control:hover {
  border-color: #9e4f4f !important;
  background-color: #fafafa !important;
}

.add-user-form select.form-control option {
  padding: 10px !important;
  background: #fff !important;
  color: #3e2f25 !important;
}

.add-user-form select.form-control option:hover {
  background: rgba(122, 28, 28, 0.1) !important;
}

/* ================= INPUT GROUP (PASSWORD) ================= */
.add-user-form .input-group {
  position: relative;
}

.add-user-form .input-group .form-control {
  border-right: none !important;
}

.add-user-form .input-group-text {
  cursor: pointer !important;
  background: #f8f9fa !important;
  border: 2px solid #e2d3c2 !important;
  border-left: none !important;
  border-radius: 0 10px 10px 0 !important;
  transition: all 0.3s !important;
}

.add-user-form .input-group-text:hover {
  background: #7a1c1c !important;
  color: #fff !important;
  border-color: #7a1c1c !important;
}

.add-user-form .input-group-text i {
  transition: transform 0.3s;
}

.add-user-form .input-group-text:hover i {
  transform: scale(1.1);
}

/* ================= IMAGE PREVIEW ================= */
.image-preview-box {
  background: #f8f9fa !important;
  padding: 20px !important;
  border-radius: 12px !important;
  margin-top: 15px !important;
  text-align: center !important;
  border: 2px dashed #e2d3c2 !important;
}

.image-preview-box p {
  color: #3e2f25 !important;
  font-weight: 600 !important;
  margin-bottom: 10px !important;
}

.image-preview {
  max-width: 200px !important;
  max-height: 200px !important;
  margin-top: 10px !important;
  border-radius: 10px !important;
  border: 3px solid #7a1c1c !important;
  display: block !important;
  margin-left: auto !important;
  margin-right: auto !important;
  box-shadow: 0 4px 12px rgba(122, 28, 28, 0.2);
  transition: transform 0.3s;
}

.image-preview:hover {
  transform: scale(1.05);
}

/* ================= SUBMIT BUTTON ================= */
.add-user-form .submit-btn {
  width: 100% !important;
  border-radius: 12px !important;
  padding: 12px !important;
  font-size: 18px !important;
  font-weight: 700 !important;
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  margin-top: 25px !important;
  transition: all 0.3s !important;
  text-transform: uppercase !important;
  letter-spacing: 1px !important;
  box-shadow: 0 4px 15px rgba(122, 28, 28, 0.3);
}

.add-user-form .submit-btn:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-3px);
  box-shadow: 0 6px 20px rgba(122, 28, 28, 0.4);
}

.add-user-form .submit-btn:active {
  transform: translateY(-1px);
}

/* ================= SUCCESS POPUP ================= */
#userPopup {
  position: fixed !important;
  top: 50% !important;
  left: 50% !important;
  transform: translate(-50%, -50%) !important;
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  color: #fff !important;
  padding: 30px 50px !important;
  border-radius: 20px !important;
  box-shadow: 0 15px 40px rgba(0,0,0,0.5) !important;
  font-size: 20px !important;
  font-weight: 700 !important;
  display: none !important;
  z-index: 9999 !important;
  text-align: center !important;
  animation: popupBounce 0.5s ease !important;
  border: 3px solid #f3e5d8;
}

@keyframes popupBounce {
  0% { 
    transform: translate(-50%, -50%) scale(0.5);
    opacity: 0;
  }
  70% { 
    transform: translate(-50%, -50%) scale(1.1);
  }
  100% { 
    transform: translate(-50%, -50%) scale(1);
    opacity: 1;
  }
}

/* ================= FORM TEXT HELPERS ================= */
.form-text {
  font-size: 13px !important;
  color: #9e4f4f !important;
  margin-top: 5px !important;
  font-style: italic;
}

/* ======== Robust select styling - replace previous select.form-control rules ======== */
.add-user-form select.form-control {
  -webkit-appearance: none !important;
  -moz-appearance: none !important;
  appearance: none !important;

  display: block !important;
  box-sizing: border-box !important;

  height: 48px !important;              /* same as other inputs */
  line-height: 48px !important;         /* vertical centering fallback */
  padding: 0 44px 0 15px !important;    /* space for arrow on right */
  font-size: 15px !important;
  border-radius: 10px !important;
  border: 2px solid #e2d3c2 !important;
  background-color: #fff !important;

  background-image:
    url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%237a1c1c' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
  background-repeat: no-repeat !important;
  background-position: right 12px center !important;  /* arrow position */
  background-size: 14px 14px !important;

  vertical-align: middle !important;
  text-align: left !important;
  cursor: pointer !important;
  transition: all .18s ease !important;
}

/* Focus state */
.add-user-form select.form-control:focus {
  border-color: #7a1c1c !important;
  box-shadow: 0 0 0 0.2rem rgba(122,28,28,0.12) !important;
  outline: none !important;
}

/* For small-height/older browsers fallback */
.add-user-form select.form-control option {
  padding: 8px !important;
}

/* If Bootstrap or other rules set padding/height on .form-control globally, override them */
.add-user-form .form-group select.form-control,
.add-user-form select.form-control.form-control-sm {
  height: 48px !important;
  padding: 0 44px 0 15px !important;
}


/* ================= ICON COLORS ================= */
.text-primary {
  color: #7a1c1c !important;
}

.text-success {
  color: #5b8b5b !important;
}

.text-muted {
  color: #9e4f4f !important;
}

/* ================= HIDDEN ELEMENTS ================= */
input[style*="display:none"],
input[style*="display: none"] {
  position: absolute !important;
  opacity: 0 !important;
  pointer-events: none !important;
  width: 0 !important;
  height: 0 !important;
}

/* ================= RESPONSIVE DESIGN ================= */
@media (max-width: 768px) {
  .sidebar {
    width: 200px !important;
  }
  
  .ticker {
    left: 200px !important;
    width: calc(100% - 200px) !important;
    font-size: 16px !important;
  }
  
  .content {
    margin-left: 200px !important;
    padding: 15px !important;
  }
  
  .add-user-form {
    padding: 25px !important;
    max-width: 100% !important;
  }
  
  .add-user-form h2 {
    font-size: 22px !important;
  }
  
  .add-user-form .submit-btn {
    font-size: 16px !important;
  }
}

@media (max-width: 576px) {
  .sidebar {
    width: 180px !important;
  }
  
  .ticker {
    left: 180px !important;
    width: calc(100% - 180px) !important;
    font-size: 14px !important;
    padding: 15px 0 !important;
  }
  
  .content {
    margin-left: 180px !important;
    margin-top: 70px !important;
  }
  
  .add-user-form {
    padding: 20px !important;
  }
  
  .add-user-form h2 {
    font-size: 20px !important;
  }
  
  #userPopup {
    padding: 20px 30px !important;
    font-size: 16px !important;
  }
}
</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
  <ul>
    <li><a href="reseller_dashboard.php">Dashboard</a></li>
    <li><a href="reseller_campaign.php">Campaign</a></li>
    <li><a href="reseller_campaign_report.php">Campaign Report</a></li>
    <li><a href="reseller_user_list.php">User List</a></li>
    <li><a href="reseller_credit_manage.php">Credit Manage</a></li>
    <li><a href="profile.php">Profile</a></li>
  </ul>
</div>

<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Plan accordingly ✅</span></div>

<div class="content">
  <form class="add-user-form" method="POST" action="reseller_add_user_backend.php" enctype="multipart/form-data" autocomplete="off">
    <input type="text" style="display:none;">
    <input type="password" style="display:none;">
    <input type="hidden" name="form_type" value="<?php echo htmlspecialchars($formType); ?>">
    <?php if ($isEdit): ?>
      <input type="hidden" name="edit_user_id" value="<?php echo $editUserId; ?>">
    <?php endif; ?>

    <h2><?php echo $isEdit ? "Edit User" : "Add User"; ?> - <?php echo htmlspecialchars($pageTitle); ?>
      <?php if($formType=='dp'): ?><i class="fas fa-image text-primary"></i><?php endif; ?>
      <?php if($formType=='verified'): ?><i class="fas fa-check-circle text-success"></i><?php endif; ?>
    </h2>

    <div class="form-group">
      <label>Username *</label>
      <input type="text" name="user_username" id="username" class="form-control" placeholder="Enter username" value="<?php echo htmlspecialchars($usernameValue); ?>" <?php echo $readonlyUsername; ?> required>
    </div>

    <?php if (!$isEdit): ?>
    <div class="form-group">
      <label>Password *</label>
      <div class="input-group">
        <input type="password" name="user_password" id="password" class="form-control" placeholder="Enter password" required>
        <div class="input-group-append">
          <span class="input-group-text toggle-password" title="Show/Hide Password"><i class="fas fa-eye"></i></span>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <div class="form-group">
      <label>User Role *</label>
      <select name="user_role" class="form-control" required>
        <option value="">Select role</option>
        <option value="0" <?php if($user_role_value==0) echo 'selected'; ?>>User</option>
        <option value="1" <?php if($user_role_value==1) echo 'selected'; ?>>Reseller</option>
        <option value="2" <?php if($user_role_value==2) echo 'selected'; ?>>Mini Admin</option>
      </select>
      <small class="form-text text-muted">If you select "Reseller", the new account will be a reseller under you.</small>
    </div>

    <div class="form-group">
      <label>Name *</label>
      <input type="text" name="name" class="form-control" placeholder="Enter full name" value="<?php echo htmlspecialchars($nameValue); ?>" required>
    </div>

    <div class="form-group">
      <label>Company</label>
      <input type="text" name="company" class="form-control" placeholder="Enter company name" value="<?php echo htmlspecialchars($companyValue); ?>">
    </div>

    <div class="form-group">
      <label>Email *</label>
      <input type="email" name="email" class="form-control" placeholder="Enter email address" value="<?php echo htmlspecialchars($emailValue); ?>" required>
    </div>

    <div class="form-group">
      <label>City</label>
      <input type="text" name="city" class="form-control" placeholder="Enter city" value="<?php echo htmlspecialchars($cityValue); ?>">
    </div>

    <?php if ($formType == 'dp'): ?>
    <div class="form-group">
      <label><i class="fas fa-image text-primary"></i> DP Image <?php if(!$isEdit) echo '*'; ?> <small class="text-muted">(Will be shown in User List)</small></label>
      <input type="file" name="dp_image" class="form-control-file" accept="image/*" id="dpImageInput" <?php if(!$isEdit) echo 'required'; ?>>
      <?php if ($isEdit && !empty($dpImageValue)): ?>
        <div class="image-preview-box">
          <p><strong>Current DP:</strong></p>
          <img src="<?php echo htmlspecialchars($dpImageValue); ?>" class="image-preview" id="imagePreview">
        </div>
      <?php endif; ?>
      <div id="newImagePreviewBox" class="image-preview-box" style="display:none;">
        <p><strong>New DP Preview:</strong></p>
        <img id="newImagePreview" class="image-preview">
      </div>
    </div>
    <?php endif; ?>

    <?php if ($formType == 'verified'): ?>
    <div class="form-group">
      <label><i class="fas fa-check-circle text-success"></i> Verified Name * <small class="text-muted">(Will be shown in User List)</small></label>
      <input type="text" name="verified_name" class="form-control" placeholder="Enter verified name" value="<?php echo htmlspecialchars($verifiedNameValue); ?>" required>
      <small class="form-text text-muted">This will appear as verified business name in campaigns</small>
    </div>
    <?php endif; ?>

    <!-- hidden parent id to ensure new user is under this reseller -->
    <input type="hidden" name="user_parent_id" value="<?php echo $resellerId; ?>">

    <button type="submit" class="btn btn-primary submit-btn"><?php echo $isEdit ? "Update User" : "Add User"; ?></button>
  </form>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script>
$(function(){
  // Prevent spaces in username
  $('#username').on('input', function(){ this.value = this.value.replace(/\s/g,''); });

  // Toggle password visibility
  $('.toggle-password').click(function(){
    var input = $(this).closest('.input-group').find('input');
    var icon = $(this).find('i');
    if (input.attr('type') === 'password') {
      input.attr('type','text'); icon.removeClass('fa-eye').addClass('fa-eye-slash');
    } else {
      input.attr('type','password'); icon.removeClass('fa-eye-slash').addClass('fa-eye');
    }
  });

  // Image preview
  $('#dpImageInput').change(function(){
    var file = this.files[0];
    if(!file) return;
    var reader = new FileReader();
    reader.onload = function(e){
      $('#newImagePreview').attr('src', e.target.result);
      $('#newImagePreviewBox').show();
      $('#imagePreview').parent().hide();
    };
    reader.readAsDataURL(file);
  });

  // AJAX submit
  $('.add-user-form').on('submit', function(e){
    e.preventDefault();
    var form = $(this);
    var fd = new FormData(this);
    $.ajax({
      url: form.attr('action'),
      type: 'POST',
      data: fd,
      processData: false,
      contentType: false,
      success: function(resp){
        alert(resp);
        // redirect back to reseller_user_list
        window.location.href = 'reseller_user_list.php';
      },
      error: function(){
        alert('❌ Something went wrong');
      }
    });
  });
});
</script>
</body>
</html>
