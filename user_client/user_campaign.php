<?php
session_start();
include("../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php"); // ✅ Add this line

// Block direct access
if(!isset($_SESSION['user_logged_in'])){
    die("❌ Access denied!");
}

$userId = $_SESSION['user_logged_in'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>User | Create Campaign</title>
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
<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
 
  <ul>
    <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="user_campaign.php" class="active"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="user_credits.php"><i class="fas fa-credit-card"></i> Credits</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

</div>

<!-- Ticker -->
<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span></div>

  <!-- Content -->
  <main class="content">
    <div class="container-fluid">
     


      <h3 class="mb-3"><i class="fa fa-bullhorn"></i> Create Campaign</h3>
      <form action="user_insert_campaign.php" method="POST" enctype="multipart/form-data">

      <div class="row">
        <!-- Left form -->
        <div class="col-lg-7 mb-3">
          <div class="card"><div class="card-body">
            <div class="form-group">
              <label>Campaign Name</label>
              <input type="text" name="campaign_name" id="campaignName" class="form-control" placeholder="Enter campaign name">
            </div>

            <!-- Numbers vs CSV -->
            <h5>Select Numbers Input</h5>
            <div class="d-flex gap-3 mb-3">
              <div class="col option-card" id="optNumbers"><i class="fas fa-keyboard"></i> Numbers</div>
              <div class="col option-card" id="optCSV"><i class="fas fa-file-csv"></i> Upload CSV</div>
            </div>
            <div id="numbersBox" class="hidden reveal-box">
              <textarea name="manual_numbers" id="numbersInput" class="form-control big" placeholder="Enter numbers (line by line)"></textarea>
            </div>
            <div id="csvBox" class="hidden reveal-box">
              <input type="file" name="numbers_csv" id="csvInput" class="form-control-file" accept=".csv">
          </div>

            <!-- Message -->
            <div class="form-group mt-4">
              <label>Message</label>
              <div class="mb-2">
                <button type="button" id="boldBtn" class="btn btn-sm btn-pastel btn-bold"><i class="fas fa-bold"></i></button>
              </div>
              <textarea name="message" id="messageInput" class="form-control big" placeholder="Write your message"></textarea>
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
            <small class="text-muted">Images (Max 10MB , JPG/PNG) • Videos (MP4/WEBM, Max 10MB) • PDF (Max 10MB)</small>
            <div class="d-flex gap-3 mb-3 mt-2">
              <div class="col option-card" id="optMedia"><i class="fas fa-photo-video"></i> Images/Videos</div>
              <div class="col option-card" id="optPDF"><i class="fas fa-file-pdf"></i> PDF</div>
            </div>
            <div id="mediaBox" class="hidden reveal-box">
              <div id="mediaInputs">
                <div class="d-flex align-items-center mb-2">
                  <input type="file" name="mediaFiles[]" class="form-control-file" accept="image/*,video/*,.pdf">
                </div>
              </div>
              <button type="button" id="addMedia" class="btn btn-pastel btn-add mt-2"><i class="fas fa-plus"></i> Add More</button>
            </div>
            <div id="pdfBox" class="hidden reveal-box">
              <input type="file" name="pdfFiles[]" id="pdfInput" class="form-control-file" accept="application/pdf" multiple>

            </div>

           <button id="submitBtn" type="submit" class="btn btn-primary btn-block mt-4">Submit Campaign</button>

          </div></div>
        </div>

        <!-- Right WhatsApp Preview -->
        <div class="col-lg-5 mb-3">
          <div class="whatsapp-frame">
            <div class="wa-header">
              <div class="wa-dp">V</div>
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

              <!-- YOUR ORIGINAL CAROUSEL (left untouched) -->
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
  </main>
  

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // Toggle options (unchanged behavior)
  const optNumbers=document.getElementById("optNumbers"),
        optCSV=document.getElementById("optCSV"),
        numbersBox=document.getElementById("numbersBox"),
        csvBox=document.getElementById("csvBox"),
        optMedia=document.getElementById("optMedia"),
        optPDF=document.getElementById("optPDF"),
        mediaBox=document.getElementById("mediaBox"),
        pdfBox=document.getElementById("pdfBox");

  optNumbers.onclick=()=>{optNumbers.classList.add("active");optCSV.classList.remove("active");numbersBox.classList.remove("hidden");csvBox.classList.add("hidden");};
  optCSV.onclick=()=>{optCSV.classList.add("active");optNumbers.classList.remove("active");csvBox.classList.remove("hidden");numbersBox.classList.add("hidden");};
  optMedia.onclick=()=>{optMedia.classList.add("active");optPDF.classList.remove("active");mediaBox.classList.remove("hidden");pdfBox.classList.add("hidden");document.getElementById("pdfPreview").classList.add("hidden");};
  optPDF.onclick=()=>{optPDF.classList.add("active");optMedia.classList.remove("active");pdfBox.classList.remove("hidden");mediaBox.classList.add("hidden");document.getElementById("carouselContent").innerHTML="";document.getElementById("mediaCarousel").classList.add("hidden");};

  // Add media input (keeps original behavior)
  document.getElementById("addMedia").addEventListener("click",()=>{
    let div=document.createElement("div");
    div.className="d-flex align-items-center mb-2";
    div.innerHTML='<input type="file" name="mediaFiles[]" class="form-control-file" accept="image/*,video/*"><span class="remove-btn">&times;</span>';
    div.querySelector(".remove-btn").onclick=()=>div.remove();
    document.getElementById("mediaInputs").appendChild(div);
  });

  // Bold button (wrap with * -> preview shows bold)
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

  
  // Live preview: show message with *bold* support
  document.getElementById("messageInput").addEventListener("input",()=>{
    let msg=document.getElementById("messageInput").value
      .replace(/\*(.*?)\*/g,"<strong>$1</strong>")
      .replace(/\n/g,"<br>");
    document.getElementById("previewMessage").innerHTML=msg||"Message will appear…";
  });

  // Media preview — KEEPING CAROUSEL LOGIC AS-IS (no structural changes)
  // We listen for changes on any mediaFiles[] input (works for dynamically added inputs)
  document.addEventListener("change", function(e){
    // media inputs changed
    if(e.target && e.target.name === "mediaFiles[]"){
      const carousel = document.getElementById("mediaCarousel"),
            content = document.getElementById("carouselContent");

      // gather all first files from each input (skip empty)
      const inputs = document.querySelectorAll('input[name="mediaFiles[]"]');
      const files = [];
      inputs.forEach(inp => { if(inp.files && inp.files[0]) files.push(inp.files[0]); });

      // clear previous items
      content.innerHTML = "";

      // populate carousel items (unchanged bootstrap structure)
      let count = 0;
      files.forEach((file, idx) => {
        const item = document.createElement("div");
        item.className = "carousel-item" + (count === 0 ? " active" : "");
        if (file.type.startsWith("image/")) {
          item.innerHTML = `<img src="${URL.createObjectURL(file)}" class="d-block w-100" alt="media-${idx}">`;
        } else if (file.type.startsWith("video/")) {
          item.innerHTML = `<video class="d-block w-100" controls><source src="${URL.createObjectURL(file)}"></video>`;
        } else {
          // unsupported -> skip
          return;
        }
        content.appendChild(item);
        count++;
      });

      if(count > 0){
        carousel.classList.remove("hidden");
        // reset to first slide
        try { $('#mediaCarousel').carousel(0); } catch(err){ /* ignore if jQuery not available */ }
      } else {
        carousel.classList.add("hidden");
      }
    }

    // pdf input changed
    if(e.target && e.target.id === "pdfInput"){
      if(e.target.files && e.target.files.length>0){
        document.getElementById("pdfPreview").classList.remove("hidden");
        // hide carousel if PDF chosen and media not relevant
        // (we keep original behavior: do not auto-remove media inputs)
      } else {
        document.getElementById("pdfPreview").classList.add("hidden");
      }
    }
  });
  // Numbers formatting: always keep 1 number per line

document.getElementById("numbersInput").addEventListener("input", function() {
  let val = this.value.replace(/\D/g, ""); // non-digits hata do
  let numbers = val.match(/.{1,10}/g) || []; // har 10 digit ka group
  this.value = numbers.join("\n"); // line by line insert
});

document.getElementById("callNumber").addEventListener("input", function() {
  this.value = this.value.replace(/\D/g,''); // letters remove
  if(this.value.length > 10) this.value = this.value.slice(0,10); // max 10 digits
});

const form = document.querySelector("form");
const submitBtn = document.getElementById("submitBtn");

form.addEventListener("submit", function(e) {
    let numbers = document.getElementById("numbersInput").value.trim();
    let csv = document.getElementById("csvInput").files;
    let message = document.getElementById("messageInput").value.trim();
    let callNum = document.getElementById("callNumber").value.trim();

    // Numbers check
   
if(numbers === "" && csv.length === 0){
    showFormMsg("❌ Please provide numbers (manual or CSV).");
    e.preventDefault();
    return;
}

// Message check
if(message === ""){
    showFormMsg("❌ Please enter a message.");
    e.preventDefault();
    return;
}

// Call number check
if(callNum !== "" && callNum.length !== 10){
    showFormMsg("❌ Phone number must be exactly 10 digits!");
    document.getElementById("callNumber").focus();
    e.preventDefault();
    return;
}


    submitBtn.disabled = true;
    submitBtn.innerText = "Please wait...";
});


// Error popup (centered)
function showFormMsg(msg){
  const box = document.getElementById("formMsg");
  box.innerHTML = msg;       // emojis ke liye innerHTML
  box.classList.add("show");

  setTimeout(()=> {
    box.classList.remove("show");
  }, 3000);
}

window.addEventListener("load", () => {
  const success = document.getElementById("successMsg");
  if(success){
    success.classList.add("show");
    setTimeout(() => {
      success.classList.remove("show");
    }, 3000);
  }
});


</script>

<!-- Error popup -->
<div id="formMsg" class="popup-msg"></div>

<!-- Success popup -->
<?php if (!empty($_SESSION['success'])): ?>
<div id="successMsg" class="popup-msg">
  <span class="tick">✅</span> <?php echo $_SESSION['success']; ?>
</div>
<?php unset($_SESSION['success']); endif; ?>
<a href="../logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

</body>
</html>