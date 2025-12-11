<?php
include(__DIR__ . "/connection/connection.php");

$start_date = $_POST['start_date'] ?? '';
$end_date   = $_POST['end_date'] ?? '';

$query = "SELECT id, user_name, campaign_name, number_count, created_at, campaign_report 
          FROM campaigns WHERE 1";

if($start_date != '') {
    $query .= " AND DATE(created_at) >= '$start_date'";
}
if($end_date != '') {
    $query .= " AND DATE(created_at) <= '$end_date'";
}

$query .= " ORDER BY id DESC";

$result = $conn->query($query);

while($row = $result->fetch_assoc()){
    echo "<tr>";
    echo "<td>".$row['id']."</td>";
    echo "<td>".htmlspecialchars($row['user_name'])."</td>";
    echo "<td>".htmlspecialchars($row['campaign_name'])."</td>";
    echo "<td>".$row['number_count']."</td>";
    echo "<td>".$row['created_at']."</td>";

    // Media column: sirf paperclip icon, modal open
    echo "<td>
            <button class='btn btn-sm btn-info viewMedia' data-id='".$row['id']."' title='View Media & Files'>
                <i class='fas fa-paperclip'></i>
            </button>
          </td>";

    // Action column (dropdown)
    echo "<td>
            <select class='campaignReport' data-id='".$row['id']."'>
                <option value='Pending' ".($row['campaign_report']=='Pending'?'selected':'').">Pending</option>
                <option value='Process' ".($row['campaign_report']=='Process'?'selected':'').">Process</option>
            </select>
          </td>";

    echo "</tr>";
}
?>