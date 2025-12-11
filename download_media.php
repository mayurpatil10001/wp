<?php
if(!isset($_GET['camp_id'])) exit;

$camp_id = intval($_GET['camp_id']);
$mediaPDF = __DIR__ . "/uploads/media/campaign_".$camp_id.".pdf";

if(file_exists($mediaPDF)){
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="'.basename($mediaPDF).'"');
    readfile($mediaPDF);
    exit;
} else {
    die("❌ Media PDF not found.");
}
?>