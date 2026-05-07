<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'Requests';
$activePage = 'requests';
$db = getDB();

$tab = $_GET['tab'] ?? 'incoming';

// Incoming requests (to me)
$incoming = $db->prepare('
    SELECT pr.*, u.full_name AS from_name, u.avatar_color, u.matric_number
    FROM payment_requests pr
    JOIN users u ON pr.from_user_id = u.id
    WHERE pr.to_user_id = ?
    ORDER BY pr.created_at DESC
');
$incoming->execute([$user['id']]);
$incomingReqs = $incoming->fetchAll();

// Outgoing requests (from me)
$outgoing = $db->prepare('
    SELECT pr.*, u.full_name AS to_name, u.avatar_color, u.matric_number
    FROM payment_requests pr
    JOIN users u ON pr.to_user_id = u.id
    WHERE pr.from_user_id = ?
    ORDER BY pr.created_at DESC
');
$outgoing->execute([$user['id']]);
$outgoingReqs = $outgoing->fetchAll();

// All students for request form
$students = $db->prepare('SELECT id, full_name, matric_number FROM users WHERE role="student" AND id != ?');
$students->execute([$user['id']]);
$allStudents = $students->fetchAll();

include 'head.php';
?>

<div class="page-header">
  <div>
    <div class="page-title">Payment Requests 🔔</div>
    <div class="page-subtitle">Manage incoming and outgoing requests</div>
  </div>
</div>

<!-- Tabs -->
<div style="display:flex;gap:8px;margin-bottom:24px">
  <a href="?tab=incoming" class="btn <?= $tab==='incoming' ? 'btn-primary' : 'btn-ghost' ?>">
    📥 Incoming
    <?php $pendingCount = count(array_filter($incomingReqs, fn($r) => $r['status']==='pending')); ?>
    <?php if ($pendingCount): ?><span style="background:var(--red);color:#fff;font-size:0.65rem;padding:2px 6px;border-radius:10px;margin-left:4px"><?= $pendingCount ?></span><?php endif; ?>
  </a>
  <a href="?tab=outgoing" class="btn <?= $tab==='outgoing' ? 'btn-primary' : 'btn-ghost' ?>">📤 Sent</a>
  <a href="?tab=request" class="btn <?= $tab==='request' ? 'btn-primary' : 'btn-ghost' ?>">+ New Request</a>
</div>

<?php if ($tab === 'incoming'): ?>
<!-- Incoming -->
<?php if (empty($incomingReqs)): ?>
<div class="card text-center" style="padding:60px">
  <div style="font-size:3rem;margin-bottom:16px">📭</div>
  <div class="fw-600 mb-8">No incoming requests</div>
  <div class="text-muted text-sm">When friends request money from you, they'll appear here.</div>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px">
  <?php foreach ($incomingReqs as $req): ?>
  <div class="card card-sm flex items-center gap-16"
       style="<?= $req['status']==='paid' ? 'opacity:0.6' : '' ?>">
    <div class="avatar avatar-lg" style="background:<?= htmlspecialchars($req['avatar_color']) ?>">
      <?= strtoupper(substr($req['from_name'],0,1)) . strtoupper(substr(strrchr($req['from_name'],' ')?:'_',1,1)) ?>
    </div>
    <div style="flex:1">
      <div class="fw-600"><?= htmlspecialchars($req['from_name']) ?></div>
      <div class="text-muted text-sm"><?= htmlspecialchars($req['matric_number'] ?? '') ?></div>
      <div style="margin-top:4px;font-size:0.85rem;color:var(--text2)">"<?= htmlspecialchars($req['description'] ?? 'Payment request') ?>"</div>
      <div class="text-muted text-sm mt-4"><?= date('M j, Y · g:ia', strtotime($req['created_at'])) ?></div>
    </div>
    <div style="text-align:right">
      <div style="font-family:'Clash Display',sans-serif;font-size:1.3rem;font-weight:700;color:var(--red)">
        ₦<?= number_format($req['amount'], 2) ?>
      </div>
      <span class="badge badge-<?= $req['status']==='paid' ? 'success' : 'pending' ?>" style="margin-bottom:8px">
        <?= $req['status'] ?>
      </span>
      <?php if ($req['status'] === 'pending'): ?>
      <br>
      <button class="btn btn-success" style="padding:8px 16px;font-size:0.82rem;margin-top:6px"
              onclick="payRequest(<?= $req['id'] ?>, this)">
        Pay Now
      </button>
      <button class="btn btn-ghost" style="padding:8px 12px;font-size:0.82rem;margin-top:6px"
              onclick="declineRequest(<?= $req['id'] ?>, this)">
        Decline
      </button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php elseif ($tab === 'outgoing'): ?>
<!-- Outgoing -->
<?php if (empty($outgoingReqs)): ?>
<div class="card text-center" style="padding:60px">
  <div style="font-size:3rem;margin-bottom:16px">📤</div>
  <div class="fw-600 mb-8">No sent requests</div>
  <div class="text-muted text-sm">Requests you've sent to friends will appear here.</div>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px">
  <?php foreach ($outgoingReqs as $req): ?>
  <div class="card card-sm flex items-center gap-16"
       style="<?= $req['status']==='paid' ? 'opacity:0.6' : '' ?>">
    <div class="avatar avatar-lg" style="background:<?= htmlspecialchars($req['avatar_color']) ?>">
      <?= strtoupper(substr($req['to_name'],0,1)) . strtoupper(substr(strrchr($req['to_name'],' ')?:'_',1,1)) ?>
    </div>
    <div style="flex:1">
      <div class="fw-600">→ <?= htmlspecialchars($req['to_name']) ?></div>
      <div class="text-muted text-sm"><?= htmlspecialchars($req['matric_number'] ?? '') ?></div>
      <div style="margin-top:4px;font-size:0.85rem;color:var(--text2)">"<?= htmlspecialchars($req['description'] ?? 'Payment request') ?>"</div>
      <div class="text-muted text-sm mt-4"><?= date('M j, Y · g:ia', strtotime($req['created_at'])) ?></div>
    </div>
    <div style="text-align:right">
      <div style="font-family:'Clash Display',sans-serif;font-size:1.3rem;font-weight:700">
        ₦<?= number_format($req['amount'], 2) ?>
      </div>
      <span class="badge badge-<?= $req['status']==='paid' ? 'success' : ($req['status']==='declined'?'failed':'pending') ?>">
        <?= $req['status'] ?>
      </span>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php else: ?>
<!-- New Request Form -->
<div class="grid-2">
  <div class="card">
    <div class="fw-600 mb-16" style="font-size:1.05rem">Request Money</div>

    <div class="form-group">
      <label class="form-label">Request from</label>
      <select class="form-input" id="req-to">
        <option value="">-- Select student --</option>
        <?php foreach ($allStudents as $s): ?>
        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= $s['matric_number'] ?? 'Student' ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label class="form-label">Amount</label>
      <div class="amount-presets">
        <button type="button" class="preset-pill" data-value="500" data-target="req-amount">₦500</button>
        <button type="button" class="preset-pill" data-value="1000" data-target="req-amount">₦1,000</button>
        <button type="button" class="preset-pill" data-value="2000" data-target="req-amount">₦2,000</button>
      </div>
      <div class="form-input-prefix">
        <span class="prefix">₦</span>
        <input type="number" class="form-input" id="req-amount" placeholder="0.00" min="50" step="50">
      </div>
    </div>

    <div class="form-group">
      <label class="form-label">Note (optional)</label>
      <input type="text" class="form-input" id="req-desc" placeholder="e.g. Your share of the Suya">
    </div>

    <button class="btn btn-primary btn-lg" onclick="sendRequest(this)">📤 Send Request</button>
  </div>

  <div class="card text-center" style="display:flex;flex-direction:column;justify-content:center;align-items:center;padding:48px">
    <div style="font-size:3rem;margin-bottom:16px">💸</div>
    <div class="fw-600 mb-8">Request money easily</div>
    <div class="text-muted text-sm" style="max-width:220px;line-height:1.6">
      Select a friend, enter the amount you're owed, and we'll notify them instantly.
    </div>
  </div>
</div>
<?php endif; ?>

<script>
async function declineRequest(id, btn) {
  if (!confirm('Decline this request?')) return;
  setLoading(btn, true);
  try {
    const resp = await fetch('api/pay_request.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({request_id: id, action: 'decline'})
    });
    const r = await resp.json();
    showToast(r.success ? 'Request declined' : (r.message || 'Failed'), r.success ? 'info' : 'error');
    if (r.success) setTimeout(() => location.reload(), 1000);
    else setLoading(btn, false);
  } catch(e) { showToast('Error', 'error'); setLoading(btn, false); }
}

async function sendRequest(btn) {
  const to = document.getElementById('req-to').value;
  const amount = document.getElementById('req-amount').value;
  const desc = document.getElementById('req-desc').value;

  if (!to) { showToast('Select a student', 'error'); return; }
  if (!amount || parseFloat(amount) < 50) { showToast('Enter a valid amount', 'error'); return; }

  setLoading(btn, true);
  try {
    const resp = await fetch('api/send_request.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ to_user_id: to, amount, description: desc })
    });
    const r = await resp.json();
    if (r.success) {
      showToast('Request sent! 📤', 'success');
      setTimeout(() => window.location.href = '?tab=outgoing', 1200);
    } else {
      showToast(r.message || 'Failed', 'error');
      setLoading(btn, false);
    }
  } catch(e) { showToast('Network error', 'error'); setLoading(btn, false); }
}
</script>

<?php include 'foot.php'; ?>