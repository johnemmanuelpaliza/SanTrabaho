<?php
session_start();
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Jobseeker.php';
require_once __DIR__ . '/../classes/Mail.php';

// Kung may naka-login na (kahit anong role), redirect sa dashboard niya
require_once __DIR__ . '/../includes/auth.php';
guest_only();
require_once __DIR__ . '/../includes/login-throttle.php';

$error   = null;
$success = null;

// Galing sa OTP verification
if (isset($_GET['verified']) && $_GET['verified'] == 1) {
    $success = 'Email verified! You can now log in.';
}

if (isset($_GET['error']) && $_GET['error'] === 'email_exists') {
    $error = 'An account with this email already exists. Please log in with your password instead.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'no_account') {
    $error = 'No account found with that email. Please register first.';
} elseif (isset($_GET['error']) && $_GET['error'] === 'suspended') {
    $error = 'Your account has been suspended by PESO. Please contact the PESO office for assistance.';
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

        // Server-side validation
        if (empty($email) || empty($password)) {
            $error = 'Please enter your email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address or password.';
        } else {
            $jobseeker = new Jobseeker();
            $user      = $jobseeker->findByEmail($email);

            $lockedFor = LoginThrottle::secondsLocked($email, 'jobseeker');

            if ($lockedFor > 0) {
                $error = LoginThrottle::lockMessage($lockedFor);
            } elseif (!$user) {
                LoginThrottle::recordFailure($email, 'jobseeker');
                $error = 'Incorrect email address or password.';
            } elseif (!empty($user['google_id']) && empty($user['password'])) {
                // Nag-Google signup siya, walang password
                $error = 'This account uses Google Sign-in. Please use the "Sign in with Google" button.';
            } elseif (!password_verify($password, $user['password'])) {
                LoginThrottle::recordFailure($email, 'jobseeker');
                $error = 'Incorrect email address or password.';
            } elseif (!$user['is_verified']) {
                LoginThrottle::clearAttempts($email, 'jobseeker');
                // Mag-generate ng bagong OTP at i-send
                require_once __DIR__ . '/../models/Otp.php';

                $otpModel = new Otp();
                $code     = $otpModel->generate();
                $otpModel->save($user['id'], 'jobseeker', $code);
                Mail::sendOTP($user['email'], $code);

                // I-set ang OTP session para makapasok sa otp-verify.php
                $_SESSION['otp_user_id']   = $user['id'];
                $_SESSION['otp_user_type'] = 'jobseeker';
                $_SESSION['otp_email']     = $user['email'];

                $_SESSION['login_unverified'] = true;
                header('Location: otp-verify.php');
                exit;
            } elseif ($user['account_status'] === 'suspended') {
                $error = 'Your account has been suspended by PESO. Please contact the PESO office for assistance.';
            } else {
                LoginThrottle::clearAttempts($email, 'jobseeker');
                // Login success — set session
                auth_login_as([
                    'jobseeker_id'          => $user['id'],
                    'jobseeker_email'       => $user['email'],
                    'jobseeker_auth_method' => 'manual',
                ]);

                // Redirect based sa profile completeness
                header($user['is_profile_complete']
                    ? 'Location: pages/dashboard.php'
                    : 'Location: pages/my-profile.php'
                );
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
  <title>SanTrabaho — Jobseeker Login</title>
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
        <h3 class="font-sans font-medium text-3xl" style="color:var(--text);">Jobseeker Login</h3>
        <div class="w-12 h-1 mx-auto mt-3 rounded-full" style="background:var(--red);"></div>
      </div>

      <!-- Forms wrapper -->
      <div class="relative">

        <!-- ── LOGIN FORM ── -->
        <div>
          <p class="text-sm mb-5 text-center" style="color:var(--muted);">Sign in to your jobseeker account.</p>

          <form class="flex flex-col gap-3" id="loginForm" method="post" action="" novalidate>          
            <div>
              <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Email Address</label>
              <input type="email" class="field" placeholder="company@email.com" name="email" required />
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

          <div class="divider">or</div>
            <a href="../config/google-oauth.php?intent=signin" id="googleSigninBtn" class="w-full flex items-center justify-center gap-2 py-2.5 rounded-lg border" style="border-color:var(--border); background:#fff; color:var(--text); font-weight:500; font-size:0.9rem; text-decoration:none;">
              <svg class="w-4 h-4" viewBox="0 0 48 48">
                <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.6-6 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.1 8 3l6-6C34.6 5.1 29.6 3 24 3 12.4 3 3 12.4 3 24s9.4 21 21 21 21-9.4 21-21c0-1.4-.1-2.5-.4-3.5z"/>
                <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.6 16 19 13 24 13c3.1 0 5.8 1.1 8 3l6-6C34.6 5.1 29.6 3 24 3c-7.6 0-14.1 4.3-17.4 10.6z"/>
                <path fill="#4CAF50" d="M24 45c5.5 0 10.5-2.1 14.3-5.5l-6.6-5.6C29.6 35.7 26.9 37 24 37c-5.2 0-9.7-3.4-11.3-8.1l-6.6 5.1C9.8 40.6 16.4 45 24 45z"/>
                <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.6 5.6C39.9 36.7 44 31 44 24c0-1.4-.1-2.5-.4-3.5z"/>
              </svg>
              Sign in with Google
            </a>

          <p class="text-xs text-center mt-4" style="color:var(--muted);">
            Don't have an account?
            <a href="register.php" class="font-medium" style="color:var(--red);">Register here</a>
          </p>
        </div>

      </div><!-- end forms wrapper -->

    </div><!-- end right panel -->
  </div><!-- end card -->

  <script>
    // ── Page load alerts (success/error galing sa PHP) ──
    // Dapat nasa labas ng submit listener!
    <?php if ($success): ?>
    Swal.fire({
      icon: 'success',
      title: 'Email Verified!',
      text: '<?= addslashes($success) ?>',
      confirmButtonColor: '#C0392B'
    });
    <?php endif; ?>

    <?php if ($error): ?>
    Swal.fire({
      icon: 'error',
      title: 'Login Failed',
      text: '<?= addslashes($error) ?>',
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