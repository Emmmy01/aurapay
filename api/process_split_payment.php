<?php
header('Content-Type: application/json');
require_once '../db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$db = getDB();
$userId = $_SESSION['user_id'];

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['participant_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing participant ID']);
    exit;
}

$participantId = (int)$data['participant_id'];

// Get participant and split details
$stmt = $db->prepare('
    SELECT sp.*, sb.total_amount, sb.description, sb.created_by, u.full_name as creator_name, u.email as creator_email
    FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    JOIN users u ON sb.created_by = u.id
    WHERE sp.id = ? AND sp.user_id = ? AND sp.status = "pending"
');
$stmt->execute([$participantId, $userId]);
$participant = $stmt->fetch();

if (!$participant) {
    echo json_encode(['success' => false, 'message' => 'Split not found or already paid']);
    exit;
}

// Get current user balance
$stmt = $db->prepare('SELECT wallet_balance FROM users WHERE id = ?');
$stmt->execute([$userId]);
$userBalance = $stmt->fetchColumn();

$amountOwed = (float)$participant['amount_owed'];

if ($userBalance < $amountOwed) {
    echo json_encode(['success' => false, 'message' => "Insufficient balance. You need ₦" . number_format($amountOwed, 2)]);
    exit;
}

// Process payment
$db->beginTransaction();

try {
    // Deduct from payer
    $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?');
    $stmt->execute([$amountOwed, $userId]);
    
    // Add to creator (who originally paid)
    $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
    $stmt->execute([$amountOwed, $participant['created_by']]);
    
    // Mark as paid
    $stmt = $db->prepare('UPDATE split_participants SET status = "paid", paid_at = NOW() WHERE id = ?');
    $stmt->execute([$participantId]);
    
    // Create transaction record
    $reference = 'SPLIT_' . time() . '_' . rand(10000, 99999);
    $stmt = $db->prepare('
        INSERT INTO transactions (reference, sender_id, receiver_id, amount, type, status, description, category, created_at)
        VALUES (?, ?, ?, ?, "split", "success", ?, "social", NOW())
    ');
    $stmt->execute([$reference, $userId, $participant['created_by'], $amountOwed, "Split payment: {$participant['description']}"]);
    
    // Check if all participants have paid
    $stmt = $db->prepare('
        SELECT COUNT(*) as total, SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid
        FROM split_participants
        WHERE split_bill_id = ?
    ');
    $stmt->execute([$participant['split_bill_id']]);
    $status = $stmt->fetch();
    
    if ($status['total'] == $status['paid']) {
        $stmt = $db->prepare('UPDATE split_bills SET status = "completed" WHERE id = ?');
        $stmt->execute([$participant['split_bill_id']]);
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment successful!',
        'amount_paid' => $amountOwed,
        'new_balance' => $userBalance - $amountOwed
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Payment failed: ' . $e->getMessage()]);
}
?>