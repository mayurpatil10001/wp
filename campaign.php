<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: /dashboard.php");
  exit;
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
       MAROON THEME - COMPLETE
       ========================= */
    :root {
      --maroon-1: #2f0404;
      --maroon-2: #3a0505;
      --maroon-3: #0a0000;
      --beige-base: #f3e5d8;
      --beige-text: #3e2f25;
      --beige-border: #e2d3c2;
      --side: 260px;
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
      position: fixed !important;
      top: 0 !important;
      left: 0 !important;
      height: 100vh !important;
      padding-top: 20px !important;
      overflow-y: auto !important;
      overflow-x: hidden !important;
      box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
      border-top-right-radius: 25px !important;
      border-bottom-right-radius: 25px !important;
      z-index: 9999 !important;
    }

    /* Scrollbar Style */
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
    .sidebar {
      scrollbar-width: thin;
      scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04);
    }

    /* Logo Circle */
    .logo-circle {
      width: 140px !important;
      height: 140px !important;
      background: #fff !important;
      border-radius: 50% !important;
      margin: 0 auto 18px !important;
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
      margin: 0 12px !important;
    }
    .sidebar ul li {
      margin: 8px 0 !important;
    }
    .sidebar ul li a {
      color: #fff !important;
      text-decoration: none !important;
      display: block !important;
      padding: 12px 16px !important;
      transition: all 0.18s ease !important;
      border-radius: 10px !important;
      font-weight: 600 !important;
      background: transparent !important;
    }
    .sidebar ul li a:hover {
      background: rgba(255,255,255,0.04) !important;
      transform: translateX(6px) !important;
      color: #fff !important;
    }

    /* ================= TICKER - MAROON ================= */
    .ticker {
      position: fixed !important;
      top: 0 !important;
      left: 260px !important;
      width: calc(100% - 260px) !important;
      height: 60px !important;
      line-height: 60px !important;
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
      padding: 0 20px !important;
      font-size: 18px !important;
      z-index: 9000 !important;
    }
    .ticker span {
      display: inline-block !important;
      padding-left: 100% !important;
      animation: ticker 16s linear infinite !important;
    }
    @keyframes ticker {
      0% { transform: translateX(0%); }
      100% { transform: translateX(-100%); }
    }

    /* Content Area */
    .content {
      position: relative;
      margin-left: 260px;
      padding: 70px 20px 20px;
      width: calc(100% - 260px);
      box-sizing: border-box;
    }

    /* ================= OPTION CARDS - MAROON THEME ================= */
    .option-card {
      border: 2px solid #b56a6a;
      border-radius: 12px;
      padding: 12px;
      cursor: pointer;
      text-align: center;
      font-weight: 600;
      color: #3e2f25;
      background: #f3e5d8;
      transition: 0.3s;
      font-size: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
    }
    .option-card.active,
    .option-card:hover {
      background: #7a1c1c;
      color: #fff;
      border-color: #5b0f0f;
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
    }

    /* Reveal Box */
    .hidden { display: none; }
    .reveal-box {
      border: 1.5px dashed #b56a6a;
      padding: 12px;
      margin-top: 10px;
      border-radius: 10px;
      background: #f9f6f2;
      animation: fadeIn 0.4s ease;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: scale(0.97); }
      to { opacity: 1; transform: scale(1); }
    }

    /* ================= BUTTONS - MAROON PASTEL ================= */
    .btn-pastel {
      font-size: 14px;
      padding: 6px 12px;
      border-radius: 8px;
      transition: 0.2s;
    }
    .btn-pastel:hover { transform: translateY(-2px); }
    
    .btn-bold {
      background: #d4a59a;
      color: #3e2f25;
      border: none;
    }
    .btn-bold:hover {
      background: #b56a6a;
      color: #fff;
    }
    
    .btn-add {
      background: #c8b8a0;
      color: #3e2f25;
      border: none;
    }
    .btn-add:hover {
      background: #9e7e6a;
      color: #fff;
    }
    
    .btn-csv-format {
      background: #d4b5a7;
      color: #3e2f25;
      border: none;
    }
    .btn-csv-format:hover {
      background: #b58a7a;
      color: #fff;
    }

    /* Preview strong */
    #previewMessage strong {
      font-weight: bold;
      color: #2d3436;
    }

    /* Carousel */
    .carousel-inner img, .carousel-inner video {
      max-height: 280px;
      object-fit: contain;
      margin: auto;
    }
    .carousel-control-prev-icon,
    .carousel-control-next-icon {
      filter: invert(1) grayscale(100);
    }
    .remove-btn {
      color: red;
      cursor: pointer;
      font-size: 18px;
      margin-left: 10px;
    }

    /* ================= WHATSAPP PREVIEW ================= */
    .whatsapp-frame {
      width: 100%;
      max-width: 360px;
      height: 700px;
      border: 2px solid #333;
      border-radius: 25px;
      overflow: hidden;
      background: #ece5dd;
      display: flex;
      flex-direction: column;
      margin: auto;
      box-shadow: 0 8px 24px rgba(90, 26, 26, 0.3);
    }
    .wa-header {
      background: #075e54;
      color: #fff;
      display: flex;
      align-items: center;
      padding: 8px;
    }
    .wa-dp {
      width: 35px;
      height: 35px;
      border-radius: 50%;
      background: #25d366;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      overflow: hidden;
    }
    .wa-dp img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .wa-info { flex: 1; margin-left: 8px; }
    .wa-name { font-weight: bold; }
    .wa-status { font-size: 12px; color: #d0d0d0; }

    .wa-chat {
      flex: 1;
      padding: 10px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      background: #ece5dd;
    }
    .chat-bubble {
      padding: 6px 10px;
      margin: 5px 0;
      border-radius: 8px;
      max-width: 80%;
      background: #fff;
      align-self: flex-start;
    }
    .chat-bubble.media { padding: 0; background: transparent; }

    .wa-footer {
      background: #fff;
      padding: 6px 10px;
      display: flex;
      align-items: center;
      border-top: 1px solid #ccc;
    }
    .wa-footer input { border: none; flex: 1; outline: none; }

    /* ================= DP BUTTON - MAROON ================= */
    .dp-btn {
      width: 360px;
      margin: 10px auto;
      padding: 12px;
      background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
      color: #fff;
      border: none;
      border-radius: 12px;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.3s;
      box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
      display: block;
    }
    .dp-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(122, 28, 28, 0.6);
      background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
    }

    /* ================= POPUP MODALS ================= */
    .popup-msg {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%) scale(0.8);
      padding: 25px 50px;
      border-radius: 14px;
      font-size: 22px;
      font-weight: bold;
      text-align: center;
      color: #fff;
      z-index: 99999;
      display: none;
      animation: popupZoom 0.5s ease forwards;
    }

    .popup-msg.show {
      display: block;
      opacity: 1;
      transform: translate(-50%, -50%) scale(1);
    }

    #formMsg {
      background: rgba(220,53,69,0.95);
      box-shadow: 0 0 25px rgba(220,53,69,0.95);
      animation: popupZoom 0.5s ease forwards, shineRed 1.2s infinite alternate;
    }

    #successMsg {
      background: rgba(102, 187, 106, 0.95);
      box-shadow: 0 0 25px rgba(102, 187, 106, 0.95);
      animation: popupZoom 0.5s ease forwards, shineGreen 1.2s infinite alternate;
    }

    @keyframes shineRed {
      from { box-shadow: 0 0 10px rgba(220,53,69,0.7); }
      to { box-shadow: 0 0 30px rgba(220,53,69,1); }
    }

    @keyframes shineGreen {
      from { box-shadow: 0 0 10px rgba(102, 187, 106, 0.7); }
      to { box-shadow: 0 0 30px rgba(102, 187, 106, 1); }
    }

    @keyframes popupZoom {
      0% { transform: translate(-50%, -50%) scale(0.5); opacity: 0; }
      80% { transform: translate(-50%, -50%) scale(1.1); opacity: 1; }
      100% { transform: translate(-50%, -50%) scale(1); }
    }

    /* ================= CSV MODAL - MAROON ================= */
    .modal-content {
      border-radius: 15px;
    }
    .modal-header {
      background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%);
      color: #fff;
      border-radius: 15px 15px 0 0;
    }
    .csv-sample {
      background: #f8f9fa;
      padding: 15px;
      border-radius: 8px;
      border: 1px solid #dee2e6;
      font-family: 'Courier New', monospace;
      margin: 10px 0;
    }
    .instruction-list {
      list-style: none;
      padding: 0;
    }
    .instruction-list li {
      padding: 8px 0;
      border-bottom: 1px solid #e9ecef;
    }
    .instruction-list li:before {
      content: "✓ ";
      color: #7a1c1c;
      font-weight: bold;
      margin-right: 8px;
    }
</style>
</head>
<body>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="logo-circle"><img src="https://picsum.photos/200" alt="logo"></div>
    <h5 class="text-center">Admin Panel</h5>
    <ul>
      <li><a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
      <li><a href="campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
      <li><a href="run_campaign.php"><i class="fas fa-play-circle"></i> Run Campaign</a></li>
      <li><a href="process_campaign.php"><i class="fas fa-tasks"></i> Process Campaign</a></li>
      <li><a href="campaign_done.php"><i class="fas fa-check-double"></i> Campaign Done</a></li>
      <li><a href="report.php"><i class="fas fa-chart-bar"></i> WhatsApp Report</a></li>
      <li><a href="user_list.php"><i class="fas fa-users-cog"></i> User List</a></li>
      <li><a href="credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
      <li><a href="credit_history.php"><i class="fas fa-history"></i> Credit History</a></li>
      <li><a href="admin_credit.php"><i class="fas fa-user-shield"></i> Admin Credit</a></li>
      <li><a href="user_credit_history.php"><i class="fas fa-wallet"></i> User Credit History</a></li>
      <li><a href="business_logo.php"><i class="fas fa-image"></i> Business Logo</a></li>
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
      <form action="insert_campaign.php" method="POST" enctype="multipart/form-data">
      <div class="row">
        <!-- Left form -->
        <div class="col-lg-7 mb-3">
          <div class="card"><div class="card-body">
            <div class="form-group">
              <label>Campaign Name</label>
              <input type="text" name="campaign_name" id="campaignName" class="form-control" placeholder="Enter campaign name" required>
            </div>

            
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

          <!-- DP Upload Button -->
          <button type="button" class="dp-btn" onclick="document.getElementById('dpInput').click()">
            <i class="fas fa-image"></i> Choose DP Image
          </button>
          <input type="file" id="dpInput" accept="image/*" style="display:none;">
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
  document.addEventListener("change", function(e){
    if(e.target && e.target.name === "mediaFiles"){
      const carousel = document.getElementById("mediaCarousel"),
            content = document.getElementById("carouselContent");
      
      const file = e.target.files[0];
      if(!file){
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

<a href="/logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

</body>
</html>