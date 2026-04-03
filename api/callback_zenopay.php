<?php
// ZenoPay Webhook Callback
require_once '../../includes/config.php';
require_once '../../includes/payments.php';

$raw     = file_get_contents('php://input');
$payload = json_decode($raw, true) ?? [];
$payload = array_merge($_POST, $payload);

// ZenoPay uses different field names — normalize
$normalized = [
    'order_id'       => $payload['order_id']       ?? $payload['transaction_id'] ?? '',
    'payment_status' => strtoupper($payload['payment_status'] ?? $payload['status'] ?? 'PENDING'),
];

$result = PalmPesa::handleCallback($normalized); // Reuse same logic

http_response_code(200);
header('Content-Type: application/json');
echo json_encode(['status' => 'received']);
