<?php
// api/pay_split.php
require_once '../config.php';
require_once '../db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$participantId = $data['participant_id'];
$userId = $_SESSION['user_id'];

// Get split details
$stmt = $db->prepare('
    SELECT sp.*, sb.created_by, sb.description, sb.reference as split_ref
    FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    WHERE sp.id = ? AND sp.user_id = ? AND sp.status = "pending"
');
$stmt->execute([$participantId, $userId]);
$split = $stmt->fetch();

if (!$split) {
    echo json_encode(['success' => false, 'message' => 'Split not found or already paid']);
    exit;
}

// Check if user has enough balance
$stmt = $db->prepare('SELECT wallet_balance, email, full_name FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($user['wallet_balance'] < $split['amount_owed']) {
    echo json_encode(['success' => false, 'message' => 'Insufficient balance. Please deposit first']);
    exit;
}

// Get creator's details for transfer
$stmt = $db->prepare('SELECT email, full_name FROM users WHERE id = ?');
$stmt->execute([$split['created_by']]);
$creator = $stmt->fetch();

$reference = 'SPLITPAY_' . time() . '_' . $participantId;

// Transfer money via Payaza (from payer to creator)
$payload = [
    'amount' => $split['amount_owed'],
    'currency' => 'NGN',
    'reference' => $reference,
    'recipient_email' => $creator['email'],
    'sender_email' => $user['email'],
    'narration' => $split['description']
];

$result = callPayazaAPI('/transfers/split-payment/', $payload);

if ($result['code'] === 200 && $result['data']['status'] === 'success') {
    // Deduct from payer
    $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?');
    $stmt->execute([$split['amount_owed'], $userId]);
    
    // Add to creator
    $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
    $stmt->execute([$split['amount_owed'], $split['created_by']]);
    
    // Mark as paid
    $stmt = $db->prepare('UPDATE split_participants SET status = "paid", paid_at = NOW() WHERE id = ?');
    $stmt->execute([$participantId]);
    
    // Record transactions
    $stmt = $db->prepare('
        INSERT INTO transactions (reference, user_id, amount, type, status, payaza_reference, description, created_at)
        VALUES (?, ?, ?, "split_payment", "success", ?, ?, NOW())
    ');
    $stmt->execute([$reference, $userId, $split['amount_owed'], $result['data']['reference'], "Paid to {$creator['full_name']} for {$split['description']}"]);
    
    // Check if all participants paid
    $stmt = $db->prepare('
        SELECT COUNT(*) as total, SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid
        FROM split_participants
        WHERE split_bill_id = (SELECT split_bill_id FROM split_participants WHERE id = ?)
    ');
    $stmt->execute([$participantId]);
    $status = $stmt->fetch();
    
    if ($status['total'] == $status['paid']) {
        $stmt = $db->prepare('UPDATE split_bills SET status = "completed" WHERE id = ?');
        $stmt->execute([$split['split_bill_id']]);
    }
    
    echo json_encode(['success' => true, 'message' => 'Payment successful!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Payment failed: ' . ($result['data']['message'] ?? 'Unknown error')]);
}
?>