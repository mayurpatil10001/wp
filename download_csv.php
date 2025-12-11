<?php
if(!isset($_GET['camp_id'])) exit;

$camp_id = intval($_GET['camp_id']);
include(__DIR__ . "/connection/connection.php");

// Get CSV file path from DB
$sql = $conn->prepare("SELECT number_file FROM campaigns WHERE id=?");
$sql->bind_param("i", $camp_id);
$sql->execute();
$sql->bind_result($number_file);
$sql->fetch();
$sql->close();
$conn->close();

if($number_file && file_exists("../".$number_file)){
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="'.basename($number_file).'"');
    readfile("../".$number_file);
    exit;
} else {
    die("❌ CSV file not found.");
}
?>