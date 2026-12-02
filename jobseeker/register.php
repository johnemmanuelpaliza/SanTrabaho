<?php
session_start();
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Jobseeker.php';
require_once __DIR__ . '/../models/Otp.php';
require_once __DIR__ . '/../classes/Mail.php';

// Kung may naka-login na (kahit anong role), redirect sa dashboard niya
require_once __DIR__ . '/../includes/auth.php';
guest_only();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $recaptchaToken = $_POST['g-recaptcha-response'] ?? '';
    $verify = $recaptchaToken
        ? json_decode(file_get_contents('https://www.google.com/recaptcha/api/siteverify?secret=' . RECAPTCHA_SECRET_KEY . '&response=' . urlencode($recaptchaToken)))
        : null;

    if (empty($recaptchaToken) || !$verify->success) {
        $error = 'Please complete the CAPTCHA verification.';
    } else {
        // Server-side validation
        $required = ['fname','lname','bdate','gender','region','province','city','contact','email','password','confirm_password'];
        foreach ($required as $field) {
            if (empty(trim($_POST[$field] ?? ''))) {
                $error = 'Please complete all required fields.';
                break;
            }
        }

        if (!$error && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        }

        if (!$error && strlen($_POST['password']) < 8) {
            $error = 'Password must be at least 8 characters.';
        }

        if (!$error && $_POST['password'] !== $_POST['confirm_password']) {
            $error = 'Passwords do not match.';
        }

        if (!$error) {
            $bdate = DateTime::createFromFormat('Y-m-d', $_POST['bdate']);
            if (!$bdate) {
                $error = 'Invalid date of birth.';
            } else {
                $age = (int) $bdate->diff(new DateTime())->y;
                if ($age < 18) {
                    $error = 'You must be at least 18 years old to register.';
                }
            }
        }

        if (!$error) {
            $jobseeker = new Jobseeker();

            if ($jobseeker->findByEmail($_POST['email'])) {
                $error = 'This email is already registered.';
            } else {
                try {
                    $newId = $jobseeker->create($_POST);

                    $otpModel = new Otp();
                    $code     = $otpModel->generate();
                    $otpModel->save($newId, 'jobseeker', $code);

                    $_SESSION['otp_user_id']   = $newId;
                    $_SESSION['otp_user_type'] = 'jobseeker';
                    $_SESSION['otp_email']     = strtolower(trim($_POST['email']));
                    Mail::sendOTP(strtolower(trim($_POST['email'])), $code);

                    header('Location: otp-verify.php');
                    exit;

                } catch (PDOException $e) {
                    $error = 'Registration failed. Please try again.';
                }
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
  <title>SanTrabaho — Jobseeker Registration</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function enableSignup()  { document.getElementById('signupBtn').disabled = false; }
    function disableSignup() { document.getElementById('signupBtn').disabled = true; }
  </script>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet"/>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
    .btn-primary:hover:not(:disabled) { background: var(--red-dk); }
    .btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }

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
    <div class="flex-1 flex flex-col justify-center px-8 sm:px-16 py-10 max-w-2xl mx-auto w-full">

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
      <!-- Form Header -->
      <div class="text-center mb-6">
        <p class="text-xs font-semibold tracking-widest uppercase mb-1" style="color:var(--red);">PESO · Santa Rosa City</p>
        <h3 class="font-sans font-medium text-3xl" style="color:var(--text);">Jobseeker Registration</h3>
        <div class="w-12 h-1 mx-auto mt-3 rounded-full" style="background:var(--red);"></div>
      </div>

      <!-- Forms wrapper -->
      <div class="relative">

        <!-- Google OAuth -->
<button type="button" id="googleSignupBtn"
  onclick="window.location.href='../config/google-oauth.php?intent=signup'"
  class="w-full flex items-center justify-center gap-2 py-2.5 rounded-lg border" style="border-color:var(--border); background:#fff; color:var(--text); font-weight:500; font-size:0.9rem;">
      <svg class="w-4 h-4" viewBox="0 0 48 48">
        <path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.6-6 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.1 8 3l6-6C34.6 5.1 29.6 3 24 3 12.4 3 3 12.4 3 24s9.4 21 21 21 21-9.4 21-21c0-1.4-.1-2.5-.4-3.5z"/>
        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.6 16 19 13 24 13c3.1 0 5.8 1.1 8 3l6-6C34.6 5.1 29.6 3 24 3c-7.6 0-14.1 4.3-17.4 10.6z"/>
        <path fill="#4CAF50" d="M24 45c5.5 0 10.5-2.1 14.3-5.5l-6.6-5.6C29.6 35.7 26.9 37 24 37c-5.2 0-9.7-3.4-11.3-8.1l-6.6 5.1C9.8 40.6 16.4 45 24 45z"/>
        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.6 5.6C39.9 36.7 44 31 44 24c0-1.4-.1-2.5-.4-3.5z"/>
      </svg>
      Sign up with Google
    </button>
    <div class="divider mt-6 mb-6">or register manually</div>

        <!-- ── REGISTER FORM ── -->
        <div id="registerPanel" class="form-panel">
          <p class="text-sm mb-4 text-center" style="color:var(--muted);">Fill out the form below to create your jobseeker account.</p>

          <form class="flex flex-col gap-3" method="post" action="" id="registerForm" novalidate>
            



<div class="grid grid-cols-2 gap-2">
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">First Name <span style="color:var(--red)">*</span></label>
    <input type="text" class="field" placeholder="Juan" name="fname" required/>
  </div>
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Last Name <span style="color:var(--red)">*</span></label>
    <input type="text" class="field" placeholder="Dela Cruz" name="lname" required/>
  </div>
</div>

<div class="grid grid-cols-2 gap-2">
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Middle Name</label>
    <input type="text" class="field" placeholder="Optional" name="mname" />
  </div>
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Suffix</label>
    <input type="text" class="field" placeholder="Jr., Sr., III (optional)" name="suffix" />
  </div>
</div>

<div class="grid grid-cols-2 gap-2">
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Date of Birth <span style="color:var(--red)">*</span></label>
    <input type="date" class="field" name="bdate" required/>
  </div>
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Gender <span style="color:var(--red)">*</span></label>
    <select class="field" name="gender" required>
      <option value="" disabled selected>Select gender</option>
      <option>Male</option>
      <option>Female</option>
    </select>
  </div>
</div>

<div>
  <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">
    House No. / Street <span style="color:var(--muted); font-weight:400;">(optional)</span>
  </label>
  <input type="text" class="field" placeholder="e.g. 123 Rizal St." name="street"/>
</div>

<div class="grid grid-cols-2 gap-2">
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Region <span style="color:var(--red)">*</span></label>
    <select class="field" name="region" id="region" required>
      <option value="" selected disabled>Select region</option>
    </select>
  </div>
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Province <span style="color:var(--red)">*</span></label>
    <select class="field" name="province" id="province" required disabled>
      <option value="" selected disabled>Select region first</option>
    </select>
  </div>
</div>

<div>
  <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">City / Municipality <span style="color:var(--red)">*</span></label>
  <select class="field" name="city" id="city" required disabled>
    <option value="" selected disabled>Select province first</option>
  </select>
</div>

<div>
  <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Contact Number <span style="color:var(--red)">*</span></label>
  <input type="tel" class="field" placeholder="09XX XXX XXXX" name="contact" pattern="[0-9]*" inputmode="numeric" required />
</div>

<div>
  <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Email Address <span style="color:var(--red)">*</span></label>
  <input type="email" class="field" placeholder="juandelacruz@email.com" name="email" required />
</div>

<div class="grid grid-cols-2 gap-2">
  <div>
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Password <span style="color:var(--red)">*</span></label>
    <div class="relative">
      <input type="password" id="password" class="field pr-10" placeholder="Min. 8 characters" name="password" oninput="validatePassword()" required />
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
    <label class="text-xs font-medium mb-1 block" style="color:var(--muted);">Confirm Password <span style="color:var(--red)">*</span></label>
    <div class="relative">
      <input type="password" id="confirm_password" class="field pr-10" placeholder="Re-enter password" name="confirm_password" required/>
      <button type="button" onclick="togglePassword('confirm_password', 'eyeIcon2')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
        <svg id="eyeIcon2" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        </svg>
      </button>
    </div>
  </div>
</div>




            <!-- Data privacy checkbox -->
            <div class="flex items-start gap-2 mt-1">
              <input type="checkbox" id="privacy" class="mt-0.5 w-4 h-4 accent-red-700 shrink-0" required/>
              <label for="privacy" class="text-xs leading-relaxed" style="color:var(--muted);">
                I agree to the <a href="#" onclick="openTosModal(event)" style="color:var(--red);" class="font-medium">Terms of Service</a> and consent to the processing of my data under R.A. 10173 (Data Privacy Act).
              </label>
            </div>

            <div class="flex justify-center my-1">
              <div class="g-recaptcha"
                   data-sitekey="<?= RECAPTCHA_SITE_KEY ?>"
                   data-callback="enableSignup"
                   data-expired-callback="disableSignup"
                   data-error-callback="disableSignup"></div>
            </div>

            <button type="submit" id="signupBtn" class="btn-primary mt-1" disabled>
              Sign Up
            </button>
          </form>

          <p class="text-xs text-center mt-3" style="color:var(--muted);">
            Already have an account?
            <a href="login.php" class="font-medium" style="color:var(--red);">Log in here</a>          </p>
        </div>

      </div><!-- end forms wrapper -->

    </div><!-- end right panel -->
  </div><!-- end card -->

  <!-- Terms of Service Modal -->
<div id="tosModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 p-4">
  <div class="bg-white rounded-xl max-w-lg w-full max-h-[80vh] flex flex-col">
    <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color:var(--border);">
      <h4 class="text-lg font-semibold" style="color:var(--text);">Terms of Service & Data Privacy Notice</h4>
      <button type="button" onclick="closeTosModal()" class="text-2xl leading-none" style="color:var(--muted);">&times;</button>
    </div>
    <div class="px-6 py-4 overflow-y-auto text-sm" style="color:var(--muted); line-height:1.6;">
  <p class="mb-3">
    By registering and using <strong>SanTrabaho</strong>, you agree to provide accurate and up-to-date information for job matching and referral purposes.
  </p>

  <p class="mb-3">
    SanTrabaho is a centralized platform that connects jobseekers, employers, and PESO to streamline the employment process, including registration, job matching, referrals, and application tracking.
  </p>

  <p class="mb-3">
    The information you submit may be used to process your applications, facilitate employer referrals, generate employment-related reports, and improve PESO services.
  </p>

  <p class="mb-3">
    Your personal data will be collected, processed, and protected in accordance with the Data Privacy Act of 2012 (RA 10173) and other applicable laws.
  </p>

  <p>
    By clicking <strong>"I Understand"</strong>, you confirm that you have read and understood these terms.
  </p>
</div>
    <div class="px-6 py-4 border-t" style="border-color:var(--border);">
      <button type="button" onclick="closeTosModal()" class="btn-primary">I Understand</button>
    </div>
</div>

  <script>
const PSGC_BASE = 'https://psgc.gitlab.io/api';

const regionSelect   = document.getElementById('region');
const provinceSelect = document.getElementById('province');
const citySelect      = document.getElementById('city');

function resetSelect(select, placeholder) {
  select.innerHTML = `<option value="" selected disabled>${placeholder}</option>`;
  select.disabled = true;
}

function fillSelect(select, items) {
  select.innerHTML = '<option value="" selected disabled>Select one</option>' +
    items.map(item => `<option value="${item.name}" data-code="${item.code}">${item.name}</option>`).join('');
  select.disabled = false;
}

fetch(`${PSGC_BASE}/regions/`)
  .then(res => res.json())
  .then(regions => {
    regions.sort((a, b) => a.name.localeCompare(b.name));
    fillSelect(regionSelect, regions);
  })
  .catch(() => { regionSelect.innerHTML = '<option value="" selected disabled>Failed to load regions</option>'; });

regionSelect.addEventListener('change', function() {
  const regionCode = this.selectedOptions[0].dataset.code;
  const regionName = this.selectedOptions[0].text;
  resetSelect(citySelect, 'Select province first');

  fetch(`${PSGC_BASE}/regions/${regionCode}/provinces/`)
    .then(res => res.json())
    .then(provinces => {
      if (provinces.length === 0) {
        // NCR-style region — walang province layer sa totoong PSGC hierarchy, diretso city/municipality
        provinceSelect.innerHTML = `<option value="${regionName}" selected>${regionName}</option>`;
        provinceSelect.disabled = false;
        loadCities(regionCode, true);
      } else {
        provinces.sort((a, b) => a.name.localeCompare(b.name));
        fillSelect(provinceSelect, provinces);
      }
    })
    .catch(() => { provinceSelect.innerHTML = '<option value="" selected disabled>Failed to load provinces</option>'; });
});

provinceSelect.addEventListener('change', function() {
  const provinceCode = this.selectedOptions[0].dataset.code;
  loadCities(provinceCode, false);
});

function loadCities(code, isRegionCode) {
  resetSelect(citySelect, 'Loading cities/municipalities...');

  const endpoint = isRegionCode
    ? `${PSGC_BASE}/regions/${code}/cities-municipalities/`
    : `${PSGC_BASE}/provinces/${code}/cities-municipalities/`;

  fetch(endpoint)
    .then(res => res.json())
    .then(cities => {
      cities.sort((a, b) => a.name.localeCompare(b.name));
      fillSelect(citySelect, cities);
    })
    .catch(() => { citySelect.innerHTML = '<option value="" selected disabled>Failed to load cities</option>'; });
}

  function openTosModal(e) {
  e.preventDefault();
  document.getElementById('tosModal').classList.remove('hidden');
}
function closeTosModal() {
  document.getElementById('tosModal').classList.add('hidden');
}


document.getElementById('registerForm').addEventListener('submit', function(e) {
  e.preventDefault();

  const fields = [
    { name: 'fname',            label: 'First Name' },
    { name: 'lname',            label: 'Last Name' },
    { name: 'bdate',            label: 'Date of Birth' },
    { name: 'gender',           label: 'Gender' },
    { name: 'region',           label: 'Region' },
    { name: 'province',         label: 'Province' },
    { name: 'city',             label: 'City / Municipality' },
    { name: 'contact',          label: 'Contact Number' },
    { name: 'email',            label: 'Email Address' },
    { name: 'password',         label: 'Password' },
    { name: 'confirm_password', label: 'Confirm Password' },
  ];

  // Check empty fields
  for (const field of fields) {
    const el = this.elements[field.name];
    if (!el.value.trim()) {
      Swal.fire({
        icon: 'warning',
        title: 'Incomplete Form',
        text: `Please fill in your ${field.label}.`,
        confirmButtonColor: '#C0392B'
      });
      el.focus();
      return;
    }
  }

  // Check password min length
  // PALITAN MO YUNG DATING PASSWORD LENGTH CHECK NG GANITO:
  const passVal = this.elements['password'].value;
  const hasUpper  = /[A-Z]/.test(passVal);
  const hasLower  = /[a-z]/.test(passVal);
  const hasNumber = /[0-9]/.test(passVal);

  if (passVal.length < 8 || !hasUpper || !hasLower || !hasNumber) {
    Swal.fire({
      icon: 'warning',
      title: 'Weak Password',
      text: 'Password must be at least 8 characters long and include an uppercase letter, lowercase letter, and a number.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // Check password match
  if (this.elements['password'].value !== this.elements['confirm_password'].value) {
    Swal.fire({
      icon: 'error',
      title: 'Password Mismatch',
      text: 'Your passwords do not match. Please try again.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // Check privacy checkbox
  if (!document.getElementById('privacy').checked) {
    Swal.fire({
      icon: 'warning',
      title: 'Terms Not Accepted',
      text: 'Please agree to the Terms of Service before continuing.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

    const bdate = new Date(this.elements['bdate'].value);
  const today = new Date();
  today.setHours(0, 0, 0, 0);
  if (bdate >= today) {
    Swal.fire({
      icon: 'warning',
      title: 'Invalid Date of Birth',
      text: 'Date of birth must be in the past.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  let age = today.getFullYear() - bdate.getFullYear();
  const hasHadBirthdayThisYear = (today.getMonth() > bdate.getMonth()) ||
    (today.getMonth() === bdate.getMonth() && today.getDate() >= bdate.getDate());
  if (!hasHadBirthdayThisYear) age--;

  if (age < 18) {
    Swal.fire({
      icon: 'warning',
      title: 'Age Requirement Not Met',
      text: 'You must be at least 18 years old to register as a jobseeker.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  const emailVal = this.elements['email'].value.trim();
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailPattern.test(emailVal)) {
    Swal.fire({
      icon: 'warning',
      title: 'Invalid Email',
      text: 'Please enter a valid email address (e.g. juan@email.com).',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // For contact number input validation
  const contactVal = this.elements['contact'].value.trim();
  const contactPattern = /^09\d{9}$/;
  if (!contactPattern.test(contactVal)) {
    Swal.fire({
      icon: 'warning',
      title: 'Invalid Contact Number',
      text: 'Please enter a valid PH mobile number (e.g. 09XX XXX XXXX).',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  const captchaResponse = grecaptcha.getResponse();
  if (!captchaResponse) {
    Swal.fire({
      icon: 'warning',
      title: 'CAPTCHA Required',
      text: 'Please check the "I\'m not a robot" box before signing up.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // All good — submit
  this.submit();
});

document.querySelector('input[name="contact"]').addEventListener('input', function() {
  this.value = this.value.replace(/[^0-9]/g, '');
});

<?php if ($error): ?>
Swal.fire({
    icon: 'error',
    title: 'Registration Failed',
    text: '<?= addslashes($error) ?>',
    confirmButtonColor: '#C0392B'
});
<?php endif; ?>

  function togglePassword(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const eyeIcon = document.getElementById(iconId);
    
    if (passwordInput.type === 'password') {
      passwordInput.type = 'text';
      // Binabago ang icon para maging "Eye Off" (may slash)
      eyeIcon.innerHTML = `
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
      `;
    } else {
      passwordInput.type = 'password';
      // Balik sa normal na "Eye" icon
      eyeIcon.innerHTML = `
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
      `;
    }
  }


  function validatePassword() {
    const password = document.getElementById('password').value;
    
    // Mga Regex para sa Requirements
    const hasLength = password.length >= 8;
    const hasUpper  = /[A-Z]/.test(password);
    const hasLower  = /[a-z]/.test(password);
    const hasNumber = /[0-9]/.test(password);

    // 1. I-update ang kulay ng text indicators
    updateReqStatus('req-length', hasLength);
    updateReqStatus('req-upper', hasUpper);
    updateReqStatus('req-lower', hasLower);
    updateReqStatus('req-number', hasNumber);

    // 2. Bilangin kung ilang rules ang napasa
    let passedRules = 0;
    if (hasLength) passedRules++;
    if (hasUpper) passedRules++;
    if (hasLower) passedRules++;
    if (hasNumber) passedRules++;

    // Kumuha ng reference sa 3 bars
    const b1 = document.getElementById('bar1');
    const b2 = document.getElementById('bar2');
    const b3 = document.getElementById('bar3');

    // I-reset muna sa default gray ang mga bars
    [b1, b2, b3].forEach(b => { b.className = 'h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300'; });

    // 3. I-light up ang lines depende sa score (Weak, Medium, Strong)
    if (passedRules > 0 && passedRules <= 2) {
      // Weak - Isang bar lang ang iilaw (Pula/Orange)
      b1.classList.remove('bg-gray-200');
      b1.classList.add('bg-red-500');
    } else if (passedRules === 3) {
      // Medium - Dalawang bars ang iilaw (Dilaw)
      [b1, b2].forEach(b => {
        b.classList.remove('bg-gray-200');
        b.classList.add('bg-yellow-500');
      });
    } else if (passedRules === 4) {
      // Strong - Lahat ng 3 bars iilaw (Green!)
      [b1, b2, b3].forEach(b => {
        b.classList.remove('bg-gray-200');
        b.classList.add('bg-green-500');
      });
    }
  }

  // Helper function para sa text checklist sa baba ng bar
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
  </script>
</body>
</html>