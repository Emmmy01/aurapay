<?php
// api/payaza_webhook.php
require_once '../db.php';

$input = file_get_contents('php://input');
$webhookData = json_decode($input, true);

// Log webhook for debugging
file_put_contents('webhook_log.txt', date('Y-m-d H:i:s') . ' - ' . $input . PHP_EOL, FILE_APPEND);

if ($webhookData['event'] === 'charge.success' || $webhookData['event'] === 'transfer.success') {
    $reference = $webhookData['data']['reference'];
    
    $db = getDB();
    
    // Check if transaction exists and is pending
    $stmt = $db->prepare('SELECT * FROM transactions WHERE reference = ? AND status = "pending"');
    $stmt->execute([$reference]);
    $transaction = $stmt->fetch();
    
    if ($transaction) {
        // Update transaction status
        $stmt = $db->prepare('UPDATE transactions SET status = "success" WHERE reference = ?');
        $stmt->execute([$reference]);
        
        // Add money to user's balance
        $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
        $stmt->execute([$transaction['amount'], $transaction['user_id']]);
    }
}

http_response_code(200);
?>