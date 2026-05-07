<?php
$secret = 'PZ78-SKTEST-92EB8062-6B9D-426E-8E75-428FCEB3548D';
$public = 'PZ78-PKTEST-2D3167BE-35C6-427B-9CD7-C2CC07DFCEBB';

$url    = 'https://api.payaza.africa/live/merchant-collection/merchant/virtual_account/generate_virtual_account/';

$body = json_encode([
    'account_name'          => 'Test User',
    'account_type'          => 'Dynamic',
    'bank_code'             => '1067',
    'account_reference'     => 'TEST_' . time(),
    'customer_first_name'   => 'John',
    'customer_last_name'    => 'Doe',
    'customer_email'        => 'john@test.com',
    'customer_phone_number' => '08012345678',
    'transaction_amount'    => 1000,
]);

$formats = [
    'Raw Secret Key'           => $secret,
    'Raw Public Key'           => $public,
    'Base64(secret)'           => base64_encode($secret),
    'Base64(public)'           => base64_encode($public),
    'Base64(secret:)'          => base64_encode($secret . ':'),
    'Base64(public:secret)'    => base64_encode($public . ':' . $secret),
    'Base64(secret:public)'    => base64_encode($secret . ':' . $public),
    'Base64(apikey=secret)'    => base64_encode('apikey=' . $secret),
    'Base64(key=secret)'       => base64_encode('key=' . $secret),
];

function tryAuth($url, $authValue, $body) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Payaza ' . $authValue,
        ],
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $response = curl_exec($ch);
    $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $code, 'body' => $response];
}

echo "<style>
body { font-family: monospace; padding: 20px; background: #1a1a1a; color: #eee; }
.ok  { background: #1a4a1a; padding: 10px; margin: 10px 0; border-left: 4px solid #0f0; }
.bad { background: #3a1a1a; padding: 10px; margin: 10px 0; border-left: 4px solid #f00; }
pre  { white-space: pre-wrap; word-break: break-all; }
</style>";

echo "<h2>Payaza Auth Format Tester</h2>";

foreach ($formats as $name => $value) {
    $result = tryAuth($url, $value, $body);
    $decoded = json_decode($result['body'], true);
    $isOk = $result['code'] !== 400 || (isset($decoded['success']) && $decoded['success'] === true);
    $class = $isOk ? 'ok' : 'bad';
    $icon  = $isOk ? '✅' : '❌';

    echo "<div class='$class'>";
    echo "<b>$icon $name</b> — HTTP {$result['code']}<br>";
    echo "<small>Header value: $value</small><br>";
    echo "<pre>" . htmlspecialchars($result['body']) . "</pre>";
    echo "</div>";

    if ($isOk) {
        echo "<h2 style='color:lime'>☝️ THIS FORMAT WORKS: $name</h2>";
        break;
    }
}
?>