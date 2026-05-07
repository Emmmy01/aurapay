<?php
// config.php
// config.php - CORRECT FORMAT
define('PAYAZA_SECRET_KEY', 'PZ78-SKTEST-1A30EABF-BF7C-4CDA-84B0-D3FBD8829D55');
define('PAYAZA_PUBLIC_KEY', 'PZ78-PKTEST-4CA85CE4-1FB0-4FA4-A4B3-AA928A289623');
define('PAYAZA_BASE_URL', 'https://api.payaza.africa/live');

function callPayazaAPI($endpoint, $payload) {
    $ch = curl_init(PAYAZA_BASE_URL . $endpoint);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Payaza ' . PAYAZA_SECRET_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return ['code' => $httpCode, 'data' => json_decode($response, true)];
}
?>