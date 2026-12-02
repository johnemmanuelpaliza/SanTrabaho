<?php
session_start();
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Jobseeker.php';
require_once __DIR__ . '/../models/Otp.php';
require_once __DIR__ . '/../classes/Mail.php';
require_once __DIR__ . '/../includes/auth.php';

// Guard — babalik sa register kung walang active OTP session
if (empty($_SESSION['otp_user_id'])) {
    header('Location: register.php');
    exit;
}

$error = null;

$fromLogin = false;
if (!empty($_SESSION['login_unverified'])) {
    $fromLogin = true;
    unset($_SESSION['login_unverified']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Resend — i-handle muna bago ang lahat
    if (isset($_POST['resend'])) {
        $otpModel = new Otp();
        $code     = $otpModel->generate();
        $otpModel->save($_SESSION['otp_user_id'], $_SESSION['otp_user_type'], $code);
        Mail::sendOTP($_SESSION['otp_email'], $code);
        echo json_encode(['success' => true]);
        exit;
    }

    $inputCode = trim($_POST['otp_code'] ?? '');

    if (empty($inputCode)) {
        $error = 'Please enter the OTP code.';
    } else {
        $otpModel = new Otp();
        $valid    = $otpModel->verify(
            $_SESSION['otp_user_id'],
            $_SESSION['otp_user_type'],
            $inputCode
        );

        if ($valid) {
            $userId    = (int) $_SESSION['otp_user_id'];
            $jobseeker = new Jobseeker();
            $jobseeker->markAsVerified($userId);

            unset(
                $_SESSION['otp_user_id'],
                $_SESSION['otp_user_type'],
                $_SESSION['otp_email']
            );

            // Auto-login after successful verification
            $redirectTo = 'login.php?verified=1';
            $user = $jobseeker->findById($userId);
            if ($user && $user['account_status'] === 'active') {
                auth_login_as(['jobseeker_id' => $userId]);
                $redirectTo = 'pages/my-profile.php';
            }

            $verified = true;
        } else {
            $error = 'Invalid or expired OTP. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SanTrabaho — Email Verification</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet"/>
  <style>
    * { font-family: 'DM Sans', sans-serif; }
    .brand-font { font-family: 'DM Serif Display', serif; }
    :root {
      --red: #C0392B; --red-dk: #96281B;
      --border: #E2E2E0; --text: #1A1A18; --muted: #6B6B68;
    }
    .field {
      width: 100%; padding: 0.65rem 0.9rem;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-size: 0.92rem; color: var(--text);
      background: #fff; outline: none; transition: border-color 0.2s;
      letter-spacing: 0.3rem; text-align: center; font-size: 1.4rem;
    }
    .field:focus { border-color: var(--red); }
    .btn-primary {
      width: 100%; padding: 0.72rem;
      background: var(--red); color: #fff;
      font-weight: 600; font-size: 0.95rem;
      border-radius: 8px; border: none;
      cursor: pointer; transition: background 0.2s;
    }
    .btn-primary:hover { background: var(--red-dk); }
    .side-panel {
      background: linear-gradient(160deg, #96281B 0%, #C0392B 60%, #7B1F14 100%);
      color: #fff;
    }
    .otp-box {
      width: 48px; height: 56px;
      border: 1.5px solid var(--border); border-radius: 8px;
      font-size: 1.5rem; font-weight: 600;
      text-align: center; color: var(--text);
      background: #fff; outline: none;
      transition: border-color 0.2s;
    }
    .otp-box:focus { border-color: var(--red); }
  </style>
</head>
<body class="min-h-screen flex bg-gray-50">
<div class="w-full bg-white flex min-h-screen">

  <!-- Left Panel -->
  <div class="side-panel hidden md:flex flex-col justify-between w-[38%] p-10 relative overflow-hidden">

      <!-- Background dots -->
      <div class="flex hidden lg:grid dot-grid absolute top-8 right-8">
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span>
      </div>

      <!-- Top: Brand -->
      <div class="flex flex-col lg:flex-row items-center gap-2 px-5 py-4 border-b" style="border-color:rgba(255,255,255,0.15)">
        <div class="flex items-center gap-3">
          <img src="../assets/SantaRosa_logo.png" alt="Santa Rosa Logo" class="h-10 w-10 object-contain">
          <img src="../assets/PESO_logo.png" alt="PESO Logo" class="h-10 w-10 object-contain">
        </div>
        <span class="text-base font-semibold tracking-widest text-white">
          SanTrabaho
        </span>
      </div>
      
      <!-- Center: Tagline -->
      <div>
        <h2 class="brand-font text-3xl leading-snug mb-4">
          Find the right<br/><span style="color:#F1C40F">talent, faster.</span>
        </h2>
        <p class="text-sm opacity-80 leading-relaxed">
          Post job openings, manage applicants, and coordinate with PESO — all in one centralized platform built for Santa Rosa City employers.
        </p>

        <!-- Feature pills -->
        <div class="flex flex-col gap-2 mt-6">
          <div class="flex items-center gap-3 px-3 py-2" style="border-left: 3px solid #F1C40F">
            <svg class="w-4 h-4 shrink-0" style="color:#F1C40F" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            <span class="text-xs" style="color:rgba(255,255,255,0.85)">PESO-verified job postings</span>
          </div>
          <div class="flex items-center gap-3 px-3 py-2" style="border-left: 3px solid #F1C40F">
            <svg class="w-4 h-4 shrink-0" style="color:#F1C40F" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            <span class="text-xs" style="color:rgba(255,255,255,0.85)">Manage applicants end-to-end</span>
          </div>
          <div class="flex items-center gap-3 px-3 py-2" style="border-left: 3px solid #F1C40F">
            <svg class="w-4 h-4 shrink-0" style="color:#F1C40F" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>
            <span class="text-xs" style="color:rgba(255,255,255,0.85)">Real-time recruitment dashboard</span>
          </div>
        </div>
      </div>

      <!-- Bottom: City badge -->
      <div class="text-xs opacity-60">
        © 2026 Santa Rosa City Government &amp; PESO
      </div>

      <!-- Decorative circle -->
      <div class="absolute -bottom-20 -left-20 w-64 h-64 rounded-full border border-white border-opacity-10"></div>
      <div class="absolute -bottom-12 -left-12 w-40 h-40 rounded-full border border-white border-opacity-10"></div>
    </div>

  <!-- Right Panel -->
  <div class="flex-1 flex flex-col justify-center px-8 sm:px-16 py-10 max-w-md mx-auto w-full">

    <div class="text-center mb-8">
      <p class="text-xs font-semibold tracking-widest uppercase mb-1" style="color:var(--red)">PESO · Santa Rosa City</p>
      <h3 class="font-sans font-medium text-3xl" style="color:var(--text);">Email Verification</h3>
      <div class="w-12 h-1 mx-auto mt-3 rounded-full" style="background:var(--red)"></div>
    </div>

    <?php if ($fromLogin): ?>
    <div class="mb-4 p-3 rounded-lg text-xs text-center" style="background:#FEF3CD; color:#92400E; border:1px solid #FDE68A;">
      Your email is not yet verified. A new OTP has been sent to
      <strong><?= htmlspecialchars($_SESSION['otp_email'] ?? '') ?></strong>.
    </div>
    <?php endif; ?>
    <p class="text-sm text-center mb-6" style="color:var(--muted)">
      Enter the 6-digit code sent to <strong><?= htmlspecialchars($_SESSION['otp_email'] ?? '') ?></strong>
    </p>

    <form method="post" action="" id="otpForm">
      <div class="flex justify-center gap-3 mb-4">
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
        <input class="otp-box" type="text" maxlength="1" inputmode="numeric" pattern="[0-9]"/>
      </div>
      <!-- Hidden input — ito yung actual na isesend sa PHP -->
      <input type="hidden" name="otp_code" id="otp_code"/>
      <button type="submit" class="btn-primary">Verify Email</button>
    </form>

    <div class="text-center mt-4">
      <p class="text-xs mb-2" style="color:var(--muted)">Didn't receive a code?</p>
      <button type="button" id="resendBtn" class="text-xs font-medium" style="color:var(--red); background:none; border:none; cursor:pointer;">
        Resend OTP
      </button>
      <p class="text-xs mt-1 hidden" id="countdown" style="color:var(--muted)">
        Resend available in <span id="timer">60</span>s
      </p>
    </div>
  </div>
</div>

<script>
  const boxes = document.querySelectorAll('.otp-box');
  const hiddenInput = document.getElementById('otp_code');

  boxes.forEach((box, i) => {
    // Numbers only
    box.addEventListener('input', () => {
      box.value = box.value.replace(/[^0-9]/g, '');
      if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
      syncHidden();
    });

    // Backspace — bumalik sa previous box
    box.addEventListener('keydown', (e) => {
      if (e.key === 'Backspace' && !box.value && i > 0) {
        boxes[i - 1].focus();
      }
    });

    // Paste support — kukalat sa 6 boxes
    box.addEventListener('paste', (e) => {
      e.preventDefault();
      const pasted = e.clipboardData.getData('text').replace(/[^0-9]/g, '').slice(0, 6);
      pasted.split('').forEach((char, j) => {
        if (boxes[j]) boxes[j].value = char;
      });
      const next = Math.min(pasted.length, boxes.length - 1);
      boxes[next].focus();
      syncHidden();
    });
  });

  function syncHidden() {
    hiddenInput.value = Array.from(boxes).map(b => b.value).join('');
  }

  // Validation
  document.getElementById('otpForm').addEventListener('submit', function(e) {
    syncHidden();
    if (hiddenInput.value.length !== 6) {
      e.preventDefault();
      Swal.fire({
        icon: 'warning',
        title: 'Invalid OTP',
        text: 'Please enter the complete 6-digit code.',
        confirmButtonColor: '#C0392B'
      });
    }
  });

  <?php if (!empty($verified)): ?>
  Swal.fire({
    icon: 'success',
    title: 'Email Verified!',
    text: 'Your account has been verified. Redirecting...',
    confirmButtonColor: '#C0392B',
    timer: 2500,
    timerProgressBar: true,
    showConfirmButton: false
  }).then(() => {
    window.location.href = '<?= $redirectTo ?>';
  });
  <?php endif; ?>

  <?php if ($error): ?>
  Swal.fire({
    icon: 'error',
    title: 'Verification Failed',
    text: '<?= addslashes($error) ?>',
    confirmButtonColor: '#C0392B'
  });
  <?php endif; ?>


  const resendBtn  = document.getElementById('resendBtn');
  const countdown  = document.getElementById('countdown');
  const timerSpan  = document.getElementById('timer');
  let timerInterval = null;

  function startCountdown() {
    let seconds = 60;
    resendBtn.classList.add('hidden');
    countdown.classList.remove('hidden');
    timerSpan.textContent = seconds;

    timerInterval = setInterval(() => {
      seconds--;
      timerSpan.textContent = seconds;
      if (seconds <= 0) {
        clearInterval(timerInterval);
        countdown.classList.add('hidden');
        resendBtn.classList.remove('hidden');
      }
    }, 1000);
  }

  resendBtn.addEventListener('click', function() {
    startCountdown();

    fetch('', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'resend=1'
    })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        boxes.forEach(b => b.value = '');
        boxes[0].focus();
        Swal.fire({
          icon: 'success',
          title: 'OTP Sent!',
          text: 'A new verification code has been sent to your email.',
          confirmButtonColor: '#C0392B'
        });
      }
    })
    .catch(() => {
      Swal.fire({
        icon: 'error',
        title: 'Failed',
        text: 'Could not resend OTP. Please try again.',
        confirmButtonColor: '#C0392B'
      });
    });
  });
</script>
</body>
</html>