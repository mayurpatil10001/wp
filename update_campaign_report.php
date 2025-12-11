<?php
include(__DIR__ . "/connection/connection.php");

if(isset($_POST['campaign_id']) && isset($_POST['campaign_report'])){
    $id = intval($_POST['campaign_id']);
    $report = $_POST['campaign_report'];

    $update = $conn->query("UPDATE campaigns SET campaign_report='$report' WHERE id=$id");

    if($update){
        echo "Status updated successfully!";
    } else {
        echo "Error updating status.";
    }
}
?>