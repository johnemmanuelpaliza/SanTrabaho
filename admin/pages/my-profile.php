<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$db      = Database::getConnection();
$adminId = (int) $_SESSION['admin_id'];

// ---- AJAX handlers ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');

    if ($_POST['ajax'] === 'save_profile') {
        $fname = trim($_POST['fname'] ?? '');
        $lname = trim($_POST['lname'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));

        if ($fname === '' || $lname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false]);
            exit;
        }

        // Email uniqueness (excluding self)
        $check = $db->prepare('SELECT id FROM admins WHERE email = ? AND id != ?');
        $check->execute([$email, $adminId]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'reason' => 'email_taken']);
            exit;
        }

        $stmt = $db->prepare('UPDATE admins SET fname = ?, lname = ?, email = ? WHERE id = ?');
        $stmt->execute([$fname, $lname, $email, $adminId]);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($_POST['ajax'] === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $db->prepare('SELECT password FROM admins WHERE id = ?');
        $stmt->execute([$adminId]);
        $hash = $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            echo json_encode(['result' => 'wrong_current']);
            exit;
        }

        $isStrong = strlen($new) >= 8 && preg_match('/[A-Z]/', $new) && preg_match('/[a-z]/', $new) && preg_match('/[0-9]/', $new);
        if (!$isStrong) {
            echo json_encode(['result' => 'weak']);
            exit;
        }
        
        if ($confirm === '') {
            echo json_encode(['result' => 'confirm_required']);
            exit;
        }

        if ($new !== $confirm) {
            echo json_encode(['result' => 'mismatch']);
            exit;
        }

        $db->prepare('UPDATE admins SET password = ? WHERE id = ?')
           ->execute([password_hash($new, PASSWORD_BCRYPT), $adminId]);
        echo json_encode(['result' => 'success']);
        exit;
    }

    echo json_encode(['success' => false]);
    exit;
}

// ---- Page load ----
$stmt = $db->prepare('SELECT * FROM admins WHERE id = ?');
$stmt->execute([$adminId]);
$data = $stmt->fetch();

if (!$data) {
    header('Location: ../peso-access.php');
    exit;
}
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">My Profile</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Manage your account details.</p>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- LEFT: Identity Card -->
    <div class="lg:col-span-1 flex flex-col gap-5">
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden;">
        <div style="height:80px; background: linear-gradient(135deg, #C0392B 0%, #2C3E50 100%);"></div>
        <div style="padding:0 20px 20px; margin-top:-28px;">
          <div style="width:56px; height:56px; border-radius:12px; background:#fff; border:2px solid var(--border); display:flex; align-items:center; justify-content:center; margin-bottom:10px; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <span style="font-size:1.1rem; font-weight:700; color:var(--red); font-family:'DM Serif Display',serif;">
              <?= htmlspecialchars(strtoupper(substr($data['fname'],0,1) . substr($data['lname'],0,1))) ?>
            </span>
          </div>
          <p class="font-semibold text-sm" style="color:var(--text)"><?= htmlspecialchars($data['fname'] . ' ' . $data['lname']) ?></p>
          <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($data['email']) ?></p>
          <?php
          $moduleLabels = [
              'verification' => 'Verification Officer',
              'job_approval' => 'Job Post Reviewer',
              'referrals'    => 'Referral Officer',
              'general'      => 'General Staff',
          ];
          $roleBadgeMap = [
              'super_admin' => ['#C0392B', 'Super Admin'],
              'staff_admin' => ['#2C3E50', 'Staff Admin — ' . ($moduleLabels[$data['assigned_module']] ?? '—')],
          ];
          [$dotColor, $roleLabel] = $roleBadgeMap[$data['role']] ?? $roleBadgeMap['staff_admin'];
          ?>
          <div class="flex items-center gap-1.5 mt-3">
            <span style="width:7px;height:7px;border-radius:50%;background:<?= $dotColor ?>;display:inline-block;"></span>
            <span class="text-xs font-medium" style="color:<?= $dotColor ?>"><?= $roleLabel ?></span>
          </div>
        </div>
      </div>

      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px 20px;">
        <p class="text-xs font-semibold uppercase tracking-wider mb-4" style="color:var(--muted)">Account Overview</p>
        <div class="flex flex-col gap-3">
          <div style="height:1px; background:var(--border)"></div>
          <div class="flex justify-between items-center">
            <span class="text-xs" style="color:var(--muted)">Member Since</span>
            <span class="text-sm font-semibold" style="color:var(--text)"><?= date('M Y', strtotime($data['created_at'])) ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT: Edit form -->
    <div class="lg:col-span-2 flex flex-col gap-5">

      <!-- Basic Information -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Basic Information</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Update your name and email address.</p>
          </div>
          <button class="pr-btn" onclick="toggleEdit('profileForm', this)">Edit</button>
        </div>

        <div id="profileForm" class="flex flex-col gap-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">First Name</label>
              <input id="pf_fname" name="fname" type="text" class="pr-field" value="<?= htmlspecialchars($data['fname']) ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Last Name</label>
              <input id="pf_lname" name="lname" type="text" class="pr-field" value="<?= htmlspecialchars($data['lname']) ?>" disabled/>
            </div>
          </div>

          <div>
            <label class="pr-label">Email Address</label>
            <input id="pf_email" name="email" type="email" class="pr-field" value="<?= htmlspecialchars($data['email']) ?>" disabled/>
          </div>

          <div id="profileActions" class="hidden flex gap-2 mt-1">
            <button class="pr-btn-primary" onclick="saveProfile(this)">Save Changes</button>
            <button class="pr-btn-ghost" onclick="cancelEdit('profileForm')">Cancel</button>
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

        <div class="flex flex-col gap-4">
          <div>
            <label class="pr-label">Current Password</label>
            <div class="relative">
              <input id="pw_current" type="password" class="pr-field pr-10" placeholder="Enter current password"/>
              <button type="button" onclick="togglePassword('pw_current')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                <button type="button" onclick="togglePassword('pw_new')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                <button type="button" onclick="togglePassword('pw_confirm')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
      </div>

    </div>
  </div>

<script>
function toggleEdit(formId, btn) {
  const form = document.getElementById(formId);
  const actions = document.getElementById(formId.replace('Form', 'Actions'));
  form.querySelectorAll('input').forEach(f => f.disabled = false);
  actions.classList.remove('hidden');
  btn.style.display = 'none';
}

function cancelEdit(formId) {
  const form = document.getElementById(formId);
  const actions = document.getElementById(formId.replace('Form', 'Actions'));
  form.querySelectorAll('input').forEach(f => f.disabled = true);
  actions.classList.add('hidden');
  form.closest('div[style]').querySelector('.pr-btn').style.display = '';
}

async function saveProfile(btn) {
  const body = new URLSearchParams({
    ajax: 'save_profile',
    fname: document.getElementById('pf_fname').value,
    lname: document.getElementById('pf_lname').value,
    email: document.getElementById('pf_email').value,
  });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();
  cancelEdit('profileForm');

  if (data.success) {
    Swal.fire({ icon: 'success', title: 'Profile Updated', confirmButtonColor: '#C0392B', timer: 1800, showConfirmButton: false });
  } else if (data.reason === 'email_taken') {
    Swal.fire({ icon: 'error', title: 'Email Already Used', text: 'That email is already registered to another account.', confirmButtonColor: '#C0392B' });
  } else {
    Swal.fire({ icon: 'error', title: 'Failed', text: 'Please check all fields and try again.', confirmButtonColor: '#C0392B' });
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
    confirm_required: ['warning', 'Confirm Your Password', 'Please confirm your new password.'],
  };
  const [icon, title, text] = messages[data.result] || ['error', 'Failed', 'Something went wrong.'];
  Swal.fire({ icon, title, text, confirmButtonColor: '#C0392B' });

  if (data.result === 'success') {
    ['pw_current','pw_new','pw_confirm'].forEach(id => document.getElementById(id).value = '');
  }
}

function togglePassword(fieldId) {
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

  let passedRules = [hasLength, hasUpper, hasLower, hasNumber].filter(Boolean).length;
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