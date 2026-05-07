<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'Send Money';
$db = getDB();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Send Money — Aura Campus</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✦</text></svg>">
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
            padding: 20px;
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

        .balance-section {
            text-align: right;
        }

        .balance-label {
            font-size: 0.7rem;
            color: #666;
            letter-spacing: 0.5px;
        }

        .balance-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .balance-amount {
            font-size: 1.3rem;
            font-weight: 600;
            color: #0356ed;
        }

        .toggle-eye {
            background: #1A1A1A;
            border: none;
            padding: 6px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Send Card */
        .send-card {
            background: #0A0A0A;
            border-radius: 24px;
            padding: 28px;
            border: 1px solid #1A1A1A;
        }

        .card-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .card-subtitle {
            font-size: 0.75rem;
            color: #666;
            margin-bottom: 28px;
        }

        /* Form */
        .form-group {
            margin-bottom: 20px;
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

        .amount-input {
            font-size: 1.8rem;
            font-weight: 600;
            text-align: center;
            padding: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        select.form-input {
            cursor: pointer;
        }

        /* Verify Button */
        .verify-btn {
            width: 100%;
            background: #1A1A1A;
            border: 1px solid #1A1A1A;
            padding: 14px;
            border-radius: 14px;
            color: white;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 12px;
        }

        .verify-btn:hover {
            background: #0356ed;
            border-color: #0356ed;
        }

        .verify-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Account Name Display */
        .account-name-display {
            background: rgba(3,86,237,0.1);
            border: 1px solid #0356ed;
            border-radius: 14px;
            padding: 12px 16px;
            color: #0356ed;
            font-weight: 500;
            font-size: 0.9rem;
            display: none;
            align-items: center;
            gap: 8px;
            margin-bottom: 20px;
        }

        /* Submit Button */
        .submit-btn {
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
            margin-top: 8px;
        }

        .submit-btn:active {
            transform: scale(0.98);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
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
            padding: 32px 24px;
            max-width: 340px;
            width: 90%;
            text-align: center;
        }

        .modal-icon {
            font-size: 3.5rem;
            margin-bottom: 16px;
        }

        .modal-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .modal-text {
            color: #666;
            font-size: 0.85rem;
            margin-bottom: 24px;
        }

        .modal-btn {
            background: #0356ed;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 14px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
        }

        .footer-note {
            text-align: center;
            font-size: 0.7rem;
            color: #444;
            margin-top: 16px;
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
            <div class="balance-section">
                <div class="balance-label">Balance</div>
                <div class="balance-row">
                    <span class="balance-amount" id="balanceDisplay">₦<?= number_format($user['wallet_balance'], 2) ?></span>
                    <button class="toggle-eye" onclick="toggleBalance()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Send Card -->
        <div class="send-card">
            <div class="card-title">Send Money</div>
            <div class="card-subtitle">Transfer to any bank account</div>

            <!-- Amount -->
            <div class="form-group">
                <label class="form-label">Amount (₦)</label>
                <input type="number" id="amount" class="form-input amount-input" placeholder="0.00" min="100" step="100">
            </div>

            <!-- Bank & Account -->
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Bank</label>
                    <select id="bank_code" class="form-input">
                        <option value="">Select Bank</option>
                        <option value="000001">Sterling Bank</option>
                        <option value="000002">Keystone Bank</option>
                        <option value="000003">FCMB</option>
                        <option value="000004">UBA</option>
                        <option value="000005">Diamond Bank</option>
                        <option value="000006">JAIZ Bank</option>
                        <option value="000007">Fidelity Bank</option>
                        <option value="000008">Polaris Bank</option>
                        <option value="000009">Citi Bank</option>
                        <option value="000010">Ecobank</option>
                        <option value="000011">Zenith Bank</option>
                        <option value="000012">Access Bank</option>
                        <option value="000013">GTBank</option>
                        <option value="000014">Access Bank (Diamond)</option>
                        <option value="000015">Unity Bank</option>
                        <option value="000016">Union Bank</option>
                        <option value="000017">Stanbic IBTC</option>
                        <option value="000018">Standard Chartered</option>
                        <option value="000019">Heritage Bank</option>
                        <option value="000020">Providus Bank</option>
                        <option value="000021">Wema Bank</option>
                        <option value="000022">Globus Bank</option>
                        <option value="000023">First Bank</option>
                        <option value="000024">Coronation Merchant Bank</option>
                        <option value="000025">Titan Bank</option>
                        <option value="000026">TAJ Bank</option>
                        <option value="000027">Lotus Bank</option>
                        <option value="000028">Kuda Bank</option>
                        <option value="000029">Moniepoint</option>
                        <option value="000030">Opay</option>
                        <option value="000031">PalmPay</option>
                        <option value="000032">PiggyVest</option>
                        <option value="000033">Carbon</option>
                        <option value="090110">VFD Microfinance Bank</option>
                        <option value="090267">Kuda MFB</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Account Number</label>
                    <input type="text" id="account_number" class="form-input" placeholder="0123456789" maxlength="10">
                </div>
            </div>

            <!-- Verify Button -->
            <button class="verify-btn" onclick="verifyAccount()" id="verifyBtn">
                Verify Account
            </button>

            <!-- Account Name Display -->
            <div class="account-name-display" id="accountNameDisplay">
                <span>✓</span>
                <span id="accountNameText"></span>
            </div>

            <!-- Narration -->
            <div class="form-group">
                <label class="form-label">Reference (optional)</label>
                <input type="text" id="narration" class="form-input" placeholder="e.g. Rent, School fees...">
            </div>

            <!-- Submit Button -->
            <button class="submit-btn" onclick="sendMoney()" id="sendBtn">
                Send Money
            </button>

            <div class="footer-note">Instant transfer via Payaza</div>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">✓</div>
            <div class="modal-title">Transfer Successful!</div>
            <div class="modal-text" id="successMsg"></div>
            <button class="modal-btn" onclick="goToDashboard()">Done</button>
        </div>
    </div>

    <script>
        let verifiedAccountName = '';
        let balanceVisible = true;
        let originalBalance = '₦<?= number_format($user['wallet_balance'], 2) ?>';

        function toggleBalance() {
            const balanceEl = document.getElementById('balanceDisplay');
            balanceVisible = !balanceVisible;
            
            if (balanceVisible) {
                balanceEl.innerHTML = originalBalance;
            } else {
                originalBalance = balanceEl.innerHTML;
                balanceEl.innerHTML = '₦••••••';
            }
        }

        async function verifyAccount() {
            const bankCode = document.getElementById('bank_code').value;
            const accountNumber = document.getElementById('account_number').value;

            if (!bankCode) {
                alert('Please select a bank');
                return;
            }
            if (accountNumber.length !== 10) {
                alert('Account number must be 10 digits');
                return;
            }

            const btn = document.getElementById('verifyBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<span class="loading-spinner"></span> Verifying...';
            btn.disabled = true;

            try {
                const response = await fetch('api/verify-account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ 
                        bank_code: bankCode, 
                        account_number: accountNumber 
                    })
                });
                const data = await response.json();

                if (data.success) {
                    verifiedAccountName = data.account_name;
                    document.getElementById('accountNameText').textContent = data.account_name;
                    document.getElementById('accountNameDisplay').style.display = 'flex';
                    btn.innerHTML = '✓ Verified';
                    btn.style.background = '#0356ed';
                    btn.style.borderColor = '#0356ed';
                } else {
                    alert('Could not verify: ' + data.message);
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
            } catch (err) {
                alert('Network error. Please try again.');
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        async function sendMoney() {
            const amount = parseFloat(document.getElementById('amount').value);
            const bankCode = document.getElementById('bank_code').value;
            const accountNumber = document.getElementById('account_number').value;
            const narration = document.getElementById('narration').value;

            if (!amount || amount < 100) {
                alert('Minimum transfer is ₦100');
                return;
            }
            if (amount > <?= $user['wallet_balance'] ?>) {
                alert('Insufficient balance');
                return;
            }
            if (!bankCode) {
                alert('Please select a bank');
                return;
            }
            if (accountNumber.length !== 10) {
                alert('Invalid account number');
                return;
            }
            if (!verifiedAccountName) {
                alert('Please verify the account name first');
                return;
            }

            if (!confirm(`Send ₦${amount.toLocaleString()} to ${verifiedAccountName}?`)) return;

            const btn = document.getElementById('sendBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span> Processing...';

            try {
                const response = await fetch('api/withdraw.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        amount: amount,
                        bank_code: bankCode,
                        account_number: accountNumber,
                        account_name: verifiedAccountName,
                        narration: narration
                    })
                });
                const data = await response.json();

                if (data.success) {
                    document.getElementById('successMsg').textContent = `₦${amount.toLocaleString()} sent to ${verifiedAccountName}`;
                    document.getElementById('successModal').style.display = 'flex';
                } else {
                    alert('Transfer failed: ' + data.message);
                }
            } catch (err) {
                alert('Network error. Please try again.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Send Money';
            }
        }

        function goToDashboard() {
            window.location.href = 'dashboard.php';
        }

        // Reset verification when bank or account changes
        function resetVerify() {
            verifiedAccountName = '';
            document.getElementById('accountNameDisplay').style.display = 'none';
            const btn = document.getElementById('verifyBtn');
            btn.innerHTML = 'Verify Account';
            btn.disabled = false;
            btn.style.background = '#1A1A1A';
            btn.style.borderColor = '#1A1A1A';
        }

        document.getElementById('bank_code').addEventListener('change', resetVerify);
        document.getElementById('account_number').addEventListener('input', resetVerify);

        // Close modal on outside click
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>