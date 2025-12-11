<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include(__DIR__ . "/connection/connection.php");

if(!isset($_SESSION['admin_logged_in'])) {
    if(isset($_POST['update_api']) || isset($_POST['ajax'])){
        header('Content-Type: application/json');
        echo json_encode(['error'=>'Not logged in']);
        exit;
    }
    exit;
}

// AJAX for adding credit
if(isset($_POST['update_api'])){
    header('Content-Type: application/json');
    
    $balance = mysqli_real_escape_string($conn, $_POST['admin_credit_balance']);
    $note    = mysqli_real_escape_string($conn, $_POST['admin_credit_note']);

    if($balance === '' || $note === ''){
        echo json_encode(['error'=>'Balance or Note missing']);
        exit;
    }

    $sql = "INSERT INTO admin_credit_logs 
            (admin_credit_balance, admin_credit_note, admin_credit_date, admin_credit_time, 
             admin_credit_timestamp, admin_payment_status, admin_payment_doc)
            VALUES ('$balance','$note',CURDATE(),CURTIME(),NOW(),2,'')";
    
    $insert = mysqli_query($conn, $sql);

    if(!$insert){
        echo json_encode(['error'=>'Database error: ' . mysqli_error($conn)]);
        exit;
    }

    $id = mysqli_insert_id($conn);

    // ✅ SAME QUERY (include all entries)
    $total_credit_row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT SUM(admin_credit_balance) as total_credit 
         FROM admin_credit_logs 
         WHERE admin_payment_status IN (1,2)"
    ));
    $total_credit = $total_credit_row['total_credit'] ?? 0;

    echo json_encode([
        'id'=>$id,
        'balance'=>$balance,
        'note'=>$note,
        'date'=>date('Y-m-d'),
        'time'=>date('H:i:s'),
        'total_credit'=>$total_credit
    ]);
    exit;
}

// AJAX for initial credit fetch
if(isset($_POST['ajax'])){
    header('Content-Type: application/json');
    
    // ✅ SAME QUERY (include all entries)
    $total_credit_row = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT SUM(admin_credit_balance) as total_credit 
         FROM admin_credit_logs 
         WHERE admin_payment_status IN (1,2)"
    ));
    $total_credit = $total_credit_row['total_credit'] ?? 0;
    
    echo json_encode(['total_credit'=>$total_credit]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Credit</title>

<!-- CSS Links -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">


<style>
/* ===========================
   ADMIN_CREDIT.PHP — PERFECT MAROON THEME
   =========================== */

:root{
  --sidebar-w: 260px;
  --maroon-top: #5b0f0f;
  --maroon-mid: #7a1c1c;
  --maroon-bot: #4a0c0c;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
  --muted: #8a8a8a;
  --accent: #9e4f4f;
}

/* Reset & base */
*{box-sizing:border-box;}
html,body{height:100%;margin:0;padding:0;font-family:"Segoe UI", Tahoma, Arial, sans-serif;-webkit-font-smoothing:antialiased;}
body{ 
  background: linear-gradient(135deg,#b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
  display:flex;
  min-height:100vh;
}

/* ================= SIDEBAR ================= */
.sidebar{
  width: var(--sidebar-w) !important;
  height: 100vh !important;
  position: fixed !important;
  left:0; top:0;
  padding-top:20px;
  background: linear-gradient(180deg, #5b0f0f 0%, #7a1c1c 40%, #4a0c0c 100%) !important;
  border-top-right-radius:25px;
  border-bottom-right-radius:25px;
  box-shadow:3px 0 22px rgba(0,0,0,0.5);
  color:#fff;
  overflow-y:auto;
  z-index:9999;
}

/* Scrollbar styling */
.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }

/* Logo */
.logo-circle{
  width:140px; height:140px;
  background:#fff;
  border-radius:50%;
  margin:0 auto 18px;
  display:flex; align-items:center; justify-content:center;
  overflow:hidden;
  box-shadow:0 6px 20px rgba(0,0,0,0.45);
}
.logo-circle img{
  width:100%; height:100%;
  object-fit:contain; border-radius:50%;
}

/* Sidebar Links */
.sidebar ul{ list-style:none; padding:0; margin:0 12px; }
.sidebar ul li{ margin:8px 0; }
.sidebar ul li a{
  color:#fff !important;
  display:block;
  padding:12px 16px;
  border-radius:10px;
  text-decoration:none;
  font-weight:600;
  transition:all 0.18s ease;
}
.sidebar ul li a:hover{
  background: rgba(255,255,255,0.04);
  transform: translateX(6px);
}
.sidebar ul li a i {
  margin-right:10px;
  width:20px;
}

/* ================= TICKER ================= */
.ticker{
  position: fixed;
  left: var(--sidebar-w);
  top:0;
  width: calc(100% - var(--sidebar-w));
  height:60px;
  background: linear-gradient(90deg,#4a0c0c,#7a1c1c,#5b0f0f);
  color:#fff;
  font-size:20px; font-weight:700;
  line-height:60px;
  padding:0 20px;
  white-space:nowrap;
  overflow:hidden;
  z-index:9000;
}
.ticker span{
  display:inline-block;
  padding-left:100%;
  animation: ticker 16s linear infinite;
}
@keyframes ticker{0%{transform:translateX(0);}100%{transform:translateX(-100%);}}

/* ================= CONTENT WRAPPER ================= */
.content-wrapper {
    margin-left: var(--sidebar-w);
    width: calc(100% - var(--sidebar-w));
    padding: 95px 30px 40px;
    background: transparent !important;
    min-height:100vh;
}

/* Remove unwanted backgrounds */
.container-fluid,
section.content,
.content {
    background: transparent !important;
}

/* ============================================================
   🌟 WAPP CREDIT DISPLAY BOX
   ============================================================ */
.wapp-credit-box {
    margin-bottom: 20px;
}

.wapp-credit-box div {
    background: linear-gradient(135deg, #28a745, #20c997) !important;
    color: #fff !important;
    padding: 18px 28px;
    border-radius: 15px;
    display: inline-block;
    font-size: 22px;
    font-weight: 700;
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
    letter-spacing: 0.5px;
}

/* ============================================================
   🌟 FORM STYLING
   ============================================================ */
#creditForm {
    display: flex;
    gap: 15px;
    margin-bottom: 25px;
    align-items:stretch;
    flex-wrap:wrap;
}

.credit-input {
    flex:1;
    min-width:200px;
    padding: 14px 18px;
    border-radius: 10px;
    border: 2px solid var(--beige-border);
    font-size: 16px;
    background:#fff;
    color:#333;
    transition: all 0.3s;
}

.credit-input:focus {
    border-color: var(--maroon-mid);
    outline:none;
    box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

.credit-btn {
    flex:0 0 auto;
    padding: 14px 28px;
    border-radius: 10px;
    font-size: 16px;
    font-weight: 700;
    background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
    border: none;
    color: #fff !important;
    cursor:pointer;
    transition: all 0.3s;
    box-shadow: 0 4px 12px rgba(122, 28, 28, 0.3);
}

.credit-btn:hover {
    background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(122, 28, 28, 0.4);
}

/* ============================================================
   🌟 CARD STYLING
   ============================================================ */
.card {
    background: rgba(255,255,255,0.95) !important;
    border: none;
    border-radius: 15px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    overflow:hidden;
}

.card-header {
    background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
    color: #fff !important;
    padding: 18px 25px;
    border-bottom: none;
}

.card-header h3 {
    margin:0;
    font-size:20px;
    font-weight:700;
}

.card-body {
    padding: 25px;
    background:#fff;
}

/* ============================================================
   🌟 TABLE STYLING (5 COLUMNS - NO STATUS)
   ============================================================ */
#creditTable {
    width: 100% !important;
    margin:0;
    border-collapse: separate;
    border-spacing: 0;
}

#creditTable thead th {
    background: #343a40 !important;
    color: #fff !important;
    padding: 14px 12px;
    text-align: center;
    font-weight: 700;
    border: none;
    font-size:15px;
}

#creditTable thead th:first-child {
    border-top-left-radius: 8px;
}

#creditTable thead th:last-child {
    border-top-right-radius: 8px;
}

#creditTable tbody tr {
    background: #fff;
    transition: all 0.2s;
}

#creditTable tbody tr:nth-child(even) {
    background: rgba(243, 229, 216, 0.3);
}

#creditTable tbody tr:hover {
    background: rgba(181, 106, 106, 0.1) !important;
    transform: scale(1.01);
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

#creditTable td {
    padding: 14px 12px;
    text-align: center;
    border-bottom: 1px solid #e2d3c2;
    font-size:15px;
}

/* ============================================================
   🌟 DATATABLE CONTROLS
   ============================================================ */
.dataTables_wrapper .dataTables_length,
.dataTables_wrapper .dataTables_filter,
.dataTables_wrapper .dataTables_info,
.dataTables_wrapper .dataTables_paginate {
    color:#333 !important;
    margin:15px 0;
}

.dataTables_wrapper .dataTables_length {
    float:left;
    margin-right:20px;
}

.dataTables_wrapper .dataTables_filter {
    float:right;
    text-align:right;
}

.dataTables_wrapper .dataTables_length label,
.dataTables_wrapper .dataTables_filter label {
    color:#333 !important;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:10px;
}

.dataTables_wrapper .dataTables_length select {
    background:#fff;
    border:2px solid var(--maroon-mid);
    border-radius:8px;
    padding:8px 12px;
    margin:0;
    min-width:80px;
    color:#333;
}

.dataTables_wrapper .dataTables_filter input {
    background:#fff;
    border:2px solid var(--maroon-mid);
    border-radius:8px;
    padding:10px 15px;
    margin:0;
    min-width:300px;
    color:#333;
}

.dataTables_wrapper .dataTables_filter input:focus {
    border-color:var(--maroon-mid);
    outline:none;
    box-shadow: 0 0 0 3px rgba(122, 28, 28, 0.1);
}

.dataTables_wrapper .dataTables_info {
    color:#333 !important;
    padding-top:12px;
    font-size:14px;
    clear:both;
    font-weight:600;
}

/* Pagination */
.dataTables_wrapper .dataTables_paginate {
    padding-top:12px;
    float:right;
    clear:both;
}

/* Clear floats */
.dataTables_wrapper:after {
    content:"";
    display:table;
    clear:both;
}

.dataTables_wrapper .dataTables_paginate .paginate_button {
    background:#fff;
    color:#333 !important;
    border:2px solid var(--maroon-mid);
    border-radius:6px;
    padding:6px 12px;
    margin:0 3px;
    cursor:pointer;
}

.dataTables_wrapper .dataTables_paginate .paginate_button:hover {
    background:var(--beige-base) !important;
    color:#333 !important;
    border-color:var(--maroon-mid);
}

.dataTables_wrapper .dataTables_paginate .paginate_button.current {
    background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
    color:#fff !important;
    border:none;
}

.dataTables_wrapper .dataTables_paginate .paginate_button.disabled {
    opacity:0.5;
    cursor:not-allowed;
    background:#f5f5f5;
    color:#999 !important;
}

/* ============================================================
   🌟 LOGOUT BUTTON
   ============================================================ */
.logout-float{
  position:fixed;
  bottom:20px; right:20px;
  background: linear-gradient(135deg, var(--maroon-mid), var(--maroon-bot)) !important;
  color:#fff; 
  padding:14px 16px;
  border-radius:50%;
  font-size:18px;
  box-shadow:0 6px 16px rgba(0,0,0,0.3);
  z-index:10000;
  transition:all 0.3s;
  text-decoration:none;
}
.logout-float:hover{
  background: linear-gradient(135deg, #9e4f4f, #5b0f0f) !important;
  transform:translateY(-3px);
  box-shadow:0 8px 20px rgba(0,0,0,0.4);
}

/* ============================================================
   🌟 RESPONSIVE
   ============================================================ */
@media(max-width:768px){
  .content-wrapper{ 
    margin-left:0; 
    width:100%;
    padding:100px 15px 30px; 
  }
  .sidebar{ 
    position:relative; 
    width:100% !important; 
    height:auto !important; 
    border-radius:0; 
  }
  .ticker{ 
    left:0; 
    width:100%; 
    top:auto;
    position:relative;
  }
  #creditForm{ 
    flex-direction:column; 
  }
  #creditForm .credit-input,
  #creditForm .credit-btn { 
    width:100%; 
    min-width:auto;
  }
}
</style>

</head>
<body>

<div class="sidebar">
  <div class="logo-circle"><img src="bulkwhatsappnew.jpg" alt="Logo"></div>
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

<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Plan accordingly ✅</span></div>

<a href="/logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<div class="content-wrapper">
<section class="content">
<div class="container-fluid">
  <div class="wapp-credit-box">
    <div id="wappCreditDisplay">Wapp Credit: 0</div>
  </div>

<form id="creditForm" method="post" class="d-flex mb-3">
  <input type="number" name="admin_credit_balance" placeholder="Balance" class="form-control credit-input" min="1" required>
  <input type="text" name="admin_credit_note" placeholder="Note" class="form-control credit-input" required>
  <input type="hidden" name="update_api" value="1">
  <button type="submit" class="btn btn-primary credit-btn">Add Balance</button>
</form>

<div class="card">
<div class="card-header"><h3 class="card-title">Admin Credit Logs</h3></div>
<div class="card-body">
  <table id="creditTable" class="table table-bordered table-striped table-hover">
    <thead>
      <tr>
        <th>ID</th>
        <th>Balance</th>
        <th>Note</th>
        <th>Date</th>
        <th>Time</th>
      </tr>
    </thead>
    <tbody>
      <?php
      $result = mysqli_query($conn, "SELECT * FROM admin_credit_logs ORDER BY admin_credit_id DESC");
      while($row = mysqli_fetch_assoc($result)){
          echo "<tr style='font-size:15px;'>
                  <td>{$row['admin_credit_id']}</td>
                  <td>{$row['admin_credit_balance']}</td>
                  <td>{$row['admin_credit_note']}</td>
                  <td>{$row['admin_credit_date']}</td>
                  <td>{$row['admin_credit_time']}</td>
                </tr>";
      }
      ?>
    </tbody>
  </table>
</div>
</div>
</div>
</section>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script>
$(document).ready(function(){
    var table = $('#creditTable').DataTable({
        "order": [[0, 'desc']],
        "responsive": true,
        "lengthChange": true,
        "pageLength": 10,
        "autoWidth": false
    });

    // Function to fetch and update credit display
    function updateCreditDisplay(){
        $.ajax({
            url:'admin_credit.php',
            type:'POST',
            data:{ajax:1},
            dataType: 'json',
            success:function(data){
                $('#wappCreditDisplay').text('Wapp Credit: ' + parseFloat(data.total_credit).toLocaleString());
            },
            error: function(xhr){
                console.log('Error loading credit:', xhr.responseText);
            }
        });
    }

    // Initial load
    updateCreditDisplay();

    // Submit form via AJAX
    $('#creditForm').on('submit', function(e){
        e.preventDefault();
        var formData = new FormData(this);

        $.ajax({
            url:'admin_credit.php',
            type:'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success:function(data){
                if(data.error){
                    alert('Error: ' + data.error);
                    return;
                }
                
                // ✅ Update credit display with NEW total
                $('#wappCreditDisplay').text('Wapp Credit: ' + parseFloat(data.total_credit).toLocaleString());

                // Add new row to table (5 columns only - no status)
                table.row.add([
                    data.id,
                    data.balance,
                    data.note,
                    data.date,
                    data.time
                ]).draw(false);

                $('#creditForm')[0].reset();
                alert('✅ Credit successfully added! New Balance: ' + parseFloat(data.total_credit).toLocaleString());
            },
            error: function(xhr, status, error){
                console.log('Response Text:', xhr.responseText);
                alert('AJAX error: '+error);
            }
        });
    });

    // Auto-refresh credit every 10 seconds
    setInterval(updateCreditDisplay, 10000);
});
</script>

</body>
</html>