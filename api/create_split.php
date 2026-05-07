<?php
// api/create_split.php
require_once '../config.php';
require_once '../db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$totalAmount = $data['total_amount'];
$description = $data['description'];
$participants = $data['participants']; // Array of user IDs
$createdBy = $_SESSION['user_id'];

$perPerson = $totalAmount / (count($participants) + 1);

$db->beginTransaction();

try {
    // Create split bill
    $reference = 'SPLIT_' . time() . '_' . $createdBy;
    $stmt = $db->prepare('
        INSERT INTO split_bills (reference, created_by, total_amount, description, status, created_at)
        VALUES (?, ?, ?, ?, "pending", NOW())
    ');
    $stmt->execute([$reference, $createdBy, $totalAmount, $description]);
    $splitId = $db->lastInsertId();
    
    // Add participants (they owe money to creator)
    foreach ($participants as $participantId) {
        $stmt = $db->prepare('
            INSERT INTO split_participants (split_bill_id, user_id, amount_owed, status)
            VALUES (?, ?, ?, "pending")
        ');
        $stmt->execute([$splitId, $participantId, $perPerson]);
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'split_id' => $splitId,
        'per_person' => $perPerson,
        'message' => 'Split created! Friends can now pay'
    ]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
}
?>