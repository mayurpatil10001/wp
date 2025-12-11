<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include(__DIR__ . "/../connection/connection.php");

header('Content-Type: application/json');

if (!isset($_SESSION['user_logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$userId = (int)$_SESSION['user_id'];

$totalCampaigns = $conn->query("SELECT COUNT(id) AS total_campaigns FROM campaigns WHERE user_name = '$userName'")->fetch_assoc()['total_campaigns'] ?? 0;
$totalProcess = $conn->query("SELECT COUNT(id) AS total_process FROM campaigns WHERE user_name = '$userName' AND campaign_report='Processing'")->fetch_assoc()['total_process'] ?? 0;
$totalPending = $conn->query("SELECT COUNT(id) AS total_pending FROM campaigns WHERE user_name = '$userName' AND campaign_report='Pending'")->fetch_assoc()['total_pending'] ?? 0;

echo json_encode([
    'success' => true,
    'total_campaigns' => $totalCampaigns,
    'processing' => $totalProcessing,
    'pending' => $totalPending
]);