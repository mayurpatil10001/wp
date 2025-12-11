<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include(__DIR__ . "/../connection/connection.php");

// Block direct access
if(!isset($_SESSION['user_logged_in'])){
    die("❌ Access denied!");
}

// Set user ID
$userId = $_SESSION['user_id'] ?? 0;
if($userId == 0){
    die("❌ Access denied!");
}

// ✅ Fetch reseller credit
$stmt2 = $conn->prepare("
    SELECT credit_current_balance 
    FROM wa_manage_credit 
    WHERE credit_user_id = ? 
    ORDER BY credit_id DESC 
    LIMIT 1
");
$stmt2->bind_param("i", $userId);
$stmt2->execute();
$res2 = $stmt2->get_result();
$resellerCredit = ($res2->num_rows>0) ? $res2->fetch_assoc()['credit_current_balance'] : 0;
$stmt2->close();

// ✅ Fetch user name for display
$userResult = $conn->query("SELECT user_name, user_username FROM wa_user WHERE user_id = $userId LIMIT 1");
$userData = $userResult->fetch_assoc();
$userName = $userData['user_name'] ?? '';

$totalCampaigns = $conn->query("SELECT COUNT(id) AS total_campaigns FROM campaigns WHERE user_name = '$userName'")->fetch_assoc()['total_campaigns'] ?? 0;
$totalProcess = $conn->query("SELECT COUNT(id) AS total_process FROM campaigns WHERE user_name = '$userName' AND campaign_report='Processing'")->fetch_assoc()['total_process'] ?? 0;
$totalPending = $conn->query("SELECT COUNT(id) AS total_pending FROM campaigns WHERE user_name = '$userName' AND campaign_report='Pending'")->fetch_assoc()['total_pending'] ?? 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Dashboard</title>

<!-- Bootstrap & Font Awesome -->
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<style>
/* =========================
   USER DASHBOARD — PERFECT MAROON THEME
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
}

.container-fluid {
  max-width: 100%;
}

/* ================= DASHBOARD CARDS ================= */
.card-box {
  background: var(--beige-base) !important;
  color: var(--beige-text) !important;
  border-radius: 15px !important;
  padding: 28px 22px !important;
  min-height: 160px !important;
  text-align: center !important;
  margin-bottom: 24px !important;
  box-shadow: 0 8px 24px rgba(80,50,30,0.2) !important;
  border: 2px solid var(--beige-border) !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  position: relative;
  overflow: hidden;
}

.card-box::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--maroon-mid), var(--maroon-bot));
  opacity: 0;
  transition: opacity 0.3s;
}

.card-box:hover::before {
  opacity: 1;
}

.card-box i { 
  font-size: 42px !important; 
  color: var(--maroon-mid) !important; 
  display: block !important; 
  margin-bottom: 15px !important; 
  transition: transform 0.3s;
}

.card-box:hover i {
  transform: scale(1.1) rotate(5deg);
}

.card-box h6 { 
  margin: 0 !important; 
  font-size: 15px !important; 
  font-weight: 700 !important; 
  color: #5b473a !important; 
  letter-spacing: 0.5px;
  text-transform: uppercase;
}

.card-box h2 { 
  margin: 12px 0 0 !important; 
  font-size: 36px !important; 
  font-weight: 800 !important; 
  color: var(--maroon-bot) !important; 
}

.card-box:hover { 
  transform: translateY(-10px) scale(1.03) !important; 
  box-shadow: 0 20px 40px rgba(0,0,0,0.3) !important; 
}

/* Individual card colors for icons */
.bg-grad-blue i { color: #1e88e5 !important; }
.bg-grad-green i { color: #28a745 !important; }
.bg-grad-orange i { color: #ff9800 !important; }
.bg-grad-red i { color: #dc3545 !important; }

/* ================= MODAL ================= */
.modal-content.flashy { 
  background: #fff !important; 
  border-radius: 20px !important; 
  border: none !important; 
  box-shadow: 0 20px 60px rgba(0,0,0,0.4) !important; 
  overflow: hidden;
}

.modal-header { 
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important; 
  border-bottom: none !important; 
  padding: 20px 25px !important;
}

.modal-title { 
  color: #fff !important; 
  font-weight: 800 !important; 
  font-size: 22px !important;
}

.modal-header .close {
  color: #fff !important;
  opacity: 1 !important;
  font-size: 28px !important;
  transition: transform 0.3s;
}

.modal-header .close:hover {
  transform: rotate(90deg);
}

.modal-body { 
  color: #2c3e50 !important; 
  font-size: 18px !important; 
  font-weight: 500 !important; 
  text-align: center !important; 
  padding: 35px 25px !important;
  line-height: 1.8;
}

.modal-body b {
  color: var(--maroon-mid);
  font-weight: 700;
}

.alert-text {
  color: var(--maroon-mid) !important;
  font-weight: 800 !important;
  font-size: 22px !important;
  display: block;
  margin: 10px 0;
}

/* ================= LOGOUT BUTTON ================= */
.logout-float{ 
  position: fixed !important; 
  bottom: 20px !important; 
  right: 20px !important; 
  z-index: 10000 !important; 
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important; 
  color: #fff !important; 
  padding: 14px 16px !important; 
  border-radius: 50% !important; 
  box-shadow: 0 6px 20px rgba(0,0,0,0.4) !important; 
  font-size: 20px !important;
  transition: all 0.3s;
  text-decoration: none;
  display: flex;
  align-items: center;
  justify-content: center;
}

.logout-float:hover{ 
  transform: translateY(-5px) !important; 
  box-shadow: 0 10px 30px rgba(0,0,0,0.5) !important;
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  color: #fff !important;
}

/* ================= RESPONSIVE ================= */
@media (max-width: 768px){
  .sidebar{ 
    width: 100% !important; 
    position: relative !important;
    height: auto !important;
    border-radius: 0 !important;
  }
  .ticker{ 
    left: 0 !important; 
    width: 100% !important; 
    position: relative;
  }
  .content{ 
    margin-left: 0 !important; 
    width: 100% !important;
    padding: 30px 15px !important; 
  }
  .card-box {
    margin-bottom: 20px !important;
  }
}

@media (max-width: 576px){
  .card-box h2 {
    font-size: 28px !important;
  }
  .card-box i {
    font-size: 36px !important;
  }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
 
  <ul>
    <li><a href="reseller_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="reseller_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="reseller_campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="reseller_user_list.php"><i class="fas fa-users"></i> User List</a></li>
    <li><a href="reseller_credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

<!-- Ticker -->
<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span></div>

<!-- Content -->
<div class="content">
  <div class="container-fluid mt-4">
    <div class="row">
      <div class="col-md-3">
        <div class="card-box bg-grad-blue">
          <i class="fas fa-coins"></i>
          <h6>Your Credit</h6>
          <h2 id="resellerCredit"><?php echo $resellerCredit; ?></h2>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card-box bg-grad-green">
          <i class="fas fa-bullhorn"></i>
          <h6>Total Campaigns</h6>
          <h2 class="totalCampaigns"><?php echo $totalCampaigns; ?></h2>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card-box bg-grad-orange">
          <i class="fas fa-cogs"></i>
          <h6>Processing</h6>
          <h2 class="totalProcessing"><?php echo $totalProcess; ?></h2>
        </div>
      </div>

      <div class="col-md-3">
        <div class="card-box bg-grad-red">
          <i class="fas fa-clock"></i>
          <h6>Pending</h6>
          <h2 class="totalPending"><?php echo $totalPending; ?></h2>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Floating Logout -->
<a href="../logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

<!-- Modal -->
<div class="modal fade" id="myModal">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content flashy">
      <div class="modal-header">
        <h5 class="modal-title">🚨 Important Alert</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        Dear <?php echo htmlspecialchars($userName); ?>,<br><br>
        WhatsApp Campaign Timing:<br>
        <b>Monday to Saturday</b><br>
        <span class="alert-text">10:00 AM - 7:00 PM</span><br><br>
        Please plan your campaigns accordingly ✅
      </div>
    </div>
  </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script>
$(window).on('load', function(){ 
  setTimeout(function(){ $('#myModal').modal('show'); }, 1000); 
});

function refreshResellerCredit(){
    $.ajax({
        url: 'get_reseller_credit.php',
        method: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.success){
                $('#resellerCredit').text(res.reseller_credit);
            } else {
                $('#resellerCredit').text('Error');
            }
        },
        error: function(){
            $('#resellerCredit').text('Error loading');
        }
    });
}

// 💥 New function for campaign stats
function refreshCampaignStats(){
    $.ajax({
        url: 'get_campaign_stats.php',
        method: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.success){
                $('.totalCampaigns').text(res.total_campaigns);
                $('.totalProcessing').text(res.processing);
                $('.totalPending').text(res.pending);
            }
        }
    });
}

$(document).ready(function(){
    refreshResellerCredit();
    refreshCampaignStats();
    setInterval(refreshResellerCredit, 5000);
    setInterval(refreshCampaignStats, 5000);
});
</script>

</body>
</html>