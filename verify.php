<?php
// verify.php - Payment callback handler
require_once 'db.php';
session_start();

$reference = $_GET['reference'] ?? '';

if ($reference) {
    // Check transaction status
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM transactions WHERE reference = ?');
    $stmt->execute([$reference]);
    $transaction = $stmt->fetch();
    
    if ($transaction && $transaction['status'] === 'success') {
        $_SESSION['payment_success'] = true;
        $_SESSION['payment_amount'] = $transaction['amount'];
        header('Location: dashboard.php?payment=success');
        exit;
    }
}

header('Location: deposit.php?payment=failed');
?>