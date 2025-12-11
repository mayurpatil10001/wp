<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
   header("Location: /dashboard.php");
   exit;
}

include(__DIR__ . "/../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php");

$userName = $_SESSION['user_logged_in'];

// ✅ EXACT SAME LOGIC AS user_credits.php
$sql = "SELECT id, user_name, campaign_name, number_count, created_at, campaign_report, done_report
        FROM campaigns
        WHERE TRIM(user_name) = ?
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $userName);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Bulk WhatsApp | My Campaigns</title>

<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.5/css/dataTables.bootstrap4.min.css" rel="stylesheet">

<style>
:root{
  --sidebar-w: 260px;
  --maroon-top: #5b0f0f;
  --maroon-mid: #7a1c1c;
  --maroon-bot: #4a0c0c;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
}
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
.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }
.sidebar { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04); }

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
.content {
  margin-left: var(--sidebar-w) !important;
  padding: 95px 30px 40px !important;
  width: calc(100% - var(--sidebar-w)) !important;
  min-height: 100vh !important;
  flex: 1;
}
.card {
  background: var(--beige-base) !important;
  border: 2px solid var(--beige-border) !important;
  border-radius: 20px !important;
  box-shadow: 0 10px 30px rgba(80,50,30,0.25) !important;
  overflow: hidden !important;
  transition: all 0.3s cubic-bezier(0.2, 0.9, 0.3, 1) !important;
}
.card:hover {
  transform: translateY(-5px) !important;
  box-shadow: 0 15px 40px rgba(80,50,30,0.35) !important;
}
.card-header {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  font-weight: 800 !important;
  font-size: 20px !important;
  padding: 18px 25px !important;
  border-bottom: none !important;
  border-radius: 20px 20px 0 0 !important;
  letter-spacing: 0.5px;
  text-transform: uppercase;
}
.card-header i {
  margin-right: 10px;
  font-size: 22px;
}
.card-body {
  padding: 30px 25px !important;
  background: var(--beige-base) !important;
}
.table-responsive {
  border-radius: 15px;
  overflow: hidden;
  box-shadow: inset 0 2px 10px rgba(0,0,0,0.05);
}
#campaignTable {
  margin: 0 !important;
  border-collapse: separate !important;
  border-spacing: 0 !important;
  width: 100% !important;
}
#campaignTable thead {
  background: linear-gradient(135deg, var(--maroon-bot), var(--maroon-mid)) !important;
  color: #fff !important;
}
#campaignTable thead th {
  padding: 16px 12px !important;
  font-weight: 800 !important;
  font-size: 14px !important;
  text-transform: uppercase !important;
  letter-spacing: 0.5px !important;
  border: none !important;
  text-align: center !important;
  vertical-align: middle !important;
}
#campaignTable thead th:first-child { border-top-left-radius: 10px; }
#campaignTable thead th:last-child  { border-top-right-radius: 10px; }
#campaignTable tbody tr {
  background: #fff !important;
  transition: all 0.25s ease !important;
  border-bottom: 1px solid var(--beige-border) !important;
}
#campaignTable tbody tr:hover {
  background: linear-gradient(90deg, #fff8f0, #ffeee0) !important;
  transform: scale(1.01) !important;
  box-shadow: 0 3px 12px rgba(122, 28, 28, 0.15) !important;
}
#campaignTable tbody td {
  padding: 14px 12px !important;
  font-size: 14px !important;
  color: var(--beige-text) !important;
  font-weight: 600 !important;
  border: none !important;
  text-align: center !important;
  vertical-align: middle !important;
}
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
.badge-pending {
  background: #ffc107 !important;
  color: #000 !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
}
.badge-process {
  background: #17a2b8 !important;
  color: #fff !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
}
.badge-completed {
  background: #28a745 !important;
  color: #fff !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
}
.badge-warning-custom {
  background: #d4a59a !important;
  color: #3e2f25 !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 13px !important;
}
.download-btn {
  display: inline-block !important;
  background: linear-gradient(135deg, #d4a574, #c49060) !important;
  color: #fff !important;
  padding: 8px 18px !important;
  border-radius: 10px !important;
  text-decoration: none !important;
  font-size: 13px !important;
  font-weight: 800 !important;
  transition: all 0.3s ease !important;
  border: 2px solid transparent !important;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  box-shadow: 0 4px 12px rgba(180, 133, 96, 0.4) !important;
  text-shadow: 0 1px 2px rgba(0,0,0,0.2) !important;
}
.download-btn:hover {
  background: linear-gradient(135deg, #b8895f, #a67549) !important;
  color: #fff !important;
  transform: translateY(-3px) scale(1.05) !important;
  box-shadow: 0 8px 20px rgba(180, 133, 96, 0.5) !important;
  border-color: rgba(255,255,255,0.3) !important;
  text-decoration: none !important;
}
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter,
.dataTables_wrapper .dataTables_info,
.dataTables_wrapper .dataTables_paginate {
  color: var(--beige-text) !important;
  font-weight: 600 !important;
  margin: 15px 0 !important;
}
.dataTables_wrapper .dataTables_filter input {
  border: 2px solid var(--beige-border) !important;
  border-radius: 10px !important;
  padding: 8px 15px !important;
  margin-left: 10px !important;
  background: #fff !important;
  color: var(--beige-text) !important;
  font-weight: 600 !important;
  transition: all 0.3s !important;
}
.dataTables_wrapper .dataTables_filter input:focus {
  outline: none !important;
  border-color: var(--maroon-mid) !important;
  box-shadow: 0 0 0 0.2rem rgba(122, 28, 28, 0.15) !important;
}
.dataTables_wrapper .dataTables_length select {
  border: 2px solid var(--beige-border) !important;
  border-radius: 10px !important;
  padding: 6px 30px 6px 12px !important;
  margin: 0 10px !important;
  background: #fff !important;
  color: var(--beige-text) !important;
  font-weight: 600 !important;
  transition: all 0.3s !important;
}
.dataTables_wrapper .dataTables_length select:focus {
  outline: none !important;
  border-color: var(--maroon-mid) !important;
  box-shadow: 0 0 0 0.2rem rgba(122, 28, 28, 0.15) !important;
}
.dataTables_wrapper .dataTables_paginate .paginate_button {
  border: 2px solid var(--beige-border) !important;
  background: #fff !important;
  color: var(--maroon-mid) !important;
  font-weight: 700 !important;
  border-radius: 8px !important;
  padding: 6px 12px !important;
  margin: 0 3px !important;
  transition: all 0.3s !important;
}
.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
  background: var(--maroon-mid) !important;
  color: #fff !important;
  border-color: var(--maroon-mid) !important;
  transform: translateY(-2px) !important;
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.3) !important;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.current {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color: #fff !important;
  border-color: var(--maroon-mid) !important;
  box-shadow: 0 4px 12px rgba(122, 28, 28, 0.4) !important;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
  opacity: 0.4 !important;
  cursor: not-allowed !important;
}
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
  transform: none !important;
}
.logout-float:hover {
  transform: translateY(-5px) scale(1.1) !important;
  box-shadow: 0 12px 30px rgba(122, 28, 28, 0.7) !important;
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  color: #fff !important;
}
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
  border-radius: 0 0 20px 20px !important;
}
@keyframes fadeInScale {
  0% { transform: scale(0.7); opacity: 0; }
  100% { transform: scale(1); opacity: 1; }
}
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
  .card-body {
    padding: 20px 15px !important;
  }
  #campaignTable {
    font-size: 12px !important;
  }
  #campaignTable thead th,
  #campaignTable tbody td {
    padding: 10px 8px !important;
  }
}
@media (max-width: 576px){
  .download-btn {
    padding: 6px 12px !important;
    font-size: 11px !important;
  }
}
</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle"><img src="/bulkwhatsappnew.jpg" alt="Logo"></div>
  <ul>
    <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="user_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="campaign_report.php" class="active"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="user_credits.php"><i class="fas fa-credit-card"></i> Credits</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span></div>

<div class="content">
  <div class="card">
    <div class="card-header"><i class="fas fa-chart-line"></i> My Campaign Reports</div>
    <div class="card-body">
      <div class="table-responsive">
        <table id="campaignTable" class="table table-striped table-bordered">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Campaign Name</th>
                    <th>Number Count</th>
                    <th>Campaign Submit</th>
                    <th>Status</th>
                    <th>Report</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?= htmlspecialchars($row['id']) ?>
                                <button class="btn btn-sm btn-outline-primary view-details" 
                                        data-id="<?= $row['id'] ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </td>
                            <td><?= htmlspecialchars($row['user_name']) ?></td>
                            <td><?= htmlspecialchars($row['campaign_name']) ?></td>
                            <td><?= htmlspecialchars($row['number_count']) ?></td>
                            <td><?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></td>
                            <td>
                                <?php 
                                $status = $row['campaign_report'];
                                if ($status == 'Run') {
                                    echo '<span class="badge-pending">Pending</span>';
                                } elseif ($status == 'Process') {
                                    echo '<span class="badge-process">Process</span>';
                                } elseif ($status == 'Done') {
                                    echo '<span class="badge-completed">Completed</span>';
                                } else {
                                    echo '<span class="badge-warning-custom">' . htmlspecialchars($status) . '</span>';
                                }
                                ?>
                            </td>
                            <td>
                                <?php if (!empty($row['done_report']) && $row['done_report'] != '-' && $row['campaign_report'] == 'Done'): ?>
                                    <a href="download.php?file=<?= urlencode($row['done_report']) ?>&type=csv" 
                                       class="download-btn">
                                        <i class="fas fa-download"></i> Download
                                    </a>
                                <?php else: ?>
                                    <span class="badge-warning-custom">Not Available</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="campaignModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Campaign Details</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="campaignDetails"></div>
    </div>
  </div>
</div>

<a href="../logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.5/js/dataTables.bootstrap4.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
$(document).ready(function() {
  // ✅ Check if table has data before initializing DataTable
  var tableRows = $('#campaignTable tbody tr').length;
  
  if(tableRows > 0) {
    $('#campaignTable').DataTable({ 
      order: [[0, "desc"]],
      pageLength: 25,
      lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
      retrieve: true,
      destroy: true,
      language: { 
        emptyTable: "No reports yet – submit a campaign first ✨" 
      } 
    });
  } else {
    // Show empty message without DataTable
    $('#campaignTable tbody').html('<tr><td colspan="7" style="text-align:center; padding:30px; color:#7a1c1c; font-weight:700;">📭 No campaigns found. Submit your first campaign!</td></tr>');
  }

  // Eye button handler
  $(document).on("click", ".view-details", function() {
    var campaignId = $(this).data("id");
    $.ajax({
      url: "get_user_campaign_details.php",
      type: "POST",
      data: { id: campaignId },
      success: function(response) {
        $("#campaignDetails").html(response);
        $("#campaignModal").modal("show");
      },
      error: function() {
        $("#campaignDetails").html("<p style='text-align:center; padding:30px;'>❌ Failed to load campaign details</p>");
        $("#campaignModal").modal("show");
      }
    });
  });
});
</script>

</body>
</html>