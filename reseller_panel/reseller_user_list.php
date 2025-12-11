<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

/*--------------------------------------
  ACCESS CONTROL — ONLY LOGGED-IN RESELLER
---------------------------------------*/
if (!isset($_SESSION['user_logged_in']) || empty($_SESSION['user_id'])) {
    die("❌ Access denied!");
}

$resellerId = (int)$_SESSION['user_id'];

/*--------------------------------------
  VERIFY RESLLER ROLE
---------------------------------------*/
$stmt = $conn->prepare("SELECT user_role FROM wa_user WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $resellerId);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();
$stmt->close();

if (!$data || (int)$data['user_role'] !== 1) {
    die("❌ Unauthorized access!");
}

/*--------------------------------------
  FUNCTION: GET ALL USERS UNDER THIS RESELLER (RECURSIVE)
---------------------------------------*/
function getAllUsersUnderReseller($parentId, $conn) {
    $users = [];

    $stmt = $conn->prepare("SELECT * FROM wa_user WHERE user_parent_id = ? ORDER BY user_id DESC");
    $stmt->bind_param("i", $parentId);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        // Add this user to list
        $users[] = $row;

        // If this user is a RESELLER, fetch his users too
        if ((int)$row['user_role'] === 1) {
            $childUsers = getAllUsersUnderReseller($row['user_id'], $conn);
            $users = array_merge($users, $childUsers);
        }
    }

    return $users;
}

/*--------------------------------------
  FINAL USER LIST FOR RESELLER
---------------------------------------*/
$allUsers = getAllUsersUnderReseller($resellerId, $conn);

/*--------------------------------------
  SUBUSER COUNT MAP
---------------------------------------*/
$subCounts = [];
$q = $conn->query("SELECT user_parent_id, COUNT(*) AS total FROM wa_user GROUP BY user_parent_id");
while ($r = $q->fetch_assoc()) {
    $subCounts[$r['user_parent_id']] = (int)$r['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reseller | User List</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">

<style>
/* =========================
   ADMIN MAROON THEME - APPLY TO RESELLER PAGE
   Paste into <head> replacing the existing <style> block or add to main CSS (end)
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
*{box-sizing:border-box}
html,body{height:100%; margin:0; padding:0; font-family:"Segoe UI", Tahoma, sans-serif;}

/* page bg */
body{
  background: linear-gradient(135deg,#b56a6a 0%, #9e4f4f 35%, #7a2f2f 70%, #5a1a1a 100%) !important;
  display:flex;
}

/* SIDEBAR (exact admin style) */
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

/* CONTENT wrapper */
.main-content, .content { margin-left:260px !important; padding:90px 28px 36px !important; width:calc(100% - 260px); min-height:100vh; color:#fff; }

/* card-like */
.table-container, .card-like {
  background: var(--beige-base) !important;
  color: var(--beige-text) !important;
  border-radius:14px !important;
  padding:22px !important;
  border: 1px solid var(--beige-border) !important;
  box-shadow: 0 12px 30px rgba(80,50,30,0.18) !important;
}

/* table */
.table { width:100% !important; margin-bottom:0 !important; }
.table thead { background: rgba(0,0,0,0.08); color:var(--beige-text) !important; font-weight:700; }
.table thead th { padding:12px; text-align:center; }
.table tbody tr td { background: rgba(255,255,255,0.02) !important; color:#111 !important; vertical-align:middle !important; text-align:center; }

/* column widths (if needed) - same as admin */
.table th:nth-child(1), .table td:nth-child(1) { width:50px !important; }
.table th:nth-child(2), .table td:nth-child(2) { width:120px !important; }
.table th:nth-child(3), .table td:nth-child(3) { width:130px !important; }
.table th:nth-child(4), .table td:nth-child(4) { width:100px !important; }
.table th:nth-child(5), .table td:nth-child(5) { width:90px !important; }
.table th:nth-child(6), .table td:nth-child(6) { width:70px !important; }
.table th:nth-child(7), .table td:nth-child(7) { width:100px !important; }

/* DP thumb exactly like admin */
.dp-thumb { width:40px !important; height:40px !important; border-radius:50% !important; object-fit:cover !important; border:2px solid var(--maroon-2) !important; transition:all .25s ease !important; }
.dp-thumb:hover { transform:scale(1.15) !important; border-color:var(--accent) !important; box-shadow:0 4px 12px rgba(122,28,28,0.25) !important; }

/* Buttons */
.btn-info, .btn-primary, .btn-success, .btn-warning {
  font-weight:600 !important; border:none !important; border-radius:8px !important;
}
.btn-primary { background: linear-gradient(135deg,var(--maroon-2),var(--maroon-3)) !important; color:#fff !important; box-shadow:0 6px 18px rgba(90,26,26,0.25) !important; }
.btn-success { background: linear-gradient(135deg,#5b8b5b,#3d6b3d) !important; color:#fff !important; }
.btn-warning { background: linear-gradient(135deg,#d4a59a,#b56a6a) !important; color:var(--beige-text) !important; }

/* pagination & datatables visibility */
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
.dataTables_wrapper .dataTables_paginate .paginate_button.current,
.pagination .page-item.active .page-link {
  background: linear-gradient(135deg,var(--maroon-2),var(--maroon-3)) !important;
  color: #fff !important;
}

/* select / select2 adjustments */
.add-select, select.form-control, .select2-container--default .select2-selection--single {
  height:44px !important; border-radius:10px !important; border:2px solid var(--beige-border) !important; background:#fff !important; color:var(--beige-text) !important;
}

/* switch */
.switch { position:relative; display:inline-block; width:55px; height:30px; }
.slider { position:absolute; cursor:pointer; top:0; left:0; right:0; bottom:0; background:#ccc; transition:.4s; border-radius:34px; }
.slider:before { position:absolute; content:""; height:24px; width:24px; left:3px; bottom:3px; background:white; transition:.4s; border-radius:50%; }
input:checked + .slider { background: var(--maroon-2) !important; }
input:checked + .slider:before { transform:translateX(24px); }

/* modal maroon theming */
.modal-header { background: linear-gradient(135deg, var(--maroon-2), var(--maroon-3)) !important; color:#fff !important; border-top-left-radius:20px !important; border-top-right-radius:20px !important; }
.modal-content { border-radius:20px !important; }

/* floating logout */
.logout-float{ position:fixed; bottom:20px; right:20px; background:rgba(0,0,0,0.36); color:#fff; padding:12px 14px; border-radius:50%; box-shadow:0 8px 22px rgba(0,0,0,0.45); z-index:10000; }

/* responsive */
@media (max-width:900px){ .sidebar{width:220px;} .ticker{left:220px; width:calc(100% - 220px);} .main-content{margin-left:220px; width:calc(100% - 220px);} }
@media (max-width:600px){ .sidebar{position:relative; width:100%; border-radius:0;} .ticker{left:0; width:100%; top:60px;} .main-content{margin-left:0; padding:150px 12px 20px;} }

</style>
</head>
<body>

<div class="sidebar">
  <div class="logo-circle"><img src="../bulkwhatsappnew.jpg"></div>
  <ul>
    <li><a href="reseller_dashboard.php">Dashboard</a></li>
    <li><a href="reseller_campaign.php">Campaign</a></li>
    <li><a href="reseller_campaign_report.php">Campaign Report</a></li>
    <li><a class="active" href="reseller_user_list.php">User List</a></li>
    <li><a href="reseller_credit_manage.php">Credit Manage</a></li>
    <li><a href="profile.php">Profile</a></li>
  </ul>
</div>

<div class="ticker">
  <span>🚨 WhatsApp Campaign Time: Mon–Sat • 10 AM – 7 PM • Plan accordingly</span>
</div>

<a href="../logout.php" class="logout-float"><i class="fas fa-sign-out-alt"></i></a>

<div class="main-content">

  <div class="d-flex justify-content-between mb-3">
    <h2><i class="fas fa-users"></i> User List</h2>

    <div class="dropdown">
      <button class="btn btn-primary dropdown-toggle" data-toggle="dropdown">
        <i class="fas fa-user-plus"></i> Add User
      </button>
      <div class="dropdown-menu dropdown-menu-right">
        <a class="dropdown-item" href="reseller_add_user.php?type=virtual"><i class="fas fa-comments"></i> Virtual Campaign</a>
        <a class="dropdown-item" href="reseller_add_user.php?type=dp"><i class="fas fa-image"></i> DP Campaign</a>
        <a class="dropdown-item" href="reseller_add_user.php?type=verified"><i class="fas fa-check-circle"></i> Verified Name</a>
      </div>
    </div>
  </div>

  <div class="table-container">
    <table class="table table-bordered table-hover" id="userTable">
      <thead class="thead-light">
        <tr>
          <th>Sr.No</th>
          <th>Name</th>
          <th>Username</th>
          <th>Reseller</th>
          <th>Type</th>
          <th>SubUsers</th>
          <th>DP Image</th>
          <th>Verified Name</th>
          <th>Login</th>
          <th>Status</th>
          <th>Action</th>
          <th>Date</th>
        </tr>
      </thead>
      <tbody>

<?php
$i = 1;
foreach ($allUsers as $row):

    $uid = (int)$row['user_id'];
    $uname = htmlspecialchars($row['user_name'] ?? '', ENT_QUOTES);
    $uusername = htmlspecialchars($row['user_username'] ?? '', ENT_QUOTES);
    $verified = htmlspecialchars($row['verified_name'] ?? '', ENT_QUOTES);
    $date = htmlspecialchars($row['user_created_date'] ?? '', ENT_QUOTES);
    $dp = $row['dp_image'] ?? '';
    $status = (int)$row['user_status'];

    /* Determine user type label */
    $type = "User";
    if ($row['user_role'] == 1) $type = "Reseller";
    if ($row['user_role'] == 2 || $row['user_role'] == 3) $type = "Mini Admin";
    if ($row['user_role'] == 4) $type = "Admin";

    /* Fetch reseller name */
    $parent = (int)$row['user_parent_id'];
    $resName = "---";
    if ($parent > 0) {
        $p = $conn->query("SELECT user_name FROM wa_user WHERE user_id=$parent LIMIT 1");
        if ($p && $p->num_rows) {
            $resName = htmlspecialchars($p->fetch_assoc()['user_name'], ENT_QUOTES);
        }
    } else {
        $resName = "Admin";
    }
?>

<tr>
  <td><?= $i ?></td>
  <td><?= $uname ?></td>
  <td><?= $uusername ?></td>
  <td><?= $resName ?></td>
  <td><?= $type ?></td>
  <td><?= $subCounts[$uid] ?? 0 ?></td>

  <td>
    <?php if ($dp): ?>
      <div class="d-flex justify-content-center">
        <a href="<?= htmlspecialchars($dp) ?>" target="_blank">
          <img src="<?= htmlspecialchars($dp) ?>" class="dp-thumb">
        </a>
        <a href="<?= htmlspecialchars($dp) ?>" download class="btn btn-sm btn-success ml-2">
          <i class="fas fa-download"></i>
        </a>
      </div>
    <?php else: ?>
      <span class="text-muted">-</span>
    <?php endif; ?>
  </td>

  <td>
    <?php if ($verified): ?>
      <span class="badge badge-success"><i class="fas fa-check-circle"></i> <?= $verified ?></span>
    <?php else: ?>
      <span class="text-muted">-</span>
    <?php endif; ?>
  </td>

  <td>
    <a href="/user_client/impersonate_action.php?user_id=<?= $uid ?>" target="_blank" class="btn btn-primary btn-sm">
      Login
    </a>
  </td>

  <td>
    <label class="switch">
      <input type="checkbox" data-id="<?= $uid ?>" <?= $status ? 'checked' : '' ?> onchange="changeStatus(this)">
      <span class="slider"></span>
    </label>
  </td>

  <td>
    <a href="reseller_add_user.php?edit_user_id=<?= $uid ?>" class="btn btn-sm btn-warning">Edit</a>
  </td>

  <td><?= $date ?></td>
</tr>

<?php 
$i++;
endforeach; 
?>

      </tbody>
    </table>

  </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
$("#userTable").DataTable({
    pageLength: 25,
    order: [[0, "desc"]],
    columnDefs: [
        { orderable: false, targets: [6,7,8,9,10] }
    ]
});

// STATUS CHANGE AJAX
function changeStatus(el) {
    var id = $(el).data("id");
    var newStatus = el.checked ? 1 : 0;

    $.post("/update_user_status.php", {
        user_id: id,
        user_status: newStatus
    })
    .fail(function() {
        alert("Error updating status");
        el.checked = !el.checked;
    });
}
</script>

</body>
</html>
