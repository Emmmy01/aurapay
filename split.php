<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'Split Bill';
$db = getDB();

// All users except current
$stmt = $db->prepare('SELECT id, full_name, email, matric_number FROM users WHERE id != ? ORDER BY full_name ASC');
$stmt->execute([$user['id']]);
$allUsers = $stmt->fetchAll();

// Splits where I owe money (pending)
$stmt = $db->prepare('
    SELECT sp.*, sb.description, sb.total_amount, sb.created_by,
           u.full_name as creator_name,
           u.virtual_account_number, u.virtual_account_bank, u.virtual_account_name
    FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    JOIN users u ON sb.created_by = u.id
    WHERE sp.user_id = ? AND sp.status = "pending"
    ORDER BY sb.created_at DESC
');
$stmt->execute([$user['id']]);
$myPendingSplits = $stmt->fetchAll();

// Splits I created
$stmt = $db->prepare('
    SELECT sb.*,
           COUNT(sp.id) as total_participants,
           SUM(CASE WHEN sp.status = "paid" THEN 1 ELSE 0 END) as paid_count
    FROM split_bills sb
    LEFT JOIN split_participants sp ON sb.id = sp.split_bill_id
    WHERE sb.created_by = ?
    GROUP BY sb.id
    ORDER BY sb.created_at DESC LIMIT 10
');
$stmt->execute([$user['id']]);
$myCreatedSplits = $stmt->fetchAll();

// Count pending requests for badge
$pendingReqs = $db->prepare('
    SELECT COUNT(*) FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    WHERE sp.user_id = ? AND sp.status = "pending"
');
$pendingReqs->execute([$user['id']]);
$pendingCount = $pendingReqs->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Split Bill — Aura Campus</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✦</text></svg>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', system-ui, sans-serif;
            background: #000000;
            min-height: 100vh;
            color: #FFFFFF;
        }

        .app-container {
            max-width: 500px;
            margin: 0 auto;
            min-height: 100vh;
            background: #000000;
            padding: 20px 20px 80px 20px;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 32px;
            padding-top: 8px;
        }

        .back-btn {
            background: #1A1A1A;
            border: none;
            padding: 10px 16px;
            border-radius: 30px;
            color: white;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .page-title-section {
            text-align: right;
        }

        .page-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        .page-subtitle {
            font-size: 0.7rem;
            color: #666;
        }

        /* Cards */
        .card {
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 16px;
        }

        /* Form */
        .form-group {
            margin-bottom: 16px;
        }

        .form-label {
            display: block;
            font-size: 0.7rem;
            font-weight: 500;
            color: #666;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input {
            width: 100%;
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 14px;
            padding: 14px 16px;
            color: white;
            font-size: 1rem;
            outline: none;
            transition: all 0.2s;
        }

        .form-input:focus {
            border-color: #0356ed;
        }

        /* Participant Tags */
        .participants-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 16px 0;
            min-height: 50px;
        }

        .participant-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            background: #1A1A1A;
            border-radius: 30px;
            font-size: 0.85rem;
        }

        .participant-tag.you {
            background: rgba(3,86,237,0.15);
            border: 1px solid #0356ed;
        }

        .remove-participant {
            cursor: pointer;
            color: #666;
            font-size: 1rem;
            margin-left: 4px;
        }

        /* Search */
        .search-wrapper {
            position: relative;
        }

        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 14px;
            max-height: 250px;
            overflow-y: auto;
            z-index: 100;
            display: none;
            margin-top: 4px;
        }

        .search-result-item {
            padding: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: background 0.2s;
        }

        .search-result-item:hover {
            background: #1A1A1A;
        }

        .result-avatar {
            width: 36px;
            height: 36px;
            background: #0356ed;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }

        /* Split Preview */
        .split-preview {
            background: #1A1A1A;
            padding: 16px;
            border-radius: 14px;
            margin-bottom: 16px;
            display: none;
        }

        .preview-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .preview-total {
            padding-top: 8px;
            border-top: 1px solid #2A2A2A;
            margin-top: 4px;
        }

        /* Button */
        .btn-primary {
            width: 100%;
            background: #0356ed;
            color: white;
            border: none;
            padding: 16px;
            border-radius: 16px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary:active {
            transform: scale(0.98);
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Split Cards */
        .split-card {
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
        }

        .split-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .split-title {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .split-meta {
            font-size: 0.7rem;
            color: #666;
        }

        .split-amount {
            font-size: 1.2rem;
            font-weight: 700;
            color: #FF5A7E;
        }

        .pay-btn {
            background: #2ECC9A;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.8rem;
            cursor: pointer;
            width: 100%;
            margin-top: 12px;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-pending {
            background: rgba(255,193,7,0.15);
            color: #FFC107;
        }

        .status-completed {
            background: rgba(46,204,154,0.15);
            color: #2ECC9A;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .empty-icon {
            font-size: 3rem;
            margin-bottom: 12px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.95);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 28px;
            padding: 28px 24px;
            max-width: 400px;
            width: 90%;
        }

        .pay-option {
            border: 2px solid #1A1A1A;
            border-radius: 16px;
            padding: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .pay-option.selected {
            border-color: #0356ed;
            background: rgba(3,86,237,0.05);
        }

        .pay-option-title {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .pay-option-desc {
            font-size: 0.75rem;
            color: #666;
        }

        .account-box {
            background: #1A1A1A;
            border-radius: 14px;
            padding: 16px;
            margin-top: 12px;
            display: none;
        }

        .account-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #2A2A2A;
            font-size: 0.85rem;
        }

        .account-row:last-child {
            border-bottom: none;
        }

        .copy-btn {
            background: #0356ed;
            color: white;
            border: none;
            padding: 4px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.7rem;
        }

        .modal-buttons {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .modal-btn-cancel {
            flex: 1;
            padding: 12px;
            background: #1A1A1A;
            border: none;
            border-radius: 14px;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }

        .modal-btn-confirm {
            flex: 2;
            padding: 12px;
            background: #2ECC9A;
            border: none;
            border-radius: 14px;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }

        /* Loading Spinner */
        .loading-spinner {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            margin-right: 8px;
            vertical-align: middle;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Mobile Bottom Navigation */
        .mobile-bottom-nav {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #0A0A0A;
            border-top: 1px solid #1A1A1A;
            padding: 10px 0 max(14px, env(safe-area-inset-bottom));
            z-index: 900;
        }

        .mob-tab {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            color: #5A6080;
            transition: color 180ms ease;
            position: relative;
        }

        .mob-tab.active {
            color: #0356ed;
        }

        .mob-tab i {
            font-size: 22px;
            line-height: 1;
        }

        .mob-tab span {
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.02em;
        }


        .mob-icon-wrap {
            position: relative;
            display: inline-flex;
        }

        .mob-badge-dot {
            position: absolute;
            top: -2px;
            right: -4px;
            width: 8px;
            height: 8px;
            background: #FF5A7E;
            border-radius: 50%;
            border: 2px solid #0A0A0A;
        }

        @media (max-width: 768px) {
            .mobile-bottom-nav {
                display: flex;
            }
            .app-container {
                padding-bottom: 80px;
            }
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Header -->
        <div class="header">
            <button class="back-btn" onclick="window.location.href='dashboard.php'">
                ← Back
            </button>
            <div class="page-title-section">
                <div class="page-title">Split Bill</div>
                <div class="page-subtitle">Divide expenses</div>
            </div>
        </div>

        <!-- Create Split Card -->
        <div class="card">
            <div class="card-title">New Split</div>

            <div class="form-group">
                <label class="form-label">Amount (₦)</label>
                <input type="number" class="form-input" id="totalAmount" placeholder="0.00" min="100" step="100">
            </div>

            <div class="form-group">
                <label class="form-label">Description</label>
                <input type="text" class="form-input" id="description" placeholder="e.g. Dinner, Movie, Rent...">
            </div>

            <div class="form-group">
                <label class="form-label">Add Friends</label>
                <div class="search-wrapper">
                    <input type="text" class="form-input" id="friendSearch" placeholder="Search by name..." autocomplete="off">
                    <div id="searchResults" class="search-results"></div>
                </div>
            </div>

            <div id="participantsList" class="participants-list">
                <div class="participant-tag you">
                    <span>👤</span>
                    <span><strong>You</strong> (<?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>)</span>
                </div>
            </div>

            <div id="splitPreview" class="split-preview">
                <div id="previewDetails"></div>
            </div>

            <button class="btn-primary" onclick="createSplit()" id="createBtn">
                Create Split →
            </button>
        </div>

        <!-- I Owe Money Section -->
        <?php if (!empty($myPendingSplits)): ?>
        <div class="card">
            <div class="card-title">💸 You Owe</div>
            <?php foreach ($myPendingSplits as $split): ?>
            <div class="split-card">
                <div class="split-header">
                    <div>
                        <div class="split-title"><?= htmlspecialchars($split['description'] ?? 'Split Bill') ?></div>
                        <div class="split-meta">From: <?= htmlspecialchars($split['creator_name']) ?></div>
                        <div class="split-meta"><?= date('M j, Y', strtotime($split['created_at'])) ?></div>
                    </div>
                    <div class="split-amount">₦<?= number_format($split['amount_owed'], 2) ?></div>
                </div>
                <button class="pay-btn" onclick="openPayModal(
                    <?= $split['id'] ?>,
                    <?= $split['amount_owed'] ?>,
                    '<?= htmlspecialchars($split['creator_name'], ENT_QUOTES) ?>',
                    '<?= htmlspecialchars($split['virtual_account_number'] ?? '', ENT_QUOTES) ?>',
                    '<?= htmlspecialchars($split['virtual_account_bank'] ?? '', ENT_QUOTES) ?>',
                    '<?= htmlspecialchars($split['virtual_account_name'] ?? '', ENT_QUOTES) ?>'
                )">Pay Now</button>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Splits I Created -->
        <?php if (!empty($myCreatedSplits)): ?>
        <div class="card">
            <div class="card-title">My Splits</div>
            <?php foreach ($myCreatedSplits as $split): ?>
            <div class="split-card">
                <div class="split-header">
                    <div>
                        <div class="split-title"><?= htmlspecialchars($split['description'] ?? 'Split Bill') ?></div>
                        <div class="split-meta">₦<?= number_format($split['total_amount'], 2) ?> total</div>
                        <div class="split-meta"><?= $split['paid_count'] ?>/<?= $split['total_participants'] ?> paid</div>
                    </div>
                    <span class="status-badge <?= $split['status'] === 'completed' ? 'status-completed' : 'status-pending' ?>">
                        <?= ucfirst($split['status']) ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (empty($myPendingSplits) && empty($myCreatedSplits)): ?>
        <div class="empty-state">
            <div class="empty-icon">⇌</div>
            <div>No splits yet</div>
            <div style="font-size: 0.75rem; margin-top: 8px;">Create one to get started</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Pay Modal -->
    <div id="payModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 4px;">Pay Your Share</h3>
            <p id="modalSubtitle" style="color: #666; font-size: 0.8rem; margin-bottom: 24px;"></p>

            <div class="pay-option selected" id="optWallet" onclick="selectPayOption('wallet')">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 1.3rem;">💳</span>
                    <div>
                        <div class="pay-option-title">Pay from Wallet</div>
                        <div class="pay-option-desc">Instant deduction</div>
                    </div>
                    <div id="walletBalanceDisplay" style="margin-left: auto; font-weight: 700; color: #0356ed; font-size: 0.8rem;"></div>
                </div>
            </div>

            <div class="pay-option" id="optTransfer" onclick="selectPayOption('transfer')">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 1.3rem;">🏦</span>
                    <div>
                        <div class="pay-option-title">Bank Transfer</div>
                        <div class="pay-option-desc">Transfer to creator</div>
                    </div>
                </div>
                <div class="account-box" id="transferDetails">
                    <div class="account-row">
                        <span>Bank</span>
                        <span id="modalBank" style="font-weight: 600;">-</span>
                    </div>
                    <div class="account-row">
                        <span>Account Number</span>
                        <div style="display: flex; gap: 8px; align-items: center;">
                            <span id="modalAcctNum" style="font-weight: 600;">-</span>
                            <button class="copy-btn" onclick="copyAccount()">Copy</button>
                        </div>
                    </div>
                    <div class="account-row">
                        <span>Account Name</span>
                        <span id="modalAcctName" style="font-weight: 600;">-</span>
                    </div>
                    <div class="account-row">
                        <span>Amount</span>
                        <span id="modalAmountDisplay" style="font-weight: 700; color: #2ECC9A;">-</span>
                    </div>
                    <p style="font-size: 0.7rem; color: #666; margin-top: 12px;">After transfer, click "I've Paid"</p>
                </div>
            </div>

            <div class="modal-buttons">
                <button class="modal-btn-cancel" onclick="closePayModal()">Cancel</button>
                <button class="modal-btn-confirm" id="confirmPayBtn" onclick="confirmPay()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content" style="text-align: center;">
            <div style="font-size: 3rem; margin-bottom: 16px;">✅</div>
            <h3>Success!</h3>
            <p id="successMsg" style="margin: 16px 0; color: #666;"></p>
            <button class="btn-primary" onclick="location.reload()">Done</button>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="mobile-bottom-nav" style="display: flex;">
        <a href="dashboard.php" class="mob-tab <?= basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : '' ?>">
            <i class="ti ti-home" aria-hidden="true"></i>
            <span>Home</span>
            <?php if (basename($_SERVER['PHP_SELF']) === 'dashboard.php'): ?>
                <div class="mob-pip"></div>
            <?php endif; ?>
        </a>
        <a href="split.php" class="mob-tab <?= basename($_SERVER['PHP_SELF']) === 'split.php' ? 'active' : '' ?>">
            <i class="ti ti-arrows-split-2" aria-hidden="true"></i>
            <span>Split</span>
            <?php if (basename($_SERVER['PHP_SELF']) === 'split.php'): ?>
                <div class="mob-pip"></div>
            <?php endif; ?>
        </a>
        <a href="requests.php" class="mob-tab <?= basename($_SERVER['PHP_SELF']) === 'requests.php' ? 'active' : '' ?>">
            <div class="mob-icon-wrap">
                <i class="ti ti-bell" aria-hidden="true"></i>
                <?php if ($pendingCount > 0): ?>
                    <span class="mob-badge-dot"></span>
                <?php endif; ?>
            </div>
            <span>Requests</span>
            <?php if (basename($_SERVER['PHP_SELF']) === 'requests.php'): ?>
                <div class="mob-pip"></div>
            <?php endif; ?>
        </a>
        <a href="profile.php" class="mob-tab <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
            <i class="ti ti-user-circle" aria-hidden="true"></i>
            <span>Profile</span>
            <?php if (basename($_SERVER['PHP_SELF']) === 'profile.php'): ?>
                <div class="mob-pip"></div>
            <?php endif; ?>
        </a>
    </nav>

    <script>
        let selectedParticipants = [];
        let currentPayData = {};
        let selectedPayOption = 'wallet';

        const currentUser = { 
            id: <?= $user['id'] ?>, 
            name: '<?= addslashes($user['full_name']) ?>', 
            balance: <?= floatval($user['wallet_balance']) ?>
        };
        const allUsers = <?= json_encode($allUsers) ?>;

        // Search functionality
        const searchInput = document.getElementById('friendSearch');
        const searchResults = document.getElementById('searchResults');

        searchInput.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            if (!q) {
                searchResults.style.display = 'none';
                return;
            }

            const matches = allUsers.filter(u =>
                u.full_name.toLowerCase().includes(q) ||
                u.email.toLowerCase().includes(q) ||
                (u.matric_number && u.matric_number.toLowerCase().includes(q))
            ).slice(0, 8);

            if (!matches.length) {
                searchResults.innerHTML = '<div style="padding: 12px; text-align: center; color: #666;">No users found</div>';
            } else {
                searchResults.innerHTML = matches.map(u => `
                    <div class="search-result-item" onclick="addParticipant(${u.id}, '${u.full_name.replace(/'/g, "\\'")}')">
                        <div class="result-avatar">${u.full_name.charAt(0).toUpperCase()}</div>
                        <div>
                            <div style="font-weight: 500;">${u.full_name}</div>
                            <div style="font-size: 0.7rem; color: #666;">${u.matric_number || u.email}</div>
                        </div>
                    </div>
                `).join('');
            }
            searchResults.style.display = 'block';
        });

        document.addEventListener('click', e => {
            if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
                searchResults.style.display = 'none';
            }
        });

        function addParticipant(id, name) {
            if (selectedParticipants.find(p => p.id === id)) {
                alert('Already added');
                return;
            }
            selectedParticipants.push({ id, name });
            renderParticipants();
            updatePreview();
            searchInput.value = '';
            searchResults.style.display = 'none';
        }

        function removeParticipant(idx) {
            selectedParticipants.splice(idx, 1);
            renderParticipants();
            updatePreview();
        }

        function renderParticipants() {
            const container = document.getElementById('participantsList');
            container.innerHTML = `
                <div class="participant-tag you">
                    <span>👤</span>
                    <span><strong>You</strong> (${currentUser.name.split(' ')[0]})</span>
                </div>
                ${selectedParticipants.map((p, i) => `
                    <div class="participant-tag">
                        <span>👤</span>
                        <span>${p.name}</span>
                        <span class="remove-participant" onclick="removeParticipant(${i})">✕</span>
                    </div>
                `).join('')}
            `;
        }

        function updatePreview() {
            const total = parseFloat(document.getElementById('totalAmount').value);
            const count = selectedParticipants.length + 1;
            if (!total || total <= 0 || count < 2) {
                document.getElementById('splitPreview').style.display = 'none';
                return;
            }
            const each = total / count;
            document.getElementById('previewDetails').innerHTML = `
                <div class="preview-row">
                    <span style="color: #666;">Total</span>
                    <span style="font-weight: 600;">₦${total.toLocaleString('en-NG', {minimumFractionDigits: 2})}</span>
                </div>
                <div class="preview-row">
                    <span style="color: #666;">People</span>
                    <span style="font-weight: 600;">${count}</span>
                </div>
                <div class="preview-row preview-total">
                    <span style="color: #666;">Each pays</span>
                    <span style="font-weight: 700; color: #2ECC9A;">₦${each.toLocaleString('en-NG', {minimumFractionDigits: 2})}</span>
                </div>
            `;
            document.getElementById('splitPreview').style.display = 'block';
        }

        document.getElementById('totalAmount').addEventListener('input', updatePreview);

        async function createSplit() {
            const total = parseFloat(document.getElementById('totalAmount').value);
            const description = document.getElementById('description').value.trim();

            if (!total || total < 100) {
                alert('Minimum amount is ₦100');
                return;
            }
            if (!description) {
                alert('Please add a description');
                return;
            }
            if (selectedParticipants.length === 0) {
                alert('Add at least one friend');
                return;
            }

            const btn = document.getElementById('createBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span> Creating...';

            try {
                const response = await fetch('api/split.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        total_amount: total,
                        description: description,
                        participants: selectedParticipants
                    })
                });
                const data = await response.json();

                if (data.success) {
                    document.getElementById('successMsg').textContent = `Split created! Each person owes ₦${data.per_person.toLocaleString('en-NG', {minimumFractionDigits: 2})}`;
                    document.getElementById('successModal').style.display = 'flex';
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (err) {
                alert('Network error. Try again.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Create Split →';
            }
        }

        function openPayModal(participantId, amount, creatorName, acctNum, acctBank, acctName) {
            currentPayData = { participantId, amount, creatorName, acctNum, acctBank, acctName };

            document.getElementById('modalSubtitle').textContent = `Pay ₦${amount.toLocaleString('en-NG', {minimumFractionDigits: 2})} to ${creatorName}`;
            document.getElementById('modalBank').textContent = acctBank || 'N/A';
            document.getElementById('modalAcctNum').textContent = acctNum || 'N/A';
            document.getElementById('modalAcctName').textContent = acctName || creatorName;
            document.getElementById('modalAmountDisplay').textContent = '₦' + amount.toLocaleString('en-NG', {minimumFractionDigits: 2});
            document.getElementById('walletBalanceDisplay').textContent = '₦' + currentUser.balance.toLocaleString('en-NG', {minimumFractionDigits: 2});

            selectPayOption(currentUser.balance >= amount ? 'wallet' : 'transfer');
            document.getElementById('payModal').style.display = 'flex';
        }

        function closePayModal() {
            document.getElementById('payModal').style.display = 'none';
        }

        function selectPayOption(option) {
            selectedPayOption = option;
            document.getElementById('optWallet').classList.toggle('selected', option === 'wallet');
            document.getElementById('optTransfer').classList.toggle('selected', option === 'transfer');
            document.getElementById('transferDetails').style.display = option === 'transfer' ? 'block' : 'none';

            const btn = document.getElementById('confirmPayBtn');
            if (option === 'transfer') {
                btn.textContent = "I've Paid";
                btn.style.background = '#0356ed';
            } else {
                btn.textContent = 'Confirm Payment';
                btn.style.background = '#2ECC9A';
            }
        }

        function copyAccount() {
            navigator.clipboard.writeText(currentPayData.acctNum);
            const btn = event.target;
            btn.textContent = '✓';
            setTimeout(() => btn.textContent = 'Copy', 2000);
        }

        async function confirmPay() {
            const btn = document.getElementById('confirmPayBtn');

            if (selectedPayOption === 'transfer') {
                btn.disabled = true;
                btn.innerHTML = '<span class="loading-spinner"></span>';
                try {
                    const response = await fetch('api/split.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'pay', participant_id: currentPayData.participantId })
                    });
                    const data = await response.json();
                    if (data.success) {
                        closePayModal();
                        document.getElementById('successMsg').textContent = `Marked as paid! ₦${currentPayData.amount.toLocaleString('en-NG', {minimumFractionDigits: 2})} to ${currentPayData.creatorName}`;
                        document.getElementById('successModal').style.display = 'flex';
                    } else {
                        alert(data.message);
                    }
                } catch (err) {
                    alert('Network error');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = "I've Paid";
                }
                return;
            }

            if (currentUser.balance < currentPayData.amount) {
                alert(`Insufficient balance. You have ₦${currentUser.balance.toLocaleString('en-NG', {minimumFractionDigits: 2})}\nSwitch to bank transfer.`);
                return;
            }

            if (!confirm(`Deduct ₦${currentPayData.amount.toLocaleString('en-NG', {minimumFractionDigits: 2})} from your wallet?`)) return;

            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span>';

            try {
                const response = await fetch('api/split.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'pay', participant_id: currentPayData.participantId })
                });
                const data = await response.json();

                if (data.success) {
                    closePayModal();
                    document.getElementById('successMsg').textContent = data.message;
                    document.getElementById('successModal').style.display = 'flex';
                } else {
                    alert('Payment failed: ' + data.message);
                }
            } catch (err) {
                alert('Network error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Confirm Payment';
            }
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>