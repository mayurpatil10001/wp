<?php
session_start();
include(__DIR__ . "/connection/connection.php"); // provides $connection (mysqli)

// optional helper (if you created it)
if (file_exists(__DIR__ . '/otp_functions.php')) {
    require_once __DIR__ . '/otp_functions.php';
}

if (empty($_SESSION['otp_user_id'])) {
    die('No pending login. Start from login page.');
}

$user_id = (int) $_SESSION['otp_user_id'];
$send_to = trim($_POST['send_to'] ?? '');
if ($send_to === '') die('No number selected.');

// Validate that number belongs to user
$sql = "SELECT user_mobile, user_mobile2 FROM wa_user WHERE user_id = ? LIMIT 1";
$stmt = $connection->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$stmt->bind_result($m1, $m2);
$stmt->fetch();
$stmt->close();

$allowed = [];
if (!empty($m1)) $allowed[] = $m1;
if (!empty($m2)) $allowed[] = $m2;
if (!in_array($send_to, $allowed)) die('Invalid number selected.');

// Rate-limit: check last OTP sent time (optional simple check)
$chk = $connection->prepare("SELECT created_at FROM user_otps WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
$chk->bind_param('i', $user_id);
$chk->execute();
$chk->bind_result($last_created);
$chk->fetch();
$chk->close();
if (!empty($last_created) && (time() - strtotime($last_created) < 30)) {
    die('Please wait 30 seconds before requesting a new OTP.');
}

// Generate OTP
try {
    $otp = (string) random_int(100000, 999999);
} catch (Exception $e) {
    // fallback
    $otp = strval(mt_rand(100000, 999999));
}

$expires_at = date('Y-m-d H:i:s', strtotime('+10 minutes'));
$otp_hash = password_hash($otp, PASSWORD_DEFAULT);

// Insert into DB
$ins = $connection->prepare("INSERT INTO user_otps (user_id, otp_hash, send_to, expires_at) VALUES (?, ?, ?, ?)");
$ins->bind_param('isss', $user_id, $otp_hash, $send_to, $expires_at);
if (!$ins->execute()) {
    $ins->close();
    die('Failed to create OTP. Try again later.');
}
$ins->close();

// Send SMS (use send_sms if available, else log)
$message = "Your login OTP is: $otp. It is valid for 10 minutes.";
$sent = false;
if (function_exists('send_sms')) {
    $sent = send_sms($send_to, $message);
} else {
    // log to file for testing
    file_put_contents(__DIR__ . '/otp_send_log.txt', date('c') . " -> To: $send_to | OTP: $otp\n", FILE_APPEND);
    $sent = true;
}

if ($sent) {
    // show OTP entry UI (simple)
    echo "<!doctype html><html><head><meta charset='utf-8'><title>Enter OTP</title></head><body>";
    echo "<p>OTP has been sent to number ending with " . htmlspecialchars(substr($send_to, -4)) . ".</p>";
    echo '<form method="post" action="verify_otp.php">
            <input type="text" name="otp_code" maxlength="6" pattern="\d{6}" placeholder="Enter 6-digit OTP" required>
            <button type="submit">Verify OTP</button>
          </form>';
    echo "<p>If you didn't receive it, wait a moment and request again from the login page.</p>";
    echo "</body></html>";
    exit;
} else {
    die('Failed to send OTP. Try again later.');
}
