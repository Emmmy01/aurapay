<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle  = 'Vendor Mode';
$activePage = 'vendor';
$db = getDB();

// Get or create vendor profile check
$stmt = $db->prepare('SELECT * FROM vendor_profiles WHERE user_id = ?');
$stmt->execute([$user['id']]);
$vendor = $stmt->fetch();

// Handle vendor setup form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup_vendor'])) {
    $businessName = trim($_POST['business_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $category     = trim($_POST['category'] ?? 'General');

    if (!empty($businessName)) {
        if ($vendor) {
            $db->prepare('UPDATE vendor_profiles SET business_name=?, description=?, category=? WHERE user_id=?')
               ->execute([$businessName, $description, $category, $user['id']]);
        } else {
            $db->prepare('INSERT INTO vendor_profiles (user_id, business_name, description, category) VALUES (?,?,?,?)')
               ->execute([$user['id'], $businessName, $description, $category]);
        }
        header('Location: vendor.php');
        exit;
    }
}

// Reload vendor after possible update
$stmt = $db->prepare('SELECT * FROM vendor_profiles WHERE user_id = ?');
$stmt->execute([$user['id']]);
$vendor = $stmt->fetch();

// Get payment links
$myLinks = [];
if ($vendor) {
    $stmt = $db->prepare('SELECT * FROM payment_links WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user['id']]);
    $myLinks = $stmt->fetchAll();
}

// Stats — from link_payments
$vendorStats = ['today' => 0, 'this_month' => 0, 'total' => 0, 'count' => 0];
if ($vendor) {
    $stmt = $db->prepare('
        SELECT
            COALESCE(SUM(lp.amount), 0) as total,
            COALESCE(SUM(CASE WHEN DATE(lp.created_at) = CURDATE() THEN lp.amount ELSE 0 END), 0) as today,
            COALESCE(SUM(CASE WHEN MONTH(lp.created_at) = MONTH(NOW()) THEN lp.amount ELSE 0 END), 0) as this_month,
            COUNT(*) as count
        FROM link_payments lp
        JOIN payment_links pl ON lp.link_id = pl.id
        WHERE pl.user_id = ? AND lp.status = "success"
    ');
    $stmt->execute([$user['id']]);
    $vendorStats = $stmt->fetch();
}

// Recent payments received
$recentPayments = [];
if ($vendor) {
    $stmt = $db->prepare('
        SELECT lp.*, pl.title as link_title, u.full_name as payer_name, u.avatar_color
        FROM link_payments lp
        JOIN payment_links pl ON lp.link_id = pl.id
        LEFT JOIN users u ON lp.payer_id = u.id
        WHERE pl.user_id = ?
        ORDER BY lp.created_at DESC LIMIT 15
    ');
    $stmt->execute([$user['id']]);
    $recentPayments = $stmt->fetchAll();
}

include 'head.php';
?>

<style>
.vendor-wrap { max-width: 960px; margin: 0 auto; }

/* Setup card */
.setup-card {
    background: linear-gradient(135deg, #1a1035, #0f0c1e);
    border: 1px solid rgba(123,110,246,0.25);
    border-radius: 24px;
    padding: 48px;
    text-align: center;
    max-width: 500px;
    margin: 40px auto;
}

.setup-icon { font-size: 3.5rem; margin-bottom: 16px; }
.setup-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 8px; }
.setup-sub { color: var(--text3); font-size: 0.9rem; margin-bottom: 32px; }

/* Link cards */
.link-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 12px;
    transition: border-color 0.2s;
}

.link-card:hover { border-color: rgba(123,110,246,0.4); }

.link-title { font-weight: 600; font-size: 0.95rem; margin-bottom: 4px; }
.link-meta  { font-size: 0.78rem; color: var(--text3); margin-bottom: 12px; }

.link-url {
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 0.75rem;
    font-family: monospace;
    color: var(--purple2);
    word-break: break-all;
    margin-bottom: 10px;
}

.link-actions { display: flex; gap: 8px; flex-wrap: wrap; }

.link-btn {
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all 0.2s;
}

.link-btn.copy    { background: rgba(123,110,246,0.15); color: #9B8CFF; border: 1px solid rgba(123,110,246,0.3); }
.link-btn.qr      { background: rgba(79,172,254,0.12);  color: #4FACFE; border: 1px solid rgba(79,172,254,0.3); }
.link-btn.share   { background: rgba(46,204,154,0.12);  color: #2ECC9A; border: 1px solid rgba(46,204,154,0.3); }
.link-btn.del     { background: rgba(255,92,92,0.1);    color: #FF5C5C; border: 1px solid rgba(255,92,92,0.25); }
.link-btn:hover   { transform: translateY(-1px); opacity: 0.85; }

.link-stat {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 0.75rem;
    color: var(--text3);
    margin-right: 12px;
}

/* Create link modal */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.85);
    z-index: 1000;
    justify-content: center;
    align-items: center;
}

.modal-box {
    background: var(--surface);
    border-radius: 24px;
    padding: 32px;
    max-width: 460px;
    width: 90%;
    border: 1px solid var(--border);
    max-height: 90vh;
    overflow-y: auto;
}

.modal-title { font-size: 1.1rem; font-weight: 700; margin-bottom: 20px; }

/* QR modal */
.qr-modal-box {
    background: var(--surface);
    border-radius: 24px;
    padding: 32px;
    max-width: 340px;
    width: 90%;
    text-align: center;
    border: 1px solid var(--border);
}

.qr-display {
    background: white;
    border-radius: 16px;
    padding: 16px;
    display: inline-block;
    margin: 16px 0;
}

/* Stat cards */
.vendor-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 14px;
    margin-bottom: 24px;
}

.vstat {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    text-align: center;
}

.vstat-num   { font-size: 1.4rem; font-weight: 700; font-family: monospace; margin-bottom: 4px; }
.vstat-label { font-size: 0.72rem; color: var(--text3); text-transform: uppercase; letter-spacing: 0.05em; }

/* Category badges */
.cat-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 0.7rem;
    font-weight: 600;
    background: rgba(123,110,246,0.15);
    color: #9B8CFF;
    border: 1px solid rgba(123,110,246,0.3);
    margin-left: 8px;
}

/* Payment history */
.pay-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid rgba(255,255,255,0.05);
}

.pay-item:last-child { border-bottom: none; }

.pay-avatar {
    width: 38px; height: 38px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.9rem;
    color: white;
    flex-shrink: 0;
}

.pay-name  { font-size: 0.88rem; font-weight: 500; }
.pay-meta  { font-size: 0.72rem; color: var(--text3); }
.pay-amt   { margin-left: auto; font-weight: 700; color: #2ECC9A; font-family: monospace; }

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--text3);
}

.empty-state-icon { font-size: 2.5rem; margin-bottom: 10px; }

@media (max-width: 640px) {
    .vendor-stats { grid-template-columns: repeat(2, 1fr); }
}
</style>

<div class="vendor-wrap">

<?php if (!$vendor): ?>
<!-- ── SETUP SCREEN ── -->
<div class="setup-card">
    <div class="setup-icon">🏪</div>
    <div class="setup-title">Set Up Your Vendor Account</div>
    <div class="setup-sub">Create payment links and QR codes to receive money from customers — perfect for selling at campus events.</div>

    <form method="POST" style="text-align:left;">
        <input type="hidden" name="setup_vendor" value="1">
        <div class="form-group">
            <label class="form-label">Business / Store Name</label>
            <input class="form-input" type="text" name="business_name" placeholder="e.g. Temi's Kitchen, Jay's Bookshop" required>
        </div>
        <div class="form-group">
            <label class="form-label">Description <span style="color:var(--text3); font-weight:400;">(optional)</span></label>
            <input class="form-input" type="text" name="description" placeholder="What do you sell?">
        </div>
        <div class="form-group">
            <label class="form-label">Category</label>
            <select class="form-input" name="category">
                <option value="Food">🍛 Food & Drinks</option>
                <option value="Books">📚 Books & Stationery</option>
                <option value="Clothing">👕 Clothing & Fashion</option>
                <option value="Tech">💻 Tech & Gadgets</option>
                <option value="Beauty">💄 Beauty & Grooming</option>
                <option value="Services">🔧 Services</option>
                <option value="General">📦 General</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; padding:14px; font-size:1rem;">
            🏪 Activate Vendor Mode
        </button>
    </form>
</div>

<?php else: ?>
<!-- ── VENDOR DASHBOARD ── -->

<div class="page-header">
    <div>
        <div class="page-title">
            🏪 <?= htmlspecialchars($vendor['business_name']) ?>
            <span class="cat-badge"><?= htmlspecialchars($vendor['category']) ?></span>
        </div>
        <div class="page-subtitle"><?= htmlspecialchars($vendor['description'] ?? 'Vendor Dashboard') ?></div>
    </div>
    <button onclick="document.getElementById('edit-modal').style.display='flex'"
            style="background:rgba(255,255,255,0.06); border:1px solid var(--border); padding:8px 16px; border-radius:10px; color:var(--text2); cursor:pointer; font-size:0.82rem;">
        ✏️ Edit Store
    </button>
</div>

<!-- Stats -->
<div class="vendor-stats">
    <div class="vstat">
        <div class="vstat-num" style="color:#2ECC9A;">₦<?= number_format($vendorStats['today'], 0) ?></div>
        <div class="vstat-label">Today</div>
    </div>
    <div class="vstat">
        <div class="vstat-num" style="color:#4FACFE;">₦<?= number_format($vendorStats['this_month'], 0) ?></div>
        <div class="vstat-label">This Month</div>
    </div>
    <div class="vstat">
        <div class="vstat-num" style="color:#9B8CFF;">₦<?= number_format($vendorStats['total'], 0) ?></div>
        <div class="vstat-label">All Time</div>
    </div>
    <div class="vstat">
        <div class="vstat-num"><?= $vendorStats['count'] ?></div>
        <div class="vstat-label">Payments</div>
    </div>
</div>

<div class="grid-2">

    <!-- ── PAYMENT LINKS ── -->
    <div>
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <div class="fw-600" style="font-size:1.05rem;">🔗 Payment Links</div>
                <button onclick="document.getElementById('create-link-modal').style.display='flex'"
                        class="btn btn-primary" style="padding:8px 16px; font-size:0.82rem;">
                    + New Link
                </button>
            </div>

            <?php if (empty($myLinks)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🔗</div>
                <div style="font-size:0.85rem;">No payment links yet.<br>Create one to start receiving payments!</div>
            </div>
            <?php else: ?>
            <?php foreach ($myLinks as $link):
                $linkUrl = APP_URL . '/pay-link.php?ref=' . $link['reference'];
            ?>
            <div class="link-card">
                <div style="display:flex; justify-content:space-between; align-items:start;">
                    <div style="flex:1;">
                        <div class="link-title"><?= htmlspecialchars($link['title']) ?></div>
                        <div class="link-meta">
                            <?php if ($link['amount']): ?>
                                <strong style="color:#9B8CFF;">₦<?= number_format($link['amount'], 2) ?></strong> fixed ·
                            <?php else: ?>
                                <span>Open amount</span> ·
                            <?php endif; ?>
                            <span class="link-stat">💰 <?= $link['times_paid'] ?> paid</span>
                            <span class="link-stat">₦<?= number_format($link['total_collected'], 0) ?> collected</span>
                        </div>
                        <?php if ($link['description']): ?>
                        <div style="font-size:0.78rem; color:var(--text3); margin-bottom:8px;"><?= htmlspecialchars($link['description']) ?></div>
                        <?php endif; ?>
                        <div class="link-url"><?= $linkUrl ?></div>
                    </div>
                    <span style="font-size:0.72rem; padding:3px 8px; border-radius:20px; margin-left:8px;
                        background:<?= $link['is_active'] ? 'rgba(46,204,154,0.15)' : 'rgba(255,92,92,0.1)' ?>;
                        color:<?= $link['is_active'] ? '#2ECC9A' : '#FF5C5C' ?>;">
                        <?= $link['is_active'] ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
                <div class="link-actions">
                    <button class="link-btn copy"  onclick="copyLink('<?= $linkUrl ?>', this)">📋 Copy Link</button>
                    <button class="link-btn qr"    onclick="showLinkQR('<?= $linkUrl ?>', '<?= addslashes($link['title']) ?>')">📱 QR Code</button>
                    <button class="link-btn share" onclick="shareLink('<?= $linkUrl ?>', '<?= addslashes($link['title']) ?>')">↗ Share</button>
                    <button class="link-btn del"   onclick="deleteLink(<?= $link['id'] ?>)">🗑</button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Store QR -->
        <div class="card" style="margin-top:20px; text-align:center;">
            <div class="fw-600 mb-16">📱 Your Store QR Code</div>
            <p style="font-size:0.8rem; color:var(--text3); margin-bottom:16px;">
                Display at your stand — customers scan to pay you directly
            </p>
            <div id="store-qr-wrap" style="display:inline-block; background:white; padding:14px; border-radius:14px; margin-bottom:16px;"></div>
            <div style="font-weight:600; margin-bottom:4px;"><?= htmlspecialchars($vendor['business_name']) ?></div>
            <div style="font-size:0.75rem; color:var(--text3); margin-bottom:16px;">Scan to pay · Aura Pay</div>
            <button onclick="downloadStoreQR()" style="width:100%; padding:10px; background:rgba(123,110,246,0.15); border:1px solid rgba(123,110,246,0.3); border-radius:10px; color:#9B8CFF; font-weight:600; cursor:pointer; font-size:0.85rem;">
                ⬇ Download Store QR
            </button>
        </div>
    </div>

    <!-- ── RECENT PAYMENTS ── -->
    <div class="card">
        <div class="fw-600 mb-16" style="font-size:1.05rem;">💸 Recent Payments</div>

        <?php if (empty($recentPayments)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">💸</div>
            <div style="font-size:0.85rem;">No payments yet.<br>Share your payment link to get started!</div>
        </div>
        <?php else: ?>
        <?php foreach ($recentPayments as $p): ?>
        <div class="pay-item">
            <div class="pay-avatar" style="background:<?= htmlspecialchars($p['avatar_color'] ?? '#7B6EF6') ?>;">
                <?= strtoupper(substr($p['payer_name'] ?? $p['payer_name'] ?? 'A', 0, 1)) ?>
            </div>
            <div>
                <div class="pay-name"><?= htmlspecialchars($p['payer_name'] ?? 'Guest') ?></div>
                <div class="pay-meta"><?= htmlspecialchars($p['link_title']) ?> · <?= date('M j, g:ia', strtotime($p['created_at'])) ?></div>
            </div>
            <div class="pay-amt">+₦<?= number_format($p['amount'], 0) ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Monthly summary -->
        <div style="background:rgba(46,204,154,0.08); border:1px solid rgba(46,204,154,0.2); border-radius:12px; padding:14px 16px; margin-top:16px; display:flex; justify-content:space-between; align-items:center;">
            <span style="font-size:0.82rem; color:#2ECC9A;">📈 This month</span>
            <span style="font-weight:700; color:#2ECC9A; font-family:monospace;">₦<?= number_format($vendorStats['this_month'], 2) ?></span>
        </div>
    </div>
</div>

<?php endif; ?>
</div>

<!-- ── CREATE LINK MODAL ── -->
<div id="create-link-modal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">🔗 Create Payment Link</div>
        <div class="form-group">
            <label class="form-label">Title *</label>
            <input class="form-input" type="text" id="link-title" placeholder="e.g. Jollof Rice, Course Note, Haircut">
        </div>
        <div class="form-group">
            <label class="form-label">Description <span style="color:var(--text3); font-weight:400;">(optional)</span></label>
            <input class="form-input" type="text" id="link-desc" placeholder="More details about this payment">
        </div>
        <div class="form-group">
            <label class="form-label">Amount (₦) <span style="color:var(--text3); font-weight:400;">— leave blank for open amount</span></label>
            <input class="form-input" type="number" id="link-amount" placeholder="0.00" min="1" step="50">
        </div>
        <div style="display:flex; gap:12px; margin-top:8px;">
            <button onclick="document.getElementById('create-link-modal').style.display='none'"
                    style="flex:1; padding:12px; background:rgba(255,255,255,0.05); border:1px solid var(--border); border-radius:12px; color:var(--text2); cursor:pointer; font-weight:600;">
                Cancel
            </button>
            <button onclick="createLink()" id="create-link-btn"
                    style="flex:2; padding:12px; background:linear-gradient(135deg,#7B6EF6,#4FACFE); border:none; border-radius:12px; color:white; cursor:pointer; font-weight:700; font-size:0.95rem;">
                Create Link
            </button>
        </div>
    </div>
</div>

<!-- ── LINK QR MODAL ── -->
<div id="link-qr-modal" class="modal-overlay">
    <div class="qr-modal-box">
        <div class="fw-600 mb-4" id="link-qr-title">Payment QR</div>
        <div style="font-size:0.78rem; color:var(--text3); margin-bottom:8px;">Scan to open payment page</div>
        <div id="link-qr-wrap" style="display:inline-block; background:white; padding:14px; border-radius:14px; margin:12px 0;"></div>
        <div style="display:flex; gap:10px; margin-top:8px;">
            <button onclick="downloadLinkQR()" style="flex:1; padding:10px; background:rgba(123,110,246,0.15); border:1px solid rgba(123,110,246,0.3); border-radius:10px; color:#9B8CFF; font-size:0.82rem; font-weight:600; cursor:pointer;">
                ⬇ Download
            </button>
            <button onclick="document.getElementById('link-qr-modal').style.display='none'"
                    style="flex:1; padding:10px; background:rgba(255,255,255,0.05); border:1px solid var(--border); border-radius:10px; color:var(--text2); font-size:0.82rem; cursor:pointer;">
                Close
            </button>
        </div>
    </div>
</div>

<!-- ── EDIT STORE MODAL ── -->
<div id="edit-modal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">✏️ Edit Store</div>
        <form method="POST">
            <input type="hidden" name="setup_vendor" value="1">
            <div class="form-group">
                <label class="form-label">Business Name</label>
                <input class="form-input" type="text" name="business_name" value="<?= htmlspecialchars($vendor['business_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Description</label>
                <input class="form-input" type="text" name="description" value="<?= htmlspecialchars($vendor['description'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <select class="form-input" name="category">
                    <?php foreach(['Food','Books','Clothing','Tech','Beauty','Services','General'] as $cat): ?>
                    <option value="<?= $cat ?>" <?= ($vendor['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; gap:12px;">
                <button type="button" onclick="document.getElementById('edit-modal').style.display='none'"
                        style="flex:1; padding:12px; background:rgba(255,255,255,0.05); border:1px solid var(--border); border-radius:12px; color:var(--text2); cursor:pointer;">
                    Cancel
                </button>
                <button type="submit" style="flex:2; padding:12px; background:linear-gradient(135deg,#7B6EF6,#4FACFE); border:none; border-radius:12px; color:white; cursor:pointer; font-weight:700;">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
// ── Generate Store QR ──────────────────────────────────────
<?php if ($vendor): ?>
const storeQRData = <?= json_encode(json_encode([
    'uid'  => $user['id'],
    'name' => $vendor['business_name'],
    'type' => 'vendor',
    'acct' => $user['virtual_account_number'] ?? '',
    'bank' => $user['virtual_account_bank'] ?? '',
])) ?>;

const storeQREl = document.getElementById('store-qr-wrap');
const storeQR   = new QRCode(storeQREl, {
    text: storeQRData,
    width: 180, height: 180,
    colorDark: '#1a1035', colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
});

function downloadStoreQR() {
    setTimeout(() => {
        const img = storeQREl.querySelector('img') || storeQREl.querySelector('canvas');
        const link = document.createElement('a');
        link.download = 'store-qr-<?= $vendor['id'] ?>.png';
        link.href = img.src || img.toDataURL();
        link.click();
    }, 200);
}
<?php endif; ?>

// ── Create Payment Link ────────────────────────────────────
async function createLink() {
    const title  = document.getElementById('link-title').value.trim();
    const desc   = document.getElementById('link-desc').value.trim();
    const amount = document.getElementById('link-amount').value;

    if (!title) { alert('Please enter a title'); return; }

    const btn = document.getElementById('create-link-btn');
    btn.disabled = true;
    btn.textContent = 'Creating...';

    try {
        const res  = await fetch('api/vendor.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'create_link', title, description: desc, amount: amount || null })
        });
        const data = await res.json();

        if (data.success) {
            document.getElementById('create-link-modal').style.display = 'none';
            document.getElementById('link-title').value  = '';
            document.getElementById('link-desc').value   = '';
            document.getElementById('link-amount').value = '';
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    } catch (e) {
        alert('Network error');
    } finally {
        btn.disabled = false;
        btn.textContent = 'Create Link';
    }
}

// ── Copy Link ──────────────────────────────────────────────
function copyLink(url, btn) {
    navigator.clipboard.writeText(url).then(() => {
        btn.textContent = '✓ Copied!';
        setTimeout(() => btn.textContent = '📋 Copy Link', 2000);
    });
}

// ── Share Link ─────────────────────────────────────────────
function shareLink(url, title) {
    if (navigator.share) {
        navigator.share({ title: 'Pay ' + title, url });
    } else {
        navigator.clipboard.writeText(url);
        alert('Link copied to clipboard!');
    }
}

// ── Show Link QR ───────────────────────────────────────────
let currentLinkQR = null;
function showLinkQR(url, title) {
    document.getElementById('link-qr-title').textContent = title;
    const wrap = document.getElementById('link-qr-wrap');
    wrap.innerHTML = '';
    currentLinkQR = new QRCode(wrap, {
        text: url,
        width: 200, height: 200,
        colorDark: '#1a1035', colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.H
    });
    document.getElementById('link-qr-modal').style.display = 'flex';
}

function downloadLinkQR() {
    const wrap = document.getElementById('link-qr-wrap');
    setTimeout(() => {
        const img  = wrap.querySelector('img') || wrap.querySelector('canvas');
        const link = document.createElement('a');
        link.download = 'payment-qr.png';
        link.href = img.src || img.toDataURL();
        link.click();
    }, 200);
}

// ── Delete Link ────────────────────────────────────────────
async function deleteLink(id) {
    if (!confirm('Delete this payment link?')) return;
    const res  = await fetch('api/vendor.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete_link', link_id: id })
    });
    const data = await res.json();
    if (data.success) location.reload();
    else alert('Error: ' + data.message);
}

// Close modals on backdrop click
document.querySelectorAll('.modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.style.display = 'none'; });
});
</script>

<?php include 'foot.php'; ?>