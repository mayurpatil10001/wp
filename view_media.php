<?php
// ✅ view_media.php - For displaying images/videos inline
$file = urldecode($_GET['file'] ?? '');

if (!$file) {
    http_response_code(404);
    exit("❌ No file specified!");
}

// Security: Prevent directory traversal
$file = str_replace(['../', '..\\', '../'], '', $file);

// If file is JSON encoded array
if ($file[0] === '[') {
    $files = json_decode(stripslashes($file), true);
    if (is_array($files) && count($files) > 0) {
        $file = $files[0];
    }
}

// Remove leading folder if already present
$file = preg_replace('#^(uploads|UPLOADS)/(csv|pdf|files|media|CSV|PDF|FILES|MEDIA)/#i', '', $file);

// Define base directories to search
$baseDirs = [
    __DIR__ . '/user_client/UPLOADS/',
    __DIR__ . '/uploads/',
    __DIR__ . '/dashboard_new/uploads/',
    __DIR__ . '/reseller_panel/UPLOADS/',
    __DIR__ . '/../user_client/UPLOADS/',
    __DIR__ . '/../uploads/',
];

// Sub-folders to check
$subFolders = ['CSV', 'PDF', 'FILES', 'MEDIA', 'csv', 'pdf', 'files', 'media'];

// Build all possible paths
$paths = [];
foreach ($baseDirs as $base) {
    foreach ($subFolders as $sub) {
        $paths[] = $base . $sub . '/' . $file;
    }
    // Also check without subfolder
    $paths[] = $base . $file;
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
    http_response_code(404);
    echo "❌ File not found: <strong>" . htmlspecialchars($file) . "</strong><br>";
    echo "<small>Original path: " . htmlspecialchars($_GET['file'] ?? '') . "</small>";
    exit;
}

// Get file extension
$ext = strtolower(pathinfo($found, PATHINFO_EXTENSION));

// MIME type mapping
$ctype = 'application/octet-stream';
switch($ext){
    case 'pdf': $ctype = 'application/pdf'; break;
    case 'csv': $ctype = 'text/csv; charset=utf-8'; break;
    case 'jpg':
    case 'jpeg': $ctype = 'image/jpeg'; break;
    case 'png': $ctype = 'image/png'; break;
    case 'gif': $ctype = 'image/gif'; break;
    case 'webp': $ctype = 'image/webp'; break;
    case 'bmp': $ctype = 'image/bmp'; break;
    case 'svg': $ctype = 'image/svg+xml'; break;
    case 'mp4': $ctype = 'video/mp4'; break;
    case 'mov': $ctype = 'video/quicktime'; break;
    case 'avi': $ctype = 'video/x-msvideo'; break;
    case 'webm': $ctype = 'video/webm'; break;
}

// Clear any output buffer
if (ob_get_length()) ob_clean();
flush();

// ✅ Set headers for INLINE display (not download)
header('Content-Type: ' . $ctype);
header('Content-Length: ' . filesize($found));
header('Cache-Control: public, max-age=86400'); // Cache for 1 day
header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 86400) . ' GMT');

// For images and videos, display inline
if (in_array($ext, ['jpg','jpeg','png','gif','webp','bmp','svg','mp4','mov','avi','webm','pdf'])) {
    header('Content-Disposition: inline; filename="' . basename($found) . '"');
} else {
    // For other files, force download
    header('Content-Disposition: attachment; filename="' . basename($found) . '"');
}

// Output file
readfile($found);
exit;
?>