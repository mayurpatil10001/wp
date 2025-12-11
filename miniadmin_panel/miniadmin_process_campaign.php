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

// ✅ Complete Campaign Handler
if(isset($_POST['complete_campaign_id'])){
    $campaign_id = $_POST['complete_campaign_id'];
    $csv_file_name = isset($_POST['csv_file_name']) ? $_POST['csv_file_name'] : '';
    $submit_time = date("Y-m-d H:i:s");

    // Get campaign's user_name and fetch actual username
    $get_user_sql = "SELECT c.user_name, u.user_username 
                     FROM campaigns c
                     LEFT JOIN wa_user u ON c.user_name = u.user_id
                     WHERE c.id=?";
    $get_stmt = $conn->prepare($get_user_sql);
    $get_stmt->bind_param("i", $campaign_id);
    $get_stmt->execute();
    $result = $get_stmt->get_result();
    $campaign_data = $result->fetch_assoc();
    
    $campaign_username = $campaign_data['user_username'] ? $campaign_data['user_username'] : $campaign_data['user_name'];
    $get_stmt->close();

    // Update with actual username
    $update_sql = "UPDATE campaigns 
                   SET campaign_report='Done', 
                       campaign_done_by=?, 
                       campaign_run_by=?,
                       campaign_submit=?,
                       done_report=?
                   WHERE id=?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssssi", $campaign_username, $campaign_username, $submit_time, $csv_file_name, $campaign_id);
    
    if($stmt->execute()){
        echo "success";
    } else {
        echo "error: " . $stmt->error;
    }
    $stmt->close();
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk WhatsApp | Process Campaign</title>

<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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

.sidebar ul li a:hover {
  background: rgba(255,255,255,0.04) !important;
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
  background: linear-gradient(135deg, #7a1c1c 0%, #5b0f0f 100%) !important;
  border: none !important;
  color: #fff !important;
  font-weight: 600 !important;
}

.btn-success:hover {
  background: linear-gradient(135deg, #9e4f4f 0%, #7a1c1c 100%) !important;
  transform: translateY(-2px);
  box-shadow: 0 4px 10px rgba(122, 28, 28, 0.4);
}

.refund-actions {
  display: flex;
  align-items: center;
  gap: 5px;
}

.refund-actions input[type=number] {
  width: 70px;
  height: 30px;
  padding: 2px 4px;
  font-size: 14px;
  border: 2px solid #b56a6a;
  border-radius: 6px;
  transition: all 0.3s;
}

.refund-actions input[type=number]:focus {
  border-color: #7a1c1c;
  outline: none;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

.refund-actions input[type=file] {
  width: 120px;
  height: 30px;
  padding: 2px;
  font-size: 12px;
  border: 2px solid #b56a6a;
  border-radius: 6px;
  background: #f3e5d8;
  cursor: pointer;
}

.refund-actions button {
  font-size: 13px;
  padding: 4px 6px;
}

table#processTable td:nth-child(5) {
  text-align: center;
  vertical-align: middle;
}

.viewMedia {
  font-size: 14px;
  padding: 8px 12px;
  white-space: nowrap;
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
  color: #fff !important;
}

.modal-header .close {
  color: #fff !important;
  font-size: 1.5rem !important;
  opacity: 1 !important;
  transition: 0.3s !important;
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

.card {
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(90, 26, 26, 0.15);
  border: none;
  background: #fff;
  position: relative;
  z-index: 1;
}

.card-header {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%) !important;
  color: #fff !important;
  font-weight: 600 !important;
  border-radius: 12px 12px 0 0 !important;
  padding: 12px 20px !important;
}

.table-striped tbody tr:nth-of-type(odd) {
  background-color: rgba(243, 229, 216, 0.3);
}

.table-bordered {
  border: 1px solid #e2d3c2;
}

.table-bordered th,
.table-bordered td {
  border: 1px solid #e2d3c2;
}

thead.thead-dark th {
  background: #7a1c1c !important;
  color: #fff !important;
  border-color: #5b0f0f !important;
}

.form-control {
  border: 2px solid #b56a6a;
  border-radius: 8px;
  transition: all 0.3s;
}

.form-control:focus {
  border-color: #7a1c1c;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
  outline: none;
}

.form-control-sm {
  border: 2px solid #b56a6a;
  border-radius: 6px;
}

h1 {
  color: #fff;
  text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
  margin-bottom: 25px;
  font-weight: 700;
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
<li><a href="miniadmin_done_campaign.php"><i class="fas fa-check-circle"></i> Done Campaign</a></li>
</ul>
</div>

<div class="ticker">
<span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span>
</div>

<a href="../logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<div class="content">
<div class="container-fluid">
<h1>⚡ Process Campaign Page</h1>

<div class="card">
<div class="card-header">Ongoing Campaigns</div>
<div class="card-body">
<table id="processTable" class="table table-bordered table-striped">
<thead>
<tr>
    <th>ID</th>
    <th>User Name</th>
    <th>Campaign Name</th>
    <th>Total Number</th>
    <th>Media Files</th>
    <th>Campaign Report Status</th>
    <th>Campaign Run By</th>
    <th>Campaign Submit</th>
</tr>
</thead>
<tbody>
<?php
$query = "SELECT c.id, c.user_name, c.campaign_name, c.number_count, c.created_at, 
          c.media_files, c.campaign_report,
          COALESCE(c.campaign_run_by, '-') AS campaign_run_by,
          COALESCE(u.user_username, c.user_name) AS display_name
          FROM campaigns c
          LEFT JOIN wa_user u ON c.user_name = u.user_id
          WHERE c.campaign_report='Process'
          ORDER BY c.id DESC";

$result = $conn->query($query);

while($row = $result->fetch_assoc()){
?>
<tr>
    <td><?php echo $row['id']; ?></td>
    <td><?php echo htmlspecialchars($row['display_name']); ?></td>
    <td><?php echo htmlspecialchars($row['campaign_name']); ?></td>
    <td><?php echo $row['number_count']; ?></td>

    <td>
        <button class='btn btn-sm btn-info viewMedia' data-id='<?php echo $row['id']; ?>'>
            <i class='fas fa-folder-open'></i> Media Files
        </button>
    </td>

    <td>
        <div class="refund-actions">
            <input type="number" class="form-control form-control-sm refundQty" placeholder="Qty" data-id="<?php echo $row['id']; ?>">

            <form class="csvUploadForm" data-id="<?php echo $row['id']; ?>" enctype="multipart/form-data" style="display:flex; gap:5px;">
                <input type="file" name="csv_file" accept=".csv" required>
                <button type="submit" class="btn btn-sm btn-primary">Upload</button>
            </form>
            
            <button class="btn btn-sm btn-success completeCampaign" data-id="<?php echo $row['id']; ?>">Complete</button>
        </div>
    </td>

    <td><?php echo htmlspecialchars($row['campaign_run_by']); ?></td>
    <td><?php echo $row['created_at']; ?></td>
</tr>
<?php
}
$conn->close();
?>
</tbody>
</table>
</div>
</div>

</div>
</div>

<div id="mediaModal" class="modal fade">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" id="media-modal-content"></div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function(){
    $('#processTable').DataTable({
        "pageLength":10,
        "lengthMenu":[10,25,50,100],
        "order": [[0, "desc"]]
    });

    $(document).on("click",".viewMedia",function(){
        var campaignId = $(this).data("id");
        $.ajax({
            url:"get_campaign_details.php",
            type:"POST",
            data:{id:campaignId},
            success:function(res){
                $("#media-modal-content").html(res);
                $("#mediaModal").modal("show");
            }
        });
    });

    $(document).on("submit", ".csvUploadForm", function(e){
        e.preventDefault();
        var form = $(this)[0]; 
        var formData = new FormData(form);
        var campaignId = $(this).data("id");
        formData.append("campaign_id", campaignId);

        $.ajax({
            url: "upload_campaign.php",  
            type: "POST",
            data: formData,
            contentType: false,
            processData: false,
            success: function(res){
                alert(res);
                if(res.includes("success")){
                    var fileName = res.split("|")[1];
                    $("button.completeCampaign[data-id='"+campaignId+"']").attr("data-file", fileName);
                }
            },
            error: function(){
                alert("Upload failed. Check console.");
            }
        });
    });

    $(document).on("click", ".completeCampaign", function(e){
        e.preventDefault();
        var row = $(this).closest("tr");
        var campaignId = $(this).data("id");
        var csvFile = $(this).attr("data-file");

        if(!csvFile){
            alert("Please upload CSV file first!");
            return;
        }

        $.ajax({
            url: 'miniadmin_process_campaign.php',
            type: 'POST',
            data: { 
                complete_campaign_id: campaignId,
                csv_file_name: csvFile 
            },
            success: function(res){
                if(res.trim() === "success"){
                    row.fadeOut(500, function(){ $(this).remove(); });
                    alert("Campaign marked as Done!");
                } else {
                    alert("Response: " + res);
                }
            },
            error: function(){
                alert("AJAX error. Check console.");
            }
        });
    });
});
</script>

</body>
</html>