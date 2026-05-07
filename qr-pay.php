<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$data        = json_decode(file_get_contents('php://input'), true);
$recipientId = intval($data['recipient_id'] ?? 0);
$amount      = floatval($data['amount'] ?? 0);
$senderId    = $_SESSION['user_id'];

if ($amount < 1)             { echo json_encode(['success' => false, 'message' => 'Invalid amount']); exit; }
if ($recipientId === $senderId) { echo json_encode(['success' => false, 'message' => 'Cannot pay yourself']); exit; }

$db = getDB();

// Get sender
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$senderId]);
$sender = $stmt->fetch();

// Get recipient
$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$recipientId]);
$recipient = $stmt->fetch();

if (!$recipient) { echo json_encode(['success' => false, 'message' => 'Recipient not found']); exit; }
if ($sender['wallet_balance'] < $amount) { echo json_encode(['success' => false, 'message' => 'Insufficient balance']); exit; }

$db->beginTransaction();
try {
    // Deduct from sender
    $db->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?')
       ->execute([$amount, $senderId]);

    // Credit recipient
    $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')
       ->execute([$amount, $recipientId]);

    $ref = generateRef('QRP');

    // Log for sender
    $db->prepare('INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at) VALUES (?, ?, ?, "qr_payment", "success", ?, NOW())')
       ->execute([$ref, $senderId, $amount, 'QR Pay to ' . $recipient['full_name']]);

    // Log for recipient
    $db->prepare('INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at) VALUES (?, ?, ?, "qr_received", "success", ?, NOW())')
       ->execute([$ref . '_IN', $recipientId, $amount, 'QR Pay from ' . $sender['full_name']]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => '₦' . number_format($amount, 2) . ' sent to ' . $recipient['full_name']]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
