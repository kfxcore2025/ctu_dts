<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CTU DTS | Verify Account</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="../assets/css/login.css" />
  <style>
    .toast {
      position: fixed;
      left: 50%;
      bottom: 24px;
      transform: translateX(-50%) translateY(20px);
      background: #1A1A1A;
      color: #fff;
      padding: 12px 18px;
      border-radius: 10px;
      font-size: 13.5px;
      opacity: 0;
      pointer-events: none;
      transition: .3s;
      z-index: 999;
      max-width: 90%;
      text-align: center;
    }

    .toast.show {
      opacity: 1;
      transform: translateX(-50%) translateY(0);
    }

    .toast.error {
      background: #C0392B;
    }

    .verify-icon {
      width: 56px;
      height: 56px;
      margin: 0 auto 10px;
      border: 2px solid #E8C84A;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .verify-icon i {
      font-size: 26px;
      color: #5A1111;
    }

    .code-boxes {
      display: flex;
      gap: 8px;
      justify-content: center;
      margin: 18px 0 14px;
    }

    .code-boxes input {
      width: 44px;
      height: 50px;
      text-align: center;
      font-size: 22px;
      font-weight: 700;
      border: 1px solid #ddd;
      border-radius: 10px;
      outline: none;
      font-family: 'Poppins', sans-serif;
    }

    .code-boxes input:focus {
      border-color: #5A1111;
      box-shadow: 0 0 0 2px rgba(90, 17, 17, .12);
    }

    .resend-wrap {
      text-align: center;
      margin: 6px 0 16px;
      font-size: 13px;
      color: #555;
    }

    .resend-wrap button {
      background: none;
      border: none;
      color: #5A1111;
      font-weight: 700;
      cursor: pointer;
      font-size: 13px;
    }

    .resend-wrap button:disabled {
      color: #aaa;
      cursor: not-allowed;
    }

    .btn-back {
      display: block;
      text-align: center;
      margin-top: 12px;
      padding: 12px;
      border: 1px solid #eee;
      border-radius: 10px;
      color: #5A1111;
      font-weight: 600;
      font-size: 14px;
      text-decoration: none;
    }

    .btn-back:hover {
      background: #FFF8E8;
    }
  </style>
</head>

<body>
  <div class="corner corner-tl"></div>
  <div class="corner corner-br"></div>
  <div class="tagline">Track. Manage. Move Forward.</div>
  <div class="card">
    <div class="card-top"></div>
    <div class="card-top-gold"></div>
    <div class="brand">
      <div class="logos">
        <img src="../assets/img/logo.png" alt="CTU Logo" class="ctu-logo" />
        <img src="../assets/img/system-logo.jpg" alt="System Logo" class="system-logo" />
      </div>
      <div>
        <h1>CTU<span>Document<br />Tracking System</span></h1>
      </div>
    </div>
    <div class="divider"><span>CEBU TECHNOLOGICAL UNIVERSITY</span></div>

    <div class="verify-icon"><i class="bi bi-shield-lock-fill"></i></div>
    <h2>Verify Your Account</h2>
    <p class="sub">We sent a 6-digit verification code to<br /><b id="emailShow"></b><br />Enter it below to activate your account.</p>

    <form id="verifyForm">
      <!-- 6 BOXES - same as your screenshot -->
      <div class="code-boxes">
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
        <input type="text" inputmode="numeric" maxlength="1" class="code-box" />
      </div>

      <div class="resend-wrap">
        Didn't receive the code? <button type="button" id="resendBtn">Resend Code</button>
        <span id="resendTimer"></span>
      </div>

      <button type="submit" class="btn" id="verifyBtn"><i class="bi bi-check-circle-fill"></i> Verify &amp; Create Account</button>
      <a href="signup.html" class="btn-back">← Back to Sign Up</a>

      <div class="footer">
        &copy; 2026 Cebu Technological University — Daanbantayan Campus<br />
        Document Tracking System &bull; Web-Based
      </div>
    </form>
    <div class="footer-bottom-gold"></div>
    <div class="footer-bottom"></div>
  </div>
  <div class="toast" id="toast"></div>
  <script>
    const params = new URLSearchParams(window.location.search);
    const email = params.get('email') || localStorage.getItem('verify_email') || '';
    document.getElementById('emailShow').textContent = email || 'your Gmail';

    function showToast(msg, isError = false) {
      const t = document.getElementById('toast');
      t.textContent = msg;
      t.className = 'toast show' + (isError ? ' error' : '');
      setTimeout(() => {
        t.className = 'toast';
      }, 4000);
    }

    const boxes = document.querySelectorAll('.code-box');
    // Auto-move to next box, numbers only
    boxes.forEach((box, i) => {
      box.addEventListener('input', () => {
        box.value = box.value.replace(/[^0-9]/g, '').slice(0, 1);
        if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
      });
      box.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !box.value && i > 0) boxes[i - 1].focus();
      });
      // Paste full 6-digit code
      box.addEventListener('paste', (e) => {
        e.preventDefault();
        const text = (e.clipboardData.getData('text') || '').replace(/[^0-9]/g, '').slice(0, 6);
        text.split('').forEach((ch, j) => {
          if (boxes[j]) boxes[j].value = ch;
        });
        if (text.length) boxes[Math.min(text.length, 5)].focus();
      });
    });
    if (boxes[0]) boxes[0].focus();

    function getCode() {
      return Array.from(boxes).map(b => b.value).join('');
    }

    function resetVerifyBtn() {
      const btn = document.getElementById('verifyBtn');
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-check-circle-fill"></i> Verify & Create Account';
    }

    document.getElementById('verifyForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const code = getCode();
      const btn = document.getElementById('verifyBtn');
      if (!email) {
        showToast('Email is missing. Please sign up again.', true);
        return;
      }
      if (code.length !== 6) {
        showToast('Please enter the 6-digit code.', true);
        return;
      }

      btn.disabled = true;
      btn.innerHTML = 'Verifying...';

      const fd = new FormData();
      fd.append('email', email);
      fd.append('code', code);
      try {
        // FIXED: ../verify.php because verify.html is inside LoginForm/, verify.php is in ctu-dts/
        const res = await fetch('../verify.php', {
          method: 'POST',
          body: fd
        });
        if (res.status === 404) {
          showToast('verify.php not found. Check file location: ctu-dts/verify.php', true);
          resetVerifyBtn();
          return;
        }
        const text = await res.text();
        let data;
        try {
          data = JSON.parse(text);
        } catch {
          showToast('Server error. Please try again.', true);
          resetVerifyBtn();
          return;
        }
        showToast(data.message, !data.success);
        if (data.success) {
          btn.innerHTML = 'Verified! Redirecting...';
          localStorage.removeItem('verify_email');
          setTimeout(() => {
            window.location.href = 'login.html';
          }, 1200);
        } else {
          resetVerifyBtn();
        }
      } catch {
        showToast('Connection failed. Please check XAMPP.', true);
        resetVerifyBtn();
      }
    });

    // Resend - FIXED path also ../register.php
    let cooldown = 0;
    let timer = null;
    document.getElementById('resendBtn').addEventListener('click', async () => {
      if (cooldown > 0) return;
      const btn = document.getElementById('resendBtn');
      const label = document.getElementById('resendTimer');
      btn.disabled = true;
      btn.textContent = 'Sending...';
      const fd = new FormData();
      fd.append('email', email);
      fd.append('action', 'resend');
      try {
        const res = await fetch('../register.php', {
          method: 'POST',
          body: fd
        });
        const data = await res.json();
        showToast(data.message, !data.success);
        if (data.success) {
          cooldown = 30;
          label.textContent = ' (30s)';
          timer = setInterval(() => {
            cooldown--;
            label.textContent = cooldown > 0 ? ' (' + cooldown + 's)' : '';
            if (cooldown <= 0) {
              clearInterval(timer);
              btn.disabled = false;
              btn.textContent = 'Resend Code';
            }
          }, 1000);
        } else {
          btn.disabled = false;
          btn.textContent = 'Resend Code';
        }
      } catch {
        showToast('Connection failed.', true);
        btn.disabled = false;
        btn.textContent = 'Resend Code';
      }
    });
  </script>
</body>

</html>