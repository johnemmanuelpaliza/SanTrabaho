<?php
session_start();
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Admin.php';
require_once __DIR__ . '/../models/AuditLog.php';

// Kung may naka-login na (kahit anong role), redirect sa dashboard niya
require_once __DIR__ . '/../includes/auth.php';
guest_only();
require_once __DIR__ . '/../includes/login-throttle.php';

$error   = null;
$success = null;

if (isset($_GET['error']) && $_GET['error'] === 'suspended') {
    $error = 'Your account has been suspended. Please contact the super admin.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
    $verify = $recaptchaToken
        ? json_decode(file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . RECAPTCHA_SECRET_KEY . '&response=' . urlencode($recaptchaToken)))
        : null;

    if (empty($recaptchaToken) || !$verify->success) {
        $error = 'Please complete the CAPTCHA verification.';
    } else {
        $email    = strtolower(trim($_POST['email']   ?? ''));
        $password = trim($_POST['password'] ?? '');

        if (empty($email) || empty($password)) {
            $error = 'Please enter your email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            $admin = new Admin();
            $user  = $admin->findByEmail($email);

            $lockedFor = LoginThrottle::secondsLocked($email, 'admin');

            if ($lockedFor > 0) {
                $error = LoginThrottle::lockMessage($lockedFor);
            } elseif (!$user) {
                LoginThrottle::recordFailure($email, 'admin');
                $error = 'Incorrect email address or password.';
            } elseif (!password_verify($password, $user['password'])) {
                LoginThrottle::recordFailure($email, 'admin');
                if (LoginThrottle::secondsLocked($email, 'admin') > 0) {
                    AuditLog::recordForAdmin((int) $user['id'], 'general', 'auth.lockout', 'Account temporarily locked after repeated failed login attempts');
                }
                $error = 'Incorrect email address or password.';
            } elseif (!$user['is_active']) {
                $error = 'Your account has been suspended. Please contact the super admin.';
            } else {
                 LoginThrottle::clearAttempts($email, 'admin');
                // Login success
                auth_login_as([
                    'admin_id'              => $user['id'],
                    'admin_email'           => $user['email'],
                    'admin_role'            => $user['role'],
                    'admin_name'            => $user['fname'] . ' ' . $user['lname'],
                    'admin_assigned_module' => $user['assigned_module'],
                ]);
                AuditLog::record('general', 'auth.login', 'admin', (int) $user['id'], 'Logged in to the PESO Staff Portal');

                header('Location: pages/dashboard.php');
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>SanTrabaho — PESO Staff Portal</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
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
        <h3 class="font-sans font-medium text-3xl" style="color:var(--text);">PESO Staff Portal</h3>
        <div class="w-12 h-1 mx-auto mt-3 rounded-full" style="background:var(--red);"></div>
      </div>

      <!-- Forms wrapper -->
      <div class="relative">

        <!-- ── LOGIN FORM ── -->
        <div>
          <p class="text-sm mb-5 text-center" style="color:var(--muted);">Authorized PESO personnel only.</p>

          <form class="flex flex-col gap-3" id="loginForm" method="post" action="" novalidate>          
            <div>
              <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Email Address</label>
              <input type="email" class="field" placeholder="staff@pesosantarosa.gov.ph" name="email" required />
            </div>
            <div>
              <div class="flex justify-between items-center mb-1">
                <label class="text-xs font-medium" style="color:var(--muted);">Password</label>
                <a href="forgot-password.php" class="text-xs font-medium" style="color:var(--red);">Forgot password?</a>
              </div>
              <div class="relative">
                <input type="password" id="password" class="field pr-10" placeholder="••••••••" name="password" required />
                <button type="button" onclick="togglePassword('password', 'eyeIcon')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIcon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
            </div>
            <div class="flex justify-center my-1">
              <div class="g-recaptcha" data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"></div>
            </div>
            <button type="submit" class="btn-primary mt-1">Sign In</button>
          </form>
      </div><!-- end forms wrapper -->

    </div><!-- end right panel -->
  </div><!-- end card -->

  <script>
    <?php if ($error): ?>
    Swal.fire({
      icon: 'error',
      title: 'Login Failed',
      text: '<?= addslashes($error) ?>',
      confirmButtonColor: '#C0392B'
    });
    <?php endif; ?>

    <?php if ($success): ?>
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: '<?= addslashes($success) ?>',
      confirmButtonColor: '#C0392B'
    });
    <?php endif; ?>

    // ── Client-side validation lang ang nasa submit listener ──
    document.getElementById('loginForm').addEventListener('submit', function(e) {
      e.preventDefault();

      const email    = this.elements['email'].value.trim();
      const password = this.elements['password'].value;
      const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

      if (!email || !password) {
        Swal.fire({
          icon: 'warning',
          title: 'Incomplete Fields',
          text: 'Please enter your email and password.',
          confirmButtonColor: '#C0392B'
        });
        return;
      }

      if (!emailPattern.test(email)) {
        Swal.fire({
          icon: 'warning',
          title: 'Invalid Email',
          text: 'Please enter a valid email address.',
          confirmButtonColor: '#C0392B'
        });
        return;
      }

      const captchaResponse = grecaptcha.getResponse();
      if (!captchaResponse) {
        Swal.fire({
          icon: 'warning',
          title: 'CAPTCHA Required',
          text: 'Please check the "I\'m not a robot" box before signing in.',
          confirmButtonColor: '#C0392B'
        });
        return;
      }

      // All good — submit na
      this.submit();
    });

    function togglePassword(inputId, iconId) {
      const passwordInput = document.getElementById(inputId);
      const eyeIcon = document.getElementById(iconId);
      
      if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        // Palitan ng Eye Off icon (may slash)
        eyeIcon.innerHTML = `
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
        `;
      } else {
        passwordInput.type = 'password';
        // Ibalik sa normal na Eye icon
        eyeIcon.innerHTML = `
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        `;
      }
    }
  </script>
</body>
</html>