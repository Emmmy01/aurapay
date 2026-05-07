<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to pay']); exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$linkRef = $data['link_ref'] ?? '';
$amount  = floatval($data['amount'] ?? 0);
$payerId = $_SESSION['user_id'];

if (!$linkRef || $amount < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']); exit;
}

$db = getDB();

$stmt = $db->prepare('SELECT pl.*, vp.user_id as vendor_user_id FROM payment_links pl JOIN vendor_profiles vp ON pl.vendor_id = vp.id WHERE pl.reference = ? AND pl.is_active = 1');
$stmt->execute([$linkRef]);
$link = $stmt->fetch();

if (!$link) { echo json_encode(['success' => false, 'message' => 'Link not found']); exit; }
if ($link['vendor_user_id'] == $payerId) { echo json_encode(['success' => false, 'message' => 'Cannot pay your own link']); exit; }

$finalAmount = $link['amount'] ? floatval($link['amount']) : $amount;

$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$payerId]);
$payer = $stmt->fetch();

if ($payer['wallet_balance'] < $finalAmount) {
    echo json_encode(['success' => false, 'message' => 'Insufficient balance']); exit;
}

$db->beginTransaction();
try {
    $db->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?')->execute([$finalAmount, $payerId]);
    $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')->execute([$finalAmount, $link['vendor_user_id']]);
    $db->prepare('UPDATE payment_links SET times_paid = times_paid + 1, total_collected = total_collected + ? WHERE id = ?')->execute([$finalAmount, $link['id']]);
    $db->prepare('UPDATE vendor_profiles SET total_earned = total_earned + ? WHERE user_id = ?')->execute([$finalAmount, $link['vendor_user_id']]);

    $ref = generateRef('LPY');
    $db->prepare('INSERT INTO link_payments (link_id, payer_id, payer_name, amount, reference, status, created_at) VALUES (?,?,?,?,?,"success",NOW())')->execute([$link['id'], $payerId, $payer['full_name'], $finalAmount, $ref]);
    $db->prepare('INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at) VALUES (?,?,?,"link_payment","success",?,NOW())')->execute([$ref, $payerId, $finalAmount, 'Payment: ' . $link['title']]);
    $db->prepare('INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at) VALUES (?,?,?,"link_received","success",?,NOW())')->execute([$ref . '_IN', $link['vendor_user_id'], $finalAmount, 'Received: ' . $link['title']]);

    $db->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
