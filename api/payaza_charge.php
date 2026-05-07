<?php
// api/payaza_charge.php
session_start();
require_once '../db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$amount = $data['amount'];
$email = $data['email'];
$cardNumber = $data['card_number']; // In production, use a frontend tokenizer!

// Payaza configuration
$apiKey = 'YOUR_SANDBOX_API_KEY'; // Get from Payaza dashboard
$baseUrl = 'https://api.payaza.africa/live'; // Sandbox uses same /live path

$payload = [
    'amount' => $amount,
    'currency' => 'NGN',
    'email' => $email,
    'card_number' => $cardNumber,
    'cvv' => $data['cvv'],
    'expiry_month' => $data['expiry_month'],
    'expiry_year' => $data['expiry_year'],
    'reference' => 'SPLIT_' . time() . '_' . rand(1000, 9999)
];

$ch = curl_init($baseUrl . '/card/card_charge/');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Payaza ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200) {
    $result = json_decode($response, true);
    // Update your split_participants table to "paid"
    $stmt = $db->prepare('UPDATE split_participants SET status = "paid", paid_at = NOW() WHERE id = ?');
    $stmt->execute([$data['participant_id']]);
    
    echo json_encode(['success' => true, 'transaction' => $result]);
} else {
    echo json_encode(['success' => false, 'error' => 'Payment failed', 'response' => $response]);
}
?>