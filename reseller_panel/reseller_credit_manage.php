<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

if(!isset($_SESSION['user_logged_in'])){
    die("❌ Access denied!");
}

$resellerId = (int)$_SESSION['user_id'];

// Verify role
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id=? LIMIT 1");
$stmt->bind_param("i",$resellerId);
$stmt->execute();
$reseller = $stmt->get_result()->fetch_assoc();
$stmt->close();

if(!$reseller || (int)$reseller['user_role'] !== 1){
    die("❌ Unauthorized access!");
}

// Fetch reseller credit
$reseller_credit_res = $conn->query("SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id='$resellerId' ORDER BY credit_id DESC LIMIT 1");
$reseller_credit = ($reseller_credit_res->num_rows>0) ? $reseller_credit_res->fetch_assoc()['credit_current_balance'] : 10000;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Reseller | Credit Manage</title>
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<style>
    .logout-float {
        position: fixed;
        bottom: 20px;
        right: 20px;
        font-size: 18px;
        color: #fff;
        background: #001f3f;
        padding: 14px 16px;
        border-radius: 50%;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        transition: all 0.3s;
        z-index: 1000;
        text-decoration: none;
    }
    .logout-float:hover { 
        background: #0074d9; 
        color: #fff;
        text-decoration: none;
    }
    .logo-circle img {
        width: 100% !important;
        height: 100% !important;
        object-fit: contain !important;
        object-position: center !important;
        border-radius: 50% !important;
    }
    
    /* Select2 custom styling */
    .select2-container--default .select2-selection--single {
        height: 38px;
        padding: 6px 12px;
        border: 1px solid #ced4da;
        border-radius: 4px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 24px;
        color: #495057;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    .select2-dropdown {
        border: 1px solid #ced4da;
        border-radius: 4px;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #ced4da;
        border-radius: 4px;
        padding: 6px 12px;
    }
   
:root{
  --maroon-1: #2f0404;
  --maroon-2: #7a1c1c;
  --maroon-3: #5b0f0f;
  --beige-base: #f3e5d8;
  --beige-text: #3e2f25;
  --beige-border: #e2d3c2;
  --accent: #9e4f4f;
}

/* reset */
*{box-sizing:border-box}
html,body{height:100%; margin:0; padding:0; font-family:"Segoe UI", Tahoma, sans-serif;}

/* page bg */
body{
  background: linear-gradient(135deg,#b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
}

/* SIDEBAR */
.sidebar{
  width:260px !important;
  position:fixed !important;
  top:0; left:0; bottom:0;
  padding-top:22px !important;
  background: linear-gradient(180deg,
    #5b0f0f 0%,
    #7a1c1c 40%,
    #4a0c0c 100%) !important;
  color:#fff !important;
  border-top-right-radius:22px !important;
  border-bottom-right-radius:22px !important;
  box-shadow: 4px 0 28px rgba(0,0,0,0.45) !important;
  overflow-y:auto !important;
  z-index:9999 !important;
}

/* sidebar scrollbar */
.sidebar::-webkit-scrollbar{ width:10px; }
.sidebar::-webkit-scrollbar-track{ background: rgba(255,255,255,0.03); border-radius:10px; }
.sidebar::-webkit-scrollbar-thumb{ background: rgba(255,255,255,0.12); border-radius:10px; }
.sidebar ul{ list-style:none; padding:0; margin:0 12px; }
.sidebar ul li{ margin:8px 0; }
.sidebar ul li a{
  color:#fff !important; display:block !important; padding:12px 16px !important;
  text-decoration:none !important; border-radius:10px !important; transition:all .18s ease !important;
  font-weight:600 !important; background:transparent !important;
}
.sidebar ul li a:hover{ background: rgba(255,255,255,0.04) !important; transform: translateX(6px) !important;}
.sidebar ul li a.active{ background: rgba(255,255,255,0.12) !important; border-left:4px solid var(--beige-base) !important; }

/* logo */
.logo-circle{ width:140px; height:140px; background:#fff; margin:0 auto 18px; border-radius:50%; display:flex; align-items:center; justify-content:center; box-shadow:0 6px 20px rgba(0,0,0,0.45); overflow:hidden; }
.logo-circle img{ width:100% !important; height:100% !important; object-fit:contain !important; }

/* TICKER */
.ticker{
  position:fixed !important; top:0; left:260px; width:calc(100% - 260px);
  height:60px; line-height:60px; padding:0 20px; z-index:9000;
  font-weight:700; font-size:18px;
  background: linear-gradient(90deg, #4a0c0c 0%, #7a1c1c 50%, #5b0f0f 100%) !important;
  color:#fff; white-space:nowrap; overflow:hidden;
}
.ticker span{ display:inline-block; padding-left:100%; animation:ticker 16s linear infinite; }
@keyframes ticker{ 0%{transform:translateX(0%);} 100%{transform:translateX(-100%);} }

/* CONTENT */
.content{ margin-left:260px !important; padding:90px 28px 36px !important; width:calc(100% - 260px); min-height:100vh; color:#fff; }

/* form / card style for main area */
.content h1, .content p { color: #fff; }
.card-like {
  background: var(--beige-base) !important;
  color: var(--beige-text) !important;
  border-radius:14px !important;
  padding:22px !important;
  border: 1px solid var(--beige-border) !important;
  box-shadow: 0 12px 30px rgba(80,50,30,0.18) !important;
}

/* table */
.table thead { background: rgba(0,0,0,0.08); color:var(--beige-text) !important; font-weight:700; }
.table tbody tr td { background: rgba(255,255,255,0.02); color:#fff; vertical-align:middle; }

/* select & select2 robust styling */
.add-select, select.form-control {
  -webkit-appearance:none; -moz-appearance:none; appearance:none;
  display:block; box-sizing:border-box;
  height:44px !important; line-height:44px !important;
  padding:0 42px 0 12px !important; font-size:15px !important;
  border-radius:10px !important; border:2px solid var(--beige-border) !important;
  background:#fff !important; color:var(--beige-text) !important; cursor:pointer;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%237a1c1c' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e") !important;
  background-repeat:no-repeat !important; background-position:right 12px center !important; background-size:14px !important;
}
.select2-container--default .select2-selection--single { height:44px !important; border-radius:10px !important; border:2px solid var(--beige-border) !important; padding:6px 12px !important; }
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height:32px !important; color:var(--beige-text); }
.select2-dropdown { border:1px solid var(--beige-border) !important; border-radius:8px !important; }

/* buttons */
.btn-primary { background: linear-gradient(135deg,var(--maroon-2),var(--maroon-3)) !important; border:none !important; box-shadow:0 6px 18px rgba(90,26,26,0.25) !important; font-weight:700 !important; }

/* floating logout */
.logout-float{ position:fixed; bottom:20px; right:20px; background:rgba(0,0,0,0.36); color:#fff; padding:12px 14px; border-radius:50%; box-shadow:0 8px 22px rgba(0,0,0,0.45); z-index:10000; }

/* responsive tweaks */
@media (max-width:900px){ .sidebar{width:220px;} .ticker{left:220px; width:calc(100% - 220px);} .content{margin-left:220px; width:calc(100% - 220px);} }
@media (max-width:600px){ .sidebar{position:relative; width:100%; border-radius:0;} .ticker{left:0; width:100%; top:60px;} .content{margin-left:0; padding:150px 12px 20px;} }

/* ----------------- Visibility & contrast fixes (add at end of your CSS) ----------------- */

/* Force readable text color inside form controls */
.content .form-control,
.content input[type="text"],
.content input[type="number"],
.content input[type="search"],
.content input[type="email"],
.content textarea,
.content select,
.add-select {
  color: var(--beige-text) !important; /* readable dark text */
  background: #ffffff !important;      /* ensure light background for contrast */
  border-color: var(--beige-border) !important;
  box-shadow: none !important;
  -webkit-text-fill-color: unset !important;
  -webkit-appearance: none !important;
  caret-color: #111 !important;
}

/* Placeholder color */
.content .form-control::placeholder,
.content input::placeholder,
.content textarea::placeholder,
.add-select::placeholder {
  color: rgba(62,47,37,0.45) !important; /* semi-dark placeholder */
  opacity: 1 !important;
}

/* Make sure typed text actually shows (some browsers need this) */
.content input,
.content textarea {
  -webkit-text-fill-color: var(--beige-text) !important;
  color: var(--beige-text) !important;
  caret-color: #111 !important;
}

/* Select2 / dropdown z-index & text */
.select2-container,
.select2-container--default,
.select2-dropdown {
  z-index: 12000 !important; /* dropdown above overlays */
}
.select2-container--default .select2-selection--single .select2-selection__rendered {
  color: var(--beige-text) !important;
  line-height: 32px !important;
}

/* If you use custom .select2-search__field */
.select2-search__field {
  color: var(--beige-text) !important;
  -webkit-text-fill-color: var(--beige-text) !important;
}

/* Table rows and "no records" */
.table thead th { color: #fff !important; } /* header readable */
.table tbody tr td {
  color: var(--beige-text) !important;   /* row content readable */
  background: rgba(255,255,255,0.02) !important;
}

/* Empty state / DataTables text */
.dataTables_empty,
.table .no-record {
  color: rgba(255,255,255,0.92) !important;
  background: transparent !important;
}

/* DataTables pagination visibility */
.dataTables_wrapper .dataTables_paginate .paginate_button,
.pagination .page-item .page-link {
  background: #fff !important;
  color: #333 !important;
  border: 1px solid rgba(0,0,0,0.08) !important;
  padding: 6px 10px !important;
  margin-left: 6px !important;
  border-radius: 6px !important;
  box-shadow: 0 4px 10px rgba(0,0,0,0.12) !important;
}

/* active page */
.dataTables_wrapper .dataTables_paginate .paginate_button.current,
.pagination .page-item.active .page-link {
  background: linear-gradient(135deg,var(--maroon-2),var(--maroon-3)) !important;
  color: #fff !important;
  border-color: rgba(0,0,0,0.12) !important;
}

/* Ensure pagination container is not hidden behind something */
.dataTables_wrapper .dataTables_paginate {
  position: relative !important;
  z-index: 30 !important;
  text-align: right !important;
  margin-top: 12px !important;
}

/* If a global rule hides outlines, still make focus visible */
.content .form-control:focus,
.content input:focus,
.content select:focus,
.content textarea:focus {
  outline: none !important;
  box-shadow: 0 0 0 3px rgba(154,79,79,0.14) !important;
  border-color: rgba(120,30,30,0.6) !important;
}

/* If some overlay (large gradient) is covering controls, raise stacking for content area */
.content, .content .card-like, .content .form-control, .dataTables_wrapper {
  position: relative !important;
  z-index: 50 !important;
}

/* Small additional safety for invisible text caused by text-transform or opacity */
.content .form-control,
.content input,
.content textarea,
.content select {
  text-transform: none !important;
  opacity: 1 !important;
  filter: none !important;
}

/* For Bootstrap custom selects that use .custom-select */
.custom-select, .form-control.custom-select {
  color: var(--beige-text) !important;
  background: #fff !important;
}

/* If you are using icons inside inputs (padding) keep them visible */
.content .input-group .form-control {
  padding-left: 12px !important;
  padding-right: 14px !important;
}

</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg" alt="Logo"></div>
  <ul>
    <li><a href="reseller_dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="reseller_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="reseller_campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="reseller_user_list.php"><i class="fas fa-users"></i> User List</a></li>
    <li><a href="reseller_credit_manage.php" class="active"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

<div class="ticker">
  <span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Plan accordingly ✅</span>
</div>

<a href="../logout.php" class="logout-float"><i class="fas fa-sign-out-alt"></i></a>

<div class="content container">
<h2>🚀 Credit Manage</h2>

<div class="row mb-4 align-items-end">
    <div class="col-md-3">
        <label>Select User:</label>
        <select class="form-control" id="user_select">
            <option value="">-- Select User --</option>
            <?php
            // ✅ Newest user first with credit display
            $users = $conn->query("SELECT u.user_id, u.user_username, 
                COALESCE((SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id=u.user_id ORDER BY credit_id DESC LIMIT 1), 0) as current_credit
                FROM wa_user u 
                WHERE u.user_parent_id=$resellerId 
                ORDER BY u.user_id DESC");
            while($u = $users->fetch_assoc()){
                echo "<option value='{$u['user_id']}'>" . htmlspecialchars($u['user_username']) . " (Cr: {$u['current_credit']})</option>";
            }
            ?>
        </select>
    </div>
    <div class="col-md-2">
        <label>Action:</label>
        <select class="form-control" id="credit_action">
            <option value="add">Add</option>
            <option value="deduct">Deduct</option>
        </select>
    </div>
    <div class="col-md-2">
        <label>Amount:</label>
        <input type="number" class="form-control" id="credit_amount" placeholder="0">
    </div>
    <div class="col-md-3">
        <label>Note:</label>
        <input type="text" class="form-control" id="credit_note" placeholder="Note">
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary btn-block" id="credit_btn">
            <i class="fas fa-check"></i> Submit
        </button>
    </div>
</div>

<h5>Wapp Credit (Reseller): <span id="manageCreditBox" class="badge badge-success px-3 py-2" style="font-size:18px;"><?php echo $reseller_credit; ?></span></h5>

<table class="table table-bordered table-striped" id="credit_table">
<thead class="thead-dark">
<tr>
<th>Credit ID</th>
<th>Username</th>
<th>Type</th>
<th>Balance</th>
<th>Note</th>
<th>Date</th>
</tr>
</thead>
<tbody></tbody>
</table>
</div>

<script>
$(document).ready(function(){
    var table = $('#credit_table').DataTable({
        paging:true, 
        pageLength:25, 
        lengthMenu:[[25, 50, 100, -1], [25, 50, 100, "All"]], 
        searching:true,
        ordering:true, 
        order: [[0, 'desc']], // ✅ Sort by Credit ID descending (newest first)
        scrollX:true, 
        fixedHeader:true, 
        autoWidth:false,
        language: {
            lengthMenu: "Show _MENU_ entries",
            zeroRecords: "No credit records found",
            info: "Showing page _PAGE_ of _PAGES_",
            infoEmpty: "No records available",
            search: "Search:"
        }
    });

    function updateUserDropdown(){
        $.ajax({
            url: 'get_users_with_credits.php',
            method: 'GET',
            dataType: 'json',
            success: function(res){
                if(res.success){
                    let currentVal = $('#user_select').val();
                    $('#user_select').empty().append('<option value="">-- Select User --</option>');
                    $.each(res.users, function(i, user){
                        $('#user_select').append('<option value="'+user.user_id+'">'+user.user_username+' (Cr: '+user.current_credit+')</option>');
                    });
                    $('#user_select').val(currentVal);
                }
            }
        });
    }

    function updateTable(){
        $.ajax({
            url:'reseller_manage_credit_backend.php',
            method:'POST',
            data:{action:'display_all'},
            dataType:'json',
            success:function(res){
                table.clear();
                if(res.length>0){
                    $.each(res,function(i,c){
                        table.row.add([
                            c.credit_id,
                            c.user_username,
                            c.credit_balance_type,
                            c.credit_current_balance,
                            c.credit_note,
                            c.credit_date
                        ]);
                    });
                }
                table.draw();
            }
        });
    }

    updateTable();
    
    // ✅ Refresh dropdown every 5 seconds
    setInterval(updateUserDropdown, 5000);

    $('#credit_btn').click(function(){
        var user_id = $('#user_select').val();
        var action = $('#credit_action').val();
        var amount = $('#credit_amount').val();
        var note = $('#credit_note').val();

        if(user_id=='' || amount=='' || amount<=0){ alert('❌ Select user and enter valid amount'); return; }

        $.ajax({
            url:'reseller_manage_credit_backend.php',
            method:'POST',
            data:{user_id:user_id, action:action, amount:amount, note:note},
            dataType:'json',
            success:function(res){
                alert(res.message);
                if(res.success){
                    $('#manageCreditBox').text(res.reseller_credit);
                    $('#credit_amount').val('');
                    $('#credit_note').val('');
                    $('#user_select').val('');

                    // refresh table and dropdown instantly
                    setTimeout(updateTable,100);
                    setTimeout(updateUserDropdown,100);
                }
            }
        });
    });
});
</script>

</body>
</html>