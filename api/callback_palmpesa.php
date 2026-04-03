<?php
// PalmPesa Webhook Callback
require_once '../../includes/config.php';
require_once '../../includes/payments.php';

// Log raw input
$raw     = file_get_contents('php://input');
$payload = json_decode($raw, true) ?? [];

// Merge POST too
$payload = array_merge($_POST, $payload);

$result = PalmPesa::handleCallback($payload);

// Always return 200 to PalmPesa
http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['status' => 'received', 'result' => $result]);
