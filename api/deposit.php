<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$data      = json_decode(file_get_contents('php://input'), true);
$amount    = floatval($data['amount'] ?? 0);
$userId    = $_SESSION['user_id'];

if ($amount < 100) {
    echo json_encode(['success' => false, 'message' => 'Minimum deposit is ₦100']); exit;
}

$db   = getDB();
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

$reference = generateRef('DEP');

// Save pending transaction first
$db->prepare('
    INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at)
    VALUES (?, ?, ?, "deposit", "pending", "Wallet deposit via virtual account", NOW())
')->execute([$reference, $userId, $amount]);

// ✅ Exact payload from Payaza docs
$nameParts = explode(' ', $user['full_name'], 2);
$firstName = $nameParts[0];
$lastName  = $nameParts[1] ?? $nameParts[0];

$payload = [
    'account_name'           => $user['full_name'],
    'account_type'           => 'Dynamic',
    'bank_code'              => '1067',        // 78 FINANCE COMPANY LIMITED
    'has_amount_validation'  => true,
    'account_reference'      => $reference,
    'customer_first_name'    => $firstName,
    'customer_last_name'     => $lastName,
    'customer_email'         => $user['email'],
    'customer_phone_number'  => $user['phone'] ?? '08000000000',
    'transaction_description'=> 'Aura Pay wallet deposit',
    'transaction_amount'     => $amount,
    'expires_in_minutes'     => 30,
];

// ✅ Correct endpoint from docs
$response = payazaRequest(
    '/merchant-collection/merchant/virtual_account/generate_virtual_account/',
    $payload
);

error_log('DEPOSIT RESPONSE: ' . json_encode($response));

if (!empty($response['success']) && $response['success'] === true) {
    echo json_encode([
        'success'          => true,
        'requires_action'  => true,
        'bank_name'        => $response['data']['bank_name'],
        'account_number'   => $response['data']['account_number'],
        'account_name'     => $response['data']['account_name'],
        'amount'           => $amount,
        'reference'        => $reference,
        'expires_in'       => $response['data']['expires_in_minutes'],
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $response['message'] ?? 'Failed to create virtual account',
        'debug'   => $response
    ]);
}
?>