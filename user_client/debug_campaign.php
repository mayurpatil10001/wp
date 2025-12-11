<?php
session_start();
include("../connection/connection.php");

echo "<h2>🔍 Campaign Debug Report</h2>";
echo "<hr>";

// 1️⃣ CHECK SESSION
echo "<h3>1️⃣ SESSION INFO</h3>";
echo "Session Username: '" . ($_SESSION['user_logged_in'] ?? 'NOT SET') . "'<br>";
echo "Session Length: " . strlen($_SESSION['user_logged_in'] ?? '') . " characters<br>";
echo "<hr>";

// 2️⃣ CHECK DATABASE - Get user_id
$user_username = $_SESSION['user_logged_in'] ?? '';
$user_query = $connection->query("SELECT user_id, user_name, user_username FROM wa_user WHERE user_username = '$user_username' LIMIT 1");

echo "<h3>2️⃣ USER TABLE DATA</h3>";
if($user_query && $user_query->num_rows > 0){
    $user_data = $user_query->fetch_assoc();
    echo "✅ User Found!<br>";
    echo "User ID: " . $user_data['user_id'] . "<br>";
    echo "User Name: " . $user_data['user_name'] . "<br>";
    echo "User Username: " . $user_data['user_username'] . "<br>";
    $user_id = $user_data['user_id'];
} else {
    echo "❌ User NOT Found in wa_user table<br>";
    exit;
}
echo "<hr>";

// 3️⃣ CHECK CAMPAIGNS TABLE
echo "<h3>3️⃣ CAMPAIGNS TABLE DATA</h3>";

// Show all campaigns with this username
$campaign_query = $connection->query("SELECT * FROM campaigns WHERE user_name = '$user_username' ORDER BY created_at DESC");
echo "<strong>Query:</strong> SELECT * FROM campaigns WHERE user_name = '$user_username'<br>";
echo "<strong>Rows Found:</strong> " . ($campaign_query ? $campaign_query->num_rows : 0) . "<br><br>";

if($campaign_query && $campaign_query->num_rows > 0){
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>User Name (in DB)</th><th>Campaign Name</th><th>Created At</th><th>Numbers Count</th></tr>";
    while($row = $campaign_query->fetch_assoc()){
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>'" . $row['user_name'] . "' (len: " . strlen($row['user_name']) . ")</td>";
        echo "<td>" . $row['campaign_name'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "<td>" . $row['number_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ No campaigns found with user_name = '$user_username'<br><br>";
    
    // Show ALL usernames in campaigns table
    echo "<strong>All usernames currently in campaigns table:</strong><br>";
    $all_users = $connection->query("SELECT DISTINCT user_name FROM campaigns");
    if($all_users && $all_users->num_rows > 0){
        while($u = $all_users->fetch_assoc()){
            echo "- '" . $u['user_name'] . "' (length: " . strlen($u['user_name']) . ")<br>";
        }
    }
}
echo "<hr>";

// 4️⃣ CHECK LATEST 5 CAMPAIGNS (REGARDLESS OF USER)
echo "<h3>4️⃣ LATEST 5 CAMPAIGNS IN DATABASE</h3>";
$latest = $connection->query("SELECT id, user_name, campaign_name, created_at FROM campaigns ORDER BY created_at DESC LIMIT 5");
if($latest && $latest->num_rows > 0){
    echo "<table border='1' cellpadding='5' style='border-collapse:collapse;'>";
    echo "<tr><th>ID</th><th>User Name</th><th>Campaign Name</th><th>Created At</th></tr>";
    while($row = $latest->fetch_assoc()){
        $match = ($row['user_name'] == $user_username) ? "✅ MATCH" : "❌ NO MATCH";
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>'" . $row['user_name'] . "' $match</td>";
        echo "<td>" . $row['campaign_name'] . "</td>";
        echo "<td>" . $row['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}
echo "<hr>";

// 5️⃣ CHARACTER COMPARISON
echo "<h3>5️⃣ CHARACTER-BY-CHARACTER COMPARISON</h3>";
echo "Checking if there are hidden characters...<br><br>";

$all_campaigns = $connection->query("SELECT DISTINCT user_name FROM campaigns");
if($all_campaigns){
    while($camp = $all_campaigns->fetch_assoc()){
        $db_username = $camp['user_name'];
        echo "<strong>DB Username:</strong> '$db_username'<br>";
        echo "<strong>Session Username:</strong> '$user_username'<br>";
        echo "<strong>Are they equal?</strong> " . ($db_username == $user_username ? "✅ YES" : "❌ NO") . "<br>";
        echo "<strong>Trimmed equal?</strong> " . (trim($db_username) == trim($user_username) ? "✅ YES" : "❌ NO") . "<br>";
        echo "<strong>DB Length:</strong> " . strlen($db_username) . " chars<br>";
        echo "<strong>Session Length:</strong> " . strlen($user_username) . " chars<br>";
        
        // Show each character
        echo "<strong>DB Chars:</strong> ";
        for($i = 0; $i < strlen($db_username); $i++){
            echo ord($db_username[$i]) . " ";
        }
        echo "<br>";
        
        echo "<strong>Session Chars:</strong> ";
        for($i = 0; $i < strlen($user_username); $i++){
            echo ord($user_username[$i]) . " ";
        }
        echo "<br><hr>";
    }
}

echo "<h3>✅ DEBUG COMPLETE</h3>";
echo "Please share the output of this page!";
?>