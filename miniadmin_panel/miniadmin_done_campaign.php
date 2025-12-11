<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// 🛡️ Security Check for Miniadmin
if(!isset($_SESSION['user_logged_in'])){
    header("Location: /user_login.html");
    exit;
}

$is_miniadmin = false;
if(isset($_SESSION['user_parent_id']) && $_SESSION['user_parent_id'] == 3){
    $is_miniadmin = true;
}
if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2){
    $is_miniadmin = true;
}

if(!$is_miniadmin){
    die("❌ Access Denied! You are not a Miniadmin.");
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_logged_in'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk WhatsApp | Campaign Done</title>

<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css" rel="stylesheet">

<style>
:root {
  --maroon-1: #2f0404;
  --maroon-2: #3a0505;
  --maroon-3: #0a0000;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
}

* { box-sizing: border-box; }

body {
  background: linear-gradient(135deg, #b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
  font-family: "Segoe UI", sans-serif;
  margin: 0;
  padding: 0;
  display: flex;
}

.sidebar {
  width: 260px !important;
  background: linear-gradient(180deg, #5b0f0f 0%, #7a1c1c 40%, #4a0c0c 100%) !important;
  color: #fff !important;
  position: fixed !important;
  top: 0 !important;
  left: 0 !important;
  height: 100vh !important;
  padding-top: 20px !important;
  overflow-y: auto !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  z-index: 100 !important;
}

.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }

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
  border-radius: 50% !important;
}

.sidebar ul {
  list-style: none !important;
  padding: 0 !important;
  margin: 0 12px !important;
}

.sidebar ul li { margin: 8px 0 !important; }

.sidebar ul li a {
  color: #fff !important;
  text-decoration: none !important;
  display: block !important;
  padding: 12px 16px !important;
  transition: all 0.18s ease !important;
  border-radius: 10px !important;
  font-weight: 600 !important;
}

.sidebar ul li a:hover,
.sidebar ul li a.active {
  background: rgba(255,255,255,0.1) !important;
  transform: translateX(6px) !important;
}

.user-info-badge {
  background: rgba(255,255,255,0.1);
  padding: 10px 15px;
  border-radius: 8px;
  margin: 10px 20px;
  font-size: 14px;
}

.ticker {
  position: fixed !important;
  top: 0 !important;
  left: 260px !important;
  width: calc(100% - 260px) !important;
  height: 60px !important;
  line-height: 60px !important;
  background: linear-gradient(90deg, #4a0c0c 0%, #7a1c1c 50%, #5b0f0f 100%) !important;
  color: #fff !important;
  font-weight: 700 !important;
  overflow: hidden !important;
  white-space: nowrap !important;
  padding: 0 20px !important;
  font-size: 20px !important;
  z-index: 999 !important;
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

.content {
  margin-left: 260px;
  padding: 80px 30px 30px;
  flex: 1;
  position: relative;
  z-index: 1;
}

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
}

.btn-primary {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
  transition: all 0.3s !important;
}

.btn-primary:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #5b0f0f 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
}

.btn-info {
  background: #d4a59a !important;
  border: none !important;
  color: #3e2f25 !important;
  font-weight: 600 !important;
}

.btn-info:hover {
  background: #b56a6a !important;
  color: #fff !important;
}

.btn-success {
  background: linear-gradient(135deg, #5b8b5b 0%, #3d6b3d 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
  text-decoration: none !important;
  display: inline-block !important;
}

.btn-success:hover {
  background: linear-gradient(135deg, #6fa86f 0%, #4d7b4d 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(61, 107, 61, 0.4);
  color: #fff !important;
  text-decoration: none !important;
}

.mb-4 { margin-bottom: 1.5rem !important; }

.row {
  display: flex;
  flex-wrap: wrap;
  margin-right: -15px;
  margin-left: -15px;
}

.col {
  flex: 1;
  padding-right: 15px;
  padding-left: 15px;
}

.col label {
  display: block;
  font-weight: 600;
  color: #fff;
  margin-bottom: 8px;
  text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
}

.d-flex { display: flex !important; }
.align-items-end { align-items: flex-end !important; }

.form-control {
  border: 2px solid #b56a6a;
  border-radius: 8px;
  transition: all 0.3s;
  padding: 8px 12px;
  font-size: 14px;
  background: #fff;
}

.form-control:focus {
  border-color: #7a1c1c;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
  outline: none;
}

.card {
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(90, 26, 26, 0.15);
  border: none;
  background: #fff;
  position: relative;
  z-index: 1;
}

.card-body { padding: 20px; }

table {
  width: 100%;
  border-collapse: collapse;
  background: #fff;
  box-shadow: 0 4px 12px rgba(0,0,0,0.1);
  border-radius: 8px;
  overflow: hidden;
}

table th,
table td {
  padding: 12px 15px;
  border-bottom: 1px solid #e2d3c2;
  text-align: left;
}

table th {
  background: #7a1c1c !important;
  color: #fff !important;
  font-weight: 600 !important;
  border-color: #5b0f0f !important;
}

table tr:hover {
  background: rgba(243, 229, 216, 0.3);
}

.table-striped tbody tr:nth-of-type(odd) {
  background-color: rgba(243, 229, 216, 0.2);
}

.table-bordered {
  border: 1px solid #e2d3c2;
}

.table-bordered th,
.table-bordered td {
  border: 1px solid #e2d3c2;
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
  max-width: 800px !important;
  margin: 1.75rem auto !important;
  position: relative !important;
}

.modal-content {
  border-radius: 15px !important;
  box-shadow: 0 10px 40px rgba(0,0,0,0.3) !important;
  max-height: 85vh !important;
  overflow: hidden !important;
  border: none;
  position: relative !important;
  z-index: 10052 !important;
}

.modal-header {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  color: white !important;
  border-radius: 15px 15px 0 0 !important;
  padding: 12px 20px !important;
  border-bottom: none;
}

.modal-title {
  font-weight: 600 !important;
  font-size: 16px !important;
}

.modal-header .close {
  color: white !important;
  opacity: 1 !important;
  font-size: 24px !important;
  text-shadow: none;
}

.modal-header .close:hover {
  opacity: 0.8 !important;
}

.modal-body {
  padding: 20px !important;
  max-height: calc(85vh - 60px) !important;
  overflow-y: auto !important;
}

h1 {
  color: #fff;
  text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
  margin-bottom: 25px;
  font-weight: 700;
}

.viewMediaDone {
  font-size: 14px;
  padding: 6px 12px;
  white-space: nowrap;
}
</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle">
    <img src="../bulkwhatsappnew.jpg" alt="Logo">
  </div>
  <div class="user-info-badge">
    👤 <strong><?php echo htmlspecialchars($user_name); ?></strong><br>
    <small>Miniadmin Panel</small>
  </div>
  <ul>
    <li><a href="miniadmin_run_campaign.php"><i class="fas fa-home"></i> Run Campaign</a></li>
    <li><a href="miniadmin_process_campaign.php"><i class="fas fa-bullhorn"></i> Process Campaign</a></li>
    <li><a href="miniadmin_done_campaign.php" class="active"><i class="fas fa-check-circle"></i> Done Campaign</a></li>
  </ul>
</div>

<div class="ticker">
  <span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span>
</div>

<a href="../logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<div class="content">
<h1>✅ Completed Campaigns</h1>

<form method="post" enctype="multipart/form-data" class="mb-4">
  <div class="row">
    <div class="col">
      <label>Start Date</label>
      <input type="date" class="form-control" name="start_date" value="<?php echo isset($_POST['start_date']) ? $_POST['start_date'] : ''; ?>">
    </div>
    <div class="col">
      <label>End Date</label>
      <input type="date" class="form-control" name="end_date" value="<?php echo isset($_POST['end_date']) ? $_POST['end_date'] : ''; ?>">
    </div>
    <div class="col">
      <label>Search</label>
      <input type="text" id="searchBox" class="form-control" placeholder="Search campaigns...">
    </div>
    <div class="col d-flex align-items-end">
      <button type="submit" class="btn btn-primary">Submit</button>
    </div>
  </div>
</form>

<div class="card">
<div class="card-body">
<table id="doneCampaignTable" class="table table-bordered table-striped">
  <thead>
    <tr>
      <th>ID</th>
      <th>Name</th>
      <th>Campaign Name</th>
      <th>Number</th>
      <th>Media Files</th>
      <th>Report Status</th>
      <th>Done Report</th>
      <th>Campaign Done By</th>
      <th>Campaign Submit</th>
    </tr>
  </thead>
  <tbody>
  <?php
$sql = "SELECT id, user_name, campaign_name, number_count, created_at, campaign_report, done_report,
        media_files, COALESCE(campaign_done_by,'Mini Admin') AS campaign_done_by,
        COALESCE(campaign_submit,'-') AS campaign_submit
        FROM campaigns
        WHERE campaign_report='Done'";

if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
    $start = $_POST['start_date'];
    $end   = $_POST['end_date'];
    $sql  .= " AND DATE(created_at) BETWEEN '$start' AND '$end'";
}

$sql .= " ORDER BY id DESC";

$result = $conn->query($sql);

if($result && $result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        echo "<tr>";
        echo "<td>".$row['id']."</td>";
        echo "<td>".htmlspecialchars($row['user_name'])."</td>";
        echo "<td>".htmlspecialchars($row['campaign_name'])."</td>";
        echo "<td>".$row['number_count']."</td>";

        // Media Files Button
        echo "<td style='text-align:center;'>";
        if(!empty($row['media_files'])){
            echo "<button class='btn btn-sm btn-info viewMediaDone' data-id='".$row['id']."'>
                    <i class='fas fa-folder-open'></i> Files
                  </button>";
        } else {
            echo "-";
        }
        echo "</td>";

        echo "<td><span class='badge badge-success'>".$row['campaign_report']."</span></td>";

        // ✅ Done Report Download - Using download.php handler
        echo "<td style='text-align:center;'>";
        if(!empty($row['done_report']) && $row['done_report'] != "-"){
            echo "<a href='download.php?file=".urlencode($row['done_report'])."' class='btn btn-sm btn-success'>
                    <i class='fas fa-download'></i> Download
                  </a>";
        } else {
            echo "-";
        }
        echo "</td>";

        echo "<td>".$row['campaign_done_by']."</td>";
        echo "<td>".$row['campaign_submit']."</td>";
        echo "</tr>";
    }
} else {
    echo "<tr><td colspan='9' style='text-align:center;'>🚫 No completed campaigns yet</td></tr>";
}
$conn->close();
?>
  </tbody>
</table>
</div>
</div>
</div>

<!-- Modal -->
<div class="modal fade" id="mediaModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">📂 Campaign Media Files</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="media-modal-content"></div>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function(){
    var doneTable = $('#doneCampaignTable').DataTable({
        "pageLength":10,
        "lengthMenu":[10,25,50,100],
        "order": [[0, "desc"]]
    });

    $('#searchBox').on('keyup', function(){
        doneTable.search(this.value).draw();
    });

    // ✅ Media Modal - Try multiple paths
    $(document).on("click", ".viewMediaDone", function(e){
        e.preventDefault();
        var campaignId = $(this).data("id");
        
        $("#media-modal-content").html('<div style="text-align:center; padding:40px;"><i class="fas fa-spinner fa-spin fa-3x" style="color:#7a1c1c;"></i><p style="margin-top:20px;">Loading...</p></div>');
        $("#mediaModal").modal('show');
        
        // Try current folder first, then admin panel
        var paths = [
            "get_campaign_details.php",
            "../admin_panel/get_campaign_details.php"
        ];
        
        function tryPath(index) {
            if(index >= paths.length) {
                $("#media-modal-content").html('<div style="text-align:center; padding:40px;"><h5 style="color:#d32f2f;"><i class="fas fa-exclamation-triangle"></i> Failed to load</h5><p>get_campaign_details.php not found</p></div>');
                return;
            }
            
            $.ajax({
                url: paths[index],
                type: "POST",
                data: {id: campaignId},
                success: function(res){
                    if(res && res.trim() !== "") {
                        $("#media-modal-content").html(res);
                    } else {
                        tryPath(index + 1);
                    }
                },
                error: function(){
                    tryPath(index + 1);
                }
            });
        }
        
        tryPath(0);
    });

    $('#mediaModal').on('hidden.bs.modal', function () {
        $("#media-modal-content").empty();
    });
});
</script>

</body>
</html>