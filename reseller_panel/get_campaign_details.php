<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    echo "❌ Unauthorized access!";
    exit;
}

include(__DIR__ . "/../connection/connection.php"); // adjust path if needed

echo '<style>
.message-box { background: #f0f8ff; border-left: 4px solid #0074d9; padding: 12px 15px; border-radius: 8px; margin-bottom: 10px; font-size: 14px; color: #333; box-shadow: 0 2px 8px rgba(0,0,0,0.1); white-space: pre-wrap; max-height: 200px; overflow-y: auto; }
.quick-action-row { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.quick-action-row button { width:90px; height:32px; }
.quick-action-label { flex:1; background:#eee; border:1px solid #ccc; }
.quick-action-value { flex:2; }
</style>';

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) { echo "❌ Invalid campaign ID"; exit; }

$sql = "SELECT campaign_name, message, media_files, pdf_files, links, numbers, number_count, number_file 
        FROM campaigns WHERE id = $id";
$result = $connection->query($sql);

if ($result && $row = $result->fetch_assoc()) {

    echo "<h5><b>Campaign Details :</b> " . htmlspecialchars($row['campaign_name']) . "</h5>";
    echo '<div class="message-box">' . nl2br(htmlspecialchars($row['message'])) . '</div>';

    $db_count = intval($row['number_count']);
    $numbers_array = json_decode($row['numbers'], true);
    if (!is_array($numbers_array)) { $numbers_array = []; }
    $real_count = count($numbers_array);
    echo "<p><b>Numbers Count:</b> " . max($db_count, $real_count) . "</p>";

    // Numbers CSV
    if (!empty($row['number_file']) && $row['number_file'] !== "-") {
        $csvPath = $row['number_file'];
        echo '<div>📊 <a href="download.php?file='.urlencode($csvPath).'" class="btn btn-sm btn-success" download>⬇ Download Numbers CSV</a></div>';
    } else {
        echo '<div>📊 -</div>';
    }

    // Media Files
    $media = json_decode($row['media_files'], true);
    if (is_array($media) && count($media) > 0) {
        echo "<hr><h6>Media Files</h6>";
        foreach ($media as $file) {
            $file = trim($file);
            if(empty($file)) continue;

            $previewUrl = "download.php?file=" . urlencode($file) . "&preview=1";
            $downloadUrl = "download.php?file=" . urlencode($file);

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                echo "<div style='margin-bottom:10px;'>";
                echo "<img src='$previewUrl' style='max-width:200px; max-height:200px; margin:5px; display:block;' />";
                echo "<a href='$downloadUrl' class='btn btn-sm btn-success' download>⬇ Download</a>";
                echo "</div>";
            } elseif (in_array($ext, ['mp4','mov','avi','webm'])) {
                echo "<div style='margin-bottom:10px;'>";
                echo "<video src='$previewUrl' controls style='max-width:300px; display:block; margin:5px;'></video>";
                echo "<a href='$downloadUrl' class='btn btn-sm btn-success' download>⬇ Download</a>";
                echo "</div>";
            } elseif ($ext == 'pdf') {
                echo "<div style='margin-bottom:10px;'>";
                echo "<iframe src='$previewUrl' width='100%' height='400px'></iframe>";
                echo "<a href='$downloadUrl' class='btn btn-sm btn-success' download>⬇ Download</a>";
                echo "</div>";
            } else {
                echo "<div><a href='$downloadUrl' target='_blank'>📎 $file</a> | ";
                echo "<a href='$downloadUrl' class='btn btn-sm btn-success' download>⬇ Download</a></div>";
            }
        }
    }

    // PDFs (if separate)
    $pdfs = json_decode($row['pdf_files'], true);
    if (is_array($pdfs) && count($pdfs) > 0) {
        echo "<hr><h6>PDF Files</h6>";
        foreach ($pdfs as $file) {
            $previewUrl = "download.php?file=" . urlencode($file) . "&preview=1";
            $downloadUrl = "download.php?file=" . urlencode($file);
            echo "<div>📄 <iframe src='$previewUrl' width='100%' height='400px'></iframe> | ";
            echo "<a href='$downloadUrl' class='btn btn-sm btn-success' download>⬇ Download</a></div>";
        }
    }

    // Quick Actions
    $links = json_decode($row['links'], true);
    if (is_array($links)) {
        echo "<hr><h6>Quick Actions</h6>";
        foreach (['link','call','text'] as $type) {
            $value = $links[$type]['url'] ?? $links[$type]['number'] ?? $links[$type]['link'] ?? '';
            if (!empty($value)) {
                $label = $links[$type]['label'] ?: ucfirst($type);
                echo '<div class="quick-action-row">';
                echo "<button class='btn btn-primary btn-sm copy-btn' data-copy='".htmlspecialchars($value)."'>$label</button>";
                echo "<input type='text' readonly class='quick-action-label' value='".htmlspecialchars($label)."' />";
                echo "<input type='text' readonly class='quick-action-value' value='".htmlspecialchars($value)."' />";
                echo '</div>';
            }
        }
    }

} else {
    echo "❌ Campaign not found.";
}
?>

<script>
document.addEventListener("click", function(e) {
  if (e.target.classList.contains("copy-btn")) {
    let text = e.target.getAttribute("data-copy");
    navigator.clipboard.writeText(text).then(() => {
      alert("✅ Copied: " + text);
    }).catch(err => {
      console.error("Failed to copy: ", err);
    });
  }
});
</script>