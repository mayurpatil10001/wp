<?php
session_start();

// Generic entry point: send logged-in users to their own dashboards
$role = isset($_SESSION['user_role']) ? (int)$_SESSION['user_role'] : null;
$loggedIn = !empty($_SESSION['user_logged_in']);

if ($loggedIn) {
    switch ($role) {
        case 4: // Admin
            header('Location: dashboard.php');
            exit;
        case 1: // Reseller
            header('Location: reseller_panel/reseller_dashboard.php');
            exit;
        case 2: // Miniadmin type 1
        case 3: // Miniadmin type 2
            header('Location: miniadmin_panel/miniadmin_run_campaign.php');
            exit;
        default: // Normal user (0 or anything else)
            header('Location: user_client/Dashboard.php');
            exit;
    }
}

// Not logged in -> go to main login page
header('Location: admin_login.php');
exit;
?>
