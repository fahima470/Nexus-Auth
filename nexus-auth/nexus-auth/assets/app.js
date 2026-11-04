// ============================================================
//  assets/app.js – Front-end validation & UI helpers
// ============================================================

// ── Dark / Light mode ─────────────────────────────────────────
(function initTheme() {
  const saved = localStorage.getItem('nexus_theme');
  if (saved === 'light') document.body.classList.add('light-mode');
})();

function toggleTheme() {
  const isLight = document.body.classList.toggle('light-mode');
  localStorage.setItem('nexus_theme', isLight ? 'light' : 'dark');
  // Sync with server-side preference
  fetch('/nexus-auth/api/theme.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ dark: isLight ? 0 : 1 })
  }).catch(() => {});
  updateThemeBtn();
}

function updateThemeBtn() {
  const btn = document.getElementById('theme-toggle');
  if (!btn) return;
  const isLight = document.body.classList.contains('light-mode');
  btn.textContent = isLight ? '🌙 Dark' : '☀️ Light';
}
document.addEventListener('DOMContentLoaded', updateThemeBtn);

// ── Password strength meter ────────────────────────────────────
function checkPasswordStrength(pw) {
  let score = 0;
  if (pw.length >= 8)  score++;
  if (pw.length >= 12) score++;
  if (/[A-Z]/.test(pw)) score++;
  if (/[0-9]/.test(pw)) score++;
  if (/[^A-Za-z0-9]/.test(pw)) score++;
  return score; // 0-5
}

function updateStrengthBar(inputId, barId, labelId) {
  const input = document.getElementById(inputId);
  const bar   = document.getElementById(barId);
  const label = document.getElementById(labelId);
  if (!input || !bar) return;

  input.addEventListener('input', () => {
    const score = checkPasswordStrength(input.value);
    const pct   = (score / 5) * 100;
    const colors = ['#ef4444','#f59e0b','#f59e0b','#10b981','#10b981'];
    const labels = ['Very weak','Weak','Fair','Strong','Very strong'];
    bar.style.width     = pct + '%';
    bar.style.background = colors[Math.max(0, score - 1)] || '#ef4444';
    if (label) label.textContent = input.value ? (labels[score - 1] || 'Very weak') : '';
  });
}

// ── Form validation ────────────────────────────────────────────
function validateRegisterForm() {
  const username = document.getElementById('username')?.value.trim();
  const email    = document.getElementById('email')?.value.trim();
  const password = document.getElementById('password')?.value;
  const confirm  = document.getElementById('confirm_password')?.value;
  const errors   = [];

  if (!username || username.length < 3) errors.push('Username must be at least 3 characters.');
  if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.push('Enter a valid email address.');
  if (!password || password.length < 8) errors.push('Password must be at least 8 characters.');
  if (password !== confirm) errors.push('Passwords do not match.');

  showErrors(errors);
  return errors.length === 0;
}

function validateLoginForm() {
  const email    = document.getElementById('email')?.value.trim();
  const password = document.getElementById('password')?.value;
  const errors   = [];
  if (!email) errors.push('Email is required.');
  if (!password) errors.push('Password is required.');
  showErrors(errors);
  return errors.length === 0;
}

function showErrors(errors) {
  let box = document.getElementById('js-errors');
  if (!box) {
    box = document.createElement('div');
    box.id = 'js-errors';
    box.className = 'alert alert-danger';
    const form = document.querySelector('form');
    if (form) form.prepend(box);
  }
  if (errors.length) {
    box.innerHTML = errors.map(e => `<div>• ${e}</div>`).join('');
    box.style.display = 'block';
  } else {
    box.style.display = 'none';
  }
}

// ── Payment simulation ─────────────────────────────────────────
function updateCardPreview() {
  const num  = document.getElementById('card_number');
  const name = document.getElementById('card_name');
  const exp  = document.getElementById('card_expiry');

  if (num) {
    num.addEventListener('input', () => {
      const raw = num.value.replace(/\D/g, '').slice(0, 16);
      num.value = raw.replace(/(.{4})/g, '$1 ').trim();
      const preview = document.getElementById('preview-number');
      if (preview) preview.textContent = raw.replace(/(.{4})/g, '$1 ').trim() || '•••• •••• •••• ••••';
    });
  }
  if (name) {
    name.addEventListener('input', () => {
      const p = document.getElementById('preview-name');
      if (p) p.textContent = name.value.toUpperCase() || 'CARDHOLDER NAME';
    });
  }
  if (exp) {
    exp.addEventListener('input', () => {
      const p = document.getElementById('preview-expiry');
      if (p) p.textContent = exp.value || 'MM/YY';
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  // Password strength on register/reset pages
  updateStrengthBar('password', 'strength-bar', 'strength-label');
  // Card preview on payment page
  updateCardPreview();
});

// ── Confirm dangerous actions ──────────────────────────────────
function confirmDelete() {
  return confirm('This will permanently delete your account and all data. Are you sure?');
}
