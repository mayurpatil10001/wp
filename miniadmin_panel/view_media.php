<?php
session_start();
// 🛡️ Security Check
if(!isset($_SESSION['user_logged_in'])){
    die("❌ Unauthorized access");
}
$is_miniadmin = false;
if(isset($_SESSION['user_parent_id']) && $_SESSION['user_parent_id'] == 3){
    $is_miniadmin = true;
}
if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 2){
    $is_miniadmin = true;
}
if(!$is_miniadmin){
    die("❌ Access Denied");
}

$file = urldecode($_GET['file'] ?? '');
$type = $_GET['type'] ?? 'csv';

if (!$file) exit("❌ No file specified!");

// Security: Prevent directory traversal
$file = str_replace(['../', '..\\', '../'], '', $file);

// If file is JSON encoded array (media files)
if ($file[0] === '[') {
    $files = json_decode(stripslashes($file), true);
    if (is_array($files) && count($files) > 0) {
        $file = $files[0];
    }
}

// Remove leading folder if already present (normalize path)
$file = preg_replace('#^(uploads|UPLOADS)/(csv|pdf|files|media|CSV|PDF|FILES|MEDIA)/#i', '', $file);

// ✅ Define base directories - ADMIN FOLDER PEHLE!
$baseDirs = [
    '/home/wapanelpro/uploads/',             // ✅ FAIL CSV FOLDER (HIGHEST PRIORITY)
    __DIR__ . '/uploads/',                   // Admin uploads (MAIN PATH)
    __DIR__ . '/../uploads/',                // Relative admin path
    __DIR__ . '/dashboard_new/uploads/',     // Legacy admin
    __DIR__ . '/user_client/UPLOADS/',       // Reseller
    __DIR__ . '/reseller_panel/UPLOADS/',    // Reseller panel
    __DIR__ . '/../user_client/UPLOADS/',    // Relative reseller
];

// Sub-folders to check
$subFolders = ['csv', 'CSV', 'pdf', 'PDF', 'files', 'FILES', 'media', 'MEDIA'];

// Build all possible paths
$paths = [];
foreach ($baseDirs as $base) {
    // Direct file check
    $paths[] = $base . $file;
    
    // Subfolder check
    foreach ($subFolders as $sub) {
        $paths[] = $base . $sub . '/' . $file;
    }
}

// Find the file
$found = false;
foreach ($paths as $path) {
    if (file_exists($path)) {
        $found = $path;
        break;
    }
}

if (!$found) {
    echo "❌ File not found: <strong>" . htmlspecialchars($file) . "</strong><br><br>";
    echo "📂 Searched file: " . htmlspecialchars($file) . "<br>";
    echo "Checked " . count($paths) . " locations<br>";
    exit;
}

// Get file extension
$ext = strtolower(pathinfo($found, PATHINFO_EXTENSION));

// MIME type mapping
$ctype = 'application/octet-stream';
switch($ext){
    case 'pdf': $ctype = 'application/pdf'; break;
    case 'csv': $ctype = 'text/csv; charset=utf-8'; break;
    case 'xls': $ctype = 'application/vnd.ms-excel'; break;
    case 'xlsx': $ctype = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'; break;
    case 'jpg':
    case 'jpeg': $ctype = 'image/jpeg'; break;
    case 'png': $ctype = 'image/png'; break;
    case 'gif': $ctype = 'image/gif'; break;
    case 'webp': $ctype = 'image/webp'; break;
    case 'mp4': $ctype = 'video/mp4'; break;
    case 'mov': $ctype = 'video/quicktime'; break;
    case 'avi': $ctype = 'video/x-msvideo'; break;
    case 'webm': $ctype = 'video/webm'; break;
}

// Clear any output buffer
if (ob_get_length()) ob_clean();
flush();

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: ' . $ctype);
header('Content-Disposition: attachment; filename="' . basename($found) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . filesize($found));

// Output file
readfile($found);
exit;
?>