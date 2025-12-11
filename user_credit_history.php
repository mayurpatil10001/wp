<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    // Not logged in — stop (you can redirect to login if desired)
    exit;
}
include(__DIR__ . "/connection/connection.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Bulk WhatsApp | User Credit History</title>

<!-- icons & css libs -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

<style>
/* ===========================
   USER_CREDIT_HISTORY.PHP � PERFECT MAROON THEME
   =========================== */

:root{
  --sidebar-w: 260px;
  --maroon-dark:#4a0c0c;
  --maroon-mid:#7a1c1c;
  --maroon-soft:#8b2f2f;
  --panel-bg:#7a2f2f;
  --table-head:#343a40;
  --badge-green:#28a745;
  --beige-border:#e2d3c2;
}

/* Reset */
*{box-sizing:border-box;margin:0;padding:0}
html,body{
  height:100%;
  font-family:"Segoe UI",Arial,sans-serif;
  background:linear-gradient(135deg,#b56a6a 0%,#9e4f4f 35%,#7a2f2f 70%,#5a1a1a 100%) !important;
}

/* ================= SIDEBAR ================= */
.sidebar{
  width:var(--sidebar-w) !important;
  position:fixed !important;
  top:0; left:0; 
  height:100vh;
  padding-top:20px;
  background: linear-gradient(180deg,var(--maroon-mid) 0%, var(--maroon-dark) 60%) !important;
  color:#fff !important;
  border-top-right-radius:25px;
  border-bottom-right-radius:25px;
  box-shadow:3px 0 22px rgba(0,0,0,0.5) !important;
  z-index:9999;
  overflow-y:auto;
}

/* Scrollbar */
.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }

/* Logo */
.logo-circle{ 
  width:140px; height:140px; 
  background:#fff; 
  margin:0 auto 18px; 
  border-radius:50%; 
  display:flex; 
  align-items:center; 
  justify-content:center; 
  box-shadow:0 6px 20px rgba(0,0,0,0.45); 
  overflow:hidden;
}
.logo-circle img{ width:100%; height:100%; object-fit:contain; }

/* Sidebar links */
.sidebar ul{ list-style:none; padding:0 12px; margin:0; }
.sidebar ul li{ margin:8px 0; }
.sidebar ul li a{ 
  color:#fff !important; 
  display:block; 
  padding:12px 16px; 
  text-decoration:none; 
  border-radius:10px; 
  font-weight:600; 
  transition:all .18s; 
}
.sidebar ul li a:hover{ 
  background: rgba(255,255,255,0.04) !important; 
  transform: translateX(6px); 
}
.sidebar ul li a.active{ 
  background: rgba(255,255,255,0.12) !important; 
  border-left:4px solid var(--beige-border); 
}
.sidebar ul li a i {
  margin-right:10px;
  width:20px;
}

/* ================= TICKER ================= */
.ticker{
  position:fixed; 
  top:0; 
  left:var(--sidebar-w);
  width:calc(100% - var(--sidebar-w)); 
  height:60px; 
  line-height:60px;
  background: linear-gradient(90deg,var(--maroon-dark),var(--maroon-mid));
  color:#fff; 
  font-weight:700; 
  font-size:20px; 
  padding:0 20px; 
  z-index:9000;
  white-space:nowrap; 
  overflow:hidden;
}
.ticker span{ 
  display:inline-block; 
  padding-left:100%; 
  animation:ticker 16s linear infinite; 
}
@keyframes ticker{ 
  0%{transform:translateX(0);} 
  100%{transform:translateX(-100%);} 
}

/* ================= CONTENT AREA ================= */
.content{ 
  margin-left:var(--sidebar-w); 
  padding:95px 30px 40px; 
  width:calc(100% - var(--sidebar-w)); 
  min-height:100vh; 
  background:transparent !important;
}

.container-fluid {
  background:transparent !important;
}

/* ================= CARD STYLING ================= */
.card {
  background: rgba(255,255,255,0.95) !important;
  border: none !important;
  border-radius: 15px !important;
  box-shadow: 0 8px 24px rgba(0,0,0,0.15) !important;
  overflow:hidden;
}

.card-header {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-dark)) !important;
  color: #fff !important;
  padding: 18px 25px !important;
  font-size:20px !important;
  font-weight:700 !important;
  border-bottom: none !important;
}

.card-body {
  background:#fff !important;
  padding: 25px !important;
}

/* ================= TABLE STYLING ================= */
.table-responsive {
  border-radius:10px;
  overflow:hidden;
}

table.dataTable {
  width:100% !important;
  margin:0 !important;
  border-collapse: separate;
  border-spacing: 0;
}

/* Table Header */
table.dataTable thead th {
  background: var(--table-head) !important;
  color:#fff !important;
  font-weight:700 !important;
  padding:14px 12px !important;
  text-align:center !important;
  border: none !important;
  font-size:15px !important;
}

table.dataTable thead th:first-child {
  border-top-left-radius: 8px;
}

table.dataTable thead th:last-child {
  border-top-right-radius: 8px;
}

/* Table Body */
table.dataTable tbody td {
  background: #fff !important;
  color:#333 !important;
  padding:14px 12px !important;
  text-align:center !important;
  border-bottom:1px solid var(--beige-border) !important;
  font-size:14px !important;
}

/* Alternating rows */
table.dataTable tbody tr:nth-child(even) td {
  background: rgba(243, 229, 216, 0.3) !important;
}

/* Hover effect */
table.dataTable tbody tr:hover td {
  background: rgba(181, 106, 106, 0.1) !important;
  transform: scale(1.005);
  box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

/* ================= DATATABLE CONTROLS ================= */
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter,
.dataTables_wrapper .dataTables_info,
.dataTables_wrapper .dataTables_paginate {
  color:#fff !important;
  margin:10px 0;
}

.dataTables_wrapper .dataTables_length label,
.dataTables_wrapper .dataTables_filter label {
  color:#fff !important;
  font-weight:600;
  font-size:15px;
}

.dataTables_wrapper .dataTables_length select {
  background:#fff;
  border:2px solid var(--beige-border);
  border-radius:8px;
  padding:8px 12px;
  margin:0 8px;
  color:#333;
  cursor:pointer;
}

.dataTables_wrapper .dataTables_filter input {
  background:#fff;
  border:2px solid var(--beige-border);
  border-radius:8px;
  padding:10px 15px;
  margin-left:10px;
  color:#333;
  min-width:300px;
  transition:all 0.3s;
}

.dataTables_wrapper .dataTables_filter input:focus {
  border-color:var(--maroon-mid);
  outline:none;
  box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

.dataTables_wrapper .dataTables_info {
  color:#fff !important;
  padding-top:12px;
  font-size:14px;
}

/* Pagination */
.dataTables_wrapper .dataTables_paginate {
  padding-top:12px;
}

.dataTables_wrapper .dataTables_paginate .paginate_button {
  background:rgba(255,255,255,0.1) !important;
  color:#fff !important;
  border:1px solid rgba(255,255,255,0.2) !important;
  border-radius:6px !important;
  padding:6px 12px !important;
  margin:0 3px !important;
  cursor:pointer;
  transition:all 0.2s;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
  background:rgba(255,255,255,0.2) !important;
  color:#fff !important;
  border-color:rgba(255,255,255,0.3) !important;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.current {
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-dark)) !important;
  color:#fff !important;
  border:none !important;
  font-weight:700;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
  opacity:0.5;
  cursor:not-allowed;
}

/* ================= LOGOUT BUTTON ================= */
.logout-float{
  position:fixed;
  bottom:20px; 
  right:20px;
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-dark)) !important;
  color:#fff !important; 
  padding:14px 16px;
  border-radius:50%;
  font-size:18px;
  box-shadow:0 6px 16px rgba(0,0,0,0.3);
  z-index:10000;
  transition:all 0.3s;
  text-decoration:none;
  display:flex;
  align-items:center;
  justify-content:center;
}
.logout-float:hover{
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  transform:translateY(-3px);
  box-shadow:0 8px 20px rgba(0,0,0,0.4);
  color:#fff !important;
}

/* ================= RESPONSIVE ================= */
@media (max-width:768px){
  .sidebar{ 
    position:relative; 
    width:100% !important; 
    height:auto !important;
    border-radius:0; 
  }
  .ticker{
    left:0; 
    width:100%; 
    position:relative;
  }
  .content{ 
    margin-left:0; 
    width:100%;
    padding:30px 15px; 
  }
  .dataTables_wrapper .dataTables_filter input{
    min-width:100%;
    width:100%;
    margin:10px 0;
  }
}

@media (max-width:600px){
  .card-body {
    padding:15px !important;
  }
  table.dataTable thead th,
  table.dataTable tbody td {
    font-size:12px !important;
    padding:10px 8px !important;
  }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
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
    <li><a href="user_credit_history.php" class="active"><i class="fas fa-wallet"></i> User Credit History</a></li>
    <li><a href="business_logo.php"><i class="fas fa-image"></i> Business Logo</a></li>
  </ul>
</div>

<!-- Ticker -->
<div class="ticker">
  <span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span>
</div>

<!-- Logout -->
<a href="/logout.php" class="logout-float" title="Logout"><i class="fas fa-sign-out-alt"></i></a>

<!-- Content -->
<div class="content">
  <div class="container-fluid">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header">📜 User Credit History</div>
          <div class="card-body" style="background:transparent; padding: 18px 0 0;">
            <div class="table-responsive">
              <table id="creditHistoryTable" class="table table-striped table-bordered">
                <thead>
                  <tr>
                    <th>Sr. No.</th>
                    <th>Credit By</th>
                    <th>Balance Type</th>
                    <th>Username</th>
                    <th>Credit Balance</th>
                    <th>Old Balance</th>
                    <th>Current Balance</th>
                    <th>Credit Note</th>
                    <th>Credit Date</th>
                  </tr>
                </thead>
                <tbody>
                <?php
                $sql = "SELECT u.user_id, u.user_username, u.user_parent_id,
                               c.credit_id, c.credit_parent_id, c.credit_balance_type,
                               c.credit_old_balance, c.credit_balance, c.credit_current_balance,
                               c.credit_note, c.credit_date, c.credit_time
                        FROM wa_user u
                        LEFT JOIN wa_manage_credit c ON u.user_id = c.credit_user_id
                        ORDER BY c.credit_id DESC";

                $result = $conn->query($sql);

                if($result && $result->num_rows > 0){
                    $sr = 1;
                    while($row = $result->fetch_assoc()){
                        // Determine Credit By
                        if(isset($row['credit_parent_id']) && $row['credit_parent_id'] !== null && $row['credit_parent_id'] !== ''){
                            $parentId = (int)$row['credit_parent_id'];
                        } else {
                            $parentId = isset($row['user_parent_id']) ? (int)$row['user_parent_id'] : 0;
                        }

                        if($parentId == 0) $creditBy = "User";
                        elseif($parentId == 1) $creditBy = "Reseller";
                        elseif($parentId == 3) $creditBy = "MiniAdmin";
                        elseif($parentId == 2) $creditBy = "Admin";
                        else $creditBy = "Unknown";

                        $username = $row['user_username'] ?? "Unknown";
                        echo "<tr>";
                        echo "<td>".$sr++."</td>";
                        echo "<td>".htmlspecialchars($creditBy)."</td>";
                        echo "<td>".htmlspecialchars($row['credit_balance_type'] ?? "")."</td>";
                        echo "<td>".htmlspecialchars($username)."</td>";
                        echo "<td>".htmlspecialchars($row['credit_balance'] ?? "")."</td>";
                        echo "<td>".htmlspecialchars($row['credit_old_balance'] ?? "")."</td>";
                        echo "<td>".htmlspecialchars($row['credit_current_balance'] ?? "")."</td>";
                        echo "<td>".htmlspecialchars($row['credit_note'] ?? "")."</td>";
                        echo "<td>".htmlspecialchars(($row['credit_date'] ?? "")." ".($row['credit_time'] ?? ""))."</td>";
                        echo "</tr>";
                    }
                }else{
                    echo "<tr><td colspan='9' style='text-align:center;'>🚫 No credit history found</td></tr>";
                }
                ?>
                </tbody>
              </table>
            </div> <!-- table-responsive -->
          </div> <!-- card-body -->
        </div> <!-- card -->
      </div> <!-- col -->
    </div> <!-- row -->
  </div> <!-- container-fluid -->
</div> <!-- content -->

<!-- JS libs -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function(){
    $('#creditHistoryTable').DataTable({
        "pageLength": 10,
        "lengthMenu": [10,25,50,100],
        "order": [[0,'asc']],
        "autoWidth": false,
        "responsive": true
    });
});
</script>

</body>
</html>
