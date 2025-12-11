<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include(__DIR__ . "/../connection/connection.php");

// ✅ Verify reseller login
if (!isset($_SESSION['user_logged_in'])) {
    die("❌ Access denied!");
}

$reseller_id = (int)$_SESSION['user_id'];

// ✅ Get reseller info and credit
$stmt = $conn->prepare("SELECT user_role, user_name FROM wa_user WHERE user_id=?");
$stmt->bind_param("i", $reseller_id);
$stmt->execute();
$stmt->bind_result($user_role, $reseller_name);
$stmt->fetch();
$stmt->close();

if ((int)$user_role !== 1) {
    die("❌ Only resellers can create campaigns!");
}

// ✅ Get reseller current credit
$stmt = $conn->prepare("SELECT credit_current_balance FROM wa_manage_credit WHERE credit_user_id=?");
$stmt->bind_param("i", $reseller_id);
$stmt->execute();
$stmt->bind_result($current_balance);
$stmt->fetch();
$stmt->close();

if ($current_balance === null) {
    die("❌ Credit info not found for reseller!");
}

// ✅ Collect form data
$campaign_name = $_POST['campaign_name'] ?? '';
$message = $_POST['message'] ?? '';
$created_at = date("Y-m-d H:i:s");

// ✅ Create folders
$baseDir = __DIR__ . "/UPLOADS/";
$csvDir = $baseDir . "CSV/";
$fileDir = $baseDir . "FILES/";
$pdfDir = $baseDir . "PDF/";
foreach ([$csvDir, $fileDir, $pdfDir] as $dir) {
    if (!is_dir($dir)) mkdir($dir, 0777, true);
}

// ============================================================
// 📂 CSV / Numbers Upload
// ============================================================
$number_file = "-";
$numbers = [];
$number_count = 0;

if (!empty($_FILES['numbers_csv']['name'])) {
    $originalName = $_FILES['numbers_csv']['name'];
    $safeName = time() . "_" . preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME)) . ".csv";
    $destPath = $csvDir . $safeName;

    if (move_uploaded_file($_FILES['numbers_csv']['tmp_name'], $destPath)) {
        $csv = file($destPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($csv !== false) {
            $numbers = $csv;
            $number_count = count($csv);
            $number_file = "UPLOADS/CSV/" . $safeName;
        }
    }
} elseif (!empty($_POST['manual_numbers'])) {
    $manual = preg_split("/[\r\n,]+/", $_POST['manual_numbers']);
    $manual = array_filter(array_map('trim', $manual));
    $numbers = $manual;
    $number_count = count($manual);

    $fileName = "manual_" . time() . ".csv";
    $destPath = $csvDir . $fileName;

    $fp = fopen($destPath, 'w');
    fputcsv($fp, ['Number']);
    foreach ($manual as $num) {
        fputcsv($fp, [$num]);
    }
    fclose($fp);
    $number_file = "UPLOADS/CSV/" . $fileName;
}
$numbers_json = json_encode($numbers);


// ============================================================
// 🖼️ Media Upload (SINGLE FILE ONLY)
// ============================================================
$media_files = [];
$maxFileSize = 10 * 1024 * 1024; // 10MB

if (!empty($_FILES['mediaFiles']['name'])) {
    if ($_FILES['mediaFiles']['error'] == 0) {
        $fileSize = $_FILES['mediaFiles']['size'];
        
        // Check file size
        if ($fileSize > $maxFileSize) {
            $_SESSION['error'] = "❌ Media file too large! Maximum size is 10MB.";
            header("Location: reseller_campaign.php");
            exit;
        }

        $fileName = time() . "_" . basename($_FILES['mediaFiles']['name']);
        $dest = $fileDir . $fileName;
        
        if (move_uploaded_file($_FILES['mediaFiles']['tmp_name'], $dest)) {
            $media_files[] = "UPLOADS/FILES/" . $fileName;
        }
    }
}
$media_json = json_encode($media_files);

// ============================================================
// 📄 PDF Upload (SINGLE FILE ONLY)
// ============================================================
$pdf_files = [];
if (!empty($_FILES['pdfFiles']['name'])) {
    if ($_FILES['pdfFiles']['error'] == 0) {
        $fileSize = $_FILES['pdfFiles']['size'];
        
        // Check file size
        if ($fileSize > $maxFileSize) {
            $_SESSION['error'] = "❌ PDF file too large! Maximum size is 10MB.";
            header("Location: reseller_campaign.php");
            exit;
        }

        $fileName = time() . "_" . basename($_FILES['pdfFiles']['name']);
        $dest = $pdfDir . $fileName;
        
        if (move_uploaded_file($_FILES['pdfFiles']['tmp_name'], $dest)) {
            $pdf_files[] = "UPLOADS/PDF/" . $fileName;
        }
    }
}
$pdf_json = json_encode($pdf_files);


// ============================================================
// 🔗 Links Section
// ============================================================
$links = [
    "link" => ["label" => $_POST['linkLabel'] ?? '', "url" => $_POST['linkUrl'] ?? ''],
    "call" => ["label" => $_POST['callLabel'] ?? '', "number" => $_POST['callNumber'] ?? ''],
    "text" => ["label" => $_POST['textLabel'] ?? '', "link" => $_POST['textLink'] ?? '']
];
$links_json = json_encode($links);

// ============================================================
// 🚫 Mandatory Checks
// ============================================================
if ($number_count <= 0) die("❌ Numbers required!");
if (empty($message)) die("❌ Message cannot be empty!");

// ============================================================
// 💰 Deduct Credit Before Insert
// ============================================================
if ($current_balance < $number_count) {
    die("❌ Not enough credits! You need $number_count, but you have $current_balance.");
}

$new_balance = $current_balance - $number_count;
$updateCredit = $conn->prepare("UPDATE wa_manage_credit SET credit_current_balance=? WHERE credit_user_id=?");
$updateCredit->bind_param("ii", $new_balance, $reseller_id);
if (!$updateCredit->execute()) {
    die("❌ Failed to deduct credits!");
}
$updateCredit->close();

// ============================================================
// 💾 Insert into Database
// ============================================================
$campaign_submit = date("Y-m-d H:i:s");
$report_link = "-";

$sql = "INSERT INTO campaigns 
(user_name, campaign_name, number_count, number_file, created_at, report_link, campaign_submit, message, media_files, pdf_files, links, numbers) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param(
    "ssisssssssss",
    $reseller_name,
    $campaign_name,
    $number_count,
    $number_file,
    $created_at,
    $report_link,
    $campaign_submit,
    $message,
    $media_json,
    $pdf_json,
    $links_json,
    $numbers_json
);

if ($stmt->execute()) {
    $_SESSION['success'] = "✅ Campaign created successfully! ($number_count credits deducted)";
    header("Location: reseller_campaign.php");
    exit;
} else {
    die("❌ Insert failed: " . $stmt->error);
}
?>