<?php
header('Content-Type: application/json');
require_once '../db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']); exit;
}

$db     = getDB();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$currentUser = $stmt->fetch();

if (!$currentUser) {
    echo json_encode(['success' => false, 'message' => 'User not found']); exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET: fetch split details ───────────────────────────────
if ($method === 'GET' && isset($_GET['id'])) {
    $splitId = (int)$_GET['id'];
    $stmt = $db->prepare('SELECT sb.*, u.full_name as creator_name, u.virtual_account_number, u.virtual_account_bank, u.virtual_account_name FROM split_bills sb JOIN users u ON sb.created_by = u.id WHERE sb.id = ?');
    $stmt->execute([$splitId]);
    $split = $stmt->fetch();

    if (!$split) { echo json_encode(['success' => false, 'message' => 'Split not found']); exit; }

    $stmt = $db->prepare('SELECT sp.*, u.full_name, u.email FROM split_participants sp LEFT JOIN users u ON sp.user_id = u.id WHERE sp.split_bill_id = ?');
    $stmt->execute([$splitId]);
    $participants = $stmt->fetchAll();

    echo json_encode(['success' => true, 'split' => $split, 'participants' => $participants]);
    exit;
}

// ── POST ──────────────────────────────────────────────────
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // ── PAY MY SHARE (balance transfer) ───────────────────
    if (isset($data['action']) && $data['action'] === 'pay') {
        $participantId = (int)$data['participant_id'];

        $stmt = $db->prepare('
            SELECT sp.*, sb.description, sb.created_by,
                   u.full_name as creator_name,
                   u.virtual_account_number, u.virtual_account_bank, u.virtual_account_name
            FROM split_participants sp
            JOIN split_bills sb ON sp.split_bill_id = sb.id
            JOIN users u ON sb.created_by = u.id
            WHERE sp.id = ? AND sp.user_id = ?
        ');
        $stmt->execute([$participantId, $userId]);
        $participant = $stmt->fetch();

        if (!$participant) {
            echo json_encode(['success' => false, 'message' => 'Split record not found']); exit;
        }
        if ($participant['status'] === 'paid') {
            echo json_encode(['success' => false, 'message' => 'Already paid']); exit;
        }
        if ($currentUser['wallet_balance'] < $participant['amount_owed']) {
            echo json_encode([
                'success'        => false,
                'message'        => 'Insufficient balance. Top up your wallet or pay via bank transfer.',
                'needs_topup'    => true,
                'owner_account'  => $participant['virtual_account_number'],
                'owner_bank'     => $participant['virtual_account_bank'],
                'owner_name'     => $participant['virtual_account_name'],
                'amount'         => $participant['amount_owed'],
            ]); exit;
        }

        $db->beginTransaction();
        try {
            // Deduct from payer
$db->prepare('UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?')
               ->execute([$participant['amount_owed'], $userId]);

            // Credit to split creator
            $db->prepare('UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?')
               ->execute([$participant['amount_owed'], $participant['created_by']]);

            // Mark as paid
            $db->prepare('UPDATE split_participants SET status = "paid", paid_at = NOW() WHERE id = ?')
               ->execute([$participantId]);

            // Log transaction for payer
            $ref = generateRef('SPL');
            $db->prepare('
                INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at)
                VALUES (?, ?, ?, "split_payment", "success", ?, NOW())
            ')->execute([$ref, $userId, $participant['amount_owed'], 'Split payment: ' . $participant['description']]);

            // Log transaction for creator
            $db->prepare('
                INSERT INTO transactions (reference, user_id, amount, type, status, description, created_at)
                VALUES (?, ?, ?, "split_received", "success", ?, NOW())
            ')->execute([$ref . '_IN', $participant['created_by'], $participant['amount_owed'], 'Split received: ' . $participant['description']]);

            // Check if all paid → mark split complete
            $stmt = $db->prepare('SELECT COUNT(*) as total, SUM(CASE WHEN status = "paid" THEN 1 ELSE 0 END) as paid FROM split_participants WHERE split_bill_id = ?');
            $stmt->execute([$participant['split_bill_id']]);
            $counts = $stmt->fetch();
            if ($counts['total'] == $counts['paid']) {
                $db->prepare('UPDATE split_bills SET status = "completed" WHERE id = ?')
                   ->execute([$participant['split_bill_id']]);
            }

            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Payment successful! ₦' . number_format($participant['amount_owed'], 2) . ' sent to ' . $participant['creator_name']]);
        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }

    // ── CREATE NEW SPLIT ───────────────────────────────────
    $totalAmount  = floatval($data['total_amount'] ?? 0);
    $description  = trim($data['description'] ?? '');
    $participants = $data['participants'] ?? [];

    if ($totalAmount < 100)      { echo json_encode(['success' => false, 'message' => 'Minimum amount is ₦100']); exit; }
    if (empty($description))     { echo json_encode(['success' => false, 'message' => 'Description required']); exit; }
    if (empty($participants))    { echo json_encode(['success' => false, 'message' => 'Add at least one friend']); exit; }

    $totalPeople    = count($participants) + 1; // +1 for creator
    $amountPerPerson = round($totalAmount / $totalPeople, 2);

    $db->beginTransaction();
    try {
        $reference = generateRef('SPLIT');
        $db->prepare('
            INSERT INTO split_bills (reference, created_by, total_amount, description, status, created_at)
            VALUES (?, ?, ?, ?, "pending", NOW())
        ')->execute([$reference, $userId, $totalAmount, $description]);
        $splitBillId = $db->lastInsertId();

        foreach ($participants as $p) {
            $db->prepare('
                INSERT INTO split_participants (split_bill_id, user_id, amount_owed, status)
                VALUES (?, ?, ?, "pending")
            ')->execute([$splitBillId, $p['id'], $amountPerPerson]);
        }

        $db->commit();
        echo json_encode([
            'success'    => true,
            'message'    => 'Split created! Friends have been notified.',
            'split_id'   => $splitBillId,
            'per_person' => $amountPerPerson,
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
?>