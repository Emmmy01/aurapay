// =====================================================
//  Aura Campus — Frontend JS
// =====================================================

// ── Toast Notifications ───────────────────────────────
function showToast(message, type = 'info', duration = 3500) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }

  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const toast = document.createElement('div');
  toast.className = `toast ${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || 'ℹ️'}</span>
    <span class="toast-text">${message}</span>
  `;

  container.appendChild(toast);
  setTimeout(() => {
    toast.style.animation = 'slideUp 0.3s ease reverse forwards';
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ── Amount Presets ────────────────────────────────────
document.querySelectorAll('.preset-pill').forEach(pill => {
  pill.addEventListener('click', () => {
    document.querySelectorAll('.preset-pill').forEach(p => p.classList.remove('active'));
    pill.classList.add('active');
    const target = document.getElementById(pill.dataset.target || 'amount');
    if (target) {
      target.value = pill.dataset.value;
      target.dispatchEvent(new Event('input'));
    }
  });
});

// ── Balance Toggle ────────────────────────────────────
const balanceEl = document.querySelector('.wallet-balance');
const eyeBtn = document.getElementById('eye-toggle');
if (eyeBtn && balanceEl) {
  let hidden = false;
  eyeBtn.addEventListener('click', () => {
    hidden = !hidden;
    balanceEl.classList.toggle('blurred', hidden);
    eyeBtn.textContent = hidden ? '🙈' : '👁️';
  });
}

// ── Mode Toggle (Student / Vendor) ───────────────────
document.querySelectorAll('.mode-toggle-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.mode-toggle-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const mode = btn.dataset.mode;
    document.querySelectorAll('[data-mode-content]').forEach(el => {
      el.classList.toggle('hidden', el.dataset.modeContent !== mode);
    });
    if (mode === 'vendor') {
      window.location.href = 'vendor.php';
    } else {
      window.location.href = 'dashboard.php';
    }
  });
});

// ── Loading Button Helper ─────────────────────────────
function setLoading(btn, loading, text = '') {
  if (loading) {
    btn.dataset.originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = `<span class="spinner"></span> Processing...`;
  } else {
    btn.disabled = false;
    btn.innerHTML = text || btn.dataset.originalText;
  }
}

// ── Split Bill Calculator ─────────────────────────────
function initSplitCalculator() {
  const totalInput = document.getElementById('split-total');
  const countInput = document.getElementById('split-count');
  const previewContainer = document.getElementById('split-preview');

  function recalculate() {
    const total = parseFloat(totalInput?.value) || 0;
    const count = parseInt(countInput?.value) || 2;
    if (total <= 0 || count < 2) return;

    const perPerson = Math.ceil(total / count * 100) / 100;
    const remainder = total - perPerson * (count - 1);

    let html = '';
    const names = window.splitNames || [];

    for (let i = 0; i < count; i++) {
      const amount = i === 0 ? remainder.toFixed(2) : perPerson.toFixed(2);
      const isYou = i === 0;
      html += `
        <div class="split-participant ${isYou ? 'split-you' : ''}">
          <div class="avatar" style="background:${getColor(i)}">${getInitial(names[i] || (isYou ? 'You' : `Person ${i+1}`))}</div>
          <div>
            <div class="fw-600" style="font-size:0.9rem">${names[i] || (isYou ? 'You' : `Friend ${i}`)}</div>
            <div class="text-muted text-sm">${isYou ? 'Initiating payment' : 'Owes you'}</div>
          </div>
          <div class="split-amount">₦${parseFloat(amount).toLocaleString('en-NG', {minimumFractionDigits:2})}</div>
        </div>
      `;
    }

    if (previewContainer) previewContainer.innerHTML = html;
  }

  totalInput?.addEventListener('input', recalculate);
  countInput?.addEventListener('change', recalculate);
}

function getColor(i) {
  const colors = ['#7B6EF6','#FF6584','#43E97B','#4FACFE','#FFB930','#FF6B6B'];
  return colors[i % colors.length];
}

function getInitial(name) {
  return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
}

// ── Pay Form Submission ───────────────────────────────
function initPayForm() {
  const form = document.getElementById('pay-form');
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('[type=submit]');
    setLoading(btn, true);

    const data = {
      amount: document.getElementById('amount').value,
      vendor: document.getElementById('vendor').value,
      email: document.getElementById('email')?.value || '',
      category: document.getElementById('category')?.value || 'other',
      description: document.getElementById('description')?.value || ''
    };

    try {
      const resp = await fetch('api/pay.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
      });
      const result = await resp.json();

      if (result.success && result.checkout_url) {
        showToast('Redirecting to payment...', 'info');
        setTimeout(() => { window.location.href = result.checkout_url; }, 800);
      } else if (result.success) {
        window.location.href = 'verify.php?status=success&ref=' + result.reference;
      } else {
        showToast(result.message || 'Payment failed. Try again.', 'error');
        setLoading(btn, false);
      }
    } catch (err) {
      showToast('Network error. Check connection.', 'error');
      setLoading(btn, false);
    }
  });
}

// ── Request Payment ───────────────────────────────────
async function payRequest(requestId, btn) {
  if (!confirm('Pay this request?')) return;
  setLoading(btn, true);

  try {
    const resp = await fetch('api/pay_request.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ request_id: requestId })
    });
    const result = await resp.json();

    if (result.success) {
      showToast('Payment sent! 🎉', 'success');
      setTimeout(() => location.reload(), 1200);
    } else {
      showToast(result.message || 'Failed', 'error');
      setLoading(btn, false);
    }
  } catch (err) {
    showToast('Network error', 'error');
    setLoading(btn, false);
  }
}

// ── Animate numbers on load ───────────────────────────
function animateBalance(el) {
  if (!el) return;
  const raw = el.dataset.value;
  if (!raw) return;
  const target = parseFloat(raw);
  const duration = 1000;
  const start = performance.now();

  function step(now) {
    const progress = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    const value = target * eased;
    el.textContent = '₦' + value.toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (progress < 1) requestAnimationFrame(step);
  }

  requestAnimationFrame(step);
}

// ── Init ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initSplitCalculator();
  initPayForm();
  animateBalance(document.querySelector('.wallet-balance[data-value]'));

  // Stagger card entrance
  document.querySelectorAll('.card, .wallet-card, .stat-card').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(16px)';
    el.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
    setTimeout(() => {
      el.style.opacity = '1';
      el.style.transform = 'translateY(0)';
    }, 80 + i * 60);
  });
});