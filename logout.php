<?php
session_start();

// Sab session variables unset
$_SESSION = [];

// Session cookie bhi delete karo
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Session destroy
session_destroy();

// ✅ ADMIN LOGIN PAGE pe redirect
header("Location: /admin_login.php");
exit();
?>