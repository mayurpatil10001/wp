<?php
session_start();
if (!isset($_SESSION['user_logged_in'])) {
    echo "<div style='text-align:center; padding:30px;'><h5>❌ Session Expired</h5></div>";
    exit;
}

include(__DIR__ . "/../connection/connection.php");

echo '<style>
.campaign-modal-content {
    max-height: 70vh;
    overflow-y: auto;
    padding: 15px;
}
.message-box {
    background: #f0f8ff;
    border-left: 4px solid #0074d9;
    padding: 10px 12px;
    border-radius: 6px;
    margin-bottom: 12px;
    font-size: 13px;
    color: #333;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    white-space: pre-wrap;
    max-height: 150px;
    overflow-y: auto;
}
.media-preview {
    display: inline-block;
    margin: 8px;
    text-align: center;
    max-width: 100%;
}
.media-preview img {
    max-width: 100%;
    max-height: 250px;
    border-radius: 6px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.15);
    margin-bottom: 6px;
    object-fit: contain;
}
.media-preview video {
    max-width: 100%;
    max-height: 300px;
    border-radius: 6px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.15);
}
.quick-action-row {
    display:flex; 
    align-items:center; 
    gap:6px; 
    margin-bottom:8px;
}
.quick-action-row button {
    flex: 0 0 80px;
    height:30px;
    font-size: 12px;
    padding: 0;
}
.quick-action-row input.label-box {
    flex:1;
    height:30px;
    padding:4px 8px;
    font-size:12px;
    background:#eee;
    border:1px solid #ccc;
    border-radius: 4px;
}
.quick-action-row input.value-box {
    flex:2;
    height:30px;
    padding:4px 8px;
    font-size:12px;
    border:1px solid #ccc;
    border-radius: 4px;
    background: #f9f9f9;
}
.download-btn {
    display: inline-block;
    background: #28a745;
    color: white;
    padding: 5px 10px;
    border-radius: 4px;
    text-decoration: none;
    font-size: 12px;
    margin: 4px;
}
.download-btn:hover {
    background: #218838;
    color: white;
    text-decoration: none;
}
.file-item {
    margin: 12px 0;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 6px;
    border: 1px solid #ddd;
}
.section-title {
    font-size: 15px;
    font-weight: 600;
    margin: 15px 0 10px;
    color: #001f3f;
    border-bottom: 2px solid #0074d9;
    padding-bottom: 5px;
}
</style>';

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo "<div style='text-align:center; padding:30px;'><h5>❌ Invalid campaign ID</h5></div>";
    exit;
}

$userName = $_SESSION['user_logged_in'];

// ✅ Verify campaign belongs to user
$sql = "SELECT campaign_name, message, media_files, pdf_files, links, numbers, number_count, number_file 
        FROM campaigns WHERE id = ? AND TRIM(user_name) = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id, $userName);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $row = $result->fetch_assoc()) {
    echo '<div class="campaign-modal-content">';
    
    echo "<h5 style='margin-bottom:15px; color:#001f3f;'><b>📢 " . htmlspecialchars($row['campaign_name']) . "</b></h5>";
    echo '<div class="message-box">' . nl2br(htmlspecialchars($row['message'])) . '</div>';

    $db_count = intval($row['number_count']);
    $numbers_array = json_decode($row['numbers'], true);
    if (!is_array($numbers_array)) { $numbers_array = []; }
    $real_count = count($numbers_array);
    echo "<p style='margin:10px 0; font-size:14px;'><b>📊 Numbers Count:</b> " . max($db_count, $real_count) . "</p>";

    // Numbers CSV Download
    if (!empty($row['number_file']) && $row['number_file'] !== "-") {
        $csvPath = $row['number_file'];
        echo '<div class="file-item">';
        echo '<strong>📊 Numbers CSV File</strong><br>';
        echo '<a href="download.php?file='.urlencode($csvPath).'" class="download-btn">⬇ Download CSV</a>';
        echo '</div>';
    }

    // Media Files
    $media = json_decode($row['media_files'], true);
    if (is_array($media) && count($media) > 0) {
        echo "<div class='section-title'>🖼️ Media Files</div>";
        foreach ($media as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            
            // ✅ Use view_media.php for inline display
            $view_url = "view_media.php?file=" . urlencode($file);
            $download_url = "download.php?file=" . urlencode($file);

            echo '<div class="file-item">';
            
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','bmp'])) {
                echo '<div class="media-preview">';
                echo "<strong style='font-size:13px;'>📷 " . htmlspecialchars(basename($file)) . "</strong><br>";
                echo "<img src='$view_url' alt='Image'><br>";
                echo "<a href='$download_url' class='download-btn' download>⬇ Download</a>";
                echo '</div>';
            } 
            elseif (in_array($ext, ['mp4','mov','avi','webm','mkv'])) {
                echo '<div class="media-preview">';
                echo "<strong style='font-size:13px;'>🎥 " . htmlspecialchars(basename($file)) . "</strong><br>";
                echo "<video controls style='max-width:100%; max-height:300px;'>";
                echo "<source src='$view_url' type='video/" . ($ext === 'mov' ? 'quicktime' : $ext) . "'>";
                echo "Your browser does not support video.";
                echo "</video><br>";
                echo "<a href='$download_url' class='download-btn' download>⬇ Download</a>";
                echo '</div>';
            } 
            elseif ($ext === 'csv') {
                echo "<strong style='font-size:13px;'>📊 " . htmlspecialchars(basename($file)) . "</strong><br>";
                echo "<a href='$download_url' class='download-btn' download>⬇ Download CSV</a>";
            }
            else {
                echo "<strong style='font-size:13px;'>📎 " . htmlspecialchars(basename($file)) . "</strong><br>";
                echo "<a href='$view_url' target='_blank' class='download-btn'>👁️ View</a> ";
                echo "<a href='$download_url' class='download-btn' download>⬇ Download</a>";
            }
            
            echo '</div>';
        }
    }

    // PDF Files
    $pdfs = json_decode($row['pdf_files'], true);
    if (is_array($pdfs) && count($pdfs) > 0) {
        echo "<div class='section-title'>📄 PDF Files</div>";
        foreach ($pdfs as $file) {
            $view_url = "view_media.php?file=" . urlencode($file);
            $download_url = "download.php?file=" . urlencode($file);
            echo '<div class="file-item">';
            echo "<strong style='font-size:13px;'>📄 " . htmlspecialchars(basename($file)) . "</strong><br>";
            echo "<a href='$view_url' target='_blank' class='download-btn'>👁️ View PDF</a> ";
            echo "<a href='$download_url' class='download-btn' download>⬇ Download PDF</a>";
            echo '</div>';
        }
    }

    // Quick Actions
    $links = json_decode($row['links'], true);
    if (is_array($links) && !empty($links)) {
        $has_actions = false;
        foreach (['link','call','text'] as $type) {
            $value = $links[$type]['url'] ?? $links[$type]['number'] ?? $links[$type]['link'] ?? '';
            if (!empty($value)) {
                $has_actions = true;
                break;
            }
        }
        
        if ($has_actions) {
            echo "<div class='section-title'>⚡ Quick Actions</div>";
            foreach (['link','call','text'] as $type) {
                $value = $links[$type]['url'] ?? $links[$type]['number'] ?? $links[$type]['link'] ?? '';
                if (!empty($value)) {
                    $label = $links[$type]['label'] ?: ucfirst($type);

                    echo '<div class="quick-action-row">';
                    echo "<button class='btn btn-primary btn-sm copy-btn' data-copy='".htmlspecialchars($value)."'>Copy</button>";
                    echo "<input type='text' readonly class='label-box' value='".htmlspecialchars($label)."' />";
                    echo "<input type='text' readonly class='value-box' value='".htmlspecialchars($value)."' />";
                    echo '</div>';
                }
            }
        }
    }

    echo '</div>'; // Close campaign-modal-content

} else {
    echo "<div style='text-align:center; padding:30px;'>";
    echo "<h5>❌ Campaign not found</h5>";
    echo "<p>The requested campaign details could not be loaded or you don't have permission to view it.</p>";
    echo "</div>";
}
?>

<script>
document.addEventListener("click", function(e) {
  if (e.target.classList.contains("copy-btn")) {
    let text = e.target.getAttribute("data-copy");
    navigator.clipboard.writeText(text).then(() => {
      let originalText = e.target.textContent;
      e.target.textContent = "✅ Copied!";
      e.target.style.background = "#28a745";
      
      setTimeout(() => {
        e.target.textContent = originalText;
        e.target.style.background = "";
      }, 2000);
    }).catch(err => {
      console.error("Failed to copy: ", err);
      alert("❌ Failed to copy. Please copy manually.");
    });
  }
});
</script>