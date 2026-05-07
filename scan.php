<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle  = 'Scan to Pay';
$activePage = 'scan';
include 'head.php';
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap');

.scan-wrap {
    max-width: 480px;
    margin: 0 auto;
    padding: 0 20px 40px;
    font-family: 'DM Sans', sans-serif;
}

.scan-header {
    text-align: center;
    margin-bottom: 28px;
}

.scan-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 6px; }
.scan-sub   { font-size: 0.85rem; color: var(--text3); }

/* ── Camera Box ── */
.camera-box {
    position: relative;
    background: #0a0a0a;
    border-radius: 24px;
    overflow: hidden;
    margin-bottom: 20px;
    aspect-ratio: 1;
    border: 1px solid var(--border);
}

#preview {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.scan-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
}

.scan-frame {
    width: 65%;
    aspect-ratio: 1;
    position: relative;
}

.scan-frame::before, .scan-frame::after,
.scan-frame span::before, .scan-frame span::after {
    content: '';
    position: absolute;
    width: 28px; height: 28px;
    border-color: #7B6EF6;
    border-style: solid;
}

.scan-frame::before     { top:0; left:0;   border-width: 3px 0 0 3px; border-radius: 4px 0 0 0; }
.scan-frame::after      { top:0; right:0;  border-width: 3px 3px 0 0; border-radius: 0 4px 0 0; }
.scan-frame span::before { bottom:0; left:0;  border-width: 0 0 3px 3px; border-radius: 0 0 0 4px; }
.scan-frame span::after  { bottom:0; right:0; border-width: 0 3px 3px 0; border-radius: 0 0 4px 0; }

.scan-line {
    position: absolute;
    left: 5%; right: 5%;
    height: 2px;
    background: linear-gradient(90deg, transparent, #7B6EF6, transparent);
    animation: scanline 2s linear infinite;
    border-radius: 2px;
}

@keyframes scanline {
    0%   { top: 10%; opacity: 0; }
    10%  { opacity: 1; }
    90%  { opacity: 1; }
    100% { top: 90%; opacity: 0; }
}

.camera-idle {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 12px;
    color: rgba(255,255,255,0.3);
}

.camera-idle-icon { font-size: 3rem; }
.camera-idle-text { font-size: 0.85rem; }

/* ── Buttons ── */
.start-btn {
    width: 100%;
    padding: 16px;
    background: linear-gradient(135deg, #7B6EF6, #4FACFE);
    border: none;
    border-radius: 16px;
    color: white;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    margin-bottom: 12px;
    font-family: 'DM Sans', sans-serif;
}

.start-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(123,110,246,0.3); }
.start-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

.stop-btn {
    width: 100%;
    padding: 14px;
    background: rgba(255,92,92,0.1);
    border: 1px solid rgba(255,92,92,0.3);
    border-radius: 16px;
    color: #FF5C5C;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    display: none;
    font-family: 'DM Sans', sans-serif;
}

.stop-btn:hover { background: rgba(255,92,92,0.2); }

/* ── Status ── */
.status-bar {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 14px 16px;
    text-align: center;
    font-size: 0.85rem;
    color: var(--text3);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 50px;
}

.status-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    background: var(--text3);
    flex-shrink: 0;
}

.status-dot.active  { background: #2ECC9A; box-shadow: 0 0 6px #2ECC9A; animation: pulse 1.5s infinite; }
.status-dot.success { background: #2ECC9A; }
.status-dot.error   { background: #FF5C5C; }

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50%       { opacity: 0.4; }
}

/* ── Pay Confirm Card ── */
.pay-confirm {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 20px;
    padding: 28px;
    display: none;
    animation: slideUp 0.3s ease-out;
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

.recipient-row {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 24px;
    padding-bottom: 20px;
    border-bottom: 1px solid rgba(255,255,255,0.06);
}

.recipient-avatar {
    width: 52px; height: 52px;
    border-radius: 50%;
    background: linear-gradient(135deg, #7B6EF6, #4FACFE);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    font-weight: 700;
    color: white;
    flex-shrink: 0;
}

.recipient-name { font-weight: 700; font-size: 1.05rem; margin-bottom: 2px; }
.recipient-id   { font-size: 0.75rem; color: var(--text3); font-family: 'DM Mono', monospace; }

.amount-input-wrap { margin-bottom: 20px; }
.amount-label { font-size: 0.75rem; color: var(--text3); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 10px; }

.amount-field {
    width: 100%;
    padding: 16px 20px;
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    color: white;
    font-size: 1.8rem;
    font-weight: 700;
    font-family: 'DM Mono', monospace;
    text-align: center;
    letter-spacing: -0.02em;
    transition: border-color 0.2s;
    box-sizing: border-box;
}

.amount-field:focus {
    outline: none;
    border-color: #7B6EF6;
    background: rgba(123,110,246,0.05);
}

.your-balance {
    text-align: center;
    font-size: 0.78rem;
    color: var(--text3);
    margin-top: 8px;
    margin-bottom: 20px;
}

.your-balance span { color: #9B8CFF; font-weight: 600; }

.confirm-row { display: flex; gap: 12px; }

.cancel-btn {
    flex: 1;
    padding: 14px;
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    border-radius: 14px;
    color: rgba(255,255,255,0.6);
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    font-family: 'DM Sans', sans-serif;
}

.pay-btn {
    flex: 2;
    padding: 14px;
    background: linear-gradient(135deg, #2ECC9A, #27AE60);
    border: none;
    border-radius: 14px;
    color: white;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    font-family: 'DM Sans', sans-serif;
}

.pay-btn:hover   { transform: translateY(-1px); opacity: 0.9; }
.pay-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

.loading-spin {
    display: inline-block;
    width: 16px; height: 16px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.6s linear infinite;
    vertical-align: middle;
    margin-right: 6px;
}

@keyframes spin { to { transform: rotate(360deg); } }

/* ── Success ── */
.success-card {
    background: var(--surface);
    border: 1px solid rgba(46,204,154,0.3);
    border-radius: 20px;
    padding: 40px 28px;
    text-align: center;
    display: none;
    animation: slideUp 0.3s ease-out;
}

.success-icon-wrap {
    width: 72px; height: 72px;
    background: rgba(46,204,154,0.15);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin: 0 auto 16px;
}

.success-title { font-size: 1.3rem; font-weight: 700; margin-bottom: 8px; }
.success-sub   { font-size: 0.85rem; color: var(--text3); margin-bottom: 24px; }

.done-btn {
    width: 100%;
    padding: 14px;
    background: rgba(46,204,154,0.15);
    border: 1px solid rgba(46,204,154,0.3);
    border-radius: 14px;
    color: #2ECC9A;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
}

/* ── Tips ── */
.tips {
    background: rgba(123,110,246,0.06);
    border: 1px solid rgba(123,110,246,0.15);
    border-radius: 14px;
    padding: 16px 20px;
    margin-top: 16px;
}

.tips-title { font-size: 0.75rem; color: var(--text3); text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 10px; }
.tip-item   { font-size: 0.8rem; color: rgba(255,255,255,0.5); margin-bottom: 6px; display: flex; gap: 8px; }
</style>

<div class="scan-wrap">
    <div class="scan-header">
        <div class="scan-title">📷 Scan to Pay</div>
        <div class="scan-sub">Point your camera at a friend's Aura QR code</div>
    </div>

    <!-- Camera -->
    <div class="camera-box" id="camera-box">
        <video id="preview" playsinline autoplay muted></video>
        <div class="scan-overlay">
            <div class="scan-frame">
                <span></span>
                <div class="scan-line" id="scan-line" style="display:none;"></div>
            </div>
        </div>
        <div class="camera-idle" id="camera-idle">
            <div class="camera-idle-icon">📷</div>
            <div class="camera-idle-text">Camera not active</div>
        </div>
    </div>

    <!-- Status -->
    <div class="status-bar" id="status-bar">
        <div class="status-dot" id="status-dot"></div>
        <span id="status-text">Press Start to activate camera</span>
    </div>

    <!-- Buttons -->
    <button class="start-btn" id="start-btn" onclick="startScan()">📷 Start Camera</button>
    <button class="stop-btn"  id="stop-btn"  onclick="stopScan()">✕ Stop Camera</button>

    <!-- Pay Confirm Card (shown after scan) -->
    <div class="pay-confirm" id="pay-confirm">
        <div class="recipient-row">
            <div class="recipient-avatar" id="recipient-avatar">?</div>
            <div>
                <div class="recipient-name" id="recipient-name">-</div>
                <div class="recipient-id"   id="recipient-id">-</div>
            </div>
        </div>

        <div class="amount-input-wrap">
            <div class="amount-label">Amount to Send (₦)</div>
            <input type="number" class="amount-field" id="send-amount" placeholder="0.00" min="1" step="100" inputmode="numeric">
        </div>
        <div class="your-balance">
            Your balance: <span>₦<?= number_format($user['wallet_balance'], 2) ?></span>
        </div>

        <div class="confirm-row">
            <button class="cancel-btn" onclick="cancelPay()">Cancel</button>
            <button class="pay-btn" id="pay-btn" onclick="confirmPay()">Send Money</button>
        </div>
    </div>

    <!-- Success Card -->
    <div class="success-card" id="success-card">
        <div class="success-icon-wrap">✅</div>
        <div class="success-title">Payment Sent!</div>
        <div class="success-sub" id="success-detail"></div>
        <button class="done-btn" onclick="window.location.href='dashboard.php'">Back to Dashboard</button>
    </div>

    <!-- Tips -->
    <div class="tips">
        <div class="tips-title">💡 How it works</div>
        <div class="tip-item"><span>1.</span> Press Start Camera and allow access</div>
        <div class="tip-item"><span>2.</span> Point at your friend's QR code on their profile page</div>
        <div class="tip-item"><span>3.</span> Enter the amount and confirm</div>
        <div class="tip-item"><span>4.</span> Money moves instantly from your wallet</div>
    </div>
</div>

<!-- jsQR library for QR decoding -->
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
<script>
let stream      = null;
let scanLoop    = null;
let scannedData = null;
let scanning    = false;

const video     = document.getElementById('preview');
const canvas    = document.createElement('canvas');
const ctx       = canvas.getContext('2d');

function setStatus(text, type = '') {
    document.getElementById('status-text').textContent = text;
    const dot = document.getElementById('status-dot');
    dot.className = 'status-dot' + (type ? ' ' + type : '');
}

async function startScan() {
    try {
        setStatus('Requesting camera access...', '');
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment', width: { ideal: 1280 }, height: { ideal: 720 } }
        });
        video.srcObject = stream;
        await video.play();

        document.getElementById('camera-idle').style.display = 'none';
        document.getElementById('scan-line').style.display   = 'block';
        document.getElementById('start-btn').style.display   = 'none';
        document.getElementById('stop-btn').style.display    = 'block';

        setStatus('Scanning... point at a QR code', 'active');
        scanning = true;
        requestAnimationFrame(tick);

    } catch (err) {
        console.error(err);
        setStatus('Camera access denied. Please allow camera.', 'error');
    }
}

function stopScan() {
    scanning = false;
    if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
    video.srcObject = null;

    document.getElementById('camera-idle').style.display = 'flex';
    document.getElementById('scan-line').style.display   = 'none';
    document.getElementById('start-btn').style.display   = 'block';
    document.getElementById('stop-btn').style.display    = 'none';

    setStatus('Camera stopped', '');
}

function tick() {
    if (!scanning) return;
    if (video.readyState === video.HAVE_ENOUGH_DATA) {
        canvas.width  = video.videoWidth;
        canvas.height = video.videoHeight;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(imageData.data, imageData.width, imageData.height, { inversionAttempts: 'dontInvert' });

        if (code) {
            try {
                const data = JSON.parse(code.data);
                if (data.uid && data.name) {
                    // Valid Aura Pay QR
                    if (data.uid === <?= $user['id'] ?>) {
                        setStatus('⚠️ You cannot pay yourself!', 'error');
                        setTimeout(() => setStatus('Scanning... point at a QR code', 'active'), 2000);
                    } else {
                        onQRFound(data);
                        return; // stop loop
                    }
                }
            } catch (e) {
                // Not a valid Aura QR, keep scanning
            }
        }
    }
    requestAnimationFrame(tick);
}

function onQRFound(data) {
    scanning = false;
    stopScan();

    scannedData = data;

    // Show pay confirm
    document.getElementById('recipient-avatar').textContent = data.name.charAt(0).toUpperCase();
    document.getElementById('recipient-name').textContent   = data.name;
    document.getElementById('recipient-id').textContent     = data.acct ? `Account: ${data.acct}` : `User #${data.uid}`;
    document.getElementById('pay-confirm').style.display    = 'block';
    document.getElementById('send-amount').focus();

    setStatus('✅ QR scanned! Enter amount to send.', 'success');
}

function cancelPay() {
    scannedData = null;
    document.getElementById('pay-confirm').style.display = 'none';
    document.getElementById('send-amount').value = '';
    setStatus('Scan cancelled. Press Start to try again.', '');
}

async function confirmPay() {
    const amount = parseFloat(document.getElementById('send-amount').value);

    if (!amount || amount < 1)  { alert('Enter a valid amount'); return; }
    if (!scannedData)            { alert('No recipient scanned'); return; }

    const userBalance = <?= floatval($user['wallet_balance']) ?>;
    if (amount > userBalance) {
        alert(`Insufficient balance. You have ₦${userBalance.toLocaleString('en-NG', {minimumFractionDigits:2})}`);
        return;
    }

    if (!confirm(`Send ₦${amount.toLocaleString('en-NG', {minimumFractionDigits:2})} to ${scannedData.name}?`)) return;

    const btn = document.getElementById('pay-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="loading-spin"></span> Sending...';

    try {
        const res  = await fetch('api/qr-pay.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({ recipient_id: scannedData.uid, amount })
        });
        const data = await res.json();

        if (data.success) {
            document.getElementById('pay-confirm').style.display  = 'none';
            document.getElementById('success-card').style.display = 'block';
            document.getElementById('success-detail').textContent =
                `₦${amount.toLocaleString('en-NG', {minimumFractionDigits:2})} sent to ${scannedData.name}`;
        } else {
            alert('Payment failed: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = 'Send Money';
        }
    } catch (e) {
        alert('Network error. Try again.');
        btn.disabled = false;
        btn.innerHTML = 'Send Money';
    }
}
</script>

<?php include 'foot.php'; ?>
