<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.html");
    exit;
}

include(__DIR__ . "/connection/connection.php");

// ðŸ’¥ CORRECT QUERY - Same as admin_credit.php
$admin_credit_res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                                   FROM admin_credit_logs 
                                   WHERE admin_payment_status IN (1,2)");

$row = ($admin_credit_res && $admin_credit_res->num_rows > 0) ? $admin_credit_res->fetch_assoc() : null;
$totalCredit = $row ? ($row['total_credit'] ?? 0) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="style.css">
  

  <!-- Bootstrap + Font Awesome -->
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  
  <style>
 /* =========================
   FORCE-OVERRIDE style.css (CLEANED)
   ========================= */

:root{
  --maroon-1: #2f0404;
  --maroon-2: #3a0505;
  --maroon-3: #0a0000;

  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
}

/* reset */
*{box-sizing:border-box}
html,body{height:100%; margin:0; padding:0; font-family:"Segoe UI", Tahoma, sans-serif;}

body {
  background: linear-gradient(
      135deg,
      #b56a6a 0%,
      #9e4f4f 35%,
      #7a2f2f 70%,
      #5a1a1a 100%
  ) !important;
  margin: 0;
  padding: 0;
}

/* =========================
   SIDEBAR WITH SCROLLBAR (FIXED)
   ========================= */
.sidebar {
  width: 260px !important;
  height: 100vh !important;
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  padding-top: 20px !important;
  overflow-y: auto !important;    /* enable vertical scroll */
  overflow-x: hidden !important;  /* prevent horizontal scroll */

.sidebar { background: linear-gradient( 180deg, #5b0f0f 0%, /* soft dark maroon top */ #7a1c1c 40%, /* warm medium maroon */ #4a0c0c 100% /* deep bottom but not black */ ) !important; }

  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  color: #fff !important;
  z-index: 9999 !important;
}

/* Scrollbar Style (webkit browsers) */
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

/* Firefox scrollbar color */
.sidebar {
  scrollbar-width: thin;
  scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04);
}

/* Ensure links & active states are visible */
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
.sidebar ul li a:hover{ background: rgba(255,255,255,0.04) !important; transform: translateX(6px) !important; }

/* logo circle */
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

/* IMAGE INSIDE CIRCLE FIX */
.logo-circle img {
  width: 100% !important;
  height: 100% !important;
  object-fit: contain !important;
  object-position: center !important;
  border-radius: 50% !important;
}

/* =========================
   TICKER - cleaned (fixed nesting)
   ========================= */
.ticker {
  position: fixed !important;
  top: 0 !important;
  left: 260px !important;
  width: calc(100% - 260px) !important;
  height: 60px !important;
  line-height: 60px !important;
  .ticker { background: linear-gradient( 90deg, #4a0c0c 0%, #7a1c1c 50%, #5b0f0f 100% ) !important; }
  
  font-weight: 700 !important;
  font-size: 18px !important;
  padding: 0 20px !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  z-index: 9000 !important;
}

.ticker span{ display:inline-block !important; padding-left:100% !important; animation: ticker 16s linear infinite !important; }
@keyframes ticker { 0%{ transform: translateX(0%);} 100%{ transform: translateX(-100%);} }

/* =========================
   CONTENT area adjustments
   ========================= */
.content {
  margin-left: 260px !important;
  padding: 90px 28px 36px !important;
  width: calc(100% - 260px) !important;
  min-height: 100vh !important;
  color: #fff !important;
}

/* =========================
   CARDS - beige (keep) - high specificity
   ========================= */
.content .card-box,
.container-fluid .card-box,
.row .card-box,
.col-md-3 .card-box {
  background: var(--beige-base) !important;
  color: var(--beige-text) !important;
  border-radius: 14px !important;
  padding: 22px !important;
  min-height: 140px !important;
  text-align: center !important;
  margin-bottom: 24px !important;
  box-shadow: 0 10px 28px rgba(80,50,30,0.22) !important;
  border: 1px solid var(--beige-border) !important;
  transition: transform .28s cubic-bezier(.2,.9,.3,1), box-shadow .28s !important;
  z-index: 1 !important;
}
.content .card-box i { font-size:34px !important; color: var(--beige-text) !important; display:block !important; margin-bottom:12px !important; }
.content .card-box h6 { margin:0 !important; font-size:14px !important; font-weight:700 !important; color:#5b473a !important; }
.content .card-box h2 { margin:8px 0 0 !important; font-size:28px !important; font-weight:800 !important; color:#2e221b !important; }
.content .card-box:hover { transform: translateY(-8px) scale(1.02) !important; box-shadow: 0 20px 48px rgba(0,0,0,0.32) !important; z-index:50 !important; }

/* map legacy bg-grad-* classes to beige as fallback */
.bg-grad-blue, .bg-grad-green, .bg-grad-orange, .bg-grad-red,
.bg-grad-purple, .bg-grad-teal, .bg-grad-darkgreen, .bg-grad-yellow {
  background: var(--beige-base) !important;
  color: var(--beige-text) !important;
  border: 1px solid var(--beige-border) !important;
}

/* =========================
   Floating logout & modal
   ========================= */
.logout-float{ position: fixed !important; bottom: 18px !important; right: 18px !important; z-index: 10000 !important; background: rgba(0,0,0,0.34) !important; color:#fff !important; padding:12px 14px !important; border-radius:50% !important; box-shadow:0 8px 22px rgba(0,0,0,0.45) !important; }
.logout-float:hover{ transform: translateY(-3px) !important; }

/* Modal overrides */
.modal-content.flashy { background:#fff !important; border-radius:14px !important; border:3px solid rgba(255,255,255,0.9) !important; box-shadow:0 18px 40px rgba(0,0,0,0.45) !important; }
.modal-header { background:#fff !important; border-bottom:2px solid var(--maroon-1) !important; }
.modal-title { color: var(--maroon-1) !important; font-weight:800 !important; }
.modal-body { color:#2c3e50 !important; font-size:18px !important; font-weight:600 !important; text-align:center !important; }

/* small responsive tweaks */
@media (max-width: 900px){
  .sidebar{ width:220px !important; }
  .ticker{ left:220px !important; width:calc(100% - 220px) !important; }
  .content{ margin-left:220px !important; width:calc(100% - 220px) !important; }
}
@media (max-width: 600px){
  .sidebar{ position:relative !important; width:100% !important; border-radius:0 !important; }
  .ticker{ left:0 !important; width:100% !important; top:60px !important; }
  .content{ margin-left:0 !important; padding:150px 12px 20px !important; }
}

</style>

</head>
<body>

  <!-- Sidebar -->
 <div class="sidebar" style="background: linear-gradient(180deg,#2f0404 0%,#5a0b0b 40%,#0a0000 100%) !important;">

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
      <li><a href="user_list.php"><i class="fas fa-users-cog"></i> User List</a></li>
      <li><a href="credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
      <li><a href="credit_history.php"><i class="fas fa-history"></i> Credit History</a></li>
      <li><a href="admin_credit.php"><i class="fas fa-user-shield"></i> Admin Credit</a></li>
      <li><a href="user_credit_history.php"><i class="fas fa-wallet"></i> User Credit History</a></li>
      <li><a href="business_logo.php"><i class="fas fa-image"></i> Business Logo</a></li>
    </ul>
  </div>

  <!-- Ticker -->
  <div class="ticker">
    <span>ðŸš¨ WhatsApp Campaign Time: Monâ€“Sat, 10:00 AM â€“ 7:00 PM â€¢ Please plan accordingly âœ…</span>
  </div>

  <!-- Content -->
  <div class="content">
    <div class="container-fluid mt-4">
      <div class="row">
        <!-- ðŸ’¥ CORRECT DISPLAY - Same as admin_credit.php -->
        <div class="col-md-3">
          <div class="card-box bg-grad-blue">
            <i class="fas fa-coins"></i>
            <h6>Total Credit</h6>
            <h2 id="dashboardCredit"><?php echo number_format($totalCredit); ?></h2>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card-box bg-grad-green">
            <i class="fas fa-bullhorn"></i>
            <h6>Total Campaign</h6>
            <h2>30</h2>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card-box bg-grad-orange">
            <i class="fas fa-cogs"></i>
            <h6>Total Process</h6>
            <h2>0</h2>
          </div>
        </div>
        <div class="col-md-3">
          <div class="card-box bg-grad-red">
            <i class="fas fa-clock"></i>
            <h6>Total Pending</h6>
            <h2>0</h2>
          </div>
        </div>
      </div>

      <!-- Campaign Admin -->
      <div class="section-highlight">
        <h5>Campaign Admin</h5>
        <div class="row">
          <div class="col-md-3">
            <div class="card-box bg-grad-purple">
              <i class="fas fa-bullhorn"></i>
              <h6>Today Campaign</h6>
              <h2>0</h2>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card-box bg-grad-teal">
              <i class="fas fa-cogs"></i>
              <h6>Today Process</h6>
              <h2>2</h2>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card-box bg-grad-darkgreen">
              <i class="fas fa-check-circle"></i>
              <h6>Today Complete</h6>
              <h2>20</h2>
            </div>
          </div>
          <div class="col-md-3">
            <div class="card-box bg-grad-yellow">
              <i class="fas fa-clock"></i>
              <h6>Today Pending</h6>
              <h2>0</h2>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Floating Logout -->
  <a href="logout.php" class="logout-float" title="Logout">
    <i class="fas fa-sign-out-alt"></i>
  </a>

  <!-- Modal -->
  <div class="modal fade" id="myModal">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content flashy" 
           style="background:#fff !important; border:3px solid #001f3f !important; box-shadow:0 0 40px rgba(255,255,255,0.95) !important;">
        
        <div class="modal-header" style="background:#e74c3c !important; color:#000 !important; border-top-left-radius:20px; border-top-right-radius:20px;">
          <h5 class="modal-title" style="font-weight:bold !important; color:#000 !important;">
            ðŸš¨ Important Alert
          </h5>
          <button type="button" class="close" data-dismiss="modal" style="color:#000; opacity:1;">&times;</button>
        </div>

        <div class="modal-body" style="font-size:20px; font-weight:600; text-align:center; color:#2c3e50 !important;">
          Dear Customers,<br><br>
          WhatsApp Campaign Timing:<br>
          <b>Monday to Saturday</b><br>
          <span style="color:#e74c3c; font-weight:bold;">10:00 AM - 7:00 PM</span><br><br>
          Please plan your campaigns accordingly âœ…
        </div>
      </div>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
  <script>
    $(window).on('load', function(){
      setTimeout(function(){
        $('#myModal').modal('show');
      }, 1000);
    });

    // ðŸ’¥ Auto-refresh dashboard credit every 5 seconds
    function updateDashboardCredit() {
        $.ajax({
            url: 'get_admin_credit.php',
            method: 'GET',
            dataType: 'json',
            success: function(data){
                if(data.total_credit !== undefined) {
                    $('#dashboardCredit').text(data.total_credit);
                }
            },
            error: function(){
                console.log('Failed to fetch credit');
            }
        });
    }

    // Initial load
    updateDashboardCredit();
    
    // Auto refresh every 5 seconds
    setInterval(updateDashboardCredit, 5000);
  
  (function(){
    // Run after DOM ready
    function applyCardStyles(){
      var cards = document.querySelectorAll('.card-box');
      cards.forEach(function(c){
        c.style.background = '#f3e5d8';
        c.style.color = '#3e2f25';
        c.style.border = '1px solid #e2d3c2';
        c.style.boxShadow = '0 8px 22px rgba(80,50,30,0.18)';
        c.style.borderRadius = '14px';
        c.style.padding = '22px';
      });

      // also force icons and headings
      var icons = document.querySelectorAll('.card-box i');
      icons.forEach(function(i){ i.style.color = '#3e2f25'; });

      var h6s = document.querySelectorAll('.card-box h6');
      h6s.forEach(function(h){ h.style.color = '#5b473a'; h.style.fontWeight = '700'; });

      var h2s = document.querySelectorAll('.card-box h2');
      h2s.forEach(function(h){ h.style.color = '#2e221b'; h.style.fontWeight = '800'; });
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', applyCardStyles);
    } else {
      applyCardStyles();
    }
  })();
  (function(){
  function forceTheme(){
    // force sidebar
    var sb = document.querySelector('.sidebar');
    if(sb){
      sb.style.background = 'linear-gradient(180deg, #2f0404, #3a0505)';
      sb.style.boxShadow = '3px 0 22px rgba(0,0,0,0.55)';
      sb.style.color = '#fff';
    }

    // force ticker
    var tk = document.querySelector('.ticker');
    if(tk){
      tk.style.background = 'linear-gradient(90deg, #3a0505, #2f0404)';
      tk.style.color = '#fff';
    }

    // cards already changed, but set as fallback
    var cards = document.querySelectorAll('.card-box');
    cards.forEach(function(c){
      c.style.background = '#f3e5d8';
      c.style.color = '#3e2f25';
      c.style.border = '1px solid #e2d3c2';
      c.style.boxShadow = '0 10px 28px rgba(80,50,30,0.22)';
    });
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', forceTheme);
  } else {
    forceTheme();
  }
})();

  </script>
</body>
</html>