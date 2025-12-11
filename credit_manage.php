<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
     header("Location: /dashboard.php");
    exit;
}
include(__DIR__ . "/connection/connection.php");

// ✅ SAME QUERY as backend (include all entries)
$admin_id = $_SESSION['admin_logged_in'];

$admin_credit_res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                                   FROM admin_credit_logs 
                                   WHERE admin_payment_status IN (1,2)");

$row = ($admin_credit_res && $admin_credit_res->num_rows > 0) ? $admin_credit_res->fetch_assoc() : null;
$admin_credit = $row ? ($row['total_credit'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Bulk WhatsApp | Credit Manage</title>
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<!-- Select2 for searchable dropdown -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="style.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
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
        <li><a href="credit_manage.php" class="active"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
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

<a href="/logout.php" class="logout-float" title="Logout">
  <i class="fas fa-sign-out-alt"></i>
</a>

<!-- Content -->
<div class="content container">
    <h1>🚀 Credit Manage</h1>
    <p>Manage user credits here.</p>

    <div class="row mb-4">
        <div class="col-md-3">
            <label>Select User:</label>
            <select class="form-control" id="user_select" style="width: 100%;">
                <option value="">-- Select User --</option>
                <?php
                // Get users with their current credit balance - NEW users first (DESC order)
                $users = $conn->query("SELECT u.user_id, u.user_username, 
                                       COALESCE((SELECT credit_current_balance 
                                                 FROM wa_manage_credit 
                                                 WHERE credit_user_id = u.user_id 
                                                 ORDER BY credit_id DESC 
                                                 LIMIT 1), 0) as credit_balance 
                                       FROM wa_user u 
                                       ORDER BY u.user_id DESC");
                
                while($u = $users->fetch_assoc()){
                    $username = htmlspecialchars($u['user_username']);
                    $credit = number_format($u['credit_balance']);
                    echo "<option value='{$u['user_id']}' data-credit='{$credit}'>{$username} - Cr: {$credit}</option>";
                }
                ?>
            </select>
        </div>

        <div class="col-md-2">
            <label>Credit Action:</label>
            <select class="form-control" id="credit_action">
                <option value="add">Add Credit</option>
                <option value="deduct">Deduct Credit</option>
            </select>
        </div>

        <div class="col-md-2">
            <label>Amount:</label>
            <input type="number" class="form-control" id="credit_amount" placeholder="0" min="1">
        </div>

        <div class="col-md-3">
            <label>Credit Note:</label>
            <input type="text" class="form-control" id="credit_note" placeholder="Note">
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary btn-block" id="credit_btn">Submit</button>
        </div>
    </div>

    <!-- Admin Wapp Credit -->
    <div class="d-flex align-items-center mb-3">
        <h6 class="mb-0 mr-2">Wapp Credit (Admin):</h6>
        <span id="manageCreditBox" class="badge badge-success px-3 py-2" style="font-size:18px;">
            <?php echo number_format($admin_credit); ?>
        </span>
    </div>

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
</style>

   

    <!-- Credit Table -->
    <div class="mt-4">
        <input type="text" id="search_box" class="form-control mb-2" placeholder="🔍 Search...">
        <table class="table table-bordered table-striped" id="credit_table">
            <thead class="thead-dark">
                <tr>
                    <th>ID</th>
                    <th>UserName</th>
                    <th>Balance Type</th>
                    <th>Balance</th>
                    <th>Credit Note</th>
                    <th>Credit Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $credits = $conn->query("SELECT c.credit_id, u.user_username, c.credit_balance_type, 
                                c.credit_balance, c.credit_note, c.credit_date 
                         FROM wa_manage_credit c 
                         LEFT JOIN wa_user u ON u.user_id = c.credit_user_id 
                         ORDER BY c.credit_id DESC");

                if($credits && $credits->num_rows > 0){
                    while($c = $credits->fetch_assoc()){
                        $username = $c['user_username'] ? htmlspecialchars($c['user_username']) : 'Admin';
                        echo "<tr>
                                <td>{$c['credit_id']}</td>
                                <td>{$username}</td>
                                <td>{$c['credit_balance_type']}</td>
                                <td>" . number_format($c['credit_balance']) . "</td>
                                <td>{$c['credit_note']}</td>
                                <td>{$c['credit_date']}</td>
                              </tr>";
                    }
                } else {
                    echo '<tr><td colspan="6" class="text-center">No credit history found</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<script>
$(document).ready(function(){
    var adminId = <?php echo $admin_id; ?>;

    // ✅ Initialize Select2 for searchable dropdown
    $('#user_select').select2({
        placeholder: "-- Select User --",
        allowClear: true,
        width: '100%',
        matcher: function(params, data) {
            // If there are no search terms, return all data
            if ($.trim(params.term) === '') {
                return data;
            }

            // Search in text (username + credit)
            if (data.text.toLowerCase().indexOf(params.term.toLowerCase()) > -1) {
                return data;
            }

            return null;
        }
    });

    // Update credit table
    function updateTable(){
        $.ajax({
            url: 'wa_manage_credit_backend.php',
            type: 'POST',
            data: { action: 'display_all' },
            dataType: 'json',
            success: function(res){
                var tbody = '';
                if(res.length > 0){
                    $.each(res, function(i, c){
                        var username = c.user_name ? c.user_name : 'Admin';
                        tbody += '<tr>'+
                            '<td>'+c.credit_id+'</td>'+
                            '<td>'+username+'</td>'+
                            '<td>'+c.credit_balance_type+'</td>'+
                            '<td>'+parseFloat(c.credit_balance).toLocaleString()+'</td>'+
                            '<td>'+c.credit_note+'</td>'+
                            '<td>'+c.credit_datetime+'</td>'+
                        '</tr>';
                    });
                } else {
                    tbody = '<tr><td colspan="6" class="text-center">No credit history found</td></tr>';
                }
                $('#credit_table tbody').html(tbody);
            },
            error: function(xhr){
                console.log('Table update error:', xhr.responseText);
            }
        });
    }

    // Fetch admin credit
    function fetchAdminCredit(){
        $.ajax({
            url: 'wa_manage_credit_backend.php',
            type: 'POST',
            data: { action: 'get_admin_credit', admin_id: adminId },
            dataType: 'json',
            success: function(res){
                console.log('Fetched Admin Credit:', res.admin_credit); // Debug log
                if(res.admin_credit !== undefined){
                    $('#manageCreditBox').text(parseFloat(res.admin_credit).toLocaleString());
                }
            },
            error: function(xhr){
                console.log('Admin credit fetch error:', xhr.responseText);
            }
        });
    }

    // Initial load
    updateTable();
    fetchAdminCredit();

    // Refresh admin credit every 5 seconds
    setInterval(fetchAdminCredit, 5000);

    // Submit credit add/deduct
    $('#credit_btn').click(function(){
        var user_id = $('#user_select').val();
        var credit_action = $('#credit_action').val();
        var amount = parseFloat($('#credit_amount').val());
        var note = $('#credit_note').val().trim();

        if(user_id == '') { 
            showFlashyMessage('❌ Please select a user!', 'error'); 
            return; 
        }
        if(amount <= 0 || isNaN(amount)) { 
            showFlashyMessage('❌ Please enter a valid amount!', 'error'); 
            return; 
        }
        if(note == '') { 
            showFlashyMessage('❌ Please enter a note!', 'error'); 
            return; 
        }

        // Disable button to prevent double submit
        $('#credit_btn').prop('disabled', true).text('Processing...');

        $.ajax({
            url: 'wa_manage_credit_backend.php',
            type: 'POST',
            data: {
                action: credit_action,
                user_id: user_id,
                amount: amount,
                note: note
            },
            dataType: 'json',
            success: function(res){
                console.log('Submit Response:', res); // Debug log
                
                if(res.success){
                    // ✅ IMMEDIATELY update display with response value
                    if(res.admin_credit !== undefined){
                        var formattedCredit = parseFloat(res.admin_credit).toLocaleString();
                        console.log('Updating display to:', formattedCredit);
                        $('#manageCreditBox').text(formattedCredit);
                    }
                    
                    // Update table
                    updateTable();
                    
                    // Fetch fresh credit (backup)
                    setTimeout(fetchAdminCredit, 500);
                    
                    // Clear form
                    $('#credit_amount').val('');
                    $('#credit_note').val('');
                    $('#user_select').val('').trigger('change'); // Clear Select2
                    
                    // ✅ Reload user dropdown with updated credits
                    reloadUserDropdown();
                    
                    showFlashyMessage(res.message, 'success');
                } else {
                    showFlashyMessage(res.message, 'error');
                }
            },
            error: function(xhr, status, error){
                console.log('Error Response:', xhr.responseText);
                showFlashyMessage('❌ AJAX Error: ' + error, 'error');
            },
            complete: function(){
                $('#credit_btn').prop('disabled', false).text('Submit');
            }
        });
    });

    // ✅ Reload user dropdown with updated credits
    function reloadUserDropdown(){
        $.ajax({
            url: 'wa_manage_credit_backend.php',
            type: 'POST',
            data: { action: 'get_users_with_credits' },
            dataType: 'json',
            success: function(users){
                var options = '<option value="">-- Select User --</option>';
                $.each(users, function(i, u){
                    options += '<option value="'+u.user_id+'" data-credit="'+u.credit_balance+'">'+
                               u.user_username+' - Cr: '+u.credit_balance+'</option>';
                });
                $('#user_select').html(options);
            }
        });
    }

    // Search functionality
    $('#search_box').on('keyup', function(){
        var value = $(this).val().toLowerCase();
        $("#credit_table tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });

    // Flashy alert function
    function showFlashyMessage(msg, type){
        var bg = (type=='success') ? '#28a745' : '#dc3545';
        var $flash = $('<div>').html(msg).css({
            position: 'fixed', 
            top: '80px', 
            right: '20px',
            padding: '15px 25px', 
            background: bg, 
            color: '#fff',
            'border-radius': '8px', 
            'box-shadow': '0 4px 12px rgba(0,0,0,0.3)',
            'z-index': 9999,
            'font-weight': '600',
            'font-size': '15px'
        }).appendTo('body');
        
        setTimeout(function(){ 
            $flash.fadeOut(400, function(){ 
                $(this).remove(); 
            }); 
        }, 4000);
    }
});
</script>
</body>
</html>