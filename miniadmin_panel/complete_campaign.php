<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


session_start();
include(_DIR_ . "/../connection/connection.php");



if(!isset($_POST['complete_campaign_id'])){
    echo "invalid_request";
    exit;
}

$campaign_id = intval($_POST['complete_campaign_id']);
$done_by = "Mini Admin"; // fixed value
$submit_time = date("Y-m-d H:i:s");

// CSV name from AJAX (may be null)
$csv_file = isset($_POST['csv_file_name']) && strlen(trim($_POST['csv_file_name'])) ? trim($_POST['csv_file_name']) : null;

// If no csv name provided, try to find a candidate in DB (done_report or media_files)
if(!$csv_file){
    $res = $conn->query("SELECT done_report, media_files FROM campaigns WHERE id = $campaign_id LIMIT 1");
    if($res && $row = $res->fetch_assoc()){
        if(!empty($row['done_report'])) {
            $csv_file = $row['done_report'];
        } else {
            $mf = $row['media_files'];
            // try if media_files is JSON list or plain filename and contains a .csv
            $found = '';
            $decoded = json_decode($mf, true);
            if(is_array($decoded)){
                foreach($decoded as $f){
                    if(strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'csv'){ $found = $f; break; }
                }
            } else {
                if(!empty($mf) && strtolower(pathinfo($mf, PATHINFO_EXTENSION)) === 'csv'){
                    $found = $mf;
                }
            }
            if($found) $csv_file = $found;
        }
    }
}

// If we have a CSV filename, try to move it into uploads/csv/
if($csv_file){
    $srcCandidates = [
        _DIR_ . "/../uploads/" . $csv_file,
        _DIR_ . "/../uploads/csv/" . $csv_file,
        _DIR_ . "/../" . $csv_file, // in case stored with path
    ];

    $moved = false;
    $destDir = _DIR_ . "/../uploads/csv/";
    if(!is_dir($destDir)) mkdir($destDir, 0755, true);
    $destPath = $destDir . $csv_file;

    foreach($srcCandidates as $s){
        if(file_exists($s) && is_file($s)){
            // if source is same as dest skip rename
            if(realpath($s) !== realpath($destPath)){
                @rename($s, $destPath);
            }
            $moved = true;
            break;
        }
    }
    // it's okay if file already existed in dest; we'll still save filename to DB
}

// Update campaigns table: set done_report if we have value, otherwise set NULL
if($csv_file){
    $stmt = $conn->prepare("UPDATE campaigns SET campaign_report='Done', done_report=?, campaign_done_by=?, campaign_submit=? WHERE id=?");
    $stmt->bind_param("sssi", $csv_file, $done_by, $submit_time, $campaign_id);
} else {
    $stmt = $conn->prepare("UPDATE campaigns SET campaign_report='Done', done_report=NULL, campaign_done_by=?, campaign_submit=? WHERE id=?");
    $stmt->bind_param("ssi", $done_by, $submit_time, $campaign_id);
}

$ok = $stmt->execute();
$stmt->close();

if($ok){
    echo "success";
} else {
    echo "db_error: " . $conn->error;
}
exit;