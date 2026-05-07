<?php
require_once 'db.php';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => 'https://api.payaza.africa/live/payaza-account/api/v1/mainaccounts/merchant/enquiry/main',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPGET        => true,
    CURLOPT_HTTPHEADER     => [
        'Authorization: Payaza ' . str_replace(["\r","\n"], '', base64_encode(PAYAZA_PUBLIC_KEY)),
        'X-TenantID: test',
        'Content-Type: application/json',
    ],
    CURLOPT_SSL_VERIFYPEER => false,
]);

$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);

echo "<style>body{font-family:monospace;background:#111;color:#eee;padding:20px;}</style>";

if (!empty($data['data'])) {
    echo "<h2 style='color:lime'>✅ Found your Payaza accounts!</h2>";
    echo "<p>Copy the <b>payazaAccountReference</b> for NGN and put it in db.php</p>";
    foreach ($data['data'] as $account) {
        $color = $account['currency'] === 'NGN' ? 'lime' : '#aaa';
        echo "<div style='background:#222;padding:20px;margin:10px 0;border-left:4px solid $color;border-radius:8px;'>";
        echo "<b style='color:$color'>{$account['currency']} Account</b><br><br>";
        echo "📋 <b>payazaAccountReference: <span style='color:yellow'>{$account['payazaAccountReference']}</span></b><br>";
        echo "Account Name: {$account['accountName']}<br>";
        echo "Status: {$account['status']}<br>";
        echo "Balance: {$account['accountBalance']}<br>";
        echo "</div>";
    }
    echo "<hr>";
    echo "<h3>👉 Now update db.php:</h3>";
    $ngn = array_filter($data['data'], fn($a) => $a['currency'] === 'NGN');
    $ngn = array_values($ngn);
    if (!empty($ngn)) {
        echo "<pre style='background:#1a3a1a;padding:16px;border-radius:8px;'>define('PAYAZA_ACCOUNT_REF', '{$ngn[0]['payazaAccountReference']}');</pre>";
    }
} else {
    echo "<h2 style='color:red'>❌ Error</h2>";
    echo "<pre>" . htmlspecialchars($response) . "</pre>";
}
?>
