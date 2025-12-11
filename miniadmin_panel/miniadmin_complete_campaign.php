<?php
session_start();
include(__DIR__ . "/../connection/connection.php");

// 🛡 Security: Only miniadmin (parent_id=3)
if (!isset($_SESSION['user_logged_in']) || !isset($_SESSION['user_parent_id']) || $_SESSION['user_parent_id'] != 3) {
    die("❌ Access Denied! Only Miniadmin allowed.");
}

if(!isset($_POST['complete_campaign_id'])){
    echo "invalid_request";
    exit;
}

$campaign_id = intval($_POST['complete_campaign_id']);
$done_by = $_SESSION['user_logged_in']; // actual username
$submit_time = date("Y-m-d H:i:s");

// CSV name from AJAX (optional)
$csv_file = isset($_POST['csv_file_name']) && strlen(trim($_POST['csv_file_name'])) ? trim($_POST['csv_file_name']) : null;

// If no CSV given, try DB
if(!$csv_file){
    $res = $conn->query("SELECT done_report, media_files FROM campaigns WHERE id = $campaign_id LIMIT 1");
    if($res && $row = $res->fetch_assoc()){
        if(!empty($row['done_report'])) {
            $csv_file = $row['done_report'];
        } else {
            $mf = $row['media_files'];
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

// Move CSV to uploads/csv/ if needed
$destDir = __DIR__ . "/../uploads/csv/";
if(!is_dir($destDir)) mkdir($destDir, 0755, true);

if($csv_file){
    $srcCandidates = [
        __DIR__ . "/../uploads/" . $csv_file,
        __DIR__ . "/../uploads/csv/" . $csv_file,
        __DIR__ . "/../" . $csv_file
    ];
    $destPath = $destDir . $csv_file;
    foreach($srcCandidates as $s){
        if(file_exists($s) && is_file($s)){
            if(realpath($s) !== realpath($destPath)){
                @rename($s, $destPath);
            }
            break;
        }
    }
}

// Update DB
if($csv_file){
    $stmt = $conn->prepare("UPDATE campaigns SET campaign_report='Done', done_report=?, campaign_done_by=?, campaign_submit=? WHERE id=?");
    $stmt->bind_param("sssi", $csv_file, $done_by, $submit_time, $campaign_id);
} else {
    $stmt = $conn->prepare("UPDATE campaigns SET campaign_report='Done', done_report=NULL, campaign_done_by=?, campaign_submit=? WHERE id=?");
    $stmt->bind_param("ssi", $done_by, $submit_time, $campaign_id);
}
$ok = $stmt->execute();
$stmt->close();

// If CSV exists, force download
if($ok && $csv_file){
    $filePath = $destDir . $csv_file;
    if(file_exists($filePath)){
        header('Content-Description: File Transfer');
        header('Content-Type: application/csv');
        header('Content-Disposition: attachment; filename="'.basename($filePath).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    } else {
        echo "success|file_missing";
        exit;
    }
}

echo $ok ? "success" : "db_error: " . $conn->error;
exit;
?>