<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
     header("Location: /dashboard.php");
    exit;
}
include(__DIR__ . "/connection/connection.php");

// Get admin credit (same as credit manage)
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
<title>Bulk WhatsApp | Credit History</title>
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
        <li><a href="credit_manage.php"><i class="fas fa-credit-card"></i> Credit Manage</a></li>
        <li><a href="credit_history.php" class="active"><i class="fas fa-history"></i> Credit History</a></li>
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
    <h1>📜 Credit History</h1>
    <p>View all credit transactions history.</p>

    <!-- Admin Wapp Credit -->
    <div class="d-flex align-items-center mb-3">
        <h6 class="mb-0 mr-2">Wapp Credit (Admin):</h6>
        <span id="manageCreditBox" class="badge badge-success px-3 py-2" style="font-size:18px;">
            <?php echo number_format($admin_credit); ?>
        </span>
    </div>

    <style>
   <style>
/* =========================
   MAROON THEME - CREDIT HISTORY PAGE
   (Uses requested sidebar gradient & 260px width)
   ========================= */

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
*{box-sizing:border-box;}
html,body{height:100%; margin:0; padding:0; font-family:"Segoe UI", Tahoma, Arial, sans-serif;}

/* page background */
body {
  background: linear-gradient(135deg, #b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
}

/* ================= SIDEBAR (user requested exact style) ================= */
.sidebar {
  width: 260px !important;
  background: linear-gradient(
    180deg,
    #5b0f0f 0%,
    #7a1c1c 40%,
    #4a0c0c 100%
  ) !important;
  height: 100vh !important;
  position: fixed !important;
  top: 0; left: 0;
  padding-top: 20px !important;
  overflow-y: auto !important;
  overflow-x: hidden !important;
  border-top-right-radius: 25px !important;
  border-bottom-right-radius: 25px !important;
  box-shadow: 3px 0 22px rgba(0,0,0,0.5) !important;
  color: #fff !important;
  z-index: 9999 !important;
}

/* sidebar scrollbar (webkit) */
.sidebar::-webkit-scrollbar { width: 10px; }
.sidebar::-webkit-scrollbar-track { background: rgba(255,255,255,0.04); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 10px; }
.sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.32); }

/* firefox scrollbar color */
.sidebar { scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.18) rgba(255,255,255,0.04); }

.sidebar ul { list-style:none; padding:0; margin:0 12px; }
.sidebar ul li { margin:8px 0; }
.sidebar ul li a {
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
.sidebar ul li a:hover { background: rgba(255,255,255,0.04) !important; transform: translateX(6px) !important; }
.sidebar ul li a.active { background: rgba(255,255,255,0.12) !important; color:#fff !important; font-weight:700 !important; border-left:4px solid var(--beige-base) !important; }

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
.logo-circle img { width:100% !important; height:100% !important; object-fit:contain !important; object-position:center !important; border-radius:50% !important; }

/* ================= TICKER ================= */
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
  font-size: 18px !important;
  padding: 0 20px !important;
  white-space: nowrap !important;
  overflow: hidden !important;
  z-index: 9000 !important;
}
.ticker span { display:inline-block !important; padding-left:100% !important; animation: ticker 16s linear infinite !important; }
@keyframes ticker { 0% { transform: translateX(0%); } 100% { transform: translateX(-100%); } }

/* floating logout button */
.logout-float {
  position: fixed;
  bottom: 20px;
  right: 20px;
  font-size: 18px;
  color: #fff;
  background: rgba(0,0,0,0.34);
  padding: 14px 16px;
  border-radius: 50%;
  box-shadow: 0 4px 12px rgba(0,0,0,0.3);
  transition: all 0.3s;
  z-index: 10000;
  text-decoration: none;
}
.logout-float:hover { background: #0074d9; color: #fff; text-decoration:none; transform: translateY(-3px); }

/* ================= CONTENT AREA ================= */
.content {
  margin-left: 260px !important;
  padding: 90px 28px 36px !important;
  width: calc(100% - 260px) !important;
  min-height: 100vh !important;
  color: #fff;
}

/* headings in content */
.content h1 { color: #fff; font-weight:800; margin-bottom:6px; }
.content p { color: rgba(255,255,255,0.9); margin-bottom:18px; }

/* admin credit badge */
#manageCreditBox {
  background: linear-gradient(90deg, var(--maroon-2), var(--maroon-3));
  color: #fff;
  padding: 8px 14px;
  border-radius: 10px;
  font-size: 18px;
  font-weight:700;
  box-shadow: 0 6px 18px rgba(0,0,0,0.28);
}

/* ================= TABLES ================= */
.table {
  background: transparent;
  color: #fff;
  border-collapse: separate;
  border-spacing: 0;
}
.table thead th {
  background: rgba(0,0,0,0.12);
  color: #f8efe6;
  font-weight:700;
  border: none;
}
.table tbody td {
  background: rgba(255,255,255,0.03);
  color: #fff;
  vertical-align: middle;
}
.table tbody tr td:first-child { font-weight:700; color:var(--beige-base); }

/* search box */
#search_box { max-width: 420px; }

/* ================= FORM / INPUTS / SELECTS ================= */
/* generic input look - matches other pages */
.form-control, .form-control:focus {
  border-radius: 10px;
  border: 2px solid var(--beige-border);
  padding: 10px 14px;
  font-size: 15px;
  background: #fff;
  color: var(--beige-text);
  box-shadow: none;
  transition: all .18s ease;
  box-sizing: border-box;
}
.form-control:focus {
  border-color: var(--maroon-2);
  box-shadow: 0 6px 18px rgba(122,28,28,0.12);
  outline: none;
}

/* robust select styling (if you add select/select2 later) */
select.form-control {
  -webkit-appearance: none; -moz-appearance:none; appearance:none;
  height:44px; line-height:44px; padding:0 44px 0 12px;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%237a1c1c' stroke-width='2' d='M2 5l6 6 6-6'/%3e%3c/svg%3e");
  background-repeat:no-repeat; background-position:right 12px center; background-size:14px;
  cursor: pointer;
}

/* select2 default overrides (if used) */
.select2-container--default .select2-selection--single {
  height:44px !important; padding:6px 12px !important; border-radius:10px !important; border:2px solid var(--beige-border) !important; box-sizing:border-box;
}
.select2-container--default .select2-selection--single .select2-selection__rendered { line-height:30px !important; color:var(--beige-text); }

/* buttons */
.btn-primary {
  background: linear-gradient(135deg, var(--maroon-2), var(--maroon-3)) !important;
  border: none !important;
  box-shadow: 0 6px 18px rgba(90,26,26,0.24) !important;
  font-weight: 700 !important;
}

/* small helpers */
.badge-success { background: linear-gradient(90deg,#6bb36b,#2f8f2f); color:#fff; border-radius:8px; }

/* ================= RESPONSIVE ================= */
@media (max-width: 900px) {
  .sidebar { width: 220px !important; }
  .ticker { left: 220px !important; width: calc(100% - 220px) !important; }
  .content { margin-left: 220px !important; width: calc(100% - 220px) !important; padding: 80px 18px 24px !important; }
}
@media (max-width: 600px) {
  .sidebar { position: relative !important; width: 100% !important; border-radius: 0 !important; }
  .ticker { left: 0 !important; width: 100% !important; top: 60px !important; }
  .content { margin-left: 0 !important; padding: 150px 12px 20px !important; }
}
</style>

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

    // Search functionality
    $('#search_box').on('keyup', function(){
        var value = $(this).val().toLowerCase();
        $("#credit_table tbody tr").filter(function() {
            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
        });
    });
});
</script>
</body>
</html>