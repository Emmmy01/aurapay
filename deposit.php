<?php
define('IN_APP', true);
require_once 'db.php';
$user = requireLogin();
$pageTitle = 'Deposit Money';
$db = getDB();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Deposit — Aura Campus</title>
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

        /* Deposit Card */
        .deposit-card {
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

        /* Amount Input */
        .amount-input {
            width: 100%;
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 16px;
            padding: 20px;
            font-size: 2rem;
            font-weight: 600;
            color: white;
            text-align: center;
            outline: none;
            margin-bottom: 20px;
        }

        .amount-input:focus {
            border-color: #0356ed;
        }

        .amount-input::placeholder {
            color: #333;
        }

        /* Preset Buttons */
        .preset-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 28px;
        }

        .preset-btn {
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            padding: 12px;
            border-radius: 14px;
            font-weight: 600;
            font-size: 0.85rem;
            color: white;
            cursor: pointer;
            transition: all 0.2s;
        }

        .preset-btn:hover {
            background: #0356ed;
            border-color: #0356ed;
        }

        /* Method Options */
        .method-option {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px;
            background: #0A0A0A;
            border: 1px solid #1A1A1A;
            border-radius: 16px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .method-option.selected {
            border-color: #0356ed;
            background: rgba(3,86,237,0.05);
        }

        .method-icon {
            width: 44px;
            height: 44px;
            background: #1A1A1A;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .method-details {
            flex: 1;
        }

        .method-name {
            font-weight: 500;
            margin-bottom: 2px;
        }

        .method-desc {
            font-size: 0.7rem;
            color: #666;
        }

        .method-check {
            color: #0356ed;
            font-size: 1.2rem;
            font-weight: 700;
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
            max-width: 380px;
            width: 90%;
            text-align: center;
        }

        .modal-icon {
            font-size: 3rem;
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

        .bank-details {
            background: #000000;
            border: 1px solid #1A1A1A;
            border-radius: 20px;
            padding: 20px;
            margin: 20px 0;
            text-align: left;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #1A1A1A;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            font-size: 0.7rem;
            color: #666;
            text-transform: uppercase;
        }

        .detail-value {
            font-weight: 500;
            font-size: 0.85rem;
            word-break: break-all;
            text-align: right;
        }

        .copy-btn {
            background: #0356ed;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 14px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 12px;
        }

        .close-btn {
            background: #1A1A1A;
            color: white;
            border: none;
            padding: 14px;
            border-radius: 14px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 10px;
        }

        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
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
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Simple Header -->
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

        <!-- Deposit Card -->
        <div class="deposit-card">
            <div class="card-title">Add Money</div>
            <div class="card-subtitle">Fund your wallet</div>

            <input type="number" id="amount" class="amount-input" placeholder="₦0.00" step="100" min="100">

            <div class="preset-grid">
                <button class="preset-btn" onclick="setAmount(1000)">₦1K</button>
                <button class="preset-btn" onclick="setAmount(5000)">₦5K</button>
                <button class="preset-btn" onclick="setAmount(10000)">₦10K</button>
                <button class="preset-btn" onclick="setAmount(25000)">₦25K</button>
            </div>

            <!-- Payment Methods -->
            <div class="method-option" data-method="virtual" onclick="selectMethod('virtual')">
                <div class="method-icon">🏦</div>
                <div class="method-details">
                    <div class="method-name">Bank Transfer</div>
                    <div class="method-desc">Virtual account</div>
                </div>
                <div class="method-check" id="virtualCheck">✓</div>
            </div>

            <div class="method-option" data-method="card" onclick="selectMethod('card')">
                <div class="method-icon">💳</div>
                <div class="method-details">
                    <div class="method-name">Card Payment</div>
                    <div class="method-desc">Debit/Credit card</div>
                </div>
                <div class="method-check" id="cardCheck" style="display: none;">✓</div>
            </div>

            <button class="submit-btn" onclick="initiateDeposit()" id="depositBtn">
                Continue
            </button>
        </div>
    </div>

    <!-- Bank Modal -->
    <div id="bankModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">🏦</div>
            <div class="modal-title">Transfer to Account</div>
            <div class="modal-text">Send the exact amount</div>
            
            <div class="bank-details">
                <div class="detail-row">
                    <span class="detail-label">Bank</span>
                    <span class="detail-value" id="bankName">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Account Number</span>
                    <span class="detail-value" id="accountNumber">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Account Name</span>
                    <span class="detail-value">Aura Campus</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Amount</span>
                    <span class="detail-value" id="modalAmount">-</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Reference</span>
                    <span class="detail-value" id="referenceRef">-</span>
                </div>
            </div>

            <button class="copy-btn" onclick="copyDetails()">Copy Details</button>
            <button class="close-btn" onclick="closeBankModal()">Close</button>
        </div>
    </div>

    <!-- Success Modal -->
    <div id="successModal" class="modal">
        <div class="modal-content">
            <div class="modal-icon">✓</div>
            <div class="modal-title">Success!</div>
            <div class="modal-text" id="successAmount"></div>
            <button class="copy-btn" onclick="goToDashboard()">Dashboard</button>
        </div>
    </div>

    <script>
        let selectedMethod = 'virtual';
        let currentReference = '';
        let statusInterval = null;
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

        function setAmount(amount) {
            document.getElementById('amount').value = amount;
        }

        function selectMethod(method) {
            selectedMethod = method;
            document.querySelectorAll('.method-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            document.querySelector(`[data-method="${method}"]`).classList.add('selected');
            
            document.getElementById('virtualCheck').style.display = 'none';
            document.getElementById('cardCheck').style.display = 'none';
            document.getElementById(`${method}Check`).style.display = 'block';
        }

        async function initiateDeposit() {
            const amount = parseFloat(document.getElementById('amount').value);
            
            if (!amount || amount < 100) {
                alert('Enter amount (min ₦100)');
                return;
            }
            
            const btn = document.getElementById('depositBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="loading-spinner"></span>';
            
            try {
                const response = await fetch('api/deposit.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        amount: amount,
                        method: selectedMethod
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    if (result.requires_action) {
                        currentReference = result.reference;
                        document.getElementById('bankName').textContent = result.bank_name;
                        document.getElementById('accountNumber').textContent = result.account_number;
                        document.getElementById('modalAmount').textContent = '₦' + amount.toLocaleString();
                        document.getElementById('referenceRef').textContent = result.reference;
                        document.getElementById('bankModal').style.display = 'flex';
                        startStatusCheck(result.reference, amount);
                    } else if (result.checkout_url) {
                        window.open(result.checkout_url, '_blank');
                        startStatusCheck(result.reference, amount);
                    }
                } else {
                    alert(result.message);
                }
            } catch (err) {
                alert('Network error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'Continue';
            }
        }

        function startStatusCheck(reference, amount) {
            if (statusInterval) clearInterval(statusInterval);
            
            statusInterval = setInterval(async () => {
                try {
                    const response = await fetch(`api/check-deposit-status.php?reference=${reference}`);
                    const result = await response.json();
                    
                    if (result.status === 'success') {
                        clearInterval(statusInterval);
                        closeBankModal();
                        document.getElementById('successAmount').innerHTML = `₦${amount.toLocaleString()} added`;
                        document.getElementById('successModal').style.display = 'flex';
                    } else if (result.status === 'failed') {
                        clearInterval(statusInterval);
                        alert('Payment failed');
                        closeBankModal();
                    }
                } catch (err) {
                    console.error(err);
                }
            }, 3000);
        }

        function closeBankModal() {
            document.getElementById('bankModal').style.display = 'none';
            if (statusInterval) clearInterval(statusInterval);
        }

        function copyDetails() {
            const bankName = document.getElementById('bankName').textContent;
            const accountNumber = document.getElementById('accountNumber').textContent;
            const amount = document.getElementById('modalAmount').textContent;
            const reference = document.getElementById('referenceRef').textContent;
            
            navigator.clipboard.writeText(`Bank: ${bankName}\nAccount: ${accountNumber}\nAmount: ${amount}\nReference: ${reference}`);
            alert('Copied!');
        }

        function goToDashboard() {
            window.location.href = 'dashboard.php';
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                if (statusInterval) clearInterval(statusInterval);
            }
        }

        selectMethod('virtual');
    </script>
</body>
</html>