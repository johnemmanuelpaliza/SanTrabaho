<?php
session_start();
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Jobseeker.php';

// Guard — dapat na-verify na ang OTP
if (empty($_SESSION['fp_verified']) || empty($_SESSION['fp_user_id'])) {
    header('Location: forgot-password.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password        = $_POST['password']         ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $hasUpper  = (bool) preg_match('/[A-Z]/', $password);
    $hasLower  = (bool) preg_match('/[a-z]/', $password);
    $hasNumber = (bool) preg_match('/[0-9]/', $password);

    if (strlen($password) < 8 || !$hasUpper || !$hasLower || !$hasNumber) {
        $error = 'Password must be at least 8 characters with uppercase, lowercase, and a number.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $jobseeker = new Jobseeker();
        $jobseeker->resetPassword($_SESSION['fp_user_id'], $password);

        // Clear fp session
        unset(
            $_SESSION['fp_user_id'],
            $_SESSION['fp_user_type'],
            $_SESSION['fp_email'],
            $_SESSION['fp_verified']
        );

        $success = true;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SanTrabaho — Reset Password</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet"/>
  <style>
    * { font-family: 'DM Sans', sans-serif; }
    .brand-font { font-family: 'DM Serif Display', serif; }

    :root {
      --red:     #C0392B;
      --red-dk:  #96281B;
      --red-lt:  #FADBD8;
      --gray-bg: #F5F5F4;
      --border:  #E2E2E0;
      --text:    #1A1A18;
      --muted:   #6B6B68;
    }

    body {
      background-color: var(--gray-bg);
    }

    /* ── Sliding panel ── */
    .form-panel {
      transition: opacity 0.35s ease, transform 0.35s ease;
    }
    .form-panel.hidden-panel {
      opacity: 0;
      transform: translateY(8px);
      pointer-events: none;
      position: absolute;
      top: 0; left: 0; right: 0;
    }
    .form-panel.active-panel {
      opacity: 1;
      transform: translateY(0);
      position: relative;
    }

    /* ── Input ── */
    .field {
      width: 100%;
      padding: 0.65rem 0.9rem;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 0.92rem;
      color: var(--text);
      background: #fff;
      outline: none;
      transition: border-color 0.2s;
    }
    .field:focus { border-color: var(--red); }

    /* ── Primary button ── */
    .btn-primary {
      width: 100%;
      padding: 0.72rem;
      background: var(--red);
      color: #fff;
      font-weight: 600;
      font-size: 0.95rem;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      transition: background 0.2s;
    }
    .btn-primary:hover { background: var(--red-dk); }

    /* ── Tab buttons ── */
    .tab-btn {
      flex: 1;
      padding: 0.6rem;
      font-size: 0.9rem;
      font-weight: 500;
      border-radius: 0;
      border: none;
      border-bottom: 2px solid transparent;
      cursor: pointer;
      transition: border-color 0.2s, color 0.2s;
      background: transparent;
      color: var(--muted);
    }
    .tab-btn.active {
      background: transparent;
      color: var(--red);
      border-bottom: 2px solid var(--red);
      font-weight: 600;
    }

    /* ── Side illustration panel ── */
    .side-panel {
      background: linear-gradient(160deg, #96281B 0%, #C0392B 60%, #7B1F14 100%);
      color: #fff;
    }

    /* ── Decorative dots ── */
    .dot-grid {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 6px;
      opacity: 0.2;
    }
    .dot-grid span {
      width: 5px; height: 5px;
      background: #fff;
      border-radius: 50%;
      display: block;
    }

    /* ── Divider ── */
    .divider {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      color: var(--muted);
      font-size: 0.8rem;
      margin: 1rem 0;
    }
    .divider::before, .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background: var(--border);
    }

    /* ── Select ── */
    select.field { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 0.8rem center; padding-right: 2rem; }

    /* Scrollable register form */
    #registerPanel { max-height: 420px; overflow-y: auto; padding-right: 4px; }
    #registerPanel::-webkit-scrollbar { width: 4px; }
    #registerPanel::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }
  </style>
</head>
<body class="min-h-screen flex">

  <div class="w-full bg-white overflow-hidden flex min-h-screen">

    <!-- ── Left: Illustration Panel ── -->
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

    <!-- ── Right: Auth Form Panel ── -->
    <div class="flex-1 flex flex-col justify-center px-12 py-10 max-w-lg mx-auto w-full">

      <!-- Mobile brand (shown only on small screens) -->
      <div class="flex items-center gap-2 px-5 py-4 border-b md:hidden" style="border-color:rgba(255,255,255,0.15)">
        <div class="flex items-center gap-3">
          <img src="../assets/SantaRosa_logo.png" alt="Santa Rosa Logo" class="h-8 w-8 object-contain">
          <img src="../assets/PESO_logo.png" alt="PESO Logo" class="h-8 w-8 object-contain">
        </div>
        <span class="text-base font-semibold tracking-widest text-gray-500">
          SanTrabaho
        </span>
      </div>

      <!-- Tab switcher -->
      <div class="text-center mb-6">
        <p class="text-xs font-semibold tracking-widest uppercase mb-1" style="color:var(--red);">PESO · Santa Rosa City</p>
        <h3 class="font-sans font-medium text-3xl" style="color:var(--text);">Reset Password</h3>
        <div class="w-12 h-1 mx-auto mt-3 rounded-full" style="background:var(--red);"></div>
      </div>

      <!-- Forms wrapper -->
      <div class="relative">

        <!-- ── LOGIN FORM ── -->
        <div>
          <p class="text-sm mb-5 text-center" style="color:var(--muted);">Enter your new password below.</p>

          
          <form class="flex flex-col gap-3" id="resetForm" method="post" action="" novalidate>
            <div>
              <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">New Password <span style="color:var(--red)">*</span></label>
              <div class="relative">
                <input type="password" id="password" class="field pr-10" placeholder="Min. 8 characters" name="password" oninput="validatePassword()" required/>
                <button type="button" onclick="togglePassword('password', 'eyeIcon1')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIcon1" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
              <div class="flex gap-1 mt-1.5 px-0.5">
                <div id="bar1" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                <div id="bar2" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                <div id="bar3" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
              </div>
              <div class="text-[10px] grid grid-cols-2 gap-x-2 gap-y-0.5 mt-1 text-gray-400 px-0.5">
                <span id="req-length" class="transition-colors">✕ 8+ Characters</span>
                <span id="req-upper" class="transition-colors">✕ Uppercase (A-Z)</span>
                <span id="req-lower" class="transition-colors">✕ Lowercase (a-z)</span>
                <span id="req-number" class="transition-colors">✕ Number (0-9)</span>
              </div>
            </div>

            <div>
              <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Confirm New Password <span style="color:var(--red)">*</span></label>
              <div class="relative">
                <input type="password" id="confirm_password" class="field pr-10" placeholder="Re-enter new password" name="confirm_password" required/>
                <button type="button" onclick="togglePassword('confirm_password', 'eyeIcon2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIcon2" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
            </div>

            <button type="submit" class="btn-primary mt-1">Reset Password</button>
          </form>

          <p class="text-xs text-center mt-4" style="color:var(--muted);">
            <a href="login.php" class="font-medium" style="color:var(--red);">Back to Login</a>
          </p>
        </div>

      </div><!-- end forms wrapper -->

    </div><!-- end right panel -->
  </div><!-- end card -->

  <script>
    <?php if (!empty($success)): ?>
    Swal.fire({
      icon: 'success',
      title: 'Password Reset!',
      text: 'Your password has been updated. Redirecting to login...',
      confirmButtonColor: '#C0392B',
      timer: 2500,
      timerProgressBar: true,
      showConfirmButton: false
    }).then(() => {
      window.location.href = 'login.php';
    });
    <?php endif; ?>

    <?php if ($error): ?>
    Swal.fire({
      icon: 'error',
      title: 'Reset Failed',
      text: '<?= addslashes($error) ?>',
      confirmButtonColor: '#C0392B'
    });
    <?php endif; ?>
    
    document.getElementById('resetForm').addEventListener('submit', function(e) {
      e.preventDefault();

      const passVal    = this.elements['password'].value;
      const confirmVal = this.elements['confirm_password'].value;
      const hasUpper   = /[A-Z]/.test(passVal);
      const hasLower   = /[a-z]/.test(passVal);
      const hasNumber  = /[0-9]/.test(passVal);

      if (!passVal) {
        Swal.fire({ icon: 'warning', title: 'Required', text: 'Please enter a new password.', confirmButtonColor: '#C0392B' });
        return;
      }

      if (passVal.length < 8 || !hasUpper || !hasLower || !hasNumber) {
        Swal.fire({
          icon: 'warning',
          title: 'Weak Password',
          text: 'Password must be at least 8 characters and include uppercase, lowercase, and a number.',
          confirmButtonColor: '#C0392B'
        });
        return;
      }

      if (passVal !== confirmVal) {
        Swal.fire({ icon: 'error', title: 'Password Mismatch', text: 'Your passwords do not match.', confirmButtonColor: '#C0392B' });
        return;
      }

      this.submit();
    });

    function validatePassword() {
      const password  = document.getElementById('password').value;
      const hasLength = password.length >= 8;
      const hasUpper  = /[A-Z]/.test(password);
      const hasLower  = /[a-z]/.test(password);
      const hasNumber = /[0-9]/.test(password);

      updateReqStatus('req-length', hasLength);
      updateReqStatus('req-upper',  hasUpper);
      updateReqStatus('req-lower',  hasLower);
      updateReqStatus('req-number', hasNumber);

      let passed = [hasLength, hasUpper, hasLower, hasNumber].filter(Boolean).length;
      const bars = ['bar1','bar2','bar3'].map(id => document.getElementById(id));
      bars.forEach(b => { b.className = 'h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300'; });

      if (passed > 0 && passed <= 2) {
        bars[0].classList.replace('bg-gray-200', 'bg-red-500');
      } else if (passed === 3) {
        bars.slice(0,2).forEach(b => b.classList.replace('bg-gray-200', 'bg-yellow-500'));
      } else if (passed === 4) {
        bars.forEach(b => b.classList.replace('bg-gray-200', 'bg-green-500'));
      }
    }

    function updateReqStatus(id, isValid) {
      const el = document.getElementById(id);
      if (isValid) {
        el.classList.remove('text-gray-400', 'text-red-500');
        el.classList.add('text-green-600', 'font-medium');
        el.innerText = el.innerText.replace('✕', '✓');
      } else {
        el.classList.remove('text-green-600', 'font-medium');
        el.classList.add('text-gray-400');
        el.innerText = el.innerText.replace('✓', '✕');
      }
    }

    function togglePassword(inputId, iconId) {
      const input = document.getElementById(inputId);
      const icon  = document.getElementById(iconId);
      if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />`;
      } else {
        input.type = 'password';
        icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />`;
      }
    }
  </script>
</body>
</html>