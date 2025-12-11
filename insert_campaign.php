<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: /dashboard.php");
    exit;
}

include(__DIR__ . "/connection/connection.php");

// ---------------- BASIC INFO ----------------
$userId = (int)$_SESSION['admin_logged_in']; // admin ID
$user_name = (string)$_SESSION['admin_logged_in'];
$campaign_name = $_POST['campaign_name'] ?? '';
$message = $_POST['message'] ?? '';
$created_at = date("Y-m-d H:i:s");

// ---------------- NUMBERS ----------------
$csvDir = __DIR__ . "/uploads/csv/";
if (!is_dir($csvDir)) mkdir($csvDir, 0777, true);

$number_file = "-";
$numbers = [];
$number_count = 0;

// CSV upload
if (!empty($_FILES['numbers_csv']['name'])) {
    $originalName = $_FILES['numbers_csv']['name'];
    $baseName = pathinfo($originalName, PATHINFO_FILENAME);
    $baseName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $baseName);
    $safeName = time() . "_" . $baseName . ".csv";
    $destPath = $csvDir . $safeName;

    if (move_uploaded_file($_FILES['numbers_csv']['tmp_name'], $destPath)) {
        $csv = file($destPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($csv !== false) {
            // Remove header if exists
            if (count($csv) > 0 && !is_numeric(str_replace(['+', '-', ' '], '', $csv[0]))) {
                array_shift($csv);
            }
            $numbers = array_filter(array_map('trim', $csv));
            $number_count = count($numbers);
            $number_file = "uploads/csv/" . $safeName;
        }
    }
}
// Manual numbers
elseif (!empty($_POST['manual_numbers'])) {
    $manual = preg_split("/[\r\n,]+/", $_POST['manual_numbers']);
    $manual = array_filter(array_map('trim', $manual));
    $numbers = $manual;
    $number_count = count($manual);

    // save CSV for manual numbers
    $fileName = "manual_" . time() . ".csv";
    $destPath = $csvDir . $fileName;
    $fp = fopen($destPath, 'w');
    fputcsv($fp, ['Number']);
    foreach ($manual as $num) {
        fputcsv($fp, [$num]);
    }
    fclose($fp);
    $number_file = "uploads/csv/" . $fileName;
}

$numbers_json = json_encode($numbers);

// ---------------- MANDATORY CHECKS ----------------
if ($number_count <= 0) {
    $_SESSION['error'] = "❌ Numbers are required (manual or CSV).";
    header("Location: campaign.php");
    exit;
}

if (empty($message)) {
    $_SESSION['error'] = "❌ Message is required.";
    header("Location: campaign.php");
    exit;
}

// ---------------- ADMIN CREDIT CHECK (MAIN CREDIT) ----------------
// Get Admin Credit from admin_credit_logs
$admin_credit_res = $conn->query("SELECT SUM(admin_credit_balance) as total_credit 
                                   FROM admin_credit_logs 
                                   WHERE admin_payment_status IN (1,2)");
$row = $admin_credit_res->fetch_assoc();
$currentAdminCredit = $row ? (int)($row['total_credit'] ?? 0) : 0;

// Insufficient credit check
if ($currentAdminCredit < $number_count) {
    $_SESSION['error'] = "❌ Insufficient credit! You have " . number_format($currentAdminCredit) . " credits but need " . number_format($number_count) . ".";
    header("Location: campaign.php");
    exit;
}

// ---------------- MEDIA FILES ----------------
$media_files = [];
$maxFileSize = 10 * 1024 * 1024; // 10MB

if (!empty($_FILES['mediaFiles']['name'])) {
    $mediaDir = __DIR__ . "/uploads/media/";
    if (!is_dir($mediaDir)) mkdir($mediaDir, 0777, true);

    if ($_FILES['mediaFiles']['error'] == 0) {
        $fileSize = $_FILES['mediaFiles']['size'];
        
        // Check file size
        if ($fileSize > $maxFileSize) {
            $_SESSION['error'] = "❌ Media file too large! Maximum size is 10MB. Your file: " . round($fileSize/(1024*1024), 2) . "MB";
            header("Location: campaign.php");
            exit;
        }
        
        $fileName = time() . "_" . basename($_FILES['mediaFiles']['name']);
        $dest = $mediaDir . $fileName;
        if (move_uploaded_file($_FILES['mediaFiles']['tmp_name'], $dest)) {
            $media_files[] = $fileName;
        }
    }
}
$media_json = json_encode($media_files);

// ---------------- PDF FILES ----------------
$pdf_files = [];
if (!empty($_FILES['pdfFiles']['name'])) {
    $pdfDir = __DIR__ . "/uploads/pdf/";
    if (!is_dir($pdfDir)) mkdir($pdfDir, 0777, true);

    if ($_FILES['pdfFiles']['error'] == 0) {
        $fileSize = $_FILES['pdfFiles']['size'];
        
        // Check file size
        if ($fileSize > $maxFileSize) {
            $_SESSION['error'] = "❌ PDF file too large! Maximum size is 10MB. Your file: " . round($fileSize/(1024*1024), 2) . "MB";
            header("Location: campaign.php");
            exit;
        }
        
        $fileName = time() . "_" . basename($_FILES['pdfFiles']['name']);
        $dest = $pdfDir . $fileName;
        if (move_uploaded_file($_FILES['pdfFiles']['tmp_name'], $dest)) {
            $pdf_files[] = $fileName;
        }
    }
}
$pdf_json = json_encode($pdf_files);

// ---------------- LINKS ----------------
$links = [
    "link" => ["label" => $_POST['linkLabel'] ?? '', "url" => $_POST['linkUrl'] ?? ''],
    "call" => ["label" => $_POST['callLabel'] ?? '', "number" => $_POST['callNumber'] ?? ''],
    "text" => ["label" => $_POST['textLabel'] ?? '', "link" => $_POST['textLink'] ?? '']
];
$links_json = json_encode($links);

// ---------------- DEDUCT ADMIN CREDITS ----------------
$note = mysqli_real_escape_string($conn, "Deducted $number_count credits for campaign: $campaign_name");

// Insert negative balance (deduction) in admin_credit_logs
$conn->query("INSERT INTO admin_credit_logs 
             (admin_credit_balance, admin_credit_note, admin_credit_date, admin_credit_time, 
              admin_credit_timestamp, admin_payment_status, admin_payment_doc)
             VALUES (-$number_count, '$note', CURDATE(), CURTIME(), NOW(), 2, '')");

$new_balance = $currentAdminCredit - $number_count;

// ---------------- INSERT CAMPAIGN ----------------
$sql = "INSERT INTO campaigns
(user_name, campaign_name, number_count, number_file, created_at, report_link, message, media_files, pdf_files, links, numbers)
VALUES (?,?,?,?,?,?,?,?,?,?,?)";
$stmt = $conn->prepare($sql);
$report_link = "-";
$stmt->bind_param("ssissssssss", $user_name, $campaign_name, $number_count, $number_file, $created_at, $report_link, $message, $media_json, $pdf_json, $links_json, $numbers_json);
$stmt->execute();
$stmt->close();

$conn->close();

$_SESSION['success'] = "✅ Campaign created successfully! " . number_format($number_count) . " credits deducted. Remaining: " . number_format($new_balance);
header("Location: campaign.php");
exit;
?>