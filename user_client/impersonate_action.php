<?php
// user_client/impersonate_action.php
session_start();
include(__DIR__ . "/../connection/connection.php");
// require someone logged in (admin/reseller/miniadmin)
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_logged_in'])) {
    die("❌ You must be logged in to impersonate.");
}
// get incoming id (POST preferred from modal, fallback to GET)
$userId = $_POST['target_user_id'] ?? $_GET['user_id'] ?? null;
if (!$userId) {
    die("❌ No user specified!");
}
$userId = intval($userId);
// fetch target user
$stmt = $conn->prepare("SELECT * FROM wa_user WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    die("❌ User not found!");
}
$target = $res->fetch_assoc();
$stmt->close();
// current session actor
$currentUserId = $_SESSION['user_id'] ?? 0;
$currentUserRole = $_SESSION['user_role'] ?? null; // may be 0/1/2
// helper: check hierarchy (recursive)
function isUserUnderReseller($checkUserId, $resellerId, $conn) {
    if (!$resellerId) return false;
    $stmt = $conn->prepare("SELECT user_parent_id FROM wa_user WHERE user_id = ?");
    $stmt->bind_param("i", $checkUserId);
    $stmt->execute();
    $r = $stmt->get_result();
    if(!$r || $r->num_rows === 0) {
        $stmt->close();
        return false;
    }
    $row = $r->fetch_assoc();
    $stmt->close();
    // direct parent match
    if ((int)$row['user_parent_id'] === (int)$resellerId) return true;
    // if parent becomes 0 or negative, stop recursion
    if (empty($row['user_parent_id']) || (int)$row['user_parent_id'] <= 0) return false;
    // recursive: check parent chain
    return isUserUnderReseller((int)$row['user_parent_id'], $resellerId, $conn);
}
// ALLOW RULES:
// - Admin (user_role==2) = full bypass (can impersonate anyone).
// - If current user is reseller (role==1) or miniadmin (role==2 but different semantics),
//   then target must be under their control (isUserUnderReseller).
// - If currentUserRole is null but session has admin flag, allow (backcompat).
$actorIsAdmin = ($currentUserRole === 2) || !empty($_SESSION['admin_logged_in']);
// if actor is not admin -> enforce hierarchy check
if (!$actorIsAdmin) {
    $allowed = isUserUnderReseller($userId, $currentUserId, $conn);
    if (!$allowed) {
        die("❌ Unauthorized access! This user is not under your control.");
    }
}
// Set session as impersonated user
// (Keep note: you might want to log this impersonation action in DB/audit)
$_SESSION['user_logged_in']    = $target['user_username'];
$_SESSION['user_id']           = (int)$target['user_id'];
$_SESSION['user_parent_id']    = (int)$target['user_parent_id'];
$_SESSION['user_role']         = (int)$target['user_role'];
// Redirect based on target role (with fallback chain checks)
$role = (int)$target['user_role'];
$parent = (int)$target['user_parent_id'];
// You said miniadmin should go to miniadmin_run_campaign.php
if ($role === 0) {
    header("Location: /user_client/Dashboard.php");
    exit;
}
// reseller
if ($role === 1) {
    header("Location: /reseller_panel/reseller_dashboard.php");
    exit;
}
// miniadmin (some installs used parent_id==3 for miniadmin detection)
if ($role === 2 || $parent === 3) {
    header("Location: /miniadmin_panel/miniadmin_run_campaign.php");
    exit;
}
// fallback: if role unknown, try to redirect to user dashboard
header("Location: /user_client/Dashboard.php");
exit;