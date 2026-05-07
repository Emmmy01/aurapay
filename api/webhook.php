<?php
// api/webhook.php - Payaza Webhook Receiver
require_once '../db.php';

// Log all incoming webhook requests for debugging
file_put_contents('webhook_debug.log', date('Y-m-d H:i:s') . ' - ' . file_get_contents('php://input') . PHP_EOL, FILE_APPEND);

$input = json_decode(file_get_contents('php://input'), true);

// Check if this is a successful payment
if (isset($input['event']) && $input['event'] === 'charge.success') {
    $reference = $input['data']['reference'] ?? '';
    $amount = $input['data']['amount'] ?? 0;
    
    if ($reference) {
        $db = getDB();
        
        // Find the pending transaction
        $stmt = $db->prepare('SELECT * FROM transactions WHERE reference = ? AND status = "pending"');
        $stmt->execute([$reference]);
        $transaction = $stmt->fetch();
        
        if ($transaction) {
            // Update transaction status
            $stmt = $db->prepare('UPDATE transactions SET status = "success" WHERE reference = ?');
            $stmt->execute([$reference]);
            
            // Add money to user's wallet
            $stmt = $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?');
            $stmt->execute([$transaction['amount'], $transaction['user_id']]);
            
            file_put_contents('webhook_debug.log', date('Y-m-d H:i:s') . ' - Payment confirmed for ' . $reference . PHP_EOL, FILE_APPEND);
        }
    }
}

// Always return 200 to acknowledge receipt
http_response_code(200);
echo json_encode(['status' => 'received']);
?>