<?php
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$ref = $_GET['ref'] ?? '';
if (!$ref) { header('Location: index.php'); exit; }

$db   = getDB();
$stmt = $db->prepare('
    SELECT pl.*, vp.business_name, vp.category, vp.description as store_desc,
           u.full_name, u.virtual_account_number, u.virtual_account_bank, u.virtual_account_name, u.avatar_color
    FROM payment_links pl
    JOIN vendor_profiles vp ON pl.vendor_id = vp.id
    JOIN users u ON pl.user_id = u.id
    WHERE pl.reference = ? AND pl.is_active = 1
');
$stmt->execute([$ref]);
$link = $stmt->fetch();

if (!$link) { die('<h2 style="font-family:sans-serif;text-align:center;margin-top:100px;color:#999;">❌ Payment link not found or expired.</h2>'); }

// Check if logged in user is the vendor themselves
$isOwner = isset($_SESSION['user_id']) && $_SESSION['user_id'] == $link['user_id'];
$loggedInUser = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $loggedInUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay <?= htmlspecialchars($link['business_name']) ?> — Aura Pay</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background:#0A0B0F; color:white; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }

        .pay-card { background:#14101F; border:1px solid rgba(255,255,255,0.08); border-radius:24px; padding:36px; max-width:420px; width:100%; }

        .vendor-top { text-align:center; margin-bottom:28px; }
        .vendor-avatar { width:64px; height:64px; border-radius:50%; background:<?= htmlspecialchars($link['avatar_color'] ?? '#7B6EF6') ?>; display:flex; align-items:center; justify-content:center; font-size:1.6rem; font-weight:700; margin:0 auto 12px; }
        .vendor-name { font-size:1.2rem; font-weight:700; margin-bottom:4px; }
        .vendor-cat  { font-size:0.75rem; color:rgba(255,255,255,0.4); }

        .link-title { font-size:1rem; font-weight:600; margin-bottom:4px; }
        .link-desc  { font-size:0.82rem; color:rgba(255,255,255,0.45); margin-bottom:20px; }

        .amount-fixed { font-size:2.5rem; font-weight:700; text-align:center; color:#9B8CFF; font-family:monospace; margin:20px 0; }

        .form-group { margin-bottom:16px; }
        .form-label { display:block; font-size:0.8rem; color:rgba(255,255,255,0.5); margin-bottom:8px; text-transform:uppercase; letter-spacing:0.05em; }
        .form-input { width:100%; padding:14px 16px; background:rgba(255,255,255,0.04); border:1px solid rgba(255,255,255,0.1); border-radius:12px; color:white; font-size:1rem; transition:border-color 0.2s; }
        .form-input:focus { outline:none; border-color:#7B6EF6; }

        .pay-btn { width:100%; padding:16px; background:linear-gradient(135deg,#7B6EF6,#4FACFE); border:none; border-radius:14px; color:white; font-size:1rem; font-weight:700; cursor:pointer; transition:all 0.2s; margin-top:8px; }
        .pay-btn:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(123,110,246,0.3); }
        .pay-btn:disabled { opacity:0.5; cursor:not-allowed; transform:none; }

        .divider { border:none; border-top:1px solid rgba(255,255,255,0.07); margin:24px 0; }

        .alt-pay { background:rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.07); border-radius:14px; padding:16px; margin-top:16px; }
        .alt-title { font-size:0.75rem; color:rgba(255,255,255,0.35); text-transform:uppercase; letter-spacing:0.06em; margin-bottom:12px; }
        .acct-row { display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.05); font-size:0.85rem; }
        .acct-row:last-child { border-bottom:none; }
        .acct-label { color:rgba(255,255,255,0.4); }
        .acct-val   { font-weight:600; font-family:monospace; display:flex; align-items:center; gap:8px; }
        .copy-btn   { background:rgba(123,110,246,0.2); border:none; color:#9B8CFF; padding:4px 10px; border-radius:6px; cursor:pointer; font-size:0.72rem; }

        .success-box { text-align:center; display:none; }
        .success-icon { font-size:4rem; margin-bottom:16px; }
        .success-title { font-size:1.2rem; font-weight:700; margin-bottom:8px; }
        .success-sub { font-size:0.85rem; color:rgba(255,255,255,0.45); margin-bottom:24px; }
        .back-btn { padding:12px 28px; background:rgba(255,255,255,0.07); border:1px solid rgba(255,255,255,0.1); border-radius:12px; color:rgba(255,255,255,0.6); cursor:pointer; font-size:0.9rem; }

        .owner-notice { background:rgba(255,193,7,0.08); border:1px solid rgba(255,193,7,0.2); border-radius:10px; padding:12px 14px; font-size:0.78rem; color:rgba(255,193,7,0.8); margin-bottom:16px; text-align:center; }

        .powered { text-align:center; margin-top:20px; font-size:0.72rem; color:rgba(255,255,255,0.2); }
        .powered span { color:rgba(123,110,246,0.6); }

        .loading-spin { display:inline-block; width:16px; height:16px; border:2px solid rgba(255,255,255,0.3); border-top-color:white; border-radius:50%; animation:spin 0.6s linear infinite; vertical-align:middle; margin-right:6px; }
        @keyframes spin { to { transform:rotate(360deg); } }
    </style>
</head>
<body>
<div class="pay-card">

    <!-- Vendor info -->
    <div class="vendor-top">
        <div class="vendor-avatar"><?= strtoupper(substr($link['business_name'], 0, 1)) ?></div>
        <div class="vendor-name"><?= htmlspecialchars($link['business_name']) ?></div>
        <div class="vendor-cat"><?= htmlspecialchars($link['category']) ?></div>
    </div>

    <?php if ($isOwner): ?>
    <div class="owner-notice">👋 This is your own payment link — customers will see this page.</div>
    <?php endif; ?>

    <!-- Payment form -->
    <div id="pay-form">
        <div class="link-title"><?= htmlspecialchars($link['title']) ?></div>
        <?php if ($link['description']): ?>
        <div class="link-desc"><?= htmlspecialchars($link['description']) ?></div>
        <?php endif; ?>

        <?php if ($link['amount']): ?>
        <div class="amount-fixed">₦<?= number_format($link['amount'], 2) ?></div>
        <?php else: ?>
        <div class="form-group" style="margin-top:16px;">
            <label class="form-label">Amount (₦)</label>
            <input class="form-input" type="number" id="pay-amount" placeholder="Enter amount" min="1" style="font-size:1.4rem; text-align:center; font-family:monospace;">
        </div>
        <?php endif; ?>

        <?php if ($loggedInUser && !$isOwner): ?>
        <!-- Logged in — pay from wallet -->
        <div style="background:rgba(123,110,246,0.08); border:1px solid rgba(123,110,246,0.2); border-radius:12px; padding:12px 16px; margin:16px 0; display:flex; justify-content:space-between; align-items:center;">
            <div>
                <div style="font-size:0.78rem; color:rgba(255,255,255,0.4);">Paying as</div>
                <div style="font-weight:600; font-size:0.9rem;"><?= htmlspecialchars($loggedInUser['full_name']) ?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:0.72rem; color:rgba(255,255,255,0.35);">Balance</div>
                <div style="font-weight:700; color:#9B8CFF; font-family:monospace;">₦<?= number_format($loggedInUser['wallet_balance'], 2) ?></div>
            </div>
        </div>
        <button class="pay-btn" id="wallet-pay-btn" onclick="payFromWallet()">
            💳 Pay from Aura Wallet
        </button>
        <hr class="divider">
        <p style="text-align:center; font-size:0.78rem; color:rgba(255,255,255,0.3); margin-bottom:12px;">or pay via bank transfer</p>
        <?php else: ?>
        <?php if (!$loggedInUser): ?>
        <!-- Not logged in -->
        <div class="form-group" style="margin-top:16px;">
            <label class="form-label">Your Name</label>
            <input class="form-input" type="text" id="payer-name" placeholder="Enter your name">
        </div>
        <a href="index.php" style="display:block; text-align:center; margin-bottom:12px; font-size:0.82rem; color:#9B8CFF;">Have an Aura account? Login to pay faster →</a>
        <?php endif; ?>
        <?php endif; ?>

        <!-- Bank transfer option -->
        <?php if (!empty($link['virtual_account_number'])): ?>
        <div class="alt-pay">
            <div class="alt-title">🏦 Pay via Bank Transfer</div>
            <div class="acct-row">
                <span class="acct-label">Bank</span>
                <span class="acct-val"><?= htmlspecialchars($link['virtual_account_bank']) ?></span>
            </div>
            <div class="acct-row">
                <span class="acct-label">Account</span>
                <span class="acct-val">
                    <?= htmlspecialchars($link['virtual_account_number']) ?>
                    <button class="copy-btn" onclick="copyAcct('<?= $link['virtual_account_number'] ?>', this)">Copy</button>
                </span>
            </div>
            <div class="acct-row">
                <span class="acct-label">Name</span>
                <span class="acct-val" style="font-family:sans-serif; font-size:0.82rem;"><?= htmlspecialchars($link['virtual_account_name']) ?></span>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Success state -->
    <div class="success-box" id="success-box">
        <div class="success-icon">✅</div>
        <div class="success-title">Payment Sent!</div>
        <div class="success-sub" id="success-detail"></div>
        <button class="back-btn" onclick="window.location.href='dashboard.php'">Go to Dashboard</button>
    </div>

    <div class="powered">Powered by <span>Aura Pay</span> · Secured by Payaza</div>
</div>

<script>
const fixedAmount = <?= $link['amount'] ? floatval($link['amount']) : 'null' ?>;
const linkRef     = '<?= $link['reference'] ?>';
const vendorName  = '<?= addslashes($link['business_name']) ?>';

async function payFromWallet() {
    const amount = fixedAmount || parseFloat(document.getElementById('pay-amount')?.value);
    if (!amount || amount < 1) { alert('Enter a valid amount'); return; }

    const btn = document.getElementById('wallet-pay-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="loading-spin"></span> Processing...';

    try {
        const res  = await fetch('api/pay-link.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ link_ref: linkRef, amount })
        });
        const data = await res.json();

        if (data.success) {
            document.getElementById('pay-form').style.display   = 'none';
            document.getElementById('success-box').style.display = 'block';
            document.getElementById('success-detail').textContent = `₦${amount.toLocaleString('en-NG', {minimumFractionDigits:2})} sent to ${vendorName}`;
        } else {
            alert('Payment failed: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = '💳 Pay from Aura Wallet';
        }
    } catch (e) {
        alert('Network error. Try again.');
        btn.disabled = false;
        btn.innerHTML = '💳 Pay from Aura Wallet';
    }
}

function copyAcct(num, btn) {
    navigator.clipboard.writeText(num);
    btn.textContent = '✓';
    setTimeout(() => btn.textContent = 'Copy', 2000);
}
</script>
</body>
</html>
