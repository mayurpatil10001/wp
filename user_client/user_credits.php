<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
   header("Location: /dashboard.php");
   exit;
}

include(__DIR__ . "/../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php");

$userName = $_SESSION['user_logged_in'];

// Get user details from wa_user table
$userQuery = "SELECT user_id, user_username FROM wa_user WHERE TRIM(user_username) = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("s", $userName);
$stmt->execute();
$userResult = $stmt->get_result();
$userData = $userResult->fetch_assoc();

if (!$userData) {
    die("User not found!");
}

$userId = $userData['user_id'];

// Fetch admin credits from wa_manage_credit table
$adminCreditsQuery = "SELECT 
                        credit_id as id,
                        'admin_credit' as type,
                        credit_balance_type,
                        credit_balance as amount,
                        credit_current_balance,
                        credit_note as description,
                        credit_timestamp as date_time
                      FROM wa_manage_credit 
                      WHERE credit_user_id = ?";

// Fetch campaign deductions from campaigns table
$campaignsQuery = "SELECT 
                    id,
                    'campaign' as type,
                    campaign_name as description,
                    number_count,
                    created_at as date_time,
                    campaign_report as status
                   FROM campaigns 
                   WHERE TRIM(user_name) = ?";

// Combine both queries with UNION
$combinedQuery = "
    SELECT 
        credit_id as id,
        'admin_credit' as entry_type,
        credit_balance_type,
        credit_balance as amount,
        credit_current_balance,
        credit_note as description,
        NULL as number_count,
        NULL as status,
        credit_timestamp as date_time
    FROM wa_manage_credit 
    WHERE credit_user_id = ?
    
    UNION ALL
    
    SELECT 
        id,
        'campaign' as entry_type,
        NULL as credit_balance_type,
        number_count as amount,
        NULL as credit_current_balance,
        campaign_name as description,
        number_count,
        campaign_report as status,
        created_at as date_time
    FROM campaigns 
    WHERE TRIM(user_name) = ?
    
    ORDER BY date_time DESC
";

$stmt = $conn->prepare($combinedQuery);
$stmt->bind_param("is", $userId, $userName);
$stmt->execute();
$historyResult = $stmt->get_result();

// Cost per message for campaigns
$costPerMessage = 1; // Modify according to your pricing
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>User Credits</title>

<!-- Bootstrap & Font Awesome -->
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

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

.table-responsive {
  border-radius: 15px;
  overflow: hidden;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  background: #fff;
}

#creditsTable {
  margin: 0 !important;
  border-collapse: separate !important;
  border-spacing: 0 !important;
  width: 100% !important;
}

#creditsTable thead {
  background: linear-gradient(135deg, var(--maroon-bot), var(--maroon-mid)) !important;
  color: #fff !important;
}

#creditsTable thead th {
  padding: 16px 12px !important;
  font-weight: 800 !important;
  font-size: 14px !important;
  text-transform: uppercase !important;
  letter-spacing: 0.5px !important;
  border: none !important;
  text-align: center !important;
  vertical-align: middle !important;
}

#creditsTable thead th:first-child {
  border-top-left-radius: 10px;
}

#creditsTable thead th:last-child {
  border-top-right-radius: 10px;
}

#creditsTable tbody tr {
  background: #fff !important;
  transition: all 0.25s ease !important;
  border-bottom: 1px solid var(--beige-border) !important;
}

#creditsTable tbody tr:hover {
  background: linear-gradient(90deg, #fff8f0, #ffeee0) !important;
  transform: scale(1.01) !important;
  box-shadow: 0 3px 12px rgba(122, 28, 28, 0.15) !important;
}

#creditsTable tbody td {
  padding: 14px 12px !important;
  font-size: 14px !important;
  color: var(--beige-text) !important;
  font-weight: 600 !important;
  border: none !important;
  text-align: center !important;
  vertical-align: middle !important;
}

.badge-add { 
  background: linear-gradient(135deg, #27ae60, #229954) !important;
  color: #fff !important;
  padding: 6px 14px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 12px !important;
  text-transform: uppercase !important;
  letter-spacing: 0.5px !important;
  box-shadow: 0 3px 10px rgba(39, 174, 96, 0.3) !important;
}

.badge-deduct { 
  background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
  color: #fff !important;
  padding: 6px 14px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 12px !important;
  text-transform: uppercase !important;
  letter-spacing: 0.5px !important;
  box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3) !important;
}

.badge-pending {
  background: #ffc107 !important;
  color: #000 !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 12px !important;
}

.badge-process {
  background: #17a2b8 !important;
  color: #fff !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 12px !important;
}

.badge-completed {
  background: #28a745 !important;
  color: #fff !important;
  padding: 6px 12px !important;
  border-radius: 8px !important;
  font-weight: 700 !important;
  font-size: 12px !important;
}

.alert-info {
  background: var(--beige-base) !important;
  border: 2px solid var(--maroon-mid) !important;
  color: var(--maroon-bot) !important;
  border-radius: 15px !important;
  padding: 20px !important;
  font-weight: 700 !important;
  font-size: 16px !important;
  box-shadow: 0 4px 15px rgba(122, 28, 28, 0.2) !important;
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
  #creditsTable {
    font-size: 12px !important;
  }
  #creditsTable thead th,
  #creditsTable tbody td {
    padding: 10px 8px !important;
  }
}

@media (max-width: 576px){
  h2 {
    font-size: 20px !important;
  }
}
</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <div class="logo-circle"><img src="/bulkwhatsappnew.jpg" alt="Logo"></div>
  <ul>
    <li><a href="Dashboard.php"><i class="fas fa-home"></i> Dashboard</a></li>
    <li><a href="user_campaign.php"><i class="fas fa-bullhorn"></i> Campaign</a></li>
    <li><a href="campaign_report.php"><i class="fas fa-chart-bar"></i> Campaign Report</a></li>
    <li><a href="user_credits.php" class="active"><i class="fas fa-credit-card"></i> Credits</a></li>
    <li><a href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
  </ul>
</div>

<!-- Ticker -->
<div class="ticker"><span>🚨 WhatsApp Campaign Time: Mon–Sat, 10:00 AM – 7:00 PM • Please plan accordingly ✅</span></div>

<!-- Logout Button -->
<a href="../logout.php" class="logout-float"><i class="fas fa-sign-out-alt"></i></a>

<!-- Content -->
<div class="content">
  <h2 class="mb-4" style="color: #fff; font-weight: 800; text-shadow: 2px 2px 8px rgba(0,0,0,0.3);"><i class="fas fa-history"></i> Credit Transaction History</h2>

  <?php if($historyResult && $historyResult->num_rows > 0): ?>
  <div class="table-responsive">
    <table id="creditsTable" class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Type</th>
          <th>Description</th>
          <th>Amount</th>
          <th>Balance After</th>
          <th>Date & Time</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $historyResult->fetch_assoc()): ?>
          <?php if($row['entry_type'] == 'admin_credit'): 
            // Admin Credit Entry
            $isCredit = ($row['credit_balance_type'] == 'credit' || $row['credit_balance_type'] == 'Credit');
          ?>
          <tr>
            <td><?= htmlspecialchars($row['id']) ?></td>
            <td>
              <?php if($isCredit): ?>
                <span class="badge-add">Credit Added</span>
              <?php else: ?>
                <span class="badge-deduct">Credit Deducted</span>
              <?php endif; ?>
            </td>
            <td><strong><?= htmlspecialchars($row['description']) ?></strong></td>
            <td>
              <?php if($isCredit): ?>
                <span class="badge-add">+₹<?= number_format($row['amount'], 2) ?></span>
              <?php else: ?>
                <span class="badge-deduct">-₹<?= number_format($row['amount'], 2) ?></span>
              <?php endif; ?>
            </td>
            <td><strong>₹<?= number_format($row['credit_current_balance'], 2) ?></strong></td>
            <td><?= date('d-M-Y h:i A', strtotime($row['date_time'])) ?></td>
            <td><span class="badge-completed">Completed</span></td>
          </tr>
          <?php else: 
            // Campaign Entry (Credit Deduction)
            $creditsUsed = $row['number_count'] * $costPerMessage;
          ?>
          <tr>
            <td><?= htmlspecialchars($row['id']) ?></td>
            <td><span class="badge-deduct">Campaign</span></td>
            <td><?= htmlspecialchars($row['description']) ?> <br><small>(<?= number_format($row['number_count']) ?> messages)</small></td>
            <td><span class="badge-deduct">-₹<?= number_format($creditsUsed, 2) ?></span></td>
            <td>-</td>
            <td><?= date('d-M-Y h:i A', strtotime($row['date_time'])) ?></td>
            <td>
              <?php 
                $status = $row['status'];
                if ($status == 'Run') {
                    echo '<span class="badge-pending">Pending</span>';
                } elseif ($status == 'Process') {
                    echo '<span class="badge-process">Processing</span>';
                } elseif ($status == 'Done') {
                    echo '<span class="badge-completed">Completed</span>';
                } else {
                    echo '<span class="badge-pending">' . htmlspecialchars($status) . '</span>';
                }
              ?>
            </td>
          </tr>
          <?php endif; ?>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="alert alert-info text-center">
    <i class="fas fa-info-circle"></i> No transaction history found. Start your first campaign!
  </div>
  <?php endif; ?>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize DataTable
    if($('#creditsTable tbody tr').length > 0) {
        $('#creditsTable').DataTable({
            order: [[5, 'desc']], // Sort by date column
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            language: {
                emptyTable: "No transaction history available"
            }
        });
    }
});
</script>

</body>
</html>