<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

echo "<!DOCTYPE html>
<html>
<head>
<meta charset='utf-8'>
<title>Session & Database Debug</title>
<style>
body { font-family: monospace; padding: 20px; background: #f5f5f5; }
.box { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
h2 { color: #001f3f; border-bottom: 2px solid #0074d9; padding-bottom: 10px; }
.success { color: green; font-weight: bold; }
.error { color: red; font-weight: bold; }
pre { background: #f8f8f8; padding: 15px; border-radius: 5px; overflow-x: auto; }
table { width: 100%; border-collapse: collapse; margin: 10px 0; }
table th, table td { padding: 10px; text-align: left; border: 1px solid #ddd; }
table th { background: #001f3f; color: white; }
</style>
</head>
<body>";

echo "<div class='box'>";
echo "<h2>🔍 SESSION DEBUG</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
echo "</div>";

echo "<div class='box'>";
echo "<h2>✅ SESSION CHECKS</h2>";
echo "<table>";
echo "<tr><th>Check</th><th>Status</th><th>Value</th></tr>";

// Check user_logged_in
if(isset($_SESSION['user_logged_in'])){
    echo "<tr><td>user_logged_in</td><td class='success'>✅ SET</td><td>" . htmlspecialchars($_SESSION['user_logged_in']) . "</td></tr>";
} else {
    echo "<tr><td>user_logged_in</td><td class='error'>❌ NOT SET</td><td>-</td></tr>";
}

// Check user_id
if(isset($_SESSION['user_id'])){
    echo "<tr><td>user_id</td><td class='success'>✅ SET</td><td>" . $_SESSION['user_id'] . "</td></tr>";
} else {
    echo "<tr><td>user_id</td><td class='error'>❌ NOT SET</td><td>-</td></tr>";
}

// Check user_parent_id
if(isset($_SESSION['user_parent_id'])){
    $parent_id = $_SESSION['user_parent_id'];
    if($parent_id == 3){
        echo "<tr><td>user_parent_id</td><td class='success'>✅ CORRECT (3)</td><td>$parent_id</td></tr>";
    } else {
        echo "<tr><td>user_parent_id</td><td class='error'>❌ WRONG VALUE</td><td>$parent_id (needs to be 3)</td></tr>";
    }
} else {
    echo "<tr><td>user_parent_id</td><td class='error'>❌ NOT SET</td><td>-</td></tr>";
}

echo "</table>";
echo "</div>";

// Database Check
if(isset($_SESSION['user_id'])){
    echo "<div class='box'>";
    echo "<h2>🗄️ DATABASE CHECK (wa_user table)</h2>";
    
    $user_id = $_SESSION['user_id'];
    $query = "SELECT user_id, user_username, user_parent_id, user_name FROM wa_user WHERE user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows > 0){
        echo "<table>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        $row = $result->fetch_assoc();
        foreach($row as $key => $value){
            echo "<tr><td>$key</td><td>" . htmlspecialchars($value) . "</td></tr>";
        }
        echo "</table>";
        
        // Final verdict
        echo "<h3>📋 FINAL VERDICT:</h3>";
        if($row['user_parent_id'] == 3){
            echo "<p class='success'>✅ Database shows user_parent_id = 3. You ARE a Miniadmin in database!</p>";
        } else {
            echo "<p class='error'>❌ Database shows user_parent_id = " . $row['user_parent_id'] . " (needs to be 3)</p>";
            echo "<p><strong>Fix SQL:</strong></p>";
            echo "<pre>UPDATE wa_user SET user_parent_id = 3 WHERE user_id = $user_id;</pre>";
        }
    } else {
        echo "<p class='error'>❌ User not found in database!</p>";
    }
    $stmt->close();
    echo "</div>";
}

// Access Test
echo "<div class='box'>";
echo "<h2>🚪 ACCESS TEST</h2>";
if(!isset($_SESSION['user_logged_in'])){
    echo "<p class='error'>❌ FAIL: Not logged in</p>";
} elseif(!isset($_SESSION['user_parent_id']) || $_SESSION['user_parent_id'] != 3){
    echo "<p class='error'>❌ FAIL: user_parent_id not set or not equal to 3</p>";
    echo "<p><strong>Current value:</strong> " . (isset($_SESSION['user_parent_id']) ? $_SESSION['user_parent_id'] : 'NOT SET') . "</p>";
} else {
    echo "<p class='success'>✅ PASS: You should have access to Miniadmin panel!</p>";
}
echo "</div>";

$conn->close();

echo "</body></html>";
?>