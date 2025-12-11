<?php
session_start();
include("../connection/connection.php");

if(!isset($_SESSION['user_logged_in'])){
    die("❌ Access denied!");
}

$userId = $_SESSION['user_id']; // actual user ID from login session

$stmt = $conn->prepare("SELECT * FROM wa_user WHERE user_id=?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$reseller = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$reseller || $reseller['user_role'] != 1){
    die("❌ Only resellers can access this page!");
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Bulk WhatsApp | Campaign</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Bootstrap + FontAwesome -->
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet"/>

  <style>
   /* =========================
   USER CAMPAIGN — PERFECT MAROON THEME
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
}

.container-fluid {
  max-width: 100%;
}

/* ================= CARDS ================= */
.card {
  background: var(--beige-base) !important;
  border: 2px solid var(--beige-border) !important;
  border-radius: 15px !important;
  box-shadow: 0 8px 24px rgba(80,50,30,0.2) !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  overflow: hidden;
}

.card:hover {
  transform: translateY(-5px) !important;
  box-shadow: 0 15px 35px rgba(80,50,30,0.3) !important;
}

.card-body {
  padding: 25px !important;
  color: var(--beige-text) !important;
}

.card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, var(--maroon-mid), var(--maroon-bot));
}

/* ================= FORM ELEMENTS ================= */
.form-control {
  background: #fff !important;
  border: 2px solid var(--beige-border) !important;
  border-radius: 10px !important;
  padding: 12px 15px !important;
  color: var(--beige-text) !important;
  font-weight: 500 !important;
  transition: all 0.3s !important;
}

.form-control:focus {
  border-color: var(--maroon-mid) !important;
  box-shadow: 0 0 0 0.2rem rgba(122, 28, 28, 0.15) !important;
  outline: none !important;
}

.form-control::placeholder {
  color: #a89885 !important;
}

textarea.form-control.big {
  min-height: 120px;
  resize: vertical;
}

.form-control-file {
  padding: 8px 0 !important;
  font-size: 14px !important;
  color: var(--beige-text) !important;
}

label {
  font-weight: 700 !important;
  color: var(--maroon-bot) !important;
  margin-bottom: 8px !important;
  font-size: 15px !important;
  letter-spacing: 0.3px;
}

/* ================= OPTION CARDS ================= */
.option-card {
  border: 2px solid var(--beige-border) !important;
  border-radius: 12px !important;
  padding: 12px !important;
  cursor: pointer !important;
  text-align: center !important;
  font-weight: 700 !important;
  color: var(--maroon-bot) !important;
  background: var(--beige-base) !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  font-size: 14px !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  gap: 8px !important;
  position: relative;
  overflow: hidden;
}

.option-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: -100%;
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
  transition: left 0.5s;
}

.option-card:hover::before {
  left: 100%;
}

.option-card.active,
.option-card:hover {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  transform: translateY(-3px) scale(1.02) !important;
  box-shadow: 0 8px 20px rgba(122, 28, 28, 0.4) !important;
  border-color: var(--maroon-mid) !important;
}

/* ================= REVEAL BOX ================= */
.hidden { 
  display: none !important; 
}

.reveal-box {
  border: 2px dashed var(--maroon-mid) !important;
  padding: 15px !important;
  margin-top: 12px !important;
  border-radius: 12px !important;
  background: rgba(243, 229, 216, 0.5) !important;
  animation: fadeIn 0.4s ease !important;
  backdrop-filter: blur(5px);
}

@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.97); }
  to { opacity: 1; transform: scale(1); }
}

/* ================= BUTTONS ================= */
.btn-pastel {
  font-size: 14px !important;
  padding: 8px 16px !important;
  border-radius: 10px !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  font-weight: 700 !important;
  border: none !important;
  position: relative;
  overflow: hidden;
}

.btn-pastel::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 0;
  height: 0;
  border-radius: 50%;
  background: rgba(255,255,255,0.3);
  transform: translate(-50%, -50%);
  transition: width 0.6s, height 0.6s;
}

.btn-pastel:hover::before {
  width: 300px;
  height: 300px;
}

.btn-pastel:hover { 
  transform: translateY(-3px) !important; 
  box-shadow: 0 6px 18px rgba(0,0,0,0.25) !important;
}

.btn-bold { 
  background: linear-gradient(135deg, #d4a574, #c49060) !important;
  color: #fff !important; 
}

.btn-bold:hover { 
  background: linear-gradient(135deg, #b8895f, #a67549) !important;
  color: #fff !important;
}

.btn-add { 
  background: linear-gradient(135deg, #e8d5c4, #d4c2b0) !important;
  color: var(--maroon-bot) !important; 
}

.btn-add:hover { 
  background: linear-gradient(135deg, #d4c2b0, #c0ae9c) !important;
  color: var(--maroon-bot) !important;
}

.btn-primary {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  border: none !important;
  padding: 14px 28px !important;
  font-size: 16px !important;
  font-weight: 800 !important;
  border-radius: 12px !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  text-transform: uppercase;
  letter-spacing: 1px;
  box-shadow: 0 6px 20px rgba(122, 28, 28, 0.4) !important;
}

.btn-primary:hover {
  transform: translateY(-4px) scale(1.03) !important;
  box-shadow: 0 12px 30px rgba(122, 28, 28, 0.5) !important;
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none !important;
}

/* ================= WHATSAPP PREVIEW ================= */
.whatsapp-frame {
  width: 100% !important;
  max-width: 360px !important;
  height: 700px !important;
  border: 3px solid var(--maroon-bot) !important;
  border-radius: 25px !important;
  overflow: hidden !important;
  background: #ece5dd !important;
  display: flex !important;
  flex-direction: column !important;
  margin: auto !important;
  box-shadow: 0 15px 40px rgba(0,0,0,0.3) !important;
}

.wa-header {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  display: flex !important;
  align-items: center !important;
  padding: 12px !important;
  box-shadow: 0 2px 10px rgba(0,0,0,0.2);
}

.wa-dp { 
  width: 42px !important;
  height: 42px !important;
  border-radius: 50% !important;
  background: var(--beige-base) !important;
  color: var(--maroon-bot) !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  font-weight: 800 !important;
  font-size: 18px !important;
  border: 2px solid rgba(255,255,255,0.3);
}

.wa-info { 
  flex: 1 !important;
  margin-left: 12px !important;
}

.wa-name { 
  font-weight: 800 !important;
  font-size: 16px !important;
}

.wa-status { 
  font-size: 12px !important;
  color: rgba(255,255,255,0.8) !important;
}

.wa-chat { 
  flex: 1 !important;
  padding: 15px !important;
  overflow-y: auto !important;
  display: flex !important;
  flex-direction: column !important;
  background: #ece5dd !important;
}

.chat-bubble { 
  padding: 10px 14px !important;
  margin: 8px 0 !important;
  border-radius: 10px !important;
  max-width: 80% !important;
  background: #fff !important;
  align-self: flex-start !important;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1) !important;
  word-wrap: break-word;
}

.chat-bubble.media { 
  padding: 0 !important;
  background: transparent !important;
  box-shadow: none !important;
}

#previewMessage strong {
  font-weight: 800 !important;
  color: var(--maroon-bot) !important;
}

.wa-footer {
  background: #f0f0f0 !important;
  padding: 10px 15px !important;
  display: flex !important;
  align-items: center !important;
  border-top: 1px solid #d0d0d0 !important;
}

.wa-footer input { 
  border: none !important;
  flex: 1 !important;
  outline: none !important;
  background: #fff !important;
  padding: 8px 12px !important;
  border-radius: 20px !important;
}

.wa-footer i {
  margin-left: 12px;
  color: #666;
  font-size: 18px;
}

/* ================= CAROUSEL ================= */
.carousel-inner img, 
.carousel-inner video { 
  max-height: 280px !important;
  object-fit: contain !important;
  margin: auto !important;
  border-radius: 10px !important;
}

.carousel-control-prev-icon,
.carousel-control-next-icon { 
  filter: invert(1) grayscale(100) !important;
  background-color: rgba(122, 28, 28, 0.7);
  border-radius: 50%;
  padding: 15px;
}

.carousel-control-prev-icon:hover,
.carousel-control-next-icon:hover {
  background-color: var(--maroon-mid);
}

/* ================= REMOVE BUTTON ================= */
.remove-btn { 
  color: #dc3545 !important;
  cursor: pointer !important;
  font-size: 20px !important;
  margin-left: 10px !important;
  transition: all 0.3s !important;
  font-weight: 800;
}

.remove-btn:hover {
  color: #c82333 !important;
  transform: scale(1.3) rotate(90deg) !important;
}

/* ================= POPUP MESSAGES ================= */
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
  animation: popupZoom 0.5s ease forwards !important;
  box-shadow: 0 20px 60px rgba(0,0,0,0.4) !important;
  letter-spacing: 0.5px;
}

.popup-msg.show {
  display: block !important;
  opacity: 1 !important;
  transform: translate(-50%, -50%) scale(1) !important;
}

#formMsg {
  background: linear-gradient(135deg, rgba(122, 28, 28, 0.98), rgba(74, 12, 12, 0.98)) !important;
  box-shadow: 0 0 40px rgba(122, 28, 28, 0.8), 0 20px 60px rgba(0,0,0,0.4) !important;
  animation: popupZoom 0.5s ease forwards, shineMaroon 1.2s infinite alternate !important;
  border: 2px solid rgba(255,255,255,0.2);
}

#successMsg {
  background: linear-gradient(135deg, rgba(102, 187, 106, 0.98), rgba(67, 160, 71, 0.98)) !important;
  box-shadow: 0 0 40px rgba(102, 187, 106, 0.8), 0 20px 60px rgba(0,0,0,0.4) !important;
  animation: popupZoom 0.5s ease forwards, shineGreen 1.2s infinite alternate !important;
  border: 2px solid rgba(255,255,255,0.2);
}

@keyframes shineMaroon {
  from { box-shadow: 0 0 20px rgba(122, 28, 28, 0.6), 0 20px 60px rgba(0,0,0,0.3); }
  to { box-shadow: 0 0 50px rgba(122, 28, 28, 1), 0 20px 60px rgba(0,0,0,0.5); }
}

@keyframes shineGreen {
  from { box-shadow: 0 0 20px rgba(102, 187, 106, 0.6), 0 20px 60px rgba(0,0,0,0.3); }
  to { box-shadow: 0 0 50px rgba(102, 187, 106, 1), 0 20px 60px rgba(0,0,0,0.5); }
}

@keyframes popupZoom {
  0% { transform: translate(-50%, -50%) scale(0.5); opacity: 0; }
  50% { transform: translate(-50%, -50%) scale(1.1); }
  100% { transform: translate(-50%, -50%) scale(1); opacity: 1; }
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
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
  text-decoration: none !important;
  display: flex !important;
  align-items: center !important;
  justify-content: center !important;
  border: 2px solid rgba(255,255,255,0.2);
}

.logout-float:hover { 
  transform: translateY(-8px) rotate(15deg) scale(1.15) !important;
  box-shadow: 0 15px 40px rgba(122, 28, 28, 0.7) !important;
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  color: #fff !important;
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
  .whatsapp-frame {
    max-width: 100% !important;
  }
}

@media (max-width: 576px){
  .popup-msg {
    font-size: 18px !important;
    padding: 20px 40px !important;
  }
  .btn-primary {
    font-size: 14px !important;
    padding: 12px 20px !important;
  }
}
  </style>
</head>
<body>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo-circle"><img src="https://picsum.photos/200" alt="logo"></div>
    <h5 class="text-center">Admin Panel</h5>
    <ul>
    <li><a href="reseller_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="reseller_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="reseller_campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="reseller_user_list.php"><i class="fas fa-users"></i> User List</a></li>
    <li><a href="reseller_credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
    </ul>
  </aside>

  <!-- Ticker -->
  <div class="ticker">
    <span>Dear Customers — WhatsApp Campaign Time Are From Mon-Sat 10:00 AM to 7:00 PM • Keep compliant • Avoid spam keywords •</span>
  </div>

  <!-- Content -->
  <main class="content">
    <div class="container-fluid">
      <h3 class="mb-3"><i class="fa fa-bullhorn"></i> Create Campaign</h3>
      <form action="reseller_insert_campaign.php" method="POST" enctype="multipart/form-data">
      <div class="row">
        <!-- Left form -->
        <div class="col-lg-7 mb-3">
          <div class="card"><div class="card-body">
            <div class="form-group">
              <label>Campaign Name</label>
              <input type="text" name="campaign_name" id="campaignName" class="form-control" placeholder="Enter campaign name" required>
            </div>

            <!-- Numbers vs CSV -->
            <!-- Numbers vs CSV -->
<!-- Numbers vs CSV -->
<h5>Select Numbers Input</h5>
<div class="d-flex gap-3 mb-3">
  <div class="col option-card" id="optNumbers"><i class="fas fa-keyboard"></i> Numbers</div>
  <div class="col option-card" id="optCSV"><i class="fas fa-file-csv"></i> Upload CSV</div>
</div>
<div id="numbersBox" class="hidden reveal-box">
  <textarea name="manual_numbers" id="numbersInput" class="form-control big" rows="5" placeholder="Enter numbers (listing wise)"></textarea>
</div>
<div id="csvBox" class="hidden reveal-box">
  <input type="file" name="numbers_csv" id="csvInput" class="form-control-file" accept=".csv">
</div>

<!-- CSV Format Button - Left Aligned -->
<div class="my-3">
  <button type="button" id="csvFormatBtn" class="btn btn-pastel btn-csv-format" data-toggle="modal" data-target="#csvModal">
    <i class="fas fa-file-csv"></i> CSV Format
  </button>
</div>

<!-- Message -->
<div class="form-group mt-4">
  <label>Message</label>
  <div class="mb-2">
    <button type="button" id="boldBtn" class="btn btn-sm btn-pastel btn-bold"><i class="fas fa-bold"></i> Bold</button>
  </div>
  <textarea name="message" id="messageInput" class="form-control big" rows="5" placeholder="Write your message..."></textarea>
</div>

            <!-- Links Section -->
            <h5>Buttons & Links</h5>
            <div class="form-row">
              <div class="col-md-6">
                <label>Link Button</label>
                <input type="text" name="linkLabel" id="linkLabel" class="form-control" value="VISIT NOW">
              </div>
              <div class="col-md-6">
                <label>URL</label>
                <input type="url" name="linkUrl" id="linkUrl" class="form-control" placeholder="https://example.com">
              </div>
            </div>

            <div class="form-row mt-3">
              <div class="col-md-6">
                <label>Call Button</label>
                <input type="text" name="callLabel" id="callLabel" class="form-control" value="CALL NOW">
              </div>
              <div class="col-md-6">
                <label>Phone</label>
                <input type="text" name="callNumber" id="callNumber" class="form-control" placeholder="Enter 10-digit number">
              </div>
            </div>

            <div class="form-row mt-3">
              <div class="col-md-6">
                <label>Text</label>
                <input type="text" name="textLabel" id="textLabel" class="form-control" value="URL">
              </div>
              <div class="col-md-6">
                <label>Link</label>
                <input type="url" name="textLink" id="textLink" class="form-control" placeholder="https://example.com">
              </div>
            </div>

            <!-- Media vs PDF -->
            <h5 class="mt-4">Attachments</h5>
            <small class="text-muted d-block mb-2">
              <i class="fas fa-info-circle"></i> Max file size: <strong>10MB</strong> • 
              Supported: JPG, PNG, MP4, WEBM, PDF
            </small>
            <div class="d-flex gap-3 mb-3 mt-2">
              <div class="col option-card" id="optMedia"><i class="fas fa-photo-video"></i> Images/Videos</div>
              <div class="col option-card" id="optPDF"><i class="fas fa-file-pdf"></i> PDF</div>
            </div>
            <div id="mediaBox" class="hidden reveal-box">
              <input type="file" name="mediaFiles" class="form-control-file" accept="image/*,video/*">
            </div>
            <div id="pdfBox" class="hidden reveal-box">
              <input type="file" name="pdfFiles" id="pdfInput" class="form-control-file" accept="application/pdf">
            </div>

           <button id="submitBtn" type="submit" class="btn btn-primary btn-block mt-4">Submit Campaign</button>

          </div></div>
        </div>

        <!-- Right WhatsApp Preview -->
        <div class="col-lg-5 mb-3">
          <div class="whatsapp-frame">
            <div class="wa-header">
              <div class="wa-dp" id="dpPreview">V</div>
              <div class="wa-info">
                <div class="wa-name">Virtual</div>
                <div class="wa-status">online</div>
              </div>
              <div class="wa-icons" style="color:#fff;">
                <i class="fa fa-video" style="margin-left:8px;"></i>
                <i class="fa fa-phone" style="margin-left:8px;"></i>
                <i class="fa fa-ellipsis-v" style="margin-left:8px;"></i>
              </div>
            </div>

            <div class="wa-chat">
              <div id="previewMessage" class="chat-bubble">Message will appear…</div>

              <!-- Carousel -->
              <div id="mediaCarousel" class="carousel slide hidden" data-ride="carousel">
                <div class="carousel-inner" id="carouselContent"></div>
                <a class="carousel-control-prev" href="#mediaCarousel" role="button" data-slide="prev">
                  <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                </a>
                <a class="carousel-control-next" href="#mediaCarousel" role="button" data-slide="next">
                  <span class="carousel-control-next-icon" aria-hidden="true"></span>
                </a>
              </div>

              <div id="pdfPreview" class="hidden mt-3 text-center">📄 PDF Selected</div>
            </div>

            <div class="wa-footer">
              <input type="text" placeholder="Message" disabled>
              <i class="fa fa-microphone" style="margin-left:8px;"></i>
            </div>
          </div>
        </div>
      </div>
      </form>
    </div>
  </main>

  <!-- CSV Format Modal -->
  <div class="modal fade" id="csvModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-file-csv"></i> CSV Format Instructions</h5>
          <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <h6 class="font-weight-bold">How to Submit Campaign:</h6>
          <ul class="instruction-list">
            <li>Create a CSV file with phone numbers in a single column</li>
            <li>Each phone number should be on a separate row</li>
            <li>Numbers can be with or without country code (e.g., 9999999999 or +919999999999)</li>
            <li>First row can be header (like "Number" or "Phone") - it will be ignored</li>
            <li>Save the file with .csv extension</li>
            <li>Upload the CSV file in the campaign form</li>
            <li>Make sure you have enough WhatsApp credits before submitting</li>
          </ul>

          <h6 class="font-weight-bold mt-4">Sample CSV Format:</h6>
          <div class="csv-sample">
Number<br>
9999999999<br>
8888888888<br>
9898989898<br>
9777777777<br>
9191919191
          </div>

          <div class="alert alert-info mt-3">
            <i class="fas fa-info-circle"></i> <strong>Note:</strong> Each number in your CSV will deduct 1 WhatsApp credit from your balance.
          </div>

          <button type="button" class="btn btn-success btn-block" onclick="downloadSampleCSV()">
            <i class="fas fa-download"></i> Download Sample CSV
          </button>
        </div>
      </div>
    </div>
  </div>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Toggle options
  const optNumbers=document.getElementById("optNumbers"),
        optCSV=document.getElementById("optCSV"),
        numbersBox=document.getElementById("numbersBox"),
        csvBox=document.getElementById("csvBox"),
        optMedia=document.getElementById("optMedia"),
        optPDF=document.getElementById("optPDF"),
        mediaBox=document.getElementById("mediaBox"),
        pdfBox=document.getElementById("pdfBox");

  optNumbers.onclick=()=>{
    optNumbers.classList.add("active");
    optCSV.classList.remove("active");
    numbersBox.classList.remove("hidden");
    csvBox.classList.add("hidden");
  };

  optCSV.onclick=()=>{
    optCSV.classList.add("active");
    optNumbers.classList.remove("active");
    csvBox.classList.remove("hidden");
    numbersBox.classList.add("hidden");
  };

  optMedia.onclick=()=>{
    optMedia.classList.add("active");
    optPDF.classList.remove("active");
    mediaBox.classList.remove("hidden");
    pdfBox.classList.add("hidden");
    document.getElementById("pdfPreview").classList.add("hidden");
  };

  optPDF.onclick=()=>{
    optPDF.classList.add("active");
    optMedia.classList.remove("active");
    pdfBox.classList.remove("hidden");
    mediaBox.classList.add("hidden");
    document.getElementById("carouselContent").innerHTML="";
    document.getElementById("mediaCarousel").classList.add("hidden");
  };

  // Bold button
  document.getElementById("boldBtn").addEventListener("click",()=>{
    let textarea=document.getElementById("messageInput");
    let start=textarea.selectionStart, end=textarea.selectionEnd;
    if(start!==end){
      let selected=textarea.value.substring(start,end);
      textarea.setRangeText("*"+selected+"*",start,end,"end");
    }
    textarea.focus();
    textarea.dispatchEvent(new Event("input"));
  });

  // Live preview: show message with *bold* support and emojis
  document.getElementById("messageInput").addEventListener("input",()=>{
    let msg=document.getElementById("messageInput").value
      .replace(/\*(.*?)\*/g,"<strong>$1</strong>")
      .replace(/\n/g,"<br>");
    document.getElementById("previewMessage").innerHTML=msg||"Message will appear…";
  });

  // Media preview - Single file only with size check
// Media preview - Single file only with size check
document.addEventListener("change", function(e){
    if(e.target && e.target.name === "mediaFiles"){
      const carousel = document.getElementById("mediaCarousel"),
            content = document.getElementById("carouselContent");
      
      const file = e.target.files[0];
      if(!file){
        carousel.classList.add("hidden");
        return;
      }

      // Check if PDF file uploaded in media section
      if(file.type === 'application/pdf'){
        showFormMsg("❌ PDF not allowed here! Please use PDF section below.");
        e.target.value = '';
        carousel.classList.add("hidden");
        return;
      }

      // Check file size (10MB max)
      const maxSize = 10 * 1024 * 1024; // 10MB
      if(file.size > maxSize){
        showFormMsg("❌ Media file too large! Maximum size is 10MB. Your file: " + (file.size/(1024*1024)).toFixed(2) + "MB");
        e.target.value = ''; // Clear the input
        carousel.classList.add("hidden");
        return;
      }

      content.innerHTML = "";
      const item = document.createElement("div");
      item.className = "carousel-item active";
      
      if (file.type.startsWith("image/")) {
        item.innerHTML = `<img src="${URL.createObjectURL(file)}" class="d-block w-100" alt="media">`;
      } else if (file.type.startsWith("video/")) {
        item.innerHTML = `<video class="d-block w-100" controls><source src="${URL.createObjectURL(file)}"></video>`;
      } else {
        showFormMsg("❌ Invalid file type! Only images and videos allowed.");
        e.target.value = '';
        carousel.classList.add("hidden");
        return;
      }
      
      content.appendChild(item);
      carousel.classList.remove("hidden");
    }

    if(e.target && e.target.id === "pdfInput"){
      const file = e.target.files[0];
      if(!file){
        document.getElementById("pdfPreview").classList.add("hidden");
        return;
      }

      // Check if image/video uploaded in PDF section
      if(file.type.startsWith("image/") || file.type.startsWith("video/")){
        showFormMsg("❌ Images/Videos not allowed here! Please use Media section above.");
        e.target.value = '';
        document.getElementById("pdfPreview").classList.add("hidden");
        return;
      }

      // Check file size (10MB max)
      const maxSize = 10 * 1024 * 1024; // 10MB
      if(file.size > maxSize){
        showFormMsg("❌ PDF file too large! Maximum size is 10MB. Your file: " + (file.size/(1024*1024)).toFixed(2) + "MB");
        e.target.value = ''; // Clear the input
        document.getElementById("pdfPreview").classList.add("hidden");
        return;
      }

      document.getElementById("pdfPreview").classList.remove("hidden");
    }
});

  // DP Image Preview
  document.getElementById("dpInput").addEventListener("change", function(){
    if(this.files && this.files[0]){
      const reader = new FileReader();
      reader.onload = function(e){
        document.getElementById("dpPreview").innerHTML = `<img src="${e.target.result}" alt="DP">`;
      };
      reader.readAsDataURL(this.files[0]);
    }
  });

  // Numbers formatting: 1 number per line
  document.getElementById("numbersInput").addEventListener("input", function() {
    let val = this.value.replace(/\D/g, "");
    let numbers = val.match(/.{1,10}/g) || [];
    this.value = numbers.join("\n");
  });

  document.getElementById("callNumber").addEventListener("input", function() {
    this.value = this.value.replace(/\D/g,'');
    if(this.value.length > 10) this.value = this.value.slice(0,10);
  });

  // Form validation
  const form = document.querySelector("form");
  const submitBtn = document.getElementById("submitBtn");

  form.addEventListener("submit", function(e) {
    let numbers = document.getElementById("numbersInput").value.trim();
    let csv = document.getElementById("csvInput").files;
    let message = document.getElementById("messageInput").value.trim();
    let callNum = document.getElementById("callNumber").value.trim();

    if(numbers === "" && csv.length === 0){
      showFormMsg("❌ Please provide numbers (manual or CSV).");
      e.preventDefault();
      return;
    }

    if(message === ""){
      showFormMsg("❌ Please enter a message.");
      e.preventDefault();
      return;
    }

    if(callNum !== "" && callNum.length !== 10){
      showFormMsg("❌ Phone number must be exactly 10 digits!");
      document.getElementById("callNumber").focus();
      e.preventDefault();
      return;
    }

    submitBtn.disabled = true;
    submitBtn.innerText = "Please wait...";
  });

  // Error popup
  function showFormMsg(msg){
    const box = document.getElementById("formMsg");
    box.innerHTML = msg;
    box.classList.add("show");
    setTimeout(()=> {
      box.classList.remove("show");
    }, 3000); // 3 seconds
  }

  // Success message
  window.addEventListener("load", () => {
    const success = document.getElementById("successMsg");
    if(success){
      success.classList.add("show");
      setTimeout(() => {
        success.classList.remove("show");
      }, 3000); // 3 seconds
    }

    // Error message from session
    const errorMsg = document.getElementById("formMsg");
    if(errorMsg && errorMsg.innerHTML.trim() !== ''){
      errorMsg.classList.add("show");
      setTimeout(() => {
        errorMsg.classList.remove("show");
      }, 3000); // 3 seconds
    }
  });

  // Download Sample CSV
  function downloadSampleCSV(){
    const csvContent = "Number\n9876543210\n9123456789\n9988776655\n9445566778\n9334455667";
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'sample_numbers.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    window.URL.revokeObjectURL(url);
  }

  // Fetch and display Admin Credit
  function fetchAdminCredit(){
    $.ajax({
      url: 'get_admin_credit.php',
      method: 'GET',
      dataType: 'json',
      success: function(data){
        if(data.success && data.admin_credit !== undefined){
          $('#adminCreditDisplay').text(parseFloat(data.admin_credit).toLocaleString());
        } else {
          $('#adminCreditDisplay').text('0');
        }
      },
      error: function(){
        $('#adminCreditDisplay').text('Error');
      }
    });
  }

  // Initial load
  fetchAdminCredit();

  // Auto-refresh every 5 seconds
  setInterval(fetchAdminCredit, 5000);
</script>

<!-- Error popup -->
<div id="formMsg" class="popup-msg"></div>

<!-- Success popup -->
<?php if (!empty($_SESSION['success'])): ?>
<div id="successMsg" class="popup-msg show">
  <?php echo $_SESSION['success']; ?>
</div>
<?php unset($_SESSION['success']); endif; ?>

<!-- Error popup -->
<?php if (!empty($_SESSION['error'])): ?>
<div id="formMsg" class="popup-msg show">
  <?php echo $_SESSION['error']; ?>
</div>
<?php unset($_SESSION['error']); endif; ?>

<a href="../logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

</body>
</html>