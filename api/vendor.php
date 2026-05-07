<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];
$data   = json_decode(file_get_contents('php://input'), true);
$action = $data['action'] ?? '';

// Get vendor profile
$stmt = $db->prepare('SELECT * FROM vendor_profiles WHERE user_id = ?');
$stmt->execute([$userId]);
$vendor = $stmt->fetch();

// ── CREATE LINK ───────────────────────────────────────────
if ($action === 'create_link') {
    if (!$vendor) { echo json_encode(['success' => false, 'message' => 'No vendor profile']); exit; }

    $title  = trim($data['title'] ?? '');
    $desc   = trim($data['description'] ?? '');
    $amount = !empty($data['amount']) ? floatval($data['amount']) : null;

    if (empty($title)) { echo json_encode(['success' => false, 'message' => 'Title required']); exit; }

    $ref = generateRef('LNK');

    $db->prepare('
        INSERT INTO payment_links (vendor_id, user_id, title, description, amount, reference, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ')->execute([$vendor['id'], $userId, $title, $desc, $amount, $ref]);

    echo json_encode(['success' => true, 'reference' => $ref]);
    exit;
}

// ── DELETE LINK ───────────────────────────────────────────
if ($action === 'delete_link') {
    $linkId = intval($data['link_id'] ?? 0);
    $db->prepare('DELETE FROM payment_links WHERE id = ? AND user_id = ?')
       ->execute([$linkId, $userId]);
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>