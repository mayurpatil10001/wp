<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: /dashboard.php");
    exit;
}
include(__DIR__ . "/connection/connection.php");

// 💥 CORRECT QUERY - Same as admin_credit.php
$admin_credit_res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                                   FROM admin_credit_logs 
                                   WHERE admin_payment_status IN (1,2)");

$row = ($admin_credit_res && $admin_credit_res->num_rows > 0) ? $admin_credit_res->fetch_assoc() : null;
$admin_credit = $row ? ($row['total_credit'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bulk WhatsApp | User List</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* =========================
   MAROON THEME FOR USER LIST PAGE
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
  height: 100vh !important;
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  padding-top: 20px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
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
  object-fit: contain !important;
  object-position: center !important;
  border-radius: 50% !important;
}

/* Sidebar Links */
.sidebar ul {
  list-style: none !important;
  padding: 0 !important;
  margin: 0 !important;
}

.sidebar ul li {
  margin: 10px 0 !important;
}

.sidebar ul li a {
  color: #f8f8f8 !important;
  text-decoration: none !important;
  display: block !important;
  padding: 12px 20px !important;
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
  padding: 15px !important;
  font-size: 18px !important;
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

/* ================= LOGOUT BUTTON - MAROON ================= */
.logout-float {
  position: fixed;
  bottom: 20px;
  right: 20px;
  font-size: 18px;
  color: #fff;
  background: #4a0c0c !important;
  padding: 14px 16px;
  border-radius: 50%;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  transition: all 0.3s;
  z-index: 1000;
  text-decoration: none;
}

.logout-float:hover {
  background: #7a1c1c !important;
  color: #fff;
  text-decoration: none;
  transform: scale(1.1);
}

/* ================= TABLE CONTAINER ================= */
.table-container {
  width: 100%;
  background: #fff;
  border-radius: 15px;
  padding: 20px;
  box-shadow: 0 5px 20px rgba(90, 26, 26, 0.2);
  overflow-x: auto;
}

.table-container::-webkit-scrollbar {
  height: 8px;
}

.table-container::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

.table-container::-webkit-scrollbar-thumb {
  background: #7a1c1c;
  border-radius: 10px;
}

.table-container::-webkit-scrollbar-thumb:hover {
  background: #9e4f4f;
}

/* ================= TABLE STYLING - MAROON ================= */
.table {
  width: 100% !important;
  table-layout: fixed;
  margin-bottom: 0 !important;
}

.table thead {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  color: #fff !important;
}

.table thead th {
  border-color: #5b0f0f !important;
  padding: 15px 8px !important;
  font-weight: 600 !important;
  text-align: center !important;
  vertical-align: middle !important;
  font-size: 14px !important;
}

.table th, .table td {
  vertical-align: middle !important;
  padding: 12px 8px !important;
  word-wrap: break-word !important;
  text-align: center !important;
  overflow: hidden !important;
}

/* Column Width Fixes */
.table th:nth-child(1),
.table td:nth-child(1) { width: 50px !important; } /* Sr.No */

.table th:nth-child(2),
.table td:nth-child(2) { width: 120px !important; } /* Name */

.table th:nth-child(3),
.table td:nth-child(3) { width: 130px !important; } /* Username */

.table th:nth-child(4),
.table td:nth-child(4) { width: 100px !important; } /* Reseller */

.table th:nth-child(5),
.table td:nth-child(5) { width: 90px !important; } /* Type */

.table th:nth-child(6),
.table td:nth-child(6) { width: 70px !important; } /* SubUsers */

.table th:nth-child(7),
.table td:nth-child(7) { width: 100px !important; } /* DP Image */

.table th:nth-child(8),
.table td:nth-child(8) { width: 120px !important; } /* Verified Name */

.table th:nth-child(9),
.table td:nth-child(9) { width: 80px !important; } /* Login */

.table th:nth-child(10),
.table td:nth-child(10) { width: 80px !important; } /* Status */

.table th:nth-child(11),
.table td:nth-child(11) { width: 70px !important; } /* Action */

.table th:nth-child(12),
.table td:nth-child(12) { width: 100px !important; } /* Date */

.table tbody tr {
  transition: 0.2s;
}

.table tbody tr:hover {
  background: rgba(243, 229, 216, 0.4) !important;
  transform: scale(1.01);
}

.table-striped tbody tr:nth-of-type(odd) {
  background-color: rgba(243, 229, 216, 0.15);
}

.table-bordered {
  border: 2px solid #e2d3c2 !important;
}

.table-bordered th,
.table-bordered td {
  border: 1px solid #e2d3c2 !important;
}

/* ================= USERNAME COLUMN ================= */
.username-col {
  width: 220px !important;
  white-space: nowrap;
}

/* ================= BUTTONS - MAROON THEME ================= */
.btn-info {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
  padding: 8px 16px !important;
  border-radius: 8px !important;
  transition: all 0.3s !important;
}

.btn-info:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
}

.btn-success {
  background: linear-gradient(135deg, #5b8b5b 0%, #3d6b3d 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
  padding: 8px 16px !important;
  border-radius: 8px !important;
  transition: all 0.3s !important;
}

.btn-success:hover {
  background: linear-gradient(135deg, #6fa86f 0%, #4d7b4d 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(91, 139, 91, 0.4);
}

.btn-primary {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
  border-radius: 6px !important;
  transition: all 0.3s !important;
}

.btn-primary:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
}

.btn-warning {
  background: linear-gradient(135deg, #d4a59a 0%, #b56a6a 100%) !important;
  border: none !important;
  color: #3e2f25 !important;
  font-weight: 600 !important;
  border-radius: 6px !important;
  transition: all 0.3s !important;
}

.btn-warning:hover {
  background: linear-gradient(135deg, #e2b5a8 0%, #c57a7a 100%) !important;
  transform: translateY(-2px);
  color: #2c1f15 !important;
}

.btn-sm {
  padding: 6px 12px !important;
  font-size: 14px !important;
}

/* ================= DROPDOWN ================= */
.dropdown-toggle {
  background: linear-gradient(135deg, #5b8b5b 0%, #3d6b3d 100%) !important;
  border: none !important;
}

.dropdown-toggle:hover {
  background: linear-gradient(135deg, #6fa86f 0%, #4d7b4d 100%) !important;
}

.dropdown-menu {
  background: #fff;
  border: 2px solid #e2d3c2;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.dropdown-item {
  padding: 10px 20px;
  color: #3e2f25;
  transition: 0.2s;
}

.dropdown-item:hover {
  background: rgba(212, 165, 154, 0.3);
  color: #7a1c1c;
}

.dropdown-item i {
  margin-right: 8px;
  color: #7a1c1c;
}

/* ================= SWITCH TOGGLE - MAROON ================= */
.switch {
  position: relative;
  display: inline-block;
  width: 55px;
  height: 30px;
}

.switch input {
  display: none;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  transition: 0.4s;
  border-radius: 34px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 24px;
  width: 24px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.4s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #7a1c1c !important;
}

input:checked + .slider:before {
  transform: translateX(24px);
}

/* ================= BADGES ================= */
.badge-success {
  background: #5b8b5b !important;
  color: #fff !important;
  padding: 6px 12px !important;
  border-radius: 6px !important;
  font-weight: 600 !important;
}

.badge-warning {
  background: #d4a59a !important;
  color: #3e2f25 !important;
  padding: 6px 12px !important;
  border-radius: 6px !important;
  font-weight: 600 !important;
}

/* ================= DP IMAGE STYLING ================= */
.table td img {
  border: 2px solid #7a1c1c !important;
  transition: all 0.3s;
}

.table td img:hover {
  transform: scale(1.15);
  border-color: #9e4f4f !important;
  box-shadow: 0 4px 12px rgba(122, 28, 28, 0.4);
}

/* ================= MODAL - MAROON THEME ================= */
.modal-backdrop {
  z-index: 10040 !important;
  background-color: rgba(0, 0, 0, 0.7) !important;
  opacity: 1 !important;
}

.modal {
  z-index: 10050 !important;
}

.modal-dialog {
  z-index: 10051 !important;
  position: relative !important;
}

.modal-content {
  border-radius: 20px !important;
  border: none !important;
  box-shadow: 0 10px 40px rgba(0,0,0,0.4) !important;
  animation: fadeInScale 0.3s ease !important;
  position: relative !important;
  z-index: 10052 !important;
}

.modal-header {
  background: linear-gradient(135deg, #7a1c1c, #4a0c0c) !important;
  color: #fff !important;
  border-top-left-radius: 20px !important;
  border-top-right-radius: 20px !important;
  border-bottom: none !important;
}

.modal-title {
  font-weight: 700 !important;
  font-size: 1.2rem !important;
  letter-spacing: 0.5px !important;
  color: #fff !important;
}

.modal-header .close {
  color: #fff !important;
  font-size: 1.5rem !important;
  opacity: 1 !important;
  transition: 0.3s !important;
  text-shadow: none !important;
}

.modal-header .close:hover {
  color: #f3e5d8 !important;
  transform: rotate(90deg) !important;
}

.modal-body {
  font-size: 16px !important;
  color: #2c3e50 !important;
  padding: 25px !important;
  background: #f9f9f9 !important;
  font-weight: normal !important;
  text-align: left !important;
}

.modal-footer {
  border-top: none !important;
  background: #f9f9f9 !important;
  border-bottom-left-radius: 20px !important;
  border-bottom-right-radius: 20px !important;
  padding: 15px 25px !important;
}

.modal-footer .btn-secondary {
  background: #6c757d !important;
  border: none !important;
  color: #fff !important;
  border-radius: 8px !important;
  padding: 8px 20px !important;
  transition: all 0.3s !important;
}

.modal-footer .btn-secondary:hover {
  background: #5a6268 !important;
  transform: translateY(-2px);
}

.modal-footer .btn-danger {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  border-radius: 8px !important;
  padding: 8px 20px !important;
  transition: all 0.3s !important;
}

.modal-footer .btn-danger:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
}

/* ================= ANIMATIONS ================= */
@keyframes fadeInScale {
  0% { transform: scale(0.7); opacity: 0; }
  100% { transform: scale(1); opacity: 1; }
}

/* ================= TEXT UTILITIES ================= */
.text-muted {
  color: #9e4f4f !important;
}

h2 {
  color: #2c1f15 !important;
  font-weight: 700 !important;
  text-shadow: 1px 1px 3px rgba(122, 28, 28, 0.1);
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px) {
  .sidebar {
    width: 200px !important;
  }
  
  .ticker {
    left: 200px !important;
    width: calc(100% - 200px) !important;
  }
  
  .table {
    font-size: 13px;
  }
  
  .btn-sm {
    padding: 4px 8px !important;
    font-size: 12px !important;
  }
}
</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle">
    <img src="whatsapplogo.png" alt="Logo">
  </div>
  <ul>
    <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="run_campaign.php"><i class="fas fa-play-circle"></i> Run Campaign</a></li>
    <li><a href="process_campaign.php"><i class="fas fa-tasks"></i> Process Campaign</a></li>
    <li><a href="campaign_done.php"><i class="fas fa-check-double"></i> Campaign Done</a></li>
    <li><a href="report.php"><i class="fas fa-chart-bar"></i> WhatsApp Report</a></li>
    <li><a href="user_list.php" class="active"><i class="fas fa-users-cog"></i> User List</a></li>
    <li><a href="credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
    <li><a href="credit_history.php"><i class="fas fa-history"></i> Credit History</a></li>
    <li><a href="admin_credit.php"><i class="fas fa-user-shield"></i> Admin Credit</a></li>
    <li><a href="user_credit_history.php"><i class="fas fa-wallet"></i> User Credit History</a></li>
    <li><a href="business_logo.php"><i class="fas fa-image"></i> Business Logo</a></li>
  </ul>
</div>

<div class="ticker">
  <span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span>
</div>

<a href="/logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<div style="margin-left:260px; padding:20px; margin-top:80px;">
  <div class="container-fluid">

    <div class="d-flex justify-content-between mb-4">
      <div>
        <button class="btn btn-info mr-2">Wapp</button>
        <!-- 💥 CORRECT DISPLAY - Same as admin_credit.php -->
        <button class="btn btn-success" id="userCreditBtn">
          <i class="fas fa-coins"></i> Credit: <?php echo number_format($admin_credit); ?>
        </button>
      </div>
      <!-- Existing "Add User" button ki jagah ye dropdown lagao -->
<div class="dropdown" style="display:inline-block;">
  <button class="btn btn-success dropdown-toggle" type="button" id="addUserDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
    <i class="fas fa-user-plus"></i> Add User
  </button>
  <div class="dropdown-menu" aria-labelledby="addUserDropdown">
    <a class="dropdown-item" href="add_user.php?type=virtual">
      <i class="fas fa-comments"></i> Virtual Campaign
    </a>
    <a class="dropdown-item" href="add_user.php?type=dp">
      <i class="fas fa-image"></i> DP Campaign
    </a>
    <a class="dropdown-item" href="add_user.php?type=verified">
      <i class="fas fa-check-circle"></i> Verified Campaign Name
    </a>
  </div>
</div>
    </div>

<h2 class="mb-4">User List</h2>
<div class="table-container">
  <table class="table table-bordered table-hover table-striped">
    <thead class="thead-light">
      <thead>
  <tr>
    <th>Sr.No</th>
    <th>Name</th>
    <th>Username</th>
    <th>Reseller</th>
    <th>Type</th>
    <th>SubUsers</th>
    <th>DP Image</th>        <!-- Pehle yeh -->
    <th>Verified Campaign Names</th>
    <th>Login</th>
    <th>Status</th>
    <th>Action</th>
    <th>Date</th>
  </tr>
</thead>
    <tbody>
      <?php
      $i = 1;
      $query = "SELECT * FROM wa_user ORDER BY user_id DESC";
      $result = $conn->query($query);
      
      $subCounts = [];
      $subQuery = $conn->query("SELECT user_parent_id, COUNT(*) AS total FROM wa_user GROUP BY user_parent_id");
      while ($r = $subQuery->fetch_assoc()) {
          $subCounts[$r['user_parent_id']] = $r['total'];
      }

      while ($row = $result->fetch_assoc()) {
          $userRole = $row['user_role'] ?? 0;
          $userType = '';

          switch($userRole) {
              case 0: 
                  $userType = 'User'; 
                  break;
              case 1: 
                  $userType = 'Reseller'; 
                  break;
              case 2: 
              case 3:
                  $userType = 'Mini Admin'; 
                  break;
              case 4: 
                  $userType = 'Admin'; 
                  break;
              default: 
                  $userType = 'Unknown';
          }

          $resellerName = '---';

          if ($row['user_parent_id'] > 0) {
              $resellerQuery = $conn->query("SELECT user_name FROM wa_user WHERE user_id=" . intval($row['user_parent_id']));
              if ($resellerQuery && $resellerQuery->num_rows > 0) {
                  $resellerRow = $resellerQuery->fetch_assoc();
                  $resellerName = $resellerRow['user_name'];
              }
          } else {
              $adminQuery = $conn->query("SELECT user_name FROM wa_user WHERE user_role=4 LIMIT 1");
              if ($adminQuery && $adminQuery->num_rows > 0) {
                  $adminRow = $adminQuery->fetch_assoc();
                  $resellerName = $adminRow['user_name'];
              } else {
                  $resellerName = 'Admin';
              }
          }
echo '<tr>
    <td>'.$i.'</td>
    <td>'.htmlspecialchars($row['user_name']).'</td>
    <td>'.htmlspecialchars($row['user_username']).'</td>
    <td>'.htmlspecialchars($resellerName).'</td>
    <td>'.$userType.'</td>
    <td>'.($subCounts[$row['user_id']] ?? 0).'</td>
    
    <td>';
    
  // DP Image column with download button
  if(!empty($row['dp_image'])) {
    echo '<div class="d-flex align-items-center">
      <a href="'.htmlspecialchars($row['dp_image']).'" target="_blank" title="View DP">
        <img src="'.htmlspecialchars($row['dp_image']).'" style="width:40px;height:40px;border-radius:50%;object-fit:cover;cursor:pointer;border:2px solid #0074d9;">
      </a>
      <a href="'.htmlspecialchars($row['dp_image']).'" download class="btn btn-sm btn-success ml-2" title="Download DP">
        <i class="fas fa-download"></i>
      </a>
    </div>';
  } else {
    echo '<span class="text-muted">-</span>';
  }
  
  echo '</td>
  <td>';
  
  // Verified Name column
  if(!empty($row['verified_name'])) {
    echo '<span class="badge badge-success">
      <i class="fas fa-check-circle"></i> '.htmlspecialchars($row['verified_name']).'
    </span>';
  } else {
    echo '<span class="text-muted">-</span>';
  }
  
  echo '</td>
    <!-- Login -->
    <td> 
        <a href="user_client/impersonate_action.php?user_id='.$row['user_id'].'" 
           class="btn btn-primary btn-sm" target="_blank">Login</a>
    </td>
    <!-- Status -->
    <td class="text-center">
        <div class="d-flex align-items-center justify-content-center">
            <label class="switch mb-0 mr-2">
                <input type="checkbox" 
                       data-user-id="'.$row['user_id'].'" 
                       '.($row['user_status']==1 ? 'checked' : '').' 
                       onchange="changestatus(this);">
                <span class="slider round"></span>
            </label>
        </div>
    </td>
    <!-- Action -->
    <td>
        <a href="add_user.php?edit_user_id='.$row['user_id'].'" class="btn btn-sm btn-warning">Edit</a>
    </td>
    <!-- DATE -->
    <td>'.htmlspecialchars($row['user_created_date']).'</td>
</tr>';
$i++;
}
      ?>
    </tbody>
  </table>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
function changestatus(checkbox){
    var userId = $(checkbox).data('user-id');
    var newStatus = checkbox.checked ? 1 : 0; // ✅ Checkbox checked hai to 1, nahi to 0
    
    $.ajax({
        url: 'update_user_status.php',
        method: 'POST',
        data: { 
            user_id: userId, 
            user_status: newStatus 
        },
        success: function(resp){
            alert(resp);
        },
        error: function(){
            alert('❌ Something went wrong!');
            checkbox.checked = !checkbox.checked;
        }
    });
}

$('.login-as-user-btn').click(function(){
    var uid = $(this).data('userid');
    var uname = $(this).data('username');
    $('#target_user_id').val(uid);
    $('#targetUserName').text(uname);
    $('#impersonateModal').modal('show');
});

// 💥 CORRECT FUNCTION - Fetches from admin_credit_logs
function updateAdminTotalCredit() {
    $.ajax({
        url: 'get_admin_credit.php',
        method: 'GET',
        dataType: 'json',
        success: function(data){
            if(data.total_credit !== undefined) {
                $('#userCreditBtn').html('<i class="fas fa-coins"></i> Credit: ' + parseFloat(data.total_credit).toLocaleString());
            }
        },
        error: function(){
            console.log('Failed to fetch credit');
        }
    });
}

updateAdminTotalCredit();
setInterval(updateAdminTotalCredit, 5000);
</script>

<div class="modal fade" id="impersonateModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <form id="impersonateForm" method="POST" action="impersonate_action.php">
        <div class="modal-header">
          <h5 class="modal-title">Confirm Login as Selected User</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="target_user_id" id="target_user_id">
          <p>Are you sure you want to login as <span id="targetUserName"></span>?</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Confirm & Login</button>
        </div>
      </form>
    </div>
  </div>
</div>

</body>
</html>
