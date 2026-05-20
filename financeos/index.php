<?php
// ================================================
//  index.php  —  LOGIN PAGE (start here)
// ================================================
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
startSession();
if (isLoggedIn()) { header('Location: ' . BASE_URL . '/dashboard.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FinanceOS — Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Syne:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/app.css">
</head>
<body class="auth-body">

<div class="auth-screen">
  <div class="auth-glow"></div>

  <div class="auth-card">
    <div class="auth-logo">Finance<span>OS</span></div>
    <p class="auth-sub">Your intelligent personal finance tracker</p>

    <!-- STEP 1: Email -->
    <div id="emailStep">
      <label class="auth-label">Gmail Address</label>
      <input class="auth-input" type="email" id="emailInput"
             placeholder="you@gmail.com" autocomplete="email">
      <div id="emailError" class="form-error" style="display:none"></div>
      <button class="auth-btn" id="sendBtn" onclick="sendOTP()">
        Continue with Gmail →
      </button>
      <p class="auth-note">🔒 A one-time password will be generated for you</p>
    </div>

    <!-- STEP 2: OTP -->
    <div id="otpStep" style="display:none">
      <p class="auth-sent">Code sent to <strong id="sentLabel"></strong></p>
      <label class="auth-label">Enter 6-Digit Code</label>
      <div class="otp-boxes">
        <input class="otp-box" id="o1" maxlength="1" inputmode="numeric">
        <input class="otp-box" id="o2" maxlength="1" inputmode="numeric">
        <input class="otp-box" id="o3" maxlength="1" inputmode="numeric">
        <input class="otp-box" id="o4" maxlength="1" inputmode="numeric">
        <input class="otp-box" id="o5" maxlength="1" inputmode="numeric">
        <input class="otp-box" id="o6" maxlength="1" inputmode="numeric">
      </div>
      <div id="otpError" class="form-error" style="display:none"></div>
      <!-- Demo hint — remove in production -->
      <div class="otp-demo-box">
        💡 <strong>Demo mode:</strong> Your OTP is
        <span id="demoCode" style="color:var(--accent);font-weight:700"></span>
      </div>
      <button class="auth-btn" id="verifyBtn" onclick="verifyOTP()">
        Verify &amp; Sign In
      </button>
      <button class="auth-btn secondary" onclick="backStep()">
        ← Change email
      </button>
    </div>
  </div>
</div>

<script>
const API_URL = '<?= BASE_URL ?>/api.php';
let currentEmail = '';

// ---- SEND OTP ----
async function sendOTP() {
  const email = document.getElementById('emailInput').value.trim();
  const errEl = document.getElementById('emailError');
  errEl.style.display = 'none';

  if (!email || !email.includes('@')) {
    errEl.textContent = 'Please enter a valid email address.';
    errEl.style.display = 'block'; return;
  }

  const btn = document.getElementById('sendBtn');
  btn.textContent = 'Sending…'; btn.disabled = true;

  try {
    const fd = new FormData();
    fd.append('action', 'send_otp');
    fd.append('email',  email);
    const r = await fetch(API_URL, { method:'POST', body:fd });
    const d = await r.json();

    if (d.success) {
      currentEmail = email;
      document.getElementById('sentLabel').textContent = email;
      document.getElementById('demoCode').textContent  = d.otp;
      document.getElementById('emailStep').style.display = 'none';
      document.getElementById('otpStep').style.display   = 'block';
      document.getElementById('o1').focus();
    } else {
      errEl.textContent = d.message || 'Could not send OTP.';
      errEl.style.display = 'block';
    }
  } catch(e) {
    errEl.textContent = 'Server error — is XAMPP running and the DB imported?';
    errEl.style.display = 'block';
  }
  btn.textContent = 'Continue with Gmail →'; btn.disabled = false;
}

// ---- VERIFY OTP ----
async function verifyOTP() {
  const code = ['o1','o2','o3','o4','o5','o6']
               .map(id => document.getElementById(id).value).join('');
  const errEl = document.getElementById('otpError');
  errEl.style.display = 'none';

  if (code.length < 6) {
    errEl.textContent = 'Please enter all 6 digits.';
    errEl.style.display = 'block'; return;
  }

  const btn = document.getElementById('verifyBtn');
  btn.textContent = 'Verifying…'; btn.disabled = true;

  try {
    const fd = new FormData();
    fd.append('action', 'verify_otp');
    fd.append('email',  currentEmail);
    fd.append('code',   code);
    const r = await fetch(API_URL, { method:'POST', body:fd });
    const d = await r.json();

    if (d.success) {
      window.location.href = '<?= BASE_URL ?>/dashboard.php';
    } else {
      errEl.textContent = d.message || 'Wrong OTP. Try again.';
      errEl.style.display = 'block';
      btn.textContent = 'Verify & Sign In'; btn.disabled = false;
    }
  } catch(e) {
    errEl.textContent = 'Server error.';
    errEl.style.display = 'block';
    btn.textContent = 'Verify & Sign In'; btn.disabled = false;
  }
}

function backStep() {
  document.getElementById('emailStep').style.display = 'block';
  document.getElementById('otpStep').style.display   = 'none';
  ['o1','o2','o3','o4','o5','o6'].forEach(id => document.getElementById(id).value = '');
}

// ---- OTP BOX KEYBOARD NAV ----
document.addEventListener('DOMContentLoaded', () => {
  const boxes = document.querySelectorAll('.otp-box');
  boxes.forEach((box, i) => {
    box.addEventListener('input', () => {
      box.value = box.value.replace(/\D/g,'');
      if (box.value && i < boxes.length - 1) boxes[i+1].focus();
      if (i === boxes.length - 1 && box.value) verifyOTP();
    });
    box.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !box.value && i > 0) boxes[i-1].focus();
    });
  });
  document.getElementById('emailInput')
    .addEventListener('keydown', e => { if (e.key === 'Enter') sendOTP(); });
});
</script>
</body>
</html>
