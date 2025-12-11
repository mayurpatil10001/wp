<?php
$mysqli = new mysqli('localhost', 'wapanelpropro', 'CorrectPasswordHere', 'wapro');

if ($mysqli->connect_error) {
    die("❌ Connection failed: " . $mysqli->connect_error);
} else {
    echo "✅ Database connected successfully!";
}
