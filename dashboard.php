<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'Dashboard';
$db = getDB();

// Recent transactions
$txns = $db->prepare('
    SELECT * FROM transactions 
    WHERE user_id = ? 
    ORDER BY created_at DESC LIMIT 10
');
$txns->execute([$user['id']]);
$transactions = $txns->fetchAll();

// Total spent this month
$monthSpend = $db->prepare('
    SELECT COALESCE(SUM(amount),0) as total
    FROM transactions
    WHERE user_id = ? AND type IN ("split_payment", "withdrawal", "transfer") AND status = "success"
    AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
');
$monthSpend->execute([$user['id']]);
$monthTotal = $monthSpend->fetchColumn();

// Pending splits
$pendingSplits = $db->prepare('
    SELECT COUNT(*) FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    WHERE sp.user_id = ? AND sp.status = "pending"
');
$pendingSplits->execute([$user['id']]);
$pendingReqs = $pendingSplits->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Aura Campus</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✦</text></svg>">
    <style>
        /* =====================================================
           AURA CAMPUS — Dashboard Styles
           ===================================================== */
        
        @import url('https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&display=swap');
        @import url('https://api.fontshare.com/v2/css?f[]=clash-display@400,500,600,700&display=swap');

        /* Reset */
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #111111;
            color: #F0F2FF;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Layout */
        .app-wrapper {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .main-container {
            display: flex;
            flex: 1;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: #14161E;
            border-right: 1px solid rgba(255,255,255,0.07);
            padding: 24px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 24px 28px;
            border-bottom: 1px solid rgba(255,255,255,0.07);
            margin-bottom: 20px;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #7B6EF6, #4FACFE);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Clash Display', sans-serif;
            font-weight: 700;
            font-size: 18px;
        }

        .logo-text {
            font-family: 'Clash Display', sans-serif;
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: -0.03em;
        }

        .logo-text span {
            color: #7B6EF6;
        }

        /* Navigation */
        .nav-section {
            padding: 0 12px;
            margin-bottom: 8px;
        }

        .nav-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #5A6080;
            padding: 0 12px;
            margin-bottom: 6px;
            margin-top: 16px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            color: #9EA3B8;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 200ms cubic-bezier(0.4,0,0.2,1);
            text-decoration: none;
            position: relative;
        }

        .nav-link:hover {
            background: #1A1D26;
            color: #F0F2FF;
        }

        .nav-link.active {
            background: rgba(123,110,246,0.12);
            color: #9B8FF8;
        }

        .nav-link.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: #7B6EF6;
            border-radius: 0 3px 3px 0;
        }

        .nav-icon {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        .nav-badge {
            margin-left: auto;
            background: #FF5A7E;
            color: #fff;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 20px;
        }

        /* Sidebar Footer / User Chip */
        .sidebar-footer {
            margin-top: auto;
            padding: 20px 12px 0;
            border-top: 1px solid rgba(255,255,255,0.07);
        }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            cursor: pointer;
            transition: background 200ms;
            text-decoration: none;
        }

        .user-chip:hover {
            background: #1A1D26;
        }

        .avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: white;
            flex-shrink: 0;
        }

        .user-chip-info {
            flex: 1;
            min-width: 0;
        }

        .user-chip-name {
            font-size: 0.15rem;
            font-weight: 600;
            color: #F0F2FF;
        }

        .user-chip-role {
            font-size: 0.72rem;
            color: #5A6080;
        }

        .logout-icon {
            color: #5A6080;
            font-size: 1.1rem;
            text-decoration: none;
            transition: color 200ms;
        }

        .logout-icon:hover {
            color: #FF5A7E;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            padding: 32px;
            max-width: calc(100% - 260px);
        }

        /* Page Header */
        .page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 16px;
        }

        .page-title {
            font-family: 'Clash Display', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .page-subtitle {
            font-size: 0.88rem;
            color: #5A6080;
            margin-top: 4px;
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        /* Cards */
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }

        .wallet-card {
    background: black;
            border-radius: 14px;
            padding: 28px;
            position: relative;
    background-position: top bottom;
            overflow: hidden;
        }

        .wallet-label {
            font-size: 0.78rem;
            color: rgba(255,255,255,0.5);
            letter-spacing: 0.08em;
            margin-bottom: 8px;
        }

        .wallet-balance {
            font-family: 'Clash Display', sans-serif;
            font-size: clamp(2rem, 5vw, 2.8rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            color: #fff;
            margin-bottom: 4px;
        }

        .balance-actions {
            display: flex;
            gap: 12px;
            margin-top: 20px;
        }

        .quick-actions {
            margin-top: 20px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 14px 10px;
            background: #1E2130;
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 16px;
            cursor: pointer;
            transition: all 200ms;
            text-decoration: none;
            color: #9EA3B8;
            justify-content: center;
        }

        .action-btn:hover {
            background: #1A1D26;
            border-color: #7B6EF6;
            color: #F0F2FF;
            transform: translateY(-2px);
        }

        .action-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            font-weight: 600;
        }

        .action-icon.purple { background: rgba(123,110,246,0.12); color: #9B8FF8; }
        .action-icon.yellow { background: rgba(255,185,48,0.12); color: #FFB930; }
        .action-icon.green { background: rgba(46,204,154,0.12); color: #2ECC9A; }

        .action-label {
            font-size: 0.75rem;
            font-weight: 500;
        }

        .card {
            background: #14161E;
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 16px;
            padding: 24px;
        }

        .stat-card {
            background: #14161E;
            border: 1px solid rgba(255,255,255,0.07);
            border-radius: 16px;
            padding: 20px;
        }

        .stat-value {
            font-family: 'Clash Display', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 0.78rem;
            color: #5A6080;
        }

        /* Transactions */
        .flex-between {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .fw-600 {
            font-weight: 600;
            font-size: 1rem;
        }

        .txn-list {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .txn-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px 16px;
            border-radius: 10px;
            transition: background 200ms;
            cursor: pointer;
        }

        .txn-item:hover {
            background: #1A1D26;
        }

        .txn-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .txn-info {
            flex: 1;
            min-width: 0;
        }

        .txn-name {
            font-size: 0.9rem;
            font-weight: 500;
        }

        .txn-meta {
            font-size: 0.75rem;
            color: #5A6080;
            margin-top: 2px;
        }

        .txn-amount {
            font-weight: 600;
            font-size: 0.95rem;
            white-space: nowrap;
        }

        .txn-amount.debit {
            color: #FF5A7E;
        }

        .txn-amount.credit {
            color: #2ECC9A;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-success {
            background: rgba(46,204,154,0.12);
            color: #2ECC9A;
        }

        .badge-pending {
            background: rgba(255,185,48,0.12);
            color: #FFB930;
        }

        .badge-failed {
            background: rgba(255,90,126,0.12);
            color: #FF5A7E;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: #5A6080;
        }

        .text-sm {
            font-size: 0.82rem;
        }

        .mt-4 {
            margin-top: 4px;
        }

        .mb-16 {
            margin-bottom: 16px;
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 15px;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 200ms;
        }

        .btn-deposit, .btn-withdraw {
            background: rgba(255,255,255,0.15);
            color: #fff;
            flex: 1;
        }

        .btn-deposit:hover, .btn-withdraw:hover {
            background: rgba(255,255,255,0.25);
            transform: translateY(-1px);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #14161E;
            border-radius: 16px;
            padding: 28px;
            max-width: 450px;
            width: 90%;
            border: 1px solid rgba(255,255,255,0.12);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-family: 'Clash Display', sans-serif;
            font-size: 1.3rem;
        }

        .modal-close {
            background: none;
            border: none;
            color: #9EA3B8;
            font-size: 1.5rem;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: #9EA3B8;
            letter-spacing: 0.05em;
            margin-bottom: 8px;
        }

        .form-input {
            width: 100%;
            background: #1A1D26;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 10px;
            padding: 13px 16px;
            color: #F0F2FF;
            font-size: 0.95rem;
            transition: all 200ms;
            outline: none;
        }

        .form-input:focus {
            border-color: #7B6EF6;
            box-shadow: 0 0 0 3px rgba(123,110,246,0.15);
        }

        .amount-input {
            font-size: 1.5rem;
            text-align: center;
        }

        .bank-select {
            width: 100%;
            padding: 12px;
            background: #1A1D26;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 8px;
            color: #F0F2FF;
            margin-bottom: 12px;
        }

        /* Footer */
        .app-footer {
            margin-left: 260px;
            background: #0F1117;
            border-top: 1px solid rgba(255,255,255,0.07);
            padding: 20px 32px;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-copyright {
            font-size: 0.8rem;
            color: #5A6080;
        }

        .footer-links {
            display: flex;
            gap: 24px;
        }

        .footer-link {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #5A6080;
            text-decoration: none;
            font-size: 0.8rem;
            transition: color 200ms;
        }

        .footer-link:hover {
            color: #9B8FF8;
        }

        .footer-icon {
            width: 16px;
            height: 16px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* Mobile */
        @media (max-width: 768px) {
            .sidebar {
                display: none;
            }
            .main-content {
                margin-left: 0;
                max-width: 100%;
                padding: 20px 16px;
            }
            .app-footer {
                margin-left: 0;
                padding: 16px;
            }
            .grid-2 {
                grid-template-columns: 1fr;
            }
            .grid-3 {
                grid-template-columns: repeat(2, 1fr);
            }
            .footer-content {
                flex-direction: column;
                text-align: center;
            }
        }
        
        .wallet-balance-container {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 4px;
}

.wallet-balance {
    flex: 1;
}

.toggle-balance-btn {
    background: rgba(255,255,255,0.1);
    border: none;
    cursor: pointer;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    transition: all 200ms;
}

.toggle-balance-btn:hover {
    background: rgba(255,255,255,0.2);
    transform: scale(1.05);
}

.toggle-balance-btn:hover svg {
    stroke: rgba(255,255,255,0.9);
}

.balance-hidden {
    filter: blur(5px);
    user-select: none;
}
        .suggested-container {
    display: flex;
    gap: 14px;
    overflow-x: auto;
}

.suggested-item {
    min-width: 220px;
    border-radius: 10px;
    overflow: hidden;
    flex-shrink: 0;
}

.suggested-item img {
    width: 100%;
    height: 130px;
    display: block;
}
        
        
        
        
        .banner-slider {
    width: 100%;
    margin-top: 24px;
}

.slides {
    position: relative;
    width: 100%;
    height: 110px;
    overflow: hidden;
    border-radius: 10px;
}

.slide {
    position: absolute;
    width: 100%;
    height: 100%;
    object-fit: cover;

    opacity: 0;
    transition: opacity 0.5s ease;
}

.slide.active {
    opacity: 1;
}

.slider-dots {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 12px;
}

.dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #082255;
    transition: all 0.3s ease;
}

.dot.active {
    width: 24px;
    border-radius: 20px;
    background: #0356ed;
}
        /* Mobile Bottom Navigation */
.mobile-bottom-nav {
    display: none;
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: #14161E;
    border-top: 1px solid rgba(255,255,255,0.08);
    padding: 10px 0 max(14px, env(safe-area-inset-bottom));
    z-index: 900;
    gap: 0;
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
    border: 2px solid #14161E;
}

/* Also add bottom padding to main content on mobile so content doesn't hide behind nav */
@media (max-width: 768px) {
    .mobile-bottom-nav {
        display: flex;
    }
    .main-content {
        padding-bottom: 80px;
    }
}
     
        .nono img{
            height:100px
            width:100px;
        }
        .nono{
            width:100px;
        
        
        }
        .nana{
        width:325px;
            border-radius:10px;
            margin-top:27px;
            height:120px;
        }
        .page-title{
            font-size:12px;

    </style>
</head>
<body>
<div class="app-wrapper">
    <div class="main-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="logo">
                <div class="logo-icon">✦</div>
                <div class="logo-text">Aura <span>Campus</span></div>
            </div>

            <div class="nav-section">
                <div class="nav-label">Main</div>
                <a href="dashboard.php" class="nav-link active">
                    <span class="nav-icon">⊞</span> Dashboard
                </a>
                <a href="pay.php" class="nav-link">
                    <span class="nav-icon">↗</span> Pay Vendor
                </a>
                <a href="split.php" class="nav-link">
                    <span class="nav-icon">⇌</span> Split Bill
                </a>
                <a href="requests.php" class="nav-link">
                    <span class="nav-icon"></span> Requests
                    <?php if ($pendingReqs > 0): ?>
                        <span class="nav-badge"><?= $pendingReqs ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <div class="nav-section">
                <div class="nav-label">Business</div>
                <a href="vendor.php" class="nav-link">
                    <span class="nav-icon"></span> Vendor Mode
                </a>
                <a href="history.php" class="nav-link">
                    <span class="nav-icon"></span> History
                </a>
            </div>

            <div class="sidebar-footer">
                <div class="user-chip">
                    <div class="avatar" style="background: <?= htmlspecialchars($user['avatar_color'] ?? '#7B6EF6') ?>">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) . strtoupper(substr(strrchr($user['full_name'], ' ') ?: '_', 1, 1)) ?>
                    </div>
                    <div class="user-chip-info">
                        <div class="user-chip-name"><?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?></div>
                        <div class="user-chip-role"><?= $user['matric_number'] ?? ucfirst($user['role']) ?></div>
                    </div>
                    <a href="logout.php" class="logout-icon" title="Logout">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                    </a>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
        <div class="page-header" style="margin-bottom: 28px;">
    <div style="display: flex; align-items: center; gap: 16px;">
        <!-- Profile Picture -->
        <div style="width: 42px; height: 42px; border-radius: 50%; overflow: hidden; flex-shrink: 0;">
            <?php 
            $profilePic = !empty($user['profile_picture']) && file_exists($user['profile_picture']) 
                ? $user['profile_picture'] 
                : null;
            ?>
            <?php if ($profilePic): ?>
                <img src="<?= htmlspecialchars($profilePic) ?>" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <div style="width: 100%; height: 100%; background: <?= htmlspecialchars($user['avatar_color'] ?? '#0356ed') ?>; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 1.3rem;">
                    <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Text Content -->
        <div>
            <div class="page-title">Hello, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?> 👋</div>
            <div style="font-size: 0.65rem; color: #666; margin-top: 4px;"><?= htmlspecialchars($user['email']) ?></div>
        </div>
    </div>
</div>
    
            <!-- Wallet Card -->
     <div class="grid-2">
    <div class="wallet-card">
        <div class="wallet-label">Available Balance</div>
        <div class="wallet-balance-container" style="display: flex; align-items: center; gap: 12px;">
            <div class="wallet-balance" id="wallet-balance">
                ₦<?= number_format($user['wallet_balance'], 2) ?>
            </div>
            <button onclick="toggleBalance()" class="toggle-balance-btn" style="background: none; border: none; cursor: pointer; padding: 4px; display: flex; align-items: center; justify-content: center;">
                <svg id="eye-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                    <circle cx="12" cy="12" r="3"></circle>
                </svg>
            </button>
        </div>
   <div class="balance-actions">
    <a href="deposit.php" class="btn btn-deposit">Add</a>
    <a href="pay.php" class="btn btn-deposit">Send</a>
</div>
    </div>
</div>
            
            <div> 
                
<div style="margin-top: 24px;">

    <div style="font-weight: 600; margin-bottom: 14px;">
        Suggested For You
    </div>

    <div style="display: flex; gap: 12px;">

        <img src="aura (10).jpg" 
             style="width: 48%; border-radius: 16px; object-fit: cover;">

        <img src="aura (12).jpg" 
             style="width: 48%; border-radius: 16px; object-fit: cover;">

    </div>

</div>
                </br>
                
                <!-- Banner Slider -->
<div class="banner-slider">

    <div class="slides" id="slides">

        <img src="aura (17).jpg" class="slide active">
        <img src="aura (15).jpg" class="slide">
        <img src="aura (16).jpg" class="slide">

    </div>

    <!-- Dots -->
    <div class="slider-dots">
        <span class="dot active"></span>
        <span class="dot"></span>
        <span class="dot"></span>
    </div>

</div>
  
          <div class="nono">  
    
        <img src="aura (70).png" class="nana">
      

    </div>

  
                </br>
            </br>

            <!-- Recent Transactions -->
            <div class="card">
                <div class="flex-between">
                    <div class="fw-600">Recent Transactions</div>
                    <a href="history.php" style="color: #0356ed; font-size: 0.82rem; text-decoration: none;">See all →</a>
                </div>

                <?php if (empty($transactions)): ?>
                    <div class="text-center text-muted" style="padding: 40px 0">
                        <div style="font-size: 2.5rem; margin-bottom: 12px;">📭</div>
                        <div>No transactions yet. Deposit money to get started!</div>
                    </div>
                <?php else: ?>
                    <div class="txn-list">
                        <?php foreach ($transactions as $txn):
                            $isCredit = in_array($txn['type'], ['deposit', 'split_payment_received']);
                            $typeIcon = [
                                'deposit' => '↓',
                                'withdrawal' => '↑',
                                'split_payment' => '⇌',
                                'transfer' => '↗'
                            ][$txn['type']] ?? '•';
                        ?>
                        <div class="txn-item">
                            <div class="txn-icon" style="background: <?= $isCredit ? 'rgba(46,204,154,0.12)' : 'rgba(255,90,126,0.12)' ?>">
                                <?= $typeIcon ?>
                            </div>
                            <div class="txn-info">
                                <div class="txn-name"><?= ucfirst($txn['type']) ?></div>
                                <div class="txn-meta">
                                    <?= htmlspecialchars($txn['description'] ?? '') ?> · <?= date('M j', strtotime($txn['created_at'])) ?>
                                    <span class="badge badge-<?= $txn['status'] ?>"><?= $txn['status'] ?></span>
                                </div>
                            </div>
                            <div class="txn-amount <?= $isCredit ? 'credit' : 'debit' ?>">
                                <?= $isCredit ? '+' : '-' ?>₦<?= number_format($txn['amount'], 0) ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
   

</div>
    
    
   
<!-- Deposit Modal -->
<div id="deposit-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Deposit Money</h3>
            <button class="modal-close" onclick="closeDepositModal()">✕</button>
        </div>
        <form id="deposit-form">
            <div class="form-group">
                <label class="form-label">Amount (₦)</label>
                <input type="number" id="deposit-amount" class="form-input amount-input" placeholder="Enter amount" min="100" step="100" required>
            </div>
            <div class="form-group">
                <label class="form-label">Payment Method</label>
                <select id="deposit-method" class="form-input" required>
                    <option value="bank">Bank Transfer (Virtual Account)</option>
                    <option value="card">Card Payment</option>
                </select>
            </div>
            <button type="submit" class="btn btn-deposit" style="width:100%; background: #7B6EF6;">Proceed to Deposit</button>
        </form>
    </div>
</div>

<!-- Withdraw Modal -->
<div id="withdraw-modal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Withdraw to Bank</h3>
            <button class="modal-close" onclick="closeWithdrawModal()">✕</button>
        </div>
        <form id="withdraw-form">
            <div class="form-group">
                <label class="form-label">Amount (₦)</label>
                <input type="number" id="withdraw-amount" class="form-input amount-input" placeholder="Enter amount" min="100" step="100" required>
                <div class="text-muted text-sm mt-4">Available: ₦<?= number_format($user['wallet_balance'], 2) ?></div>
            </div>
            <div class="form-group">
                <label class="form-label">Bank</label>
                <select id="bank-code" class="bank-select" required>
                    <option value="">Select Bank</option>
                    <option value="058">Access Bank</option>
                    <option value="057">Zenith Bank</option>
                    <option value="011">First Bank</option>
                    <option value="033">UBA</option>
                    <option value="063">GTBank</option>
                    <option value="044">Providus Bank</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Account Number</label>
                <input type="text" id="account-number" class="form-input" placeholder="10-digit account number" required>
            </div>
            <div class="form-group">
                <label class="form-label">Account Name</label>
                <input type="text" id="account-name" class="form-input" placeholder="Account holder name" required>
            </div>
            <button type="submit" class="btn btn-withdraw" style="width:100%; background: #FF5A7E;">Withdraw Funds</button>
        </form>
    </div>
</div>

<script>
// Deposit Modal
function openDepositModal() {
    document.getElementById('deposit-modal').style.display = 'flex';
}

function closeDepositModal() {
    document.getElementById('deposit-modal').style.display = 'none';
}

document.getElementById('deposit-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const amount = document.getElementById('deposit-amount').value;
    const method = document.getElementById('deposit-method').value;
    
    const btn = e.target.querySelector('button');
    btn.disabled = true;
    btn.textContent = 'Processing...';
    
    try {
        const response = await fetch('api/deposit.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ amount, method })
        });
        const result = await response.json();
        
        if (result.success) {
            if (result.account_details) {
                alert(`Deposit Instructions:\nBank: ${result.account_details.bank_name}\nAccount: ${result.account_details.account_number}\nAmount: ₦${amount}\n\nTransfer to this account and funds will reflect automatically.`);
            } else if (result.checkout_url) {
                window.open(result.checkout_url, '_blank');
            }
            closeDepositModal();
            setTimeout(() => location.reload(), 3000);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (err) {
        alert('Network error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Proceed to Deposit';
    }
});

// Withdraw Modal
function openWithdrawModal() {
    document.getElementById('withdraw-modal').style.display = 'flex';
}

function closeWithdrawModal() {
    document.getElementById('withdraw-modal').style.display = 'none';
}

document.getElementById('withdraw-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const amount = document.getElementById('withdraw-amount').value;
    const bankCode = document.getElementById('bank-code').value;
    const accountNumber = document.getElementById('account-number').value;
    const accountName = document.getElementById('account-name').value;
    
    if (parseFloat(amount) > <?= $user['wallet_balance'] ?>) {
        alert('Insufficient balance');
        return;
    }
    
    const btn = e.target.querySelector('button');
    btn.disabled = true;
    btn.textContent = 'Processing...';
    
    try {
        const response = await fetch('api/withdraw.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ amount, bank_code: bankCode, account_number: accountNumber, account_name: accountName })
        });
        const result = await response.json();
        
        if (result.success) {
            alert('Withdrawal initiated! Funds will be sent to your bank account.');
            closeWithdrawModal();
            setTimeout(() => location.reload(), 2000);
        } else {
            alert('Error: ' + result.message);
        }
    } catch (err) {
        alert('Network error: ' + err.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Withdraw Funds';
    }
});

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}
    // Toggle balance visibility
let balanceVisible = true;
const balanceElement = document.getElementById('wallet-balance');
const eyeIcon = document.getElementById('eye-icon');
let originalBalance = balanceElement.innerHTML;

function toggleBalance() {
    balanceVisible = !balanceVisible;
    
    if (balanceVisible) {
        // Show balance
        balanceElement.innerHTML = originalBalance;
        balanceElement.classList.remove('balance-hidden');
        // Change eye icon to "open eye"
        eyeIcon.innerHTML = `
            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        `;
    } else {
        // Hide balance
        originalBalance = balanceElement.innerHTML;
        balanceElement.innerHTML = '₦••••••';
        balanceElement.classList.add('balance-hidden');
        // Change eye icon to "closed eye" with slash
        eyeIcon.innerHTML = `
            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 0 1-4.24-4.24"></path>
            <line x1="1" y1="1" x2="23" y2="23"></line>
        `;
    }
}
</script>
    <script>
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.dot');

    let current = 0;

    function showSlide(index) {

        slides.forEach(slide => {
            slide.classList.remove('active');
        });

        dots.forEach(dot => {
            dot.classList.remove('active');
        });

        slides[index].classList.add('active');
        dots[index].classList.add('active');
    }

    setInterval(() => {

        current++;

        if (current >= slides.length) {
            current = 0;
        }

        showSlide(current);

    }, 4000);
</script>
    <!-- Mobile Bottom Nav -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">

<nav class="mobile-bottom-nav">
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
            <?php if ($pendingReqs > 0): ?>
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
</body>
</html>