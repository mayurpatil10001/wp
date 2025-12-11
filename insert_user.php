<?php
include(__DIR__ . "/connection/connection.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['user_username'];
    $password = $_POST['user_password'];
    $name     = $_POST['user_name'];
    $email    = $_POST['user_email'];
    $company  = $_POST['user_company'];
    $city     = $_POST['user_city'];

    // insert query
    $sql = "INSERT INTO `wa_user` 
            (user_username, user_password, user_name, user_email, user_company, user_city, user_created_date) 
            VALUES 
            ('$username', '$password', '$name', '$email', '$company', '$city', CURDATE())";

    if ($connection->query($sql) === TRUE) {
        echo "✅ New user inserted successfully!";
    } else {
        echo "❌ Error: " . $connection->error;
    }
}
?>