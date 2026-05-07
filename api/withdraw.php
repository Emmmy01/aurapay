<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$data          = json_decode(file_get_contents('php://input'), true);
$amount        = floatval($data['amount'] ?? 0);
$bankCode      = $data['bank_code'] ?? '';
$accountNumber = $data['account_number'] ?? '';
$accountName   = $data['account_name'] ?? '';
$userId        = $_SESSION['user_id'];

if ($amount < 100)           { echo json_encode(['success' => false, 'message' => 'Minimum withdrawal is ₦100']); exit; }
if (!$bankCode)              { echo json_encode(['success' => false, 'message' => 'Please select a bank']); exit; }
if (strlen($accountNumber) !== 10) { echo json_encode(['success' => false, 'message' => 'Invalid account number']); exit; }

$db   = getDB();
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user['balance'] < $amount) {
    echo json_encode(['success' => false, 'message' => 'Insufficient balance']); exit;
}

$reference = generateRef('WDR');

// ✅ Correct Payaza payout payload structure
$payload = [
    'transaction_type' => 'nuban',
    'service_payload'  => [
        'payout_amount'       => $amount,
        'transaction_pin'     => PAYAZA_TX_PIN,
        'account_reference'   => PAYAZA_ACCOUNT_REF,
        'currency'            => 'NGN',
        'country'             => 'NGA',
        'payout_beneficiaries' => [
            [
                'credit_amount'         => $amount,
                'account_number'        => $accountNumber,
                'account_name'          => $accountName,
                'bank_code'             => $bankCode,
                'narration'             => 'Aura Pay transfer',
                'transaction_reference' => $reference,
                'sender' => [
                    'sender_name'         => $user['full_name'],
                    'sender_phone_number' => $user['phone'] ?? '08000000000',
                    'sender_address'      => 'Nigeria',
                ],
            ]
        ],
    ],
];

$response = payazaRequest('/payout-receptor/payout', $payload);

error_log('WITHDRAW RESPONSE: ' . json_encode($response));

// Success: response_code 200 or transaction_status 09 means initiated
$success = !empty($response['response_code']) && $response['response_code'] == 200;

if ($success) {
    $db->beginTransaction();
    try {
        $db->prepare('UPDATE users SET balance = balance - ? WHERE id = ?')
           ->execute([$amount, $userId]);
        $db->prepare('
            INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at)
            VALUES (?, ?, ?, "withdrawal", "success", ?, NOW())
        ')->execute([$reference, $userId, $amount, "Transfer to $accountName ($accountNumber)"]);
        $db->commit();
        echo json_encode(['success' => true, 'message' => '₦' . number_format($amount, 2) . ' sent to ' . $accountName]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => $response['response_message'] ?? $response['message'] ?? 'Transfer failed',
        'debug'   => $response
    ]);
}
?>