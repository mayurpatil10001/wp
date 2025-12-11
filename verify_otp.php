<?php
session_start();
include(__DIR__ . "/connection/connection.php"); // provides $connection (mysqli)

if (empty($_SESSION['otp_user_id'])) {
    die('No pending login. Start from login page.');
}

$user_id = (int) $_SESSION['otp_user_id'];
$otp_code = trim($_POST['otp_code'] ?? '');
if ($otp_code === '') die('Enter OTP.');

// Fetch latest unused OTP row for this user
$sql = "SELECT id, otp_hash, expires_at, attempts, used FROM user_otps WHERE user_id = ? AND used = 0 ORDER BY created_at DESC LIMIT 1";
$stmt = $connection->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($id, $otp_hash, $expires_at, $attempts, $used);
$found = $stmt->fetch();
$stmt->close();

if (!$found) die('No OTP request found.');

// Check expiry
if (new DateTime() > new DateTime($expires_at)) {
    die('OTP expired. Please start login again.');
}

// Attempts limit
if ($attempts >= 5) {
    die('Too many attempts. Request a new OTP.');
}

// Verify OTP
if (password_verify($otp_code, $otp_hash)) {
    // mark OTP used
    $u = $connection->prepare("UPDATE user_otps SET used = 1 WHERE id = ?");
    $u->bind_param('i', $id);
    $u->execute();
    $u->close();

    // fetch user details to set session
    $s = $connection->prepare("SELECT user_id, user_username, user_role, user_parent_id FROM wa_user WHERE user_id = ? LIMIT 1");
    $s->bind_param('i', $user_id);
    $s->execute();
    $s->bind_result($uid, $username, $role, $parent_id);
    $s->fetch();
    $s->close();

    // create user session (matching your previous vars)
    session_regenerate_id(true);
    $_SESSION['user_logged_in'] = $username;
    $_SESSION['user_id'] = (int)$uid;
    $_SESSION['user_parent_id'] = (int)$parent_id;
    $_SESSION['user_role'] = (int)$role;

    // keep admin compatibility
    $_SESSION['admin_logged_in'] = $uid;
    $_SESSION['admin_username'] = $username;

    // clear pending
    unset($_SESSION['otp_user_id'], $_SESSION['otp_username']);

    // Redirect based on role (same mapping)
    if ($role === 0) { header("Location: /user_client/Dashboard.php"); exit; }
    if ($role === 1) { header("Location: /reseller_panel/reseller_dashboard.php"); exit; }
    if ($role === 2 || $role === 3) { header("Location: /miniadmin_panel/miniadmin_run_campaign.php"); exit; }
    if ($role === 4) { header("Location: /dashboard.php"); exit; }

    header("Location: /dashboard.php");
    exit;
} else {
    // increment attempts
    $up = $connection->prepare("UPDATE user_otps SET attempts = attempts + 1 WHERE id = ?");
    $up->bind_param('i', $id);
    $up->execute();
    $up->close();
    die('Incorrect OTP. Try again.');
}
