<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: /dashboard.php");
    exit;
}

include(__DIR__ . "/connection/connection.php");

// ✅ FIXED QUERY - done_report column add kiya
$sql = "SELECT c.id, 
        c.user_name, 
        c.campaign_name, 
        c.number_count, 
        c.number_file, 
        c.created_at, 
        c.report_link,
        c.done_report,
        COALESCE(u.user_username, c.user_name) AS display_name
        FROM campaigns c
        LEFT JOIN wa_user u ON c.user_name = u.user_id
        ORDER BY c.id DESC";
        
$result = $connection->query($sql);

// ✅ Debug - agar error ho toh dikhaega
if(!$result) {
    die("Query Error: " . $connection->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Bulk WhatsApp | Report</title>
  <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap4.min.css" rel="stylesheet">

  <style>
    /* =========================
   MAROON THEME FOR REPORT PAGE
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
  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  padding-top: 20px !important;
  position: fixed !important;
  height: 100vh !important;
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

/* ================= CONTENT AREA ================= */
.content {
  margin-left: 260px;
  padding: 100px 30px 30px;
  flex: 1;
  position: relative;
  z-index: 1;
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

/* ================= CARD STYLING - MAROON ================= */
.card {
  border-radius: 20px !important;
  box-shadow: 0 5px 15px rgba(90, 26, 26, 0.2) !important;
  border: none !important;
  position: relative;
  z-index: 1;
  background: #fff !important;
}

.card-header {
  border-radius: 20px 20px 0 0 !important;
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  font-weight: bold !important;
  color: #fff !important;
  font-size: 18px !important;
  padding: 15px 20px !important;
}

/* ================= TABLE STYLING - MAROON ================= */
#campaignTable thead {
  background: #7a1c1c !important;
  color: #fff !important;
}

#campaignTable thead th {
  border-color: #5b0f0f !important;
}

#campaignTable tbody tr:hover {
  background: rgba(243, 229, 216, 0.3) !important;
  transition: 0.2s;
}

.table-striped tbody tr:nth-of-type(odd) {
  background-color: rgba(243, 229, 216, 0.15);
}

/* ================= BUTTONS - MAROON THEME ================= */
.btn-outline-primary {
  border-radius: 50% !important;
  padding: 4px 8px !important;
  border-color: #7a1c1c !important;
  color: #7a1c1c !important;
}

.btn-outline-primary:hover {
  background: #7a1c1c !important;
  color: #fff !important;
  border-color: #7a1c1c !important;
}

.btn-primary {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
}

.btn-primary:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
}

.btn-success {
  background: linear-gradient(135deg, #5b8b5b 0%, #3d6b3d 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
}

.btn-success:hover {
  background: linear-gradient(135deg, #6fa86f 0%, #4d7b4d 100%) !important;
  transform: translateY(-2px);
}

/* ================= BADGES - MAROON ================= */
.badge-secondary {
  background: #9e4f4f !important;
}

.badge-warning {
  background: #d4a59a !important;
  color: #3e2f25 !important;
}

/* ================= DOWNLOAD BUTTON ================= */
.download-btn {
  display: inline-block;
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  color: #fff !important;
  padding: 6px 12px;
  border-radius: 5px;
  text-decoration: none;
  font-size: 14px;
  transition: all 0.3s;
}

.download-btn:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
  text-decoration: none;
  color: #fff !important;
}

/* ================= MODAL - MAROON THEME (FIXED Z-INDEX) ================= */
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

.modal-content.flashy {
  border-radius: 20px !important;
  animation: bounceIn 0.8s ease !important;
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
  border-radius: 0 0 20px 20px !important;
  font-weight: normal !important;
  text-align: left !important;
  animation: none !important;
}

.modal-body .alert-text {
  color: #7a1c1c !important;
  font-weight: bold !important;
}

/* ================= QUICK ACTION ROWS IN MODAL ================= */
.quick-action-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}

.quick-action-row button.copy-btn {
  flex: 0 0 100px;
  padding: 6px;
  font-size: 13px;
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  border-radius: 5px;
  font-weight: 600;
}

.quick-action-row button.copy-btn:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
}

.quick-action-row input.label-box {
  flex: 1;
  padding: 5px;
  font-size: 13px;
  background: #e2d3c2;
  border: 1px solid #b56a6a;
  border-radius: 5px;
}

.quick-action-row input.value-box {
  flex: 2;
  padding: 5px;
  font-size: 13px;
  border: 1px solid #b56a6a;
  border-radius: 5px;
  background: #fff;
  color: #2c3e50;
}

/* ================= ANIMATIONS ================= */
@keyframes fadeInScale {
  0% { transform: scale(0.7); opacity: 0; }
  100% { transform: scale(1); opacity: 1; }
}

@keyframes bounceIn {
  from { transform: scale(0.7); opacity: 0; }
  to { transform: scale(1); opacity: 1; }
}

@keyframes glow {
  from { text-shadow: 0 0 10px #fff; }
  to { text-shadow: 0 0 20px #7a1c1c; }
}

/* ================= DATATABLES STYLING ================= */
.dataTables_wrapper .dataTables_filter input {
  border: 2px solid #b56a6a;
  border-radius: 6px;
  padding: 4px 8px;
  margin-left: 8px;
}

.dataTables_wrapper .dataTables_filter input:focus {
  border-color: #7a1c1c;
  outline: none;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

.dataTables_wrapper .dataTables_length select {
  border: 2px solid #b56a6a;
  border-radius: 6px;
  padding: 4px 8px;
  margin: 0 8px;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.current {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border-color: #7a1c1c !important;
  color: white !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
  background: #d4a59a !important;
  border-color: #b56a6a !important;
  color: white !important;
}

/* ================= TEXT MUTED ================= */
.text-muted {
  color: #9e4f4f !important;
}
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="logo-circle">
    <img src="../bulkwhatsappnew.jpg" alt="Logo">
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
  <span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span>
</div>

<!-- Main Content -->
<div class="content">
  <div class="card">
    <div class="card-header">
      <i class="fas fa-chart-line"></i> Campaign Reports
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table id="campaignTable" class="table table-striped table-bordered">
          <thead>
            <tr>
              <th>ID</th>
              <th>User Name</th>
              <th>Campaign Name</th>
              <th>Number Count</th>
              <th>Campaign List</th>
              <th>Campaign Submit</th>
              <th>Campaign Report</th>
            </tr>
          </thead>
          <tbody>
  <?php if ($result && mysqli_num_rows($result) > 0): ?>
    <?php while ($row = mysqli_fetch_assoc($result)): ?>
      <tr>
        <td>
          <?= htmlspecialchars($row['id']) ?>
          <button class="btn btn-sm btn-outline-primary view-details" 
                  data-id="<?= $row['id'] ?>">
            <i class="fas fa-eye"></i>
          </button>
        </td>
        
        <!-- ✅ Display username -->
        <td><?= htmlspecialchars($row['display_name']) ?></td>
        
        <td><?= htmlspecialchars($row['campaign_name']) ?></td>
        <td><?= htmlspecialchars($row['number_count']) ?></td>
        <td>
          <?php if(!empty($row['number_file']) && $row['number_file'] != '-'): ?>
              <a href="download.php?file=<?= urlencode($row['number_file']) ?>" class="btn btn-sm btn-primary">
                  <i class="fas fa-download"></i> Download
              </a>
          <?php else: ?>
              <span class="badge badge-secondary">No File</span>
          <?php endif; ?>
        </td>
        <td><?= htmlspecialchars($row['created_at']) ?></td>
        
        <!-- ✅ FIXED: done_report CSV download karo instead of report_link -->
        <td>
          <?php if (!empty($row['done_report']) && $row['done_report'] != '-'): ?>
            <a href="download.php?file=<?= urlencode($row['done_report']) ?>&type=csv" 
               class="btn btn-sm btn-success">
              <i class="fas fa-download"></i> Download Report
            </a>
          <?php else: ?>
            <span class="badge badge-warning">Not Available</span>
          <?php endif; ?>
        </td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr><td colspan="7" class="text-center text-muted">No Campaigns Found</td></tr>
  <?php endif; ?>
</tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- Modal -->
<div class="modal fade" id="campaignModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content flashy">
      <div class="modal-header">
        <h5 class="modal-title">Campaign Details</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="campaignDetails">
        <!-- Ajax data will load here -->
      </div>
    </div>
  </div>
</div>

<!-- Floating Logout -->
<a href="/logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap4.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script>
  $(document).ready(function() {
    // ✅ Initialize DataTable with newest first
    $('#campaignTable').DataTable({
      "order": [[0, "desc"]],
      language: {
        emptyTable: "No reports yet – run a campaign first ✨"
      }
    });

    // Eye button click
    $(document).on("click", ".view-details", function() {
      var campaignId = $(this).data("id");
      $.ajax({
        url: "get_campaign_details.php",
        type: "POST",
        data: { id: campaignId },
        success: function(response) {
          $("#campaignDetails").html(response);
          $("#campaignModal").modal("show");
        }
      });
    });
  });
</script>
</body>
</html>