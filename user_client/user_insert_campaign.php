<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include("../connection/connection.php");
include(__DIR__ . "/../connection/check_user_status.php");

// Direct access block
if(!isset($_SESSION['user_logged_in'])){
    header("Location: /user_login.html");
    exit;
}

// 1️⃣ Fetch username from session
$user_username = $_SESSION['user_logged_in'];

// Get user_id from wa_user table (we DON'T need user_name anymore)
$user_query = $connection->query("SELECT user_id FROM wa_user WHERE user_username = '$user_username' LIMIT 1");
if(!$user_query || $user_query->num_rows == 0){
    $_SESSION['error'] = "❌ User not found!";
    header("Location: user_campaign.php");
    exit;
}
$user_data = $user_query->fetch_assoc();
$user_id = $user_data['user_id'];

// 🔥 IMPORTANT: We will use $user_username for campaigns table, NOT user_name

// 2️⃣ Get campaign data
$campaign_name = mysqli_real_escape_string($connection, $_POST['campaign_name'] ?? '');
$message = mysqli_real_escape_string($connection, $_POST['message'] ?? '');
$created_at = date("Y-m-d H:i:s");

// Directories
$baseDir = __DIR__ . "/UPLOADS/";
$csvDir  = $baseDir . "CSV/";
$mediaDir = $baseDir . "FILES/";
$pdfDir = $baseDir . "PDF/";
foreach([$csvDir, $mediaDir, $pdfDir] as $dir){
    if(!is_dir($dir)) mkdir($dir, 0777, true);
}

// ---------------- NUMBERS ----------------
$number_file = "-"; 
$numbers = [];
$number_count = 0;

// CSV upload
if(!empty($_FILES['numbers_csv']['name'])){
    $originalName = $_FILES['numbers_csv']['name'];
    $baseName = pathinfo($originalName, PATHINFO_FILENAME);
    $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
    $safeName = time() . "_" . $baseName . ".csv";
    $destPath = $csvDir . $safeName;

    if(move_uploaded_file($_FILES['numbers_csv']['tmp_name'], $destPath)){
        $csv = file($destPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if($csv !== false){
            // Remove header if exists
            if (count($csv) > 0 && !is_numeric(str_replace(['+', '-', ' '], '', $csv[0]))) {
                array_shift($csv);
            }
            $numbers = array_filter(array_map('trim', $csv));
            $number_count = count($numbers);
            $number_file = "UPLOADS/CSV/" . $safeName;
        }
    }
}
// Manual numbers
elseif(!empty($_POST['manual_numbers'])){
    $manual = preg_split("/[\r\n,]+/", $_POST['manual_numbers']);
    $manual = array_filter(array_map('trim', $manual));
    $numbers = $manual;
    $number_count = count($manual);

    $fileName = "manual_" . time() . ".csv";
    $destPath = $csvDir . $fileName;

    $fp = fopen($destPath, 'w');
    fputcsv($fp, ['Number']);
    foreach($manual as $num){
        fputcsv($fp, [$num]);
    }
    fclose($fp);
    $number_file = "UPLOADS/CSV/" . $fileName;
}

$numbers_json = json_encode($numbers);

// ---------------- MANDATORY CHECKS ----------------
if($number_count <= 0){
    $_SESSION['error'] = "❌ Numbers are required (manual or CSV).";
    header("Location: user_campaign.php");
    exit;
}

if(empty($campaign_name)){
    $_SESSION['error'] = "❌ Campaign name is required.";
    header("Location: user_campaign.php");
    exit;
}

if(empty($message)){
    $_SESSION['error'] = "❌ Message is required.";
    header("Location: user_campaign.php");
    exit;
}

// ---------------- USER CREDIT CHECK ----------------
$credit_res = $connection->query("SELECT credit_current_balance 
                                   FROM wa_manage_credit 
                                   WHERE credit_user_id = $user_id 
                                   ORDER BY credit_id DESC 
                                   LIMIT 1");

$currentCredit = 0;
if($credit_res && $credit_res->num_rows > 0){
    $row = $credit_res->fetch_assoc();
    $currentCredit = (int)($row['credit_current_balance'] ?? 0);
}

if($currentCredit < $number_count){
    $_SESSION['error'] = "❌ Insufficient credit! You have " . number_format($currentCredit) . " credits but need " . number_format($number_count) . ".";
    header("Location: user_campaign.php");
    exit;
}

// ---------------- MEDIA FILES ----------------
$media_files = [];
$maxFileSize = 10 * 1024 * 1024; // 10MB
$totalSize = 0;

if(!empty($_FILES['mediaFiles']['name'][0])){
    foreach($_FILES['mediaFiles']['name'] as $i => $name){
        if($_FILES['mediaFiles']['error'][$i] == 0){
            $fileSize = $_FILES['mediaFiles']['size'][$i];
            
            if($fileSize > $maxFileSize){
                $_SESSION['error'] = "❌ Media file too large! Maximum size is 10MB per file.";
                header("Location: user_campaign.php");
                exit;
            }
            
            if($totalSize + $fileSize > $maxFileSize) continue;

            $fileName = time() . "_" . basename($name);
            $dest = $mediaDir . $fileName;
            if(move_uploaded_file($_FILES['mediaFiles']['tmp_name'][$i], $dest)){
                $media_files[] = "UPLOADS/FILES/" . $fileName;
                $totalSize += $fileSize;
            }
        }
    }
}
$media_json = json_encode($media_files);

// ---------------- PDF FILES ----------------
$pdf_files = [];
if(!empty($_FILES['pdfFiles']['name'][0])){
    foreach($_FILES['pdfFiles']['name'] as $i => $name){
        if($_FILES['pdfFiles']['error'][$i] == 0){
            $fileSize = $_FILES['pdfFiles']['size'][$i];
            
            if($fileSize > $maxFileSize){
                $_SESSION['error'] = "❌ PDF file too large! Maximum size is 10MB per file.";
                header("Location: user_campaign.php");
                exit;
            }
            
            $fileName = time() . "_" . basename($name);
            $dest = $pdfDir . $fileName;
            if(move_uploaded_file($_FILES['pdfFiles']['tmp_name'][$i], $dest)){
                $pdf_files[] = "UPLOADS/PDF/" . $fileName;
            }
        }
    }
}
$pdf_json = json_encode($pdf_files);

// ---------------- LINKS ----------------
$links = [
    "link" => ["label" => $_POST['linkLabel'] ?? '', "url" => $_POST['linkUrl'] ?? ''],
    "call" => ["label" => $_POST['callLabel'] ?? '', "number"=> $_POST['callNumber'] ?? ''],
    "text" => ["label" => $_POST['textLabel'] ?? '', "link" => $_POST['textLink'] ?? '']
];
$links_json = json_encode($links);

// ---------------- DEDUCT USER CREDITS ----------------
$note = "Deducted $number_count credits for campaign: $campaign_name";
$note = mysqli_real_escape_string($connection, $note);
$new_balance = $currentCredit - $number_count;

$deduct_sql = "INSERT INTO wa_manage_credit 
               (credit_parent_id, credit_user_id, credit_balance_type, 
                credit_old_balance, credit_balance, credit_current_balance, 
                credit_note, credit_date, credit_time, credit_timestamp)
               VALUES (0, $user_id, 'deduct', $currentCredit, $number_count, 
                       $new_balance, '$note', CURDATE(), CURTIME(), NOW())";

if(!$connection->query($deduct_sql)){
    $_SESSION['error'] = "❌ Credit deduction failed: " . $connection->error;
    header("Location: user_campaign.php");
    exit;
}

// ---------------- INSERT CAMPAIGN ----------------
$report_link = "-";

// 🔥🔥🔥 CRITICAL LINE: Using $user_username (NOT $user_name)
$sql = "INSERT INTO campaigns
(user_name, campaign_name, number_count, number_file, created_at, report_link, campaign_submit, message, media_files, pdf_files, links, numbers)
VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";

$stmt = $connection->prepare($sql);
if(!$stmt){
    $_SESSION['error'] = "❌ Prepare failed: " . $connection->error;
    header("Location: user_campaign.php");
    exit;
}

// 🔥🔥🔥 CRITICAL: First parameter is $user_username
$stmt->bind_param("ssisssssssss",
    $user_username,      // ✅✅✅ THIS MUST BE user_username (dharmindarpajii)
    $campaign_name,
    $number_count,
    $number_file,
    $created_at,
    $report_link,
    $created_at,
    $message,
    $media_json,
    $pdf_json,
    $links_json,
    $numbers_json
);

if($stmt->execute()){
    $_SESSION['success'] = "✅ Campaign created successfully! " . number_format($number_count) . " credits deducted. Remaining: " . number_format($new_balance);
    header("Location: user_campaign.php");
    exit;
}else{
    $_SESSION['error'] = "❌ Campaign insert failed: " . $stmt->error;
    header("Location: user_campaign.php");
    exit;
}
?>