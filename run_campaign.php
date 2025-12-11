<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
   header("Location: /dashboard.php");
    exit;
}
include(__DIR__ . "/connection/connection.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bulk WhatsApp | Run Campaign</title>

<!-- Bootstrap + FontAwesome -->
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

<!-- Custom CSS -->
<style>
/* =========================
   MAROON THEME FOR RUN CAMPAIGN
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

/* ================= CONTENT AREA ================= */
.content {
  margin-left: 260px;
  padding: 80px 30px 30px;
  flex: 1;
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

/* ================= BUTTONS - MAROON THEME ================= */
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

/* ================= STATUS DROPDOWN - MAROON THEME ================= */
.select-wrapper {
  position: relative;
  display: inline-block;
  min-width: 140px;
}

.campaignReport {
  width: 100%;
  padding: 8px 35px 8px 12px;
  font-size: 14px;
  font-weight: 600;
  border: 2px solid #b56a6a;
  border-radius: 8px;
  background: #f3e5d8;
  cursor: pointer;
  transition: all 0.3s ease;
  appearance: none;
  -webkit-appearance: none;
  -moz-appearance: none;
  outline: none;
}

.campaignReport:hover {
  border-color: #7a1c1c;
  box-shadow: 0 2px 8px rgba(122, 28, 28, 0.2);
}

.campaignReport:focus {
  border-color: #7a1c1c;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

/* Custom dropdown arrow */
.select-wrapper::after {
  content: '\f078';
  font-family: 'Font Awesome 6 Free';
  font-weight: 900;
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  pointer-events: none;
  font-size: 12px;
  color: #5a1a1a;
  transition: transform 0.3s ease;
}

.select-wrapper:hover::after {
  color: #7a1c1c;
}

/* Status-specific colors (inline styles will override these) */
.campaignReport[value="Pending"] {
  background-color: #ffe5e5;
  color: #d32f2f;
  border-color: #ff6b6b;
}

.campaignReport[value="Process"] {
  background-color: #fff9e5;
  color: #f57c00;
  border-color: #ffd93d;
}

/* DataTables Filter */
.dataTables_filter {
  position: relative;
  z-index: 10;
}

.dataTables_filter label {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  font-weight: 500;
  color: #3e2f25;
}

.dataTables_filter input {
  width: 150px;
  height: 28px;
  padding: 3px 6px;
  font-size: 14px;
  border: 2px solid #b56a6a;
  border-radius: 6px;
  transition: all 0.3s;
}

.dataTables_filter input:focus {
  border-color: #7a1c1c;
  outline: none;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

/* View Media Button */
.viewMedia {
  font-size: 14px;
  padding: 8px 12px;
  white-space: nowrap;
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


/* Card Styling */
.card {
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(90, 26, 26, 0.15);
  border: none;
  background: #fff;
}

.card-header {
  background: linear-gradient(135deg, #7a1c1c 0%, #4a0c0c 100%);
  color: #fff;
  font-weight: 600;
  border-radius: 12px 12px 0 0 !important;
  padding: 12px 20px;
}

/* Table Styling */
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
  background: #7a1c1c;
  color: #fff;
  border-color: #5b0f0f;
}

/* Form Controls */
.form-control {
  border: 2px solid #b56a6a;
  border-radius: 8px;
  transition: all 0.3s;
}

.form-control:focus {
  border-color: #7a1c1c;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}
</style>
</head>
<body>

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

<div class="ticker">
<span>ðŸš¨ WhatsApp Campaign Time: Monâ€“Sat, 10:00 AM â€“ 7:00 PM â€¢ Please plan accordingly âœ…</span>
</div>

<a href="/logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<div class="content">
<div class="container-fluid">
<h1>ðŸš€ Run Campaign Page</h1>

<form method="post" enctype="multipart/form-data" class="mb-4">
<div class="row">
<div class="col">
<label>Start Date</label>
<input type="date" class="form-control" name="start_date">
</div>
<div class="col">
<label>End Date</label>
<input type="date" class="form-control" name="end_date">
</div>
<div class="col d-flex align-items-end">
<button type="submit" class="btn btn-primary">Submit</button>
</div>
</div>
</form>

<div class="card">
<div class="card-header">Run Campaign</div>
<div class="card-body">
<table id="campaignTable" class="table table-bordered table-striped">

<thead>
<tr>
    <th>ID</th>
    <th>User Name</th>
    <th>Campaign Name</th>
    <th>Total Number</th>
    <th>Campaign Submit</th>
    <th>Media</th>
    <th>Action</th>
</tr>
</thead>

<tbody id="myTable">
<?php
// âœ… ORDER BY id DESC - newest first
// ✅ Simple query - sirf wa_user se join karo
$query = "SELECT c.id, c.user_name, c.campaign_name, c.number_count, c.created_at, 
          c.media_files, c.campaign_report,
          COALESCE(u.user_username, c.user_name) AS display_name
          FROM campaigns c
          LEFT JOIN wa_user u ON c.user_name = u.user_id
          WHERE c.campaign_report = 'Pending'
          ORDER BY c.id DESC";

$result = $conn->query($query);

while($row = $result->fetch_assoc()){
    echo "<tr>";
    echo "<td>".$row['id']."</td>";
    
    // ✅ display_name use karo
    echo "<td>".htmlspecialchars($row['display_name'])."</td>";
    
    echo "<td>".htmlspecialchars($row['campaign_name'])."</td>";
    echo "<td>".$row['number_count']."</td>";
    echo "<td>".$row['created_at']."</td>";

    echo "<td>
            <button class='btn btn-sm btn-info viewMedia' data-id='".$row['id']."'>
                <i class='fas fa-folder-open'></i> Media Files
            </button>
          </td>";

    echo "<td>
            <div class='select-wrapper'>
                <select class='campaignReport' data-id='".$row['id']."'>
                    <option value='Pending' ".($row['campaign_report']=='Pending'?'selected':'').">Pending</option>
                    <option value='Process' ".($row['campaign_report']=='Process'?'selected':'').">Process</option>
                </select>
            </div>
          </td>";
    echo "</tr>";
}

$conn->close();
?>
</tbody>
</table>
</div>
</div>

<div id="mediaModal" class="modal fade">
  <div class="modal-dialog modal-lg">
    <div class="modal-content" id="media-modal-content" style="border-radius:15px; overflow:hidden; padding:20px;">
    </div>
  </div>
</div>

</div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function(){
// âœ… DataTable with ORDER BY ID DESC (newest first)
var table = $('#campaignTable').DataTable({
    "pageLength": 10,
    "lengthMenu": [10, 25, 50, 100],
    "order": [[0, "desc"]], // âœ… ID column descending
    "language": {
        "search": "Search ",
        "zeroRecords": "No results found ðŸ‘€"
    }
});

$.fn.dataTable.ext.search.push(
    function(settings, data, dataIndex) {
        var searchValue = $('.dataTables_filter input').val().trim();
        var idValue = data[0];
        if(searchValue === "") return true;
        return idValue === searchValue;
    }
);

$('.dataTables_filter input').on('keyup change', function() {
    table.draw();
});

function updateDropdownColor(dropdown){
    var value = dropdown.val();
    if(value === "Pending"){
        dropdown.css({"background-color": "#ff4d4d", "color":"white"});
    } else if(value === "Process"){
        dropdown.css({"background-color": "#ffeb3b", "color":"black"});
    } else {
        dropdown.css({"background-color": "", "color": ""});
    }
}

$('.campaignReport').each(function(){
    updateDropdownColor($(this));
});

$(document).on('change', '.campaignReport', function(){
    var reportValue = $(this).val();
    var campaignId = $(this).data('id');
    var row = $(this).closest('tr');

    $.ajax({
        url: 'update_campaign_report.php',
        type: 'POST',
        data: { campaign_id: campaignId, campaign_report: reportValue },
        success: function(response){
            alert(response);
            if(reportValue === 'Process'){
                $('#campaignTable').DataTable().row(row).remove().draw(false);
            }
        },
        error: function(xhr){
            console.log("AJAX Error:", xhr.responseText);
        }
    });
});

// âœ… Media Modal with Quick Actions
$(document).on("click", ".viewMedia", function(){
    var campaignId = $(this).data("id");
    $.ajax({
        url: "get_campaign_details.php",
        type: "POST",
        data: { id: campaignId },
        success: function(res){
            $("#media-modal-content").html(res);
            $("#mediaModal").modal("show");
        }
    });
});

$('form.mb-4').submit(function(e){
    e.preventDefault();
    var start_date = $(this).find('input[name="start_date"]').val();
    var end_date = $(this).find('input[name="end_date"]').val();

    $.ajax({
        url: 'filter_campaigns.php',
        type: 'POST',
        data: { start_date: start_date, end_date: end_date },
        success: function(response){
            table.destroy();
            $('#myTable').html(response);
            table = $('#campaignTable').DataTable({
                "pageLength": 10,
                "lengthMenu": [10, 25, 50, 100],
                "order": [[0, "desc"]] // âœ… Keep newest first after filter
            });
        }
    });
});

});
</script>

</body>
</html>