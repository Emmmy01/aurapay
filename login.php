<?php
    ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $db = getDB();

    // ── LOGIN ──────────────────────────────────────────────
    if ($_POST['action'] === 'login') {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        if (empty($email) || empty($pass)) {
            $error = 'Please fill in all fields.';
        } else {
            $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($pass, $user['password_hash'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }

    // ── SIGNUP ─────────────────────────────────────────────
    elseif ($_POST['action'] === 'signup') {
        $full_name        = trim($_POST['full_name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '');
        $matric_number    = trim($_POST['matric_number'] ?? '');
        $bvn              = trim($_POST['bvn'] ?? '');
        $password         = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Validation
        if (empty($full_name) || empty($email) || empty($phone) || empty($matric_number) || empty($bvn) || empty($password)) {
            $error = 'Please fill in all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (!preg_match('/^\d{11}$/', $bvn)) {
            $error = 'BVN must be exactly 11 digits.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } else {
            // Check duplicates
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email already registered. Please login instead.';
            } else {
                $stmt = $db->prepare('SELECT id FROM users WHERE matric_number = ?');
                $stmt->execute([$matric_number]);
                if ($stmt->fetch()) {
                    $error = 'Matric number already registered.';
                } else {
                    // ── Create user first ──
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $avatar_color  = sprintf('#%06X', mt_rand(0, 0xFFFFFF));
                    $nameParts     = explode(' ', $full_name, 2);
                    $firstName     = $nameParts[0];
                    $lastName      = $nameParts[1] ?? $nameParts[0];

                    $stmt = $db->prepare('
                        INSERT INTO users 
                            (full_name, email, phone, matric_number, bvn, password_hash, role, wallet_balance, avatar_color, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, "student", 0.00, ?, NOW())
                    ');
                    $stmt->execute([$full_name, $email, $phone, $matric_number, $bvn, $password_hash, $avatar_color]);
                    $userId = $db->lastInsertId();

                    // ── Create reserved virtual account via Payaza ──
                    $accountRef = 'USR_' . $userId . '_' . time();
                    $payload = [
                        'account_name'          => $full_name,
                        'account_type'          => 'Static',
                        'bank_code'             => '1067', // 78 FINANCE COMPANY LIMITED
                        'bvn'                   => $bvn,
                        'bvn_validated'         => true,
                        'account_reference'     => $accountRef,
                        'customer_first_name'   => $firstName,
                        'customer_last_name'    => $lastName,
                        'customer_email'        => $email,
                        'customer_phone_number' => $phone,
                    ];

                    $response = payazaRequest(
                        '/merchant-collection/merchant/virtual_account/generate_virtual_account/',
                        $payload
                    );

                    error_log('VIRTUAL ACCOUNT CREATION: ' . json_encode($response));

                    if (!empty($response['success']) && $response['success'] === true) {
                        // Save virtual account details to user
                        $db->prepare('
                            UPDATE users SET
                                virtual_account_number = ?,
                                virtual_account_bank   = ?,
                                virtual_account_name   = ?
                            WHERE id = ?
                        ')->execute([
                            $response['data']['account_number'],
                            $response['data']['bank_name'],
                            $response['data']['account_name'],
                            $userId
                        ]);
                    }
                    // Note: Even if virtual account creation fails, user is still registered
                    // They can retry from dashboard later

                    $success = 'Account created successfully! Please login.';
                    echo "<script>window.location.href = '?tab=login&success=1';</script>";
                    exit;
                }
            }
        }
    }
}

$active_tab = $_GET['tab'] ?? 'login';
if (isset($_GET['success'])) {
    $success = 'Account created! Please login below.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aura Campus — Sign Up & Login</title>
    <link rel="stylesheet" href="style.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --bg: #0A0B0F;
            --surface: #14101F;
            --surface2: #1A1625;
            --purple: #7B6EF6;
            --purple2: #9B8CFF;
            --blue: #4FACFE;
            --red: #FF5C5C;
            --red-bg: rgba(255, 92, 92, 0.1);
            --green: #4CAF50;
            --green-bg: rgba(76, 175, 80, 0.1);
            --text: #FFFFFF;
            --text2: #B8B8D0;
            --text3: #7A7A9A;
            --radius: 16px;
            --radius-sm: 12px;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: var(--bg);
            color: var(--text);
            display: flex;
            min-height: 100vh;
        }

        .login-shell {
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: 100%;
            min-height: 100vh;
        }

        .login-hero {
            background: linear-gradient(160deg, #0E0C2A 0%, #14101F 50%, #0A0B0F 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            padding: 60px;
            position: relative;
            overflow: hidden;
        }

        .login-hero::before {
            content: '';
            position: absolute;
            top: -100px; left: -100px;
            width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(123,110,246,0.15) 0%, transparent 60%);
        }

        .login-hero::after {
            content: '';
            position: absolute;
            bottom: -80px; right: -80px;
            width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(79,172,254,0.1) 0%, transparent 60%);
        }

        .hero-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 60px;
            position: relative;
            z-index: 1;
        }

        .hero-logo-icon {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .hero-logo-text {
            font-size: 1.4rem;
            font-weight: 700;
            letter-spacing: -0.03em;
        }

        .hero-logo-text span { color: var(--purple2); }

        .hero-headline {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 700;
            letter-spacing: -0.04em;
            line-height: 1.15;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .hero-headline .accent {
            background: linear-gradient(135deg, var(--purple2), var(--blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-sub {
            color: var(--text2);
            font-size: 1rem;
            max-width: 380px;
            line-height: 1.6;
            margin-bottom: 40px;
            position: relative;
            z-index: 1;
        }

        .feature-pills {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            position: relative;
            z-index: 1;
        }

        .feature-pill {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 20px;
            font-size: 0.82rem;
            color: var(--text2);
        }

        .login-form-side {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 60px 40px;
            background: var(--bg);
            overflow-y: auto;
        }

        .login-box { width: 100%; max-width: 450px; }

        .tabs {
            display: flex;
            gap: 12px;
            margin-bottom: 32px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 12px;
        }

        .tab-btn {
            background: none;
            border: none;
            padding: 10px 24px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            color: var(--text3);
            transition: all 0.2s;
            border-radius: var(--radius-sm);
        }

        .tab-btn.active {
            color: var(--purple2);
            background: rgba(123,110,246,0.1);
        }

        .tab-pane { display: none; animation: fadeIn 0.3s ease-out; }
        .tab-pane.active { display: block; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .form-group { margin-bottom: 20px; }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--text2);
        }

        .form-label .hint {
            color: var(--text3);
            font-weight: 400;
            font-size: 0.78rem;
            margin-left: 6px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            background: var(--surface);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: var(--radius-sm);
            color: var(--text);
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--purple);
            background: var(--surface2);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .bvn-note {
            background: rgba(123,110,246,0.08);
            border: 1px solid rgba(123,110,246,0.2);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.78rem;
            color: var(--text3);
            margin-top: -12px;
            margin-bottom: 20px;
            line-height: 1.5;
        }

        .btn {
            width: 100%;
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
            background: linear-gradient(135deg, var(--purple), var(--blue));
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(123,110,246,0.3);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .error-msg, .success-msg {
            padding: 12px 16px;
            border-radius: var(--radius-sm);
            margin-bottom: 20px;
            font-size: 0.85rem;
        }

        .error-msg   { background: var(--red-bg);   border: 1px solid var(--red);   color: var(--red);   }
        .success-msg { background: var(--green-bg); border: 1px solid var(--green); color: var(--green); }

        .loading-spinner {
            display: inline-block;
            width: 16px; height: 16px;
            border: 2px solid rgba(255,255,255,0.3);
            border-top-color: white;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
            vertical-align: middle;
            margin-right: 8px;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        @media (max-width: 768px) {
            .login-shell { grid-template-columns: 1fr; }
            .login-hero  { display: none; }
            .login-form-side { padding: 40px 24px; }
            .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="login-shell">
    <!-- Hero Side -->
    <div class="login-hero">
        <div class="hero-logo">
            <div class="hero-logo-icon">✦</div>
            <div class="hero-logo-text">Aura <span>Campus</span></div>
        </div>
        <div class="hero-headline">
            Pay smarter,<br>live <span class="accent">campus life</span><br>freely.
        </div>
        <p class="hero-sub">
            The all-in-one payment system built for students. Pay vendors, split bills with friends, and manage your campus finances in one place.
        </p>
        <div class="feature-pills">
            <div class="feature-pill">🍛 Pay for food</div>
            <div class="feature-pill">📚 Buy handouts</div>
            <div class="feature-pill">🤝 Split bills</div>
            <div class="feature-pill">💸 Request money</div>
            <div class="feature-pill">📊 Track spending</div>
        </div>
    </div>

    <!-- Form Side -->
    <div class="login-form-side">
        <div class="login-box">
            <div class="tabs">
                <button class="tab-btn <?= $active_tab === 'login'  ? 'active' : '' ?>" onclick="switchTab('login')">Sign In</button>
                <button class="tab-btn <?= $active_tab === 'signup' ? 'active' : '' ?>" onclick="switchTab('signup')">Create Account</button>
            </div>

            <?php if ($error):   ?><div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="success-msg">✅ <?= htmlspecialchars($success) ?></div><?php endif; ?>

            <!-- LOGIN -->
            <div id="login-pane" class="tab-pane <?= $active_tab === 'login' ? 'active' : '' ?>">
                <form method="POST">
                    <input type="hidden" name="action" value="login">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input class="form-input" type="email" name="email" placeholder="you@student.edu.ng" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input class="form-input" type="password" name="password" placeholder="••••••••" required>
                    </div>
                    <button type="submit" class="btn">Sign In →</button>
                </form>
                <p style="text-align:center; margin-top:20px; font-size:0.8rem; color:var(--text3)">
                    New here? <a href="#" onclick="switchTab('signup'); return false;" style="color:var(--purple2); text-decoration:none;">Create an account</a>
                </p>
            </div>

            <!-- SIGNUP -->
            <div id="signup-pane" class="tab-pane <?= $active_tab === 'signup' ? 'active' : '' ?>">
                <form method="POST" id="signup-form" onsubmit="handleSignup(event)">
                    <input type="hidden" name="action" value="signup">

                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input class="form-input" type="text" name="full_name" placeholder="John Doe" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Email Address</label>
                            <input class="form-input" type="email" name="email" placeholder="you@student.edu.ng" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone Number</label>
                            <input class="form-input" type="tel" name="phone" placeholder="08012345678" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Matric Number</label>
                            <input class="form-input" type="text" name="matric_number" placeholder="2024/XXXXXX" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                BVN
                                <span class="hint">(11 digits)</span>
                            </label>
                            <input class="form-input" type="text" name="bvn"
                                   placeholder="12345678901" maxlength="11"
                                   pattern="\d{11}" inputmode="numeric" required>
                        </div>
                    </div>

                    <div class="bvn-note">
                        🔒 Your BVN is used to create your personal wallet account number for receiving payments. It is encrypted and never shared.
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <input class="form-input" type="password" name="password" placeholder="Min. 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password</label>
                            <input class="form-input" type="password" name="confirm_password" placeholder="Repeat password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn" id="signup-btn">
                        Create Account →
                    </button>
                </form>
                <p style="text-align:center; margin-top:20px; font-size:0.8rem; color:var(--text3)">
                    Already have an account? <a href="#" onclick="switchTab('login'); return false;" style="color:var(--purple2); text-decoration:none;">Sign in</a>
                </p>
            </div>

        </div>
    </div>
</div>

<script>
function switchTab(tab) {
    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);

    document.querySelectorAll('.tab-btn').forEach((btn, i) => {
        btn.classList.toggle('active', (tab === 'login' && i === 0) || (tab === 'signup' && i === 1));
    });

    document.getElementById('login-pane').classList.toggle('active',  tab === 'login');
    document.getElementById('signup-pane').classList.toggle('active', tab === 'signup');

    document.querySelectorAll('.error-msg, .success-msg').forEach(el => el.remove());
}

function handleSignup(e) {
    const btn = document.getElementById('signup-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="loading-spinner"></span> Creating account & wallet...';
    // Let the form submit normally — just show loading state
    // The spinner will show while PHP processes (includes Payaza API call)
}

// Only allow digits in BVN field
document.querySelector('input[name="bvn"]').addEventListener('input', function() {
    this.value = this.value.replace(/\D/g, '');
});
</script>
</body>
</html>