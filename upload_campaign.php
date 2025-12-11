<?php
session_start();
include(__DIR__ . "/connection/connection.php");

if(isset($_POST['campaign_id'])){
    $campaign_id = intval($_POST['campaign_id']);

    // --- Handle CSV Upload (existing) ---
    if(isset($_FILES['csv_file'])){
        $file = $_FILES['csv_file'];
        $target_dir = "/home/wapanelpro/uploads/csv/";
        if(!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $target_file = $target_dir . basename($file["name"]);

        if(move_uploaded_file($file["tmp_name"], $target_file)){
            echo "success|" . $file["name"];

            $stmt = $conn->prepare("UPDATE campaigns SET done_report=? WHERE id=?");
            $stmt->bind_param("si", $file["name"], $campaign_id);
            $stmt->execute();
            $stmt->close();
        } else {
            echo "CSV upload failed!";
        }
    }

    // --- NEW: Handle Media Uploads ---
    if(isset($_FILES['media_files'])){
        $media_files = [];
        $uploadDir = "../uploads/media/";
        if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        foreach($_FILES['media_files']['name'] as $key => $name){
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $safeName = time() . "_" . uniqid() . "." . $ext;
            $targetPath = $uploadDir . $safeName;
            $relativePath = "uploads/media/" . $safeName;

            if(move_uploaded_file($_FILES['media_files']['tmp_name'][$key], $targetPath)){
                $media_files[] = $relativePath;
            }
        }

        if(count($media_files) > 0){
            // fetch existing media JSON
            $row = $conn->query("SELECT media_files FROM campaigns WHERE id=$campaign_id")->fetch_assoc();
            $existing_media = json_decode($row['media_files'], true);
            if(!is_array($existing_media)) $existing_media = [];

            // merge new media
            $all_media = array_merge($existing_media, $media_files);
            $media_json = json_encode($all_media);

            // update DB
            $stmt = $conn->prepare("UPDATE campaigns SET media_files=? WHERE id=?");
            $stmt->bind_param("si", $media_json, $campaign_id);
            $stmt->execute();
            $stmt->close();
        }
    }

} else {
    echo "Invalid request - missing campaign_id";
}
?>