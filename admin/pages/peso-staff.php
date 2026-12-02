<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'add_staff') {
        $err = $admin->validateStaffData($_POST);
        if ($err) {
            echo json_encode(['success' => false, 'message' => $err]);
            exit;
        }
        if ($admin->findByEmail(strtolower(trim($_POST['email'])))) {
            echo json_encode(['success' => false, 'message' => 'Email already in use.']);
            exit;
        }
        $admin->createStaff($_POST, (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'suspend_admin') {
        $admin->suspendAdmin((int)$_POST['id']);
        echo json_encode(['success' => true, 'status' => 'suspended']);
        exit;
    }
    if ($_POST['action'] === 'update_staff_module') {
        echo json_encode($admin->updateStaffModule((int)$_POST['id'], trim($_POST['assigned_module'] ?? '')));
        exit;
    }
    if ($_POST['action'] === 'unlock_admin') {
        echo json_encode($admin->unlockAdmin((int)$_POST['id']));
        exit;
    }
    if ($_POST['action'] === 'reactivate_admin') {
        $admin->reactivateAdmin((int)$_POST['id']);
        echo json_encode(['success' => true, 'status' => 'active']);
        exit;
    }
}

$admins = $admin->getAllAdmins();
foreach ($admins as &$a) {
    $a['lock_seconds'] = LoginThrottle::emailLockSeconds($a['email'], 'admin');
    unset($a['password']);
}
unset($a);
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6 flex items-center justify-between">
    <div>
      <h2 class="text-xl font-semibold" style="color:var(--text)">PESO Staff</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Manage admin accounts.</p>
    </div>
    <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="openAddStaffModal()">Add Staff Admin</button>
  </div>

  <div class="mb-4">
    <input id="staffSearch" type="text" class="pr-field" style="max-width:320px;" placeholder="Search by name or email..." oninput="filterStaffList()"/>
  </div>

  <div id="staffList" class="flex flex-col gap-2">
    <?php foreach ($admins as $a): ?>
      <div class="flex items-center justify-between staff-row" data-search="<?= htmlspecialchars(strtolower($a['fname'].' '.$a['lname'].' '.$a['email'])) ?>" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px 18px; cursor:pointer;" onclick="viewStaffDetails(<?= $a['id'] ?>)">
        <div>
          <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($a['fname'] . ' ' . $a['lname']) ?></p>
          <p class="text-xs mt-0.5" style="color:var(--muted)">
            <?= htmlspecialchars($a['email']) ?> · <?= $a['role'] === 'super_admin' ? 'Super Admin' : 'Staff Admin (' . htmlspecialchars(Admin::MODULE_LABELS[$a['assigned_module']] ?? '—') . ')' ?>
            <?= $a['created_by_name'] ? ' · added by ' . htmlspecialchars($a['created_by_name']) : '' ?>
          </p>
        </div>
        <?php if ($a['role'] === 'staff_admin'): ?>
          <div class="flex gap-2 items-center">
            <?php if (!empty($a['lock_seconds'])): ?>
              <span style="background:#FFF3E0; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:#B45309;">Locked</span>
              <button class="mj-btn-ghost" onclick="event.stopPropagation(); unlockAdmin(<?= $a['id'] ?>)">Unlock</button>
            <?php endif; ?>
            <?php if (!$a['is_active']): ?>
              <span style="background:var(--red-lt); border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--red);">Suspended</span>
            <?php endif; ?>
            <button class="mj-btn-ghost" onclick="event.stopPropagation(); toggleAdminStatus(<?= $a['id'] ?>, <?= $a['is_active'] ? 'true' : 'false' ?>)"><?= $a['is_active'] ? 'Suspend' : 'Reactivate' ?></button>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="addStaffModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:440px;">
      <h3 class="text-lg font-semibold" style="color:var(--text)">Add Staff Admin</h3>
      <label class="mj-modal-label mt-3">First Name</label>
      <input id="staffFname" class="mj-modal-field" placeholder="e.g. Juan" maxlength="100"/>
      <label class="mj-modal-label mt-3">Last Name</label>
      <input id="staffLname" class="mj-modal-field" placeholder="e.g. Dela Cruz" maxlength="100"/>
      <label class="mj-modal-label mt-3">Email</label>
      <input id="staffEmail" type="email" class="mj-modal-field" placeholder="e.g. staff@pesosantarosa.gov.ph" maxlength="255"/>
      <label class="mj-modal-label mt-3">Role</label>
      <select id="staffModule" class="mj-modal-field">
        <option value="" disabled selected>Select a role...</option>
        <option value="verification">Verification Officer</option>
        <option value="job_approval">Job Post Reviewer</option>
        <option value="referrals">Referral Officer</option>
        <option value="general">General Staff</option>
      </select>
      <label class="mj-modal-label mt-3">Password</label>
      <div class="relative">
        <input id="staffPassword" type="password" class="mj-modal-field pr-10" placeholder="Create a password" oninput="checkPasswordRequirements()"/>
        <button type="button" onclick="toggleStaffPassword()" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500">
          <svg id="staffEyeIcon" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
          </svg>
        </button>
      </div>
      <div class="flex flex-col gap-0.5 mt-2" style="font-size:0.72rem;">
        <span id="reqUpper" style="color:var(--muted)">• Uppercase letter (A-Z)</span>
        <span id="reqLower" style="color:var(--muted)">• Lowercase letter (a-z)</span>
        <span id="reqNumber" style="color:var(--muted)">• Number (0-9)</span>
        <span id="reqLength" style="color:var(--muted)">• At least 8 characters</span>
      </div>
      <div class="flex items-center justify-between mt-4">
        <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="submitAddStaff()">Create Account</button>
        <button class="text-xs" style="color:var(--muted)" onclick="closeAddStaffModal()">Cancel</button>
      </div>
    </div>
  </div>

  <div id="staffDetailModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:400px;">
      <h3 id="sdName" class="text-lg font-semibold" style="color:var(--text)"></h3>
      <p id="sdRole" class="text-xs mt-1" style="color:var(--muted)"></p>
      <p id="sdEmail" class="text-xs mt-2" style="color:var(--text)"></p>
      <p id="sdMeta" class="text-xs mt-1" style="color:var(--muted)"></p>
      <div id="sdRoleEdit" class="mt-4" style="display:none;">
        <label class="mj-modal-label">Change Role</label>
        <select id="sdModuleSelect" class="mj-modal-field">
          <option value="verification">Verification Officer</option>
          <option value="job_approval">Job Post Reviewer</option>
          <option value="referrals">Referral Officer</option>
          <option value="general">General Staff</option>
        </select>
        <button class="pr-btn-primary mt-2" style="width:auto; padding:0.5rem 1.2rem;" onclick="saveStaffModule()">Save Role</button>
      </div>
      <button class="mt-4 text-xs" style="color:var(--muted); display:block;" onclick="closeStaffDetailModal()">Close</button>
    </div>
  </div>

<script>
const adminsData = <?= json_encode($admins) ?>;
let currentStaffId = null;
const moduleLabels = {
  verification: 'Verification Officer',
  job_approval: 'Job Post Reviewer',
  referrals: 'Referral Officer',
  general: 'General Staff'
};

function filterStaffList() {
  const q = document.getElementById('staffSearch').value.toLowerCase();
  document.querySelectorAll('.staff-row').forEach(row => {
    row.style.display = row.dataset.search.includes(q) ? 'flex' : 'none';
  });
}

function viewStaffDetails(id) {
  const a = adminsData.find(x => x.id == id);
  if (!a) return;
  document.getElementById('sdName').textContent = a.fname + ' ' + a.lname;
  document.getElementById('sdRole').textContent = a.role === 'super_admin' ? 'Super Admin' : 'Staff Admin — ' + (moduleLabels[a.assigned_module] || '—');
  document.getElementById('sdEmail').textContent = a.email;
  document.getElementById('sdMeta').textContent = 'Added: ' + a.created_at + (a.created_by_name ? ' · by ' + a.created_by_name : '');
    currentStaffId = a.id;
  const editBox = document.getElementById('sdRoleEdit');
  if (a.role === 'staff_admin') {
    document.getElementById('sdModuleSelect').value = a.assigned_module || 'general';
    editBox.style.display = 'block';
  } else {
    editBox.style.display = 'none';
  }
  document.getElementById('staffDetailModal').style.display = 'flex';
}
function closeStaffDetailModal() {
  document.getElementById('staffDetailModal').style.display = 'none';
}

function toggleStaffPassword() {
  const input = document.getElementById('staffPassword');
  const icon = document.getElementById('staffEyeIcon');
  if (input.type === 'password') {
    input.type = 'text';
    icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />`;
  } else {
    input.type = 'password';
    icon.innerHTML = `<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />`;
  }
}

function checkPasswordRequirements() {
  const pw = document.getElementById('staffPassword').value;
  setReq('reqUpper', /[A-Z]/.test(pw));
  setReq('reqLower', /[a-z]/.test(pw));
  setReq('reqNumber', /[0-9]/.test(pw));
  setReq('reqLength', pw.length >= 8);
}

function setReq(id, passed) {
  document.getElementById(id).style.color = passed ? 'green' : 'var(--muted)';
}
function passwordMeetsRequirements() {
  const pw = document.getElementById('staffPassword').value;
  return /[A-Z]/.test(pw) && /[a-z]/.test(pw) && /[0-9]/.test(pw) && pw.length >= 8;
}

function openAddStaffModal() {
  ['staffFname', 'staffLname', 'staffEmail', 'staffPassword'].forEach(id => document.getElementById(id).value = '');
  document.getElementById('staffModule').value = '';
  checkPasswordRequirements();
  document.getElementById('addStaffModal').style.display = 'flex';
}
function closeAddStaffModal() { document.getElementById('addStaffModal').style.display = 'none'; }

function submitAddStaff() {
  if (!passwordMeetsRequirements()) {
    Swal.fire('Weak Password', 'Password must have uppercase, lowercase, number, and be at least 8 characters.', 'warning');
    return;
  }

  const params = new URLSearchParams({
    action: 'add_staff',
    fname: document.getElementById('staffFname').value,
    lname: document.getElementById('staffLname').value,
    email: document.getElementById('staffEmail').value,
    password: document.getElementById('staffPassword').value,
    assigned_module: document.getElementById('staffModule').value
  });
  fetch('peso-staff.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: params.toString()
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      Swal.fire('Success', 'Staff admin account created.', 'success').then(() => location.reload());
    } else {
      Swal.fire('Error', data.message || 'Failed to create account.', 'error');
    }
  });
}

function unlockAdmin(id) {
  Swal.fire({
    title: 'Unlock this staff admin?',
    text: 'They will be able to log in again right away.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Unlock',
    confirmButtonColor: '#C0392B'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('peso-staff.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=unlock_admin&id=' + id
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Account Unlocked', timer: 1500, showConfirmButton: false })
          .then(() => location.reload());
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.error || 'Could not unlock.', confirmButtonColor: '#C0392B' });
      }
    });
  });
}
    
function saveStaffModule() {
  const module = document.getElementById('sdModuleSelect').value;
  Swal.fire({
    title: 'Change this staff role?',
    text: 'Their module access will change the next time they log in.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Save',
    confirmButtonColor: '#C0392B'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('peso-staff.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=update_staff_module&id=' + currentStaffId + '&assigned_module=' + encodeURIComponent(module)
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        Swal.fire({ icon: 'success', title: 'Role Updated', timer: 1500, showConfirmButton: false })
          .then(() => location.reload());
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Could not update role.', confirmButtonColor: '#C0392B' });
      }
    });
  });
}
function toggleAdminStatus(id, isActive) {
  const action = isActive ? 'suspend_admin' : 'reactivate_admin';
  Swal.fire({
    title: isActive ? 'Suspend this staff admin?' : 'Reactivate this staff admin?',
    text: isActive ? 'They will not be able to log in while suspended.' : '',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('peso-staff.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=' + action + '&id=' + id
    })
    .then(() => location.reload());
  });
}
</script>
</main>
</body>
</html>