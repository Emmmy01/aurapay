<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'My Profile';
$db = getDB();

// Handle profile picture upload
$uploadError = '';
$uploadSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $file = $_FILES['profile_picture'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        if (!in_array($file['type'], $allowedTypes)) {
            $uploadError = 'Only JPG, PNG, and WEBP images are allowed.';
        } elseif ($file['size'] > $maxSize) {
            $uploadError = 'Image size must be less than 2MB.';
        } else {
            $uploadDir = 'uploads/profiles/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'user_' . $user['id'] . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $db->prepare('UPDATE users SET profile_picture = ? WHERE id = ?');
                $stmt->execute([$filepath, $user['id']]);
                $uploadSuccess = 'Profile picture updated!';
                // Refresh user data
                $user = requireLogin();
            } else {
                $uploadError = 'Failed to upload image.';
            }
        }
    } else {
        $uploadError = 'Please select a file to upload.';
    }
}

// Transaction stats
$stmt = $db->prepare('SELECT COUNT(*) as total, COALESCE(SUM(amount),0) as total_amount FROM transactions WHERE user_id = ? AND status = "success"');
$stmt->execute([$user['id']]);
$stats = $stmt->fetch();

$stmt = $db->prepare('SELECT COUNT(*) as total FROM transactions WHERE user_id = ? AND type = "deposit" AND status = "success"');
$stmt->execute([$user['id']]);
$deposits = $stmt->fetch();

$stmt = $db->prepare('SELECT COUNT(*) as total FROM split_bills WHERE created_by = ?');
$stmt->execute([$user['id']]);
$splitsCreated = $stmt->fetch();

$stmt = $db->prepare("SELECT COUNT(*) as total FROM split_participants WHERE user_id = ? AND status = 'paid'");
$stmt->execute([$user['id']]);
$splitsPaid = $stmt->fetch();

$memberSince = date('M Y', strtotime($user['created_at']));

// Count pending requests for badge
$pendingReqs = $db->prepare('
    SELECT COUNT(*) FROM split_participants sp
    JOIN split_bills sb ON sp.split_bill_id = sb.id
    WHERE sp.user_id = ? AND sp.status = "pending"
');
$pendingReqs->execute([$user['id']]);
$pendingCount = $pendingReqs->fetchColumn();

$qrData = json_encode([
    'uid'  => $user['id'],
    'name' => $user['full_name'],
    'acct' => $user['virtual_account_number'] ?? '',
    'bank' => $user['virtual_account_bank'] ?? '',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Profile — Aura Campus</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✦</text></svg>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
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
            background: #101010;
            padding: 20px 20px 80px 20px;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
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

        .page-title {
            font-size: 1.1rem;
            font-weight: 600;
        }

        /* Profile Card */
        .profile-card {
            background: #101010;
            padding: 28px;
            margin-bottom: 20px;
            text-align: center;
        }

        /* Profile Picture */
        .profile-pic-container {
            position: relative;
            display: inline-block;
            margin-bottom: 16px;
        }

        .profile-pic {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #0356ed;
            background: #1A1A1A;
        }

        .profile-pic-placeholder {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0356ed, #0245c4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: 600;
            border: 3px solid #0356ed;
        }

        .upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            background: #0356ed;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }

        .upload-btn:hover {
            background: #0245c4;
            transform: scale(1.05);
        }

        .profile-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .profile-meta {
            font-size: 0.75rem;
            color: #666;
            margin-bottom: 12px;
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 500;
            margin: 4px;
        }

        .badge-student {
            background: rgba(3,86,237,0.15);
            border: 1px solid rgba(3,86,237,0.3);
            color: #0356ed;
        }

        .badge-verified {
            background: rgba(46,204,154,0.15);
            border: 1px solid rgba(46,204,154,0.3);
            color: #2ECC9A;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: #101010;
            border: 1px solid #1A1A1A;
            border-radius: 16px;
            padding: 14px 8px;
            text-align: center;
        }

        .stat-number {
            font-size: 1.3rem;
            font-weight: 700;
            color: #0356ed;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 0.6rem;
            color: #666;
        }

        /* Info Cards */
        .info-card {
            background: #101010;
            border: 1px solid #1A1A1A;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .card-title {
            font-size: 0.7rem;
            letter-spacing: 1px;
            color: #666;
            margin-bottom: 16px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #1A1A1A;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-size: 0.8rem;
            color: #666;
        }

        .info-value {
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .copy-btn {
            background: #1A1A1A;
            border: none;
            padding: 4px 8px;
            border-radius: 6px;
            color: #666;
            cursor: pointer;
            font-size: 0.7rem;
            transition: all 0.2s;
        }

        .copy-btn:hover {
            background: #0356ed;
            color: white;
        }

        /* QR Card */
        .qr-card {
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 20px;
            padding: 24px;
            text-align: center;
            margin-bottom: 20px;
        }

        #qr-canvas {
            background: white;
            border-radius: 16px;
            padding: 12px;
            margin: 0 auto 16px;
            display: block;
        }

        .download-qr {
            background: #1A1A1A;
            border: none;
            padding: 12px;
            border-radius: 14px;
            color: white;
            font-weight: 500;
            cursor: pointer;
            width: 100%;
            margin-top: 12px;
            transition: all 0.2s;
        }

        .download-qr:hover {
            background: #0356ed;
        }

        /* Alert Messages */
        .alert {
            padding: 12px 16px;
            border-radius: 14px;
            font-size: 0.8rem;
            margin-bottom: 16px;
        }

        .alert-success {
            background: rgba(46,204,154,0.15);
            border: 1px solid rgba(46,204,154,0.3);
            color: #2ECC9A;
        }

        .alert-error {
            background: rgba(255,90,126,0.15);
            border: 1px solid rgba(255,90,126,0.3);
            color: #FF5A7E;
        }

        /* Hidden File Input */
        #file-input {
            display: none;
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

        .mob-pip {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #0356ed;
            margin-top: -2px;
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
            .stats-grid {
                gap: 8px;
            }
            .stat-number {
                font-size: 1rem;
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
            <div class="page-title">Profile</div>
            <div style="width: 70px;"></div>
        </div>

        <!-- Alert Messages -->
        <?php if ($uploadSuccess): ?>
            <div class="alert alert-success"><?= htmlspecialchars($uploadSuccess) ?></div>
        <?php endif; ?>
        <?php if ($uploadError): ?>
            <div class="alert alert-error"><?= htmlspecialchars($uploadError) ?></div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="profile-pic-container">
                <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($user['profile_picture']) ?>" class="profile-pic" alt="Profile Picture">
                <?php else: ?>
                    <div class="profile-pic-placeholder">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <button class="upload-btn" onclick="document.getElementById('file-input').click()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                        <path d="M12 5v14M5 12h14"/>
                    </svg>
                </button>
            </div>
            <form id="upload-form" method="POST" enctype="multipart/form-data" style="display: none;">
                <input type="file" id="file-input" name="profile_picture" accept="image/jpeg,image/png,image/jpg,image/webp" onchange="this.form.submit()">
            </form>
            
            <div class="profile-name"><?= htmlspecialchars($user['full_name']) ?></div>
            <div class="profile-meta"><?= htmlspecialchars($user['matric_number']) ?> · <?= htmlspecialchars($user['email']) ?></div>
            <div>
                <span class="badge badge-student">Student</span>
                <?php if (!empty($user['virtual_account_number'])): ?>
                    <span class="badge badge-verified">Verified</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['total'] ?></div>
                <div class="stat-label">Txns</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $deposits['total'] ?></div>
                <div class="stat-label">Deposits</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $splitsCreated['total'] ?></div>
                <div class="stat-label">Splits</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₦<?= number_format($user['wallet_balance'], 0) ?></div>
                <div class="stat-label">Balance</div>
            </div>
        </div>

        <!-- Wallet Info -->
        <div class="info-card">
            <div class="card-title"> Wallet Account</div>
            <?php if (!empty($user['virtual_account_number'])): ?>
                <div class="info-row">
                    <span class="info-label">Bank</span>
                    <span class="info-value"><?= htmlspecialchars($user['virtual_account_bank'] ?? 'Providus Bank') ?></span>
                </div>
                <div class="info-row">
                    <span class="info-label">Account Number</span>
                    <span class="info-value">
                        <?= htmlspecialchars($user['virtual_account_number']) ?>
                        <button class="copy-btn" onclick="copyText('<?= $user['virtual_account_number'] ?>')">Copy</button>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Account Name</span>
                    <span class="info-value"><?= htmlspecialchars($user['virtual_account_name'] ?? $user['full_name']) ?></span>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 20px; color: #666;">
                    No wallet account yet. Register with BVN to get your account.
                </div>
            <?php endif; ?>
        </div>

        <!-- Personal Info -->
        <div class="info-card">
            <div class="card-title">Personal Info</div>
            <div class="info-row">
                <span class="info-label">Email</span>
                <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Phone</span>
                <span class="info-value"><?= htmlspecialchars($user['phone'] ?? 'Not set') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Matric No</span>
                <span class="info-value"><?= htmlspecialchars($user['matric_number']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">Member Since</span>
                <span class="info-value"><?= $memberSince ?></span>
            </div>
        </div>

        <!-- QR Code -->
        <div class="qr-card">
            <div class="card-title">📱 My QR Code</div>
            <canvas id="qr-canvas" width="180" height="180"></canvas>
            <div class="profile-meta" style="margin-top: 8px;">Scan to pay me</div>
            <button class="download-qr" onclick="downloadQR()">Download QR</button>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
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
                <?php if ($pendingCount > 0): ?>
                    <span class="mob-badge-dot"></span>
                <?php endif; ?>
            </div>
            <span>Requests</span>
            <?php if (basename($_SERVER['PHP_SELF']) === 'requests.php'): ?>
                <div class="mob-pip"></div>
            <?php endif; ?>
        </a>
        <a href="profile.php" class="mob-tab active">
            <i class="ti ti-user-circle" aria-hidden="true"></i>
            <span>Profile</span>
            <div class="mob-pip"></div>
        </a>
    </nav>

    <script>
        // Generate QR Code
        const qrData = <?= json_encode($qrData) ?>;
        
        const qr = new QRCode(document.createElement('div'), {
            text: JSON.stringify(qrData),
            width: 180,
            height: 180,
            colorDark: '#0356ed',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.H
        });

        setTimeout(() => {
            const qrImg = qr._el.querySelector('img') || qr._el.querySelector('canvas');
            const myCanvas = document.getElementById('qr-canvas');
            const ctx = myCanvas.getContext('2d');
            
            if (qrImg.tagName === 'IMG') {
                const img = new Image();
                img.onload = () => ctx.drawImage(img, 0, 0, 180, 180);
                img.src = qrImg.src;
            } else {
                ctx.drawImage(qrImg, 0, 0, 180, 180);
            }
        }, 100);

        function downloadQR() {
            const canvas = document.getElementById('qr-canvas');
            const link = document.createElement('a');
            link.download = 'aura-qr-<?= $user['id'] ?>.png';
            link.href = canvas.toDataURL();
            link.click();
        }

        function copyText(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Copied to clipboard!');
            });
        }
    </script>
</body>
</html>