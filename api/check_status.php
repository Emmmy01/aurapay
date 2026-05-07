<?php
// api/check_status.php
$apiKey = 'YOUR_SANDBOX_API_KEY';
$reference = $_GET['reference']; // The reference from Step 1

$ch = curl_init('https://api.payaza.africa/live/card/card_charge/transaction_status');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Payaza ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['reference' => $reference]));

$response = curl_exec($ch);
curl_close($ch);

echo $response; // Returns 'success' or 'pending' or 'failed'
?>