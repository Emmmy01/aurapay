<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'History';
$activePage = 'history';
$db = getDB();

$filter = $_GET['filter'] ?? 'all';
$page   = max(1, intval($_GET['page'] ?? 1));
$limit  = 15;
$offset = ($page - 1) * $limit;

$where  = 'WHERE (t.sender_id = ? OR t.receiver_id = ?)';
$params = [$user['id'], $user['id']];

if ($filter !== 'all') {
    $where .= ' AND t.category = ?';
    $params[] = $filter;
}

$total = $db->prepare("SELECT COUNT(*) FROM transactions t $where");
$total->execute($params);
$totalCount = $total->fetchColumn();

$txns = $db->prepare("
    SELECT t.*, 
           s.full_name AS sender_name, s.avatar_color AS sc,
           r.full_name AS receiver_name, r.avatar_color AS rc,
           v.vendor_name
    FROM transactions t
    LEFT JOIN users s ON t.sender_id = s.id
    LEFT JOIN users r ON t.receiver_id = r.id
    LEFT JOIN vendors v ON t.receiver_id = v.user_id
    $where
    ORDER BY t.created_at DESC
    LIMIT $limit OFFSET $offset
");
$txns->execute($params);
$transactions = $txns->fetchAll();

$totalPages = ceil($totalCount / $limit);

$cats = ['all'=>'All','food'=>'🍛 Food','handouts'=>'📚 Handouts','dues'=>'🏛️ Dues','social'=>'🎉 Social','other'=>'💳 Other'];
$catIcons = ['food'=>'🍛','handouts'=>'📚','dues'=>'🏛️','social'=>'🎉','other'=>'💳'];

include 'partials/head.php';
?>

<div class="page-header">
  <div>
    <div class="page-title">Transaction History</div>
    <div class="page-subtitle"><?= $totalCount ?> transactions total</div>
  </div>
</div>

<!-- Filter pills -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:24px">
  <?php foreach ($cats as $key => $label): ?>
  <a href="?filter=<?= $key ?>"
     class="btn <?= $filter===$key ? 'btn-primary' : 'btn-ghost' ?>"
     style="padding:8px 14px;font-size:0.82rem">
    <?= $label ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <?php if (empty($transactions)): ?>
  <div class="text-center text-muted" style="padding:60px 0">
    <div style="font-size:3rem;margin-bottom:16px">📭</div>
    <div>No transactions found</div>
  </div>
  <?php else: ?>
  <div class="txn-list">
    <?php foreach ($transactions as $txn):
      $isDebit = $txn['sender_id'] == $user['id'];
      $icon = $catIcons[$txn['category'] ?? 'other'] ?? '💳';
      $name = $isDebit
        ? ($txn['vendor_name'] ?? $txn['receiver_name'] ?? 'Campus Payment')
        : ($txn['sender_name'] ?? 'Unknown');
    ?>
    <div class="txn-item">
      <div class="txn-icon" style="background:rgba(<?= $isDebit ? '255,90,126' : '46,204,154' ?>,0.12);font-size:1.2rem">
        <?= $icon ?>
      </div>
      <div class="txn-info">
        <div class="txn-name"><?= htmlspecialchars($name) ?></div>
        <div class="txn-meta flex items-center gap-8">
          <?= htmlspecialchars($txn['description'] ?? ucfirst($txn['type'])) ?> ·
          <?= date('M j, Y · g:ia', strtotime($txn['created_at'])) ?>
          <span class="badge badge-<?= $txn['status'] ?>"><?= $txn['status'] ?></span>
        </div>
      </div>
      <div style="text-align:right">
        <div class="txn-amount <?= $isDebit ? 'debit' : 'credit' ?>">
          <?= $isDebit ? '-' : '+' ?>₦<?= number_format($txn['amount'], 2) ?>
        </div>
        <div style="font-family:monospace;font-size:0.65rem;color:var(--text3);margin-top:2px">
          <?= substr($txn['reference'],0,14) ?>…
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div style="display:flex;justify-content:center;gap:8px;margin-top:20px;padding-top:20px;border-top:1px solid var(--border)">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?filter=<?= $filter ?>&page=<?= $i ?>"
       class="btn <?= $i===$page ? 'btn-primary' : 'btn-ghost' ?>"
       style="padding:6px 12px;font-size:0.82rem"><?= $i ?></a>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php include 'partials/foot.php'; ?>