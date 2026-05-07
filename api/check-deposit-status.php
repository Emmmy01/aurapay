<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$reference = $_GET['reference'] ?? '';
if (!$reference) {
    echo json_encode(['status' => 'error']); exit;
}

$db   = getDB();
$stmt = $db->prepare('SELECT * FROM transactions WHERE reference = ?');
$stmt->execute([$reference]);
$tx = $stmt->fetch();

if (!$tx) {
    echo json_encode(['status' => 'error']); exit;
}

// Already confirmed
if ($tx['status'] === 'success') {
    echo json_encode(['status' => 'success', 'amount' => $tx['amount']]); exit;
}

// Ask Payaza for status
$response = payazaRequest(
    '/merchant-collection/merchant/virtual_account/transaction_status_query/',
    ['account_reference' => $reference]
);

error_log('STATUS CHECK: ' . json_encode($response));

$paid = !empty($response['success']) && $response['success'] === true
     && !empty($response['data']['transaction_status'])
     && strtolower($response['data']['transaction_status']) === 'successful';

if ($paid) {
    $db->beginTransaction();
    try {
        $db->prepare('UPDATE transactions SET status = "success" WHERE reference = ?')
           ->execute([$reference]);
        $db->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')
           ->execute([$tx['amount'], $tx['user_id']]);
        $db->commit();
        echo json_encode(['status' => 'success', 'amount' => $tx['amount']]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['status' => 'pending']);
    }
} else {
    echo json_encode(['status' => 'pending']);
}
?>