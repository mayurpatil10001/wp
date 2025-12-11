<?php
session_start();

// ✅ Login check
if (!isset($_SESSION['user_logged_in'])) {
    die("❌ Unauthorized!");
}

$file = urldecode($_GET['file'] ?? '');
if (!$file) exit("❌ No file specified!");

// Security: prevent directory traversal
$file = str_replace(['../', '..\\'], '', $file);

// Base directories
$baseDirs = [
    __DIR__ . '/UPLOADS/CSV/',
    __DIR__ . '/UPLOADS/FILES/',
    __DIR__ . '/UPLOADS/PDF/',
];

// Find the file
$found = false;
foreach ($baseDirs as $dir) {
    $fullPath = $dir . basename($file);
    if (file_exists($fullPath)) {
        $found = $fullPath;
        break;
    }
}

if (!$found) exit("❌ File not found!");

// Get file extension
$ext = strtolower(pathinfo($found, PATHINFO_EXTENSION));

// MIME types
$mime = 'application/octet-stream';
switch($ext){
    case 'pdf': $mime='application/pdf'; break;
    case 'csv': $mime='text/csv; charset=utf-8'; break;
    case 'xls': $mime='application/vnd.ms-excel'; break;
    case 'xlsx': $mime='application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'; break;
    case 'jpg': case 'jpeg': $mime='image/jpeg'; break;
    case 'png': $mime='image/png'; break;
    case 'gif': $mime='image/gif'; break;
    case 'webp': $mime='image/webp'; break;
    case 'mp4': $mime='video/mp4'; break;
    case 'mov': $mime='video/quicktime'; break;
    case 'avi': $mime='video/x-msvideo'; break;
    case 'webm': $mime='video/webm'; break;
}

// Check if it's for preview
$preview = isset($_GET['preview']) && $_GET['preview'] == 1;

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($found));

if(!$preview){
    // Force download
    header('Content-Disposition: attachment; filename="' . basename($found) . '"');
} else {
    // Inline display
    header('Content-Disposition: inline; filename="' . basename($found) . '"');
}

readfile($found);
exit;
?>