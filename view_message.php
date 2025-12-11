<?php
include("../connection/connection.php");
$camp_id = $_GET['camp_id'] ?? 0;

$sql = $conn->prepare("SELECT message FROM campaigns WHERE id = ?");
$sql->bind_param("i", $camp_id);
$sql->execute();
$res = $sql->get_result();
$row = $res->fetch_assoc();

echo "<div class='modal-header'>
        <h5 class='modal-title'>Message</h5>
        <button type='button' class='close' data-dismiss='modal'>&times;</button>
      </div>";
echo "<div class='modal-body'><pre>".htmlspecialchars($row['message'])."</pre></div>";
?>