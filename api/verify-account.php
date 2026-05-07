<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$data          = json_decode(file_get_contents('php://input'), true);
$bankCode      = $data['bank_code'] ?? '';
$accountNumber = $data['account_number'] ?? '';

// ✅ Correct endpoint + correct nested payload structure from docs
$payload = [
    'service_payload' => [
        'currency'       => 'NGN',
        'bank_code'      => $bankCode,
        'account_number' => $accountNumber,
    ]
];

$response = payazaRequest(
    '/payaza-account/api/v1/mainaccounts/merchant/provider/enquiry',
    $payload
);

error_log('ACCOUNT LOOKUP: ' . json_encode($response));

// ✅ Correct response structure: response_code 200 = success
if (!empty($response['response_code']) && $response['response_code'] == 200) {
    echo json_encode([
        'success'      => true,
        'account_name' => $response['response_content']['account_name'] ?? 'Verified',
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $response['response_message'] ?? $response['message'] ?? 'Could not verify account',
        'debug'   => $response
    ]);
}
?>