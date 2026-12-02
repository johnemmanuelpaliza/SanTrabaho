<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'save_company') {
    header('Content-Type: application/json');
    $ok = $employer->updateCompanyInfo($employerId, $_POST);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'save_contact') {
    header('Content-Type: application/json');
    $ok = $employer->updateContactInfo($employerId, $_POST);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'change_password') {
      header('Content-Type: application/json');
      if ($_POST['new_password'] !== $_POST['confirm_password']) {
          echo json_encode(['result' => 'mismatch']); exit;
      }
      $result = $employer->changePassword($employerId, $_POST['current_password'], $_POST['new_password']);
      echo json_encode(['result' => $result]);
      exit;
  }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'set_password') {
    header('Content-Type: application/json');
    if ($_POST['new_password'] !== $_POST['confirm_password']) {
        echo json_encode(['result' => 'mismatch']); exit;
    }
    $result = $employer->setInitialPassword($employerId, $_POST['new_password']);
    echo json_encode(['result' => $result]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'upload_logo') {
    header('Content-Type: application/json');

    if (empty($_FILES['logo']) || $_FILES['logo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'reason' => 'upload_error']);
        exit;
    }

    $file = $_FILES['logo'];
    $allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes, true)) {
        echo json_encode(['success' => false, 'reason' => 'invalid_type']);
        exit;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        echo json_encode(['success' => false, 'reason' => 'too_large']);
        exit;
    }

    $folder = __DIR__ . "/../../uploads/employer_logos/{$employerId}/";
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $randomName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath   = $folder . $randomName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'reason' => 'move_failed']);
        exit;
    }

    $relativePath = "uploads/employer_logos/{$employerId}/{$randomName}";
    $ok = $employer->submitLogoForReview($employerId, $relativePath);

    echo json_encode(['success' => $ok]);
    exit;
}

$data       = $employer->findById($employerId);
$hasPassword = !empty($data['password']);
$stats = $employer->getDashboardStats($employerId);

$incompleteProfileError = isset($_GET['error']) && $_GET['error'] === 'incomplete_profile'
    ? 'Please complete your company profile before accessing this feature.'
    : null;
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">My Profile</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Manage your company information and account details.</p>
  </div>

  <?php if (!empty($data['pending_changes'])): ?>
  <div class="mb-6" style="background:#FEF9E7; border:1px solid #F1C40F; border-radius:10px; padding:12px 16px; display:flex; align-items:center; gap:10px;">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B7950B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
      <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
    </svg>
    <p class="text-xs" style="color:#7D6608;">You have pending company information changes awaiting PESO review. Your current verified details remain active until approved.</p>
  </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- LEFT: Company Card -->
    <div class="lg:col-span-1 flex flex-col gap-5">

      <!-- Company identity card -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden;">
        <!-- Banner -->
        <div style="height:80px; background: linear-gradient(135deg, #C0392B 0%, #2C3E50 100%);"></div>
        <!-- Logo + name -->
        <div style="padding:0 20px 20px; margin-top:-28px;">
          <div id="logoContainer" style="position:relative; width:56px; height:56px; border-radius:12px; background:#fff; border:2px solid var(--border); display:flex; align-items:center; justify-content:center; margin-bottom:10px; box-shadow:0 2px 8px rgba(0,0,0,0.08); overflow:hidden; cursor:pointer;" onclick="document.getElementById('logoInput').click()">
            <?php if (!empty($data['logo_path'])): ?>
              <img src="../../<?= htmlspecialchars($data['logo_path']) ?>" alt="Company Logo" style="width:100%; height:100%; object-fit:cover;">
            <?php else: ?>
              <span style="font-size:1.3rem; font-weight:700; color:var(--red); font-family:'DM Serif Display',serif;"><?= htmlspecialchars(strtoupper(substr($data['company_name'],0,2))) ?></span>
            <?php endif; ?>
          <div style="position:absolute; inset:0; background:rgba(0,0,0,0.45); display:flex; align-items:center; justify-content:center; opacity:0; transition:opacity 0.2s;" onmouseover="this.style.opacity=1" onmouseout="this.style.opacity=0">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            </div>
          </div>
          <div style="position:absolute; margin-top:-14px; margin-left:44px; width:20px; height:20px; border-radius:50%; background:var(--red); border:2px solid #fff; display:flex; align-items:center; justify-content:center; pointer-events:none; box-shadow:0 1px 3px rgba(0,0,0,0.2);">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
          </div>
          <input type="file" id="logoInput" accept="image/png,image/jpeg,image/webp" style="display:none;" onchange="uploadLogo(this)"/>

          <?php if (!empty($data['pending_logo_path'])): ?>
            <div class="flex items-center gap-1.5 mb-2" style="background:#FEF9E7; border:1px solid #F1C40F; border-radius:6px; padding:4px 8px; width:fit-content;">
              <span style="width:6px;height:6px;border-radius:50%;background:#B7950B;display:inline-block;"></span>
              <span style="font-size:0.68rem; color:#7D6608; font-weight:500;">New picture pending PESO review</span>
            </div>
          <?php endif; ?>

          <p class="font-semibold text-sm" style="color:var(--text)"><?= htmlspecialchars($data['company_name']) ?></p>
          <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($data['industry']) ?></p>
          <p class="text-[10px] mt-1.5" style="color:var(--muted);">Click the logo to change it. <span style="font-style:italic;">Recommended: square image, min. 200×200px, max 2MB.</span></p>
          <?php
          $statusBadgeMap = [
              'verified' => ['#27AE60', 'Verified by PESO'],
              'pending'  => ['#B7950B', 'Pending Verification'],
              'rejected' => ['#C0392B', 'Verification Rejected'],
          ];
          [$dotColor, $statusLabel] = $statusBadgeMap[$data['verification_status']] ?? $statusBadgeMap['pending'];
          ?>
          <div class="flex items-center gap-1.5 mt-3">
            <span style="width:7px;height:7px;border-radius:50%;background:<?= $dotColor ?>;display:inline-block;"></span>
            <span class="text-xs font-medium" style="color:<?= $dotColor ?>"><?= $statusLabel ?></span>
          </div>
        </div>
      </div>

      <!-- Quick stats -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px 20px;">
        <p class="text-xs font-semibold uppercase tracking-wider mb-4" style="color:var(--muted)">Account Overview</p>
        <div class="flex flex-col gap-3">
          <div class="flex justify-between items-center">
            <span class="text-xs" style="color:var(--muted)">Active Postings</span>
            <span class="text-sm font-semibold" style="color:var(--text)"><?= $stats['active_jobs'] ?></span>
          </div>
          <div style="height:1px; background:var(--border)"></div>
          <div class="flex justify-between items-center">
            <span class="text-xs" style="color:var(--muted)">Total Applicants</span>
            <span class="text-sm font-semibold" style="color:var(--text)"><?= $stats['total_applicants'] ?></span>
          </div>
          <div style="height:1px; background:var(--border)"></div>
          <div class="flex justify-between items-center">
            <span class="text-xs" style="color:var(--muted)">Hired This Month</span>
            <span class="text-sm font-semibold" style="color:var(--text)"><?= $stats['hired_this_month'] ?></span>
          </div>
          <div style="height:1px; background:var(--border)"></div>
          <div class="flex justify-between items-center">
            <span class="text-xs" style="color:var(--muted)">Member Since</span>
            <span class="text-sm font-semibold" style="color:var(--text)"><?= date('M Y', strtotime($data['created_at'])) ?></span>
          </div>
        </div>
      </div>

      <!-- Contact PESO -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
        <p class="text-sm font-semibold" style="color:var(--text)">Need Help?</p>
        <p class="text-xs mt-1 mb-3" style="color:var(--muted)">Reach out to the PESO Santa Rosa office for concerns about your account or applications.</p>
        <a href="mailto:peso.santarosa@example.gov.ph" class="text-xs" style="display:flex; align-items:center; gap:8px; color:var(--text); margin-bottom:8px; text-decoration:none;">
          <svg class="w-4 h-4" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="m22 6-10 7L2 6"/></svg>
          peso.santarosa@example.gov.ph
        </a>
        <a href="tel:+63495555555" class="text-xs" style="display:flex; align-items:center; gap:8px; color:var(--text); text-decoration:none;">
          <svg class="w-4 h-4" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          (049) 555-5555
        </a>
      </div>
    </div>

    <!-- RIGHT: Edit form -->
    <div class="lg:col-span-2 flex flex-col gap-5">

      <!-- Company Information -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Company Information</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Update your business details.</p>
          </div>
          <button class="pr-btn" onclick="toggleEdit('companyForm', this)">Edit</button>
        </div>

        <div id="companyForm" class="flex flex-col gap-4">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Company / Business Name</label>
              <input id="cf_company_name" name="company_name" type="text" class="pr-field" value="<?= htmlspecialchars($data['company_name'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Industry</label>
              <select id="cf_industry" name="industry" class="pr-field pr-select" disabled>
                <?php
                $industries = [
                    'Manufacturing',
                    'Retail / Wholesale / Trading',
                    'IT / BPO / Professional Services',
                    'Food & Beverage / Hospitality',
                    'Construction / Engineering',
                    'Healthcare / Medical Services',
                    'Education / Academe',
                    'Government / LGU / GOCC',
                    'Local Private Manpower Agency',
                    'Overseas Recruitment Agency',
                    'Others',
                ];
                foreach ($industries as $ind):
                ?>
                  <option <?= $data['industry'] === $ind ? 'selected' : '' ?>><?= htmlspecialchars($ind) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div>
            <label class="pr-label">Business Address</label>
            <input id="cf_business_address" name="business_address" type="text" class="pr-field" value="<?= htmlspecialchars($data['business_address'] ?? '') ?>" disabled/>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">TIN / Business Registration No.</label>
              <input id="cf_tin" name="tin_business_reg" type="text" class="pr-field" value="<?= htmlspecialchars($data['tin_business_reg'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Company Website</label>
              <input id="cf_website" name="company_website" type="text" class="pr-field" value="<?= htmlspecialchars($data['company_website'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div id="companyActions" class="hidden flex gap-2 mt-1">
            <button class="pr-btn-primary" onclick="saveSection('companyForm', this)">Save Changes</button>
            <button class="pr-btn-ghost" onclick="cancelEdit('companyForm')">Cancel</button>
          </div>

        </div>
      </div>

      <!-- Contact Person -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Contact Person</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Primary point of contact for PESO communications.</p>
          </div>
          <button class="pr-btn" onclick="toggleEdit('contactForm', this)">Edit</button>
        </div>

        <div id="contactForm" class="flex flex-col gap-4">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Full Name</label>
              <input id="ct_contact_person" name="contact_person" type="text" class="pr-field" value="<?= htmlspecialchars($data['contact_person'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Position / Designation</label>
              <input id="ct_contact_position" name="contact_position" type="text" class="pr-field" value="<?= htmlspecialchars($data['contact_position'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Email Address</label>
              <input id="ct_contact_email" name="contact_email" type="email" class="pr-field" value="<?= htmlspecialchars($data['contact_email'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Contact Number</label>
              <input id="ct_contact" name="contact" type="tel" class="pr-field" value="<?= htmlspecialchars($data['contact'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div id="contactActions" class="hidden flex gap-2 mt-1">
            <button class="pr-btn-primary" onclick="saveSection('contactForm', this)">Save Changes</button>
            <button class="pr-btn-ghost" onclick="cancelEdit('contactForm')">Cancel</button>
          </div>

        </div>
      </div>

      <!-- Account Security -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Account Security</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Change your password.</p>
          </div>
        </div>

        <?php if ($hasPassword): ?>
        <div class="flex flex-col gap-4">
          <div>
            <label class="pr-label">Current Password</label>
            <div class="relative">
              <input id="pw_current" type="password" class="pr-field pr-10" placeholder="Enter current password"/>
              <button type="button" onclick="togglePassword('pw_current', 'eyeIconCur')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                <svg id="eyeIconCur" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </button>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">New Password</label>
              <div class="relative">
                <input id="pw_new" type="password" class="pr-field pr-10" placeholder="Min. 8 characters" oninput="validateNewPassword()"/>
                <button type="button" onclick="togglePassword('pw_new', 'eyeIconNew')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIconNew" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
              <label class="pr-label">Confirm New Password</label>
              <div class="relative">
                <input id="pw_confirm" type="password" class="pr-field pr-10" placeholder="Re-enter new password"/>
                <button type="button" onclick="togglePassword('pw_confirm', 'eyeIconConf')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIconConf" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
          <div>
              <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="changePassword()">Update Password</button>
            </div>
          </div>
          <?php else: ?>
          <div class="text-xs text-yellow-600">
            You signed up using Google. To set a password for manual login, enter one below.
          </div>
          <div class="flex flex-col gap-4 mt-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="pr-label">New Password</label>
                <div class="relative">
                  <input id="pw_new" type="password" class="pr-field pr-10" placeholder="Min. 8 characters" oninput="validateNewPassword()"/>
                  <button type="button" onclick="togglePassword('pw_new', 'eyeIconNew')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                    <svg id="eyeIconNew" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                <label class="pr-label">Confirm New Password</label>
                <div class="relative">
                  <input id="pw_confirm" type="password" class="pr-field pr-10" placeholder="Re-enter new password"/>
                  <button type="button" onclick="togglePassword('pw_confirm', 'eyeIconConf')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                    <svg id="eyeIconConf" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
            <div>
              <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="setPassword()">Set Password</button>
            </div>
          </div>
          <?php endif; ?>
      </div>

    </div>
  </div>

<script>
<?php if ($incompleteProfileError): ?>
Swal.fire({
  icon: 'warning',
  title: 'Complete Your Profile',
  text: '<?= addslashes($incompleteProfileError) ?>',
  confirmButtonColor: '#C0392B'
});
<?php endif; ?>
  
function toggleEdit(formId, btn) {
  const form = document.getElementById(formId);
  const actionsId = formId.replace('Form', 'Actions');
  const actions = document.getElementById(actionsId);
  form.querySelectorAll('input, select').forEach(f => f.disabled = false);
  actions.classList.remove('hidden');
  btn.style.display = 'none';
}

function cancelEdit(formId) {
  const form = document.getElementById(formId);
  const actionsId = formId.replace('Form', 'Actions');
  const actions = document.getElementById(actionsId);
  form.querySelectorAll('input, select').forEach(f => f.disabled = true);
  actions.classList.add('hidden');
  // Show edit button again
  form.closest('div[style]').querySelector('.pr-btn').style.display = '';
}

async function saveSection(formId, btn) {
  if (formId === 'companyForm') {
    const body = new URLSearchParams({
      ajax: 'save_company',
      company_name: document.getElementById('cf_company_name').value,
      industry: document.getElementById('cf_industry').value,
      business_address: document.getElementById('cf_business_address').value,
      tin_business_reg: document.getElementById('cf_tin').value,
      company_website: document.getElementById('cf_website').value,
    });
    const res = await fetch('my-profile.php', { method: 'POST', body });
    const data = await res.json();
    cancelEdit(formId);

    if (data.success) {
        const toast = document.createElement('div');
        toast.innerHTML = `<div style="display:flex;flex-direction:column;gap:3px;"><span style="font-weight:600;">✓ Changes submitted for PESO review</span><span style="font-size:0.75rem;opacity:0.85;">Company info updates require PESO approval before taking effect.</span></div>`;
        toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#B7950B;color:#fff;padding:12px 18px;border-radius:8px;font-size:0.82rem;font-weight:500;z-index:9999;font-family:DM Sans,sans-serif;box-shadow:0 4px 12px rgba(0,0,0,0.15);max-width:320px;';
        document.body.appendChild(toast);
        setTimeout(() => location.reload(), 1500);
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: 'Please check all fields and try again.', confirmButtonColor: '#C0392B' });
      }
      return;
    }
    

    if (formId === 'contactForm') {
        const body = new URLSearchParams({
          ajax: 'save_contact',
          contact_person: document.getElementById('ct_contact_person').value,
          contact_position: document.getElementById('ct_contact_position').value,
          contact_email: document.getElementById('ct_contact_email').value,
          contact: document.getElementById('ct_contact').value,
        });
        const res = await fetch('my-profile.php', { method: 'POST', body });
        const data = await res.json();
        cancelEdit(formId);

        if (data.success) {
          const toast = document.createElement('div');
          toast.textContent = '✓ Contact info updated.';
          toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#1E8449;color:#fff;padding:10px 18px;border-radius:8px;font-size:0.82rem;font-weight:500;z-index:9999;font-family:DM Sans,sans-serif;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
          document.body.appendChild(toast);
          setTimeout(() => toast.remove(), 2500);
        } else {
          Swal.fire({ icon: 'error', title: 'Failed', text: 'Please check all fields (valid email, valid PH mobile number).', confirmButtonColor: '#C0392B' });
        }
        return;
    }

  }


async function uploadLogo(input) {
  const file = input.files[0];
  if (!file) return;

  const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
  if (!allowedTypes.includes(file.type)) {
    Swal.fire({ icon: 'error', title: 'Invalid File', text: 'Only PNG, JPG, or WEBP images are allowed.', confirmButtonColor: '#C0392B' });
    input.value = '';
    return;
  }

  if (file.size > 2 * 1024 * 1024) {
    Swal.fire({ icon: 'warning', title: 'File Too Large', text: 'Maximum file size is 2MB.', confirmButtonColor: '#C0392B' });
    input.value = '';
    return;
  }

  const formData = new FormData();
  formData.append('ajax', 'upload_logo');
  formData.append('logo', file);

  const res = await fetch('my-profile.php', { method: 'POST', body: formData });
  const data = await res.json();

  if (data.success) {
    Swal.fire({
      icon: 'success',
      title: 'Submitted for Review',
      text: 'Your new profile picture has been submitted and is now pending PESO approval.',
      confirmButtonColor: '#C0392B'
    }).then(() => location.reload());
  } else {
    Swal.fire({ icon: 'error', title: 'Upload Failed', text: 'Something went wrong. Please try again.', confirmButtonColor: '#C0392B' });
  }
}

async function changePassword() {
  const body = new URLSearchParams({
    ajax: 'change_password',
    current_password: document.getElementById('pw_current').value,
    new_password: document.getElementById('pw_new').value,
    confirm_password: document.getElementById('pw_confirm').value,
  });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();

  const messages = {
    success: ['success', 'Password Updated', 'Your password has been changed successfully.'],
    wrong_current: ['error', 'Incorrect Password', 'Your current password is incorrect.'],
    weak: ['warning', 'Weak Password', 'New password must be at least 8 characters with uppercase, lowercase, and a number.'],
    mismatch: ['error', 'Password Mismatch', 'New password and confirmation do not match.'],
    no_password: ['info', 'Google Account', 'This account uses Google Sign-In and has no password set.'],
  };
  const [icon, title, text] = messages[data.result] || ['error', 'Failed', 'Something went wrong.'];
  Swal.fire({ icon, title, text, confirmButtonColor: '#C0392B' });

  if (data.result === 'success') {
    ['pw_current','pw_new','pw_confirm'].forEach(id => document.getElementById(id).value = '');
  }
}

async function setPassword() {
  const body = new URLSearchParams({
    ajax: 'set_password',
    new_password: document.getElementById('pw_new').value,
    confirm_password: document.getElementById('pw_confirm').value,
  });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();
  const messages = {
    success: ['success', 'Password Set', 'You can now log in manually using this password.'],
    weak: ['warning', 'Weak Password', 'Must be at least 8 characters with uppercase, lowercase, and a number.'],
    mismatch: ['error', 'Mismatch', 'Passwords do not match.'],
  };
  const [icon, title, text] = messages[data.result] || ['error', 'Failed', 'Something went wrong.'];
  Swal.fire({ icon, title, text, confirmButtonColor: '#C0392B' });
  if (data.result === 'success') location.reload();
}


function togglePassword(fieldId, iconId) {
  const field = document.getElementById(fieldId);
  field.type = field.type === 'password' ? 'text' : 'password';
}

function updateReqStatus(id, passed) {
  const el = document.getElementById(id);
  el.textContent = (passed ? '✓ ' : '✕ ') + el.textContent.slice(2);
  el.style.color = passed ? '#1E8449' : '';
}

function validateNewPassword() {
  const password = document.getElementById('pw_new').value;
  const hasLength = password.length >= 8;
  const hasUpper  = /[A-Z]/.test(password);
  const hasLower  = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);

  updateReqStatus('req-length', hasLength);
  updateReqStatus('req-upper', hasUpper);
  updateReqStatus('req-lower', hasLower);
  updateReqStatus('req-number', hasNumber);

  let passedRules = 0;
  if (hasLength) passedRules++;
  if (hasUpper) passedRules++;
  if (hasLower) passedRules++;
  if (hasNumber) passedRules++;

  const b1 = document.getElementById('bar1');
  const b2 = document.getElementById('bar2');
  const b3 = document.getElementById('bar3');
  [b1, b2, b3].forEach(b => { b.className = 'h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300'; });

  if (passedRules > 0 && passedRules <= 2) {
    b1.classList.remove('bg-gray-200'); b1.classList.add('bg-red-500');
  } else if (passedRules === 3) {
    [b1, b2].forEach(b => { b.classList.remove('bg-gray-200'); b.classList.add('bg-yellow-500'); });
  } else if (passedRules === 4) {
    [b1, b2, b3].forEach(b => { b.classList.remove('bg-gray-200'); b.classList.add('bg-green-500'); });
  }
}
</script>
</main>
</body>
</html>