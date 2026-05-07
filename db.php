<?php
// --- Database ---
define('DB_HOST',    'sql208.infinityfree.com');
define('DB_NAME',    'if0_41849217_aurapay');
define('DB_USER',    'if0_41849217');
define('DB_PASS',    'UhEg5oLeoUgOj');
define('DB_CHARSET', 'utf8mb4');

// --- Payaza API ---
define('PAYAZA_SECRET_KEY',   'PZ78-SKTEST-92EB8062-6B9D-426E-8E75-428FCEB3548D');
define('PAYAZA_PUBLIC_KEY',   'PZ78-PKTEST-2D3167BE-35C6-427B-9CD7-C2CC07DFCEBB');
define('PAYAZA_BASE_URL',     'https://api.payaza.africa/live');
define('PAYAZA_ACCOUNT_REF',  '1010149467'); // ← Go to Payaza dashboard → Make Payments → Payaza Account → copy the reference number
define('PAYAZA_TX_PIN',       144555); // ← Replace with your actual transaction PIN from Payaza dashboard → Settings

// --- App ---
define('APP_NAME',     'Aura Pay');
define('APP_URL',      'http://aurapay.42web.io');
define('CALLBACK_URL', APP_URL . '/verify.php');

// ============================================================
//  DB Connection
// ============================================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed']));
        }
    }
    return $pdo;
}

// ============================================================
//  Session Helper
// ============================================================
function requireLogin(): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        session_destroy();
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
    return $user;
}

// ============================================================
//  Payaza API Helper
// ============================================================
function payazaRequest(string $endpoint, array $data = [], string $method = 'POST'): array {
    $url = PAYAZA_BASE_URL . $endpoint;
    $ch  = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Payaza ' . str_replace(["\r", "\n"], '', base64_encode(PAYAZA_PUBLIC_KEY)),
            'X-TenantID: test',   // ✅ Required for sandbox/test mode
            'Accept: application/json',
        ],
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST,       true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        return ['success' => false, 'message' => 'cURL error: ' . $curlErr];
    }

    if (!$response) {
        return ['success' => false, 'message' => 'Empty response from Payaza (HTTP ' . $httpCode . ')'];
    }

    $decoded = json_decode($response, true);
    if (!$decoded) {
        return ['success' => false, 'message' => 'Invalid JSON response', 'raw' => $response];
    }

    return $decoded;
}

// ============================================================
//  Misc Helpers
// ============================================================
function generateRef(string $prefix = 'AC'): string {
    return $prefix . '_' . strtoupper(bin2hex(random_bytes(8))) . '_' . time();
}

function formatNaira(float $amount): string {
    return '₦' . number_format($amount, 2);
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
?>