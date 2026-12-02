<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'general') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'get_employer_profile') {
        $id = (int) $_POST['id'];
        echo json_encode([
            'employer'  => $admin->getEmployerById($id),
            'jobs'      => $admin->getEmployerJobs($id),
            'documents' => $admin->getEmployerDocuments($id),
            'lock_seconds' => $admin->getAccountLockSeconds('employer', $id),
            'can_unlock'   => $_SESSION['admin_role'] === 'super_admin',
        ]);
        exit;
    }
    if ($_POST['action'] === 'suspend_employer') {
        $admin->suspendEmployer((int) $_POST['id']);
        echo json_encode(['success' => true, 'status' => 'suspended']);
        exit;
    }
    if ($_POST['action'] === 'reactivate_employer') {
        $admin->reactivateEmployer((int) $_POST['id']);
        echo json_encode(['success' => true, 'status' => 'active']);
        exit;
    }
    if ($_POST['action'] === 'unlock_employer') {
        if ($_SESSION['admin_role'] !== 'super_admin') {
            echo json_encode(['success' => false, 'error' => 'Not allowed.']);
            exit;
        }
        echo json_encode($admin->unlockAccount('employer', (int) $_POST['id']));
        exit;
    }
    if ($_POST['action'] === 'search_employers') {
        $results = $admin->getAllEmployers(
            trim($_POST['search'] ?? ''),
            trim($_POST['status'] ?? ''),
            trim($_POST['verif'] ?? ''),
            trim($_POST['industry'] ?? ''),
            trim($_POST['date_from'] ?? ''),
            trim($_POST['date_to'] ?? '')
        );
        echo json_encode($results);
        exit;
    }
}

$search    = trim($_GET['search'] ?? '');
$status    = trim($_GET['status'] ?? '');
$verif     = trim($_GET['verif'] ?? '');
$industry  = trim($_GET['industry'] ?? '');
$dateFrom  = trim($_GET['date_from'] ?? '');
$dateTo    = trim($_GET['date_to'] ?? '');
$employers = $admin->getAllEmployers($search, $status, $verif, $industry, $dateFrom, $dateTo);
$industries = $admin->getDistinctEmployerIndustries();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Manage Employers</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">View and search registered employer records.</p>
  </div>

  <div class="flex gap-3 mb-5">
    <input id="searchInput" type="text" class="pr-field" style="flex:1;" placeholder="Search by company name or email..." value="<?= htmlspecialchars($search) ?>" oninput="liveSearch()"/>
    <select id="verifFilter" class="pr-field" style="width:150px;" onchange="liveSearch()">
      <option value="">All Verification</option>
      <option value="verified" <?= ($_GET['verif'] ?? '') === 'verified' ? 'selected' : '' ?>>Verified</option>
      <option value="pending" <?= ($_GET['verif'] ?? '') === 'pending' ? 'selected' : '' ?>>Pending</option>
      <option value="rejected" <?= ($_GET['verif'] ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
    </select>
    <select id="statusFilter" class="pr-field" style="width:150px;" onchange="liveSearch()">
      <option value="">All Status</option>
      <option value="active" <?= ($_GET['status'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="suspended" <?= ($_GET['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
    </select>
    <select id="industryFilter" class="pr-field" style="width:190px;" onchange="liveSearch()">
      <option value="">All Industries</option>
      <?php foreach ($industries as $ind): ?>
        <option value="<?= htmlspecialchars($ind) ?>" <?= ($_GET['industry'] ?? '') === $ind ? 'selected' : '' ?>><?= htmlspecialchars($ind) ?></option>
      <?php endforeach; ?>
    </select>
    <div class="flex items-center gap-1.5">
      <label for="dateFromFilter" class="text-xs" style="color:var(--muted)">Registered from</label>
      <input id="dateFromFilter" type="date" class="pr-field" style="width:150px;" value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>" onchange="liveSearch()"/>
    </div>
    <div class="flex items-center gap-1.5">
      <label for="dateToFilter" class="text-xs" style="color:var(--muted)">to</label>
      <input id="dateToFilter" type="date" class="pr-field" style="width:150px;" value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>" onchange="liveSearch()"/>
    </div>
  </div>

  <div id="employerList" class="flex flex-col gap-2">
    <?php if (empty($employers)): ?>
      <div class="flex justify-center items-center" style="height: 200px;">
        <p class="text-sm" style="color:var(--muted)">No employers found.</p>
      </div>
    <?php else: ?>
      <?php
        $statusColors = [
          'verified' => ['bg' => '#E8F5E9', 'text' => 'green'],
          'pending'  => ['bg' => '#FFF3E0', 'text' => 'orange'],
          'rejected' => ['bg' => 'var(--red-lt)', 'text' => 'var(--red)'],
        ];
      ?>
      <?php foreach ($employers as $emp): ?>
        <?php $sc = $statusColors[$emp['verification_status']]; ?>
        <div class="flex items-center justify-between" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px 18px; cursor:pointer;" onclick="viewEmployerProfile(<?= $emp['id'] ?>)">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($emp['company_name']) ?></p>
            <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($emp['industry']) ?> · <?= htmlspecialchars($emp['contact_person']) ?> · <?= htmlspecialchars($emp['email']) ?></p>
          </div>
          <div class="flex gap-2">
            <span style="background:<?= $sc['bg'] ?>; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:<?= $sc['text'] ?>;">
              <?= ucfirst($emp['verification_status']) ?>
            </span>
            <?php if ($emp['account_status'] === 'suspended'): ?>
              <span style="background:var(--red-lt); border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--red);">Suspended</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div id="empProfileModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:560px;">
      <h3 id="epName" class="text-lg font-semibold" style="color:var(--text)"></h3>
      <p id="epDetails" class="text-xs mt-1" style="color:var(--muted)"></p>

      <p class="text-xs font-medium mt-3" style="color:var(--muted)">Job Postings</p>
      <div id="epJobs" class="flex flex-col gap-1 mt-1"></div>

      <p class="text-xs font-medium mt-3" style="color:var(--muted)">Documents</p>
      <div id="epDocuments" class="flex flex-col gap-1 mt-1"></div>
      <div id="epLockBox" class="items-center justify-between" style="display:none; margin-top:12px; background:#FFF3E0; border:1px solid #FFE0B2; border-radius:8px; padding:10px 12px;">
        <span id="epLockText" class="text-xs" style="color:#B45309;"></span>
        <button id="epUnlockBtn" class="text-xs font-medium" style="color:var(--red); display:none;" onclick="unlockEmpAccount()">Unlock</button>
      </div>

      <div class="flex justify-between items-center mt-4">
        <button
          id="epActionBtn"
          class="text-xs font-medium px-3 py-1.5 rounded-md
                 bg-red-50 text-red-600 border border-red-100
                 hover:bg-red-100
                 transition-colors"
          onclick="toggleEmpStatus()">
        </button>

        <button
          class="text-xs font-medium px-3 py-1.5 rounded-md
                 bg-gray-100 text-gray-600 border border-gray-200
                 hover:bg-gray-200
                 transition-colors"
          onclick="closeEmpProfileModal()">
          Close
        </button>
      </div>
    </div>
  </div>

<script>
let currentEmployerId = null;
let currentEmpAccountStatus = null;
let empSearchDebounce = null;

const statusColors = {
  verified: {bg:'#E8F5E9', text:'green'},
  pending:  {bg:'#FFF3E0', text:'orange'},
  rejected: {bg:'var(--red-lt)', text:'var(--red)'}
};

function liveSearch() {
  clearTimeout(empSearchDebounce);
  empSearchDebounce = setTimeout(runSearch, 300);
}

function runSearch() {
  const search = document.getElementById('searchInput').value;
  const verif = document.getElementById('verifFilter').value;
  const status = document.getElementById('statusFilter').value;
  const industry = document.getElementById('industryFilter').value;
  const dateFrom = document.getElementById('dateFromFilter').value;
  const dateTo = document.getElementById('dateToFilter').value;

  fetch('manage-employers.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=search_employers&search=' + encodeURIComponent(search) + '&verif=' + encodeURIComponent(verif) + '&status=' + encodeURIComponent(status) + '&industry=' + encodeURIComponent(industry) + '&date_from=' + encodeURIComponent(dateFrom) + '&date_to=' + encodeURIComponent(dateTo)
  })
  .then(r => r.json())
  .then(renderEmployerList);
}

function renderEmployerList(employers) {
  const container = document.getElementById('employerList');
  if (!employers.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:200px;"><p class="text-sm" style="color:var(--muted)">No employers found.</p></div>';
    return;
  }
  container.innerHTML = employers.map(emp => {
    const sc = statusColors[emp.verification_status];
    return `
    <div class="flex items-center justify-between" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px 18px; cursor:pointer;" onclick="viewEmployerProfile(${emp.id})">
      <div>
        <p class="text-sm font-semibold" style="color:var(--text)">${emp.company_name}</p>
        <p class="text-xs mt-0.5" style="color:var(--muted)">${emp.industry} · ${emp.contact_person} · ${emp.email}</p>
      </div>
      <div class="flex gap-2">
        <span style="background:${sc.bg}; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:${sc.text};">
          ${emp.verification_status.charAt(0).toUpperCase() + emp.verification_status.slice(1)}
        </span>
        ${emp.account_status === 'suspended' ? '<span style="background:var(--red-lt); border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--red);">Suspended</span>' : ''}
      </div>
    </div>`;
  }).join('');
}

function viewEmployerProfile(id) {
  fetch('manage-employers.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_employer_profile&id=' + id
  })
  .then(r => r.json())
  .then(data => {
    const e = data.employer;
    currentEmployerId = e.id;
    currentEmpAccountStatus = e.account_status;

    document.getElementById('epName').textContent = e.company_name;
    document.getElementById('epDetails').innerHTML = `
    <div class="grid grid-cols-2 gap-x-6 gap-y-2.5">

      <div>
        <span class="text-[11px]"
          style="color:var(--muted)">
          Industry
        </span>
        <p class="text-xs mt-0.5 text-black">
          ${e.industry}
        </p>
      </div>

      <div>
        <span class="text-[11px]"
          style="color:var(--muted)">
          Contact Person
        </span>
        <p class="text-xs mt-0.5 text-black">
          ${e.contact_person}
          ${e.contact_position
            ? ' · ' + e.contact_position
            : ''}
        </p>
      </div>

      <div>
        <span class="text-[11px]"
          style="color:var(--muted)">
          Address
        </span>
        <p class="text-xs mt-0.5 text-black">
          ${e.business_address}
        </p>
      </div>

      <div>
        <span class="text-[11px]"
          style="color:var(--muted)">
          Contact
        </span>
        <p class="text-xs mt-0.5 text-black">
          ${e.contact}
        </p>
      </div>

      ${e.tin_business_reg ? `
        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            TIN / Reg. No.
          </span>
          <p class="text-xs mt-0.5 text-black">
            ${e.tin_business_reg}
          </p>
        </div>
      ` : ''}

      ${e.company_website ? `
        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Website
          </span>
          <a href="https://${e.company_website}"
            target="_blank"
            class="text-xs mt-0.5 inline-block
                   text-black hover:underline">
            ${e.company_website}
          </a>
        </div>
      ` : ''}

      <div>
        <span class="text-[11px]"
          style="color:var(--muted)">
          Registered
        </span>
        <p class="text-xs mt-0.5 text-black">
          ${e.created_at}
        </p>
      </div>

    </div>
  `;

    document.getElementById('epJobs').innerHTML = data.jobs.length
      ? data.jobs.map(j => `<div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px;">
          <span class="text-xs">${j.job_title}</span>
          <span class="text-xs" style="color:var(--muted)">${j.status} · ${j.vacancies} vacancies</span>
        </div>`).join('')
      : '<p class="text-xs" style="color:var(--muted)">No job postings yet.</p>';

    document.getElementById('epDocuments').innerHTML = data.documents.length
      ? data.documents.map(d => `<div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px;">
          <a href="../../${d.file_path}" target="_blank" class="text-xs" style="color:var(--red);">${d.document_type}</a>
          <span class="text-xs" style="color:var(--muted)">${d.status}</span>
        </div>`).join('')
      : '<p class="text-xs" style="color:var(--muted)">No documents uploaded.</p>';

    updateEmpActionBtn();
    const lockBox = document.getElementById('epLockBox');
    if (data.lock_seconds > 0) {
      const mins = Math.max(1, Math.ceil(data.lock_seconds / 60));
      document.getElementById('epLockText').textContent = 'Login locked after too many failed attempts. Auto-unlocks in about ' + mins + ' min.';
      document.getElementById('epUnlockBtn').style.display = data.can_unlock ? 'inline-block' : 'none';
      lockBox.style.display = 'flex';
    } else {
      lockBox.style.display = 'none';
    }
    document.getElementById('empProfileModal').style.display = 'flex';
  });
}

function updateEmpActionBtn() {
  const btn = document.getElementById('epActionBtn');
  if (currentEmpAccountStatus === 'suspended') {
    btn.textContent = 'Reactivate Account';
    btn.style.color = 'green';
  } else {
    btn.textContent = 'Suspend Account';
    btn.style.color = 'var(--red)';
  }
}

function toggleEmpStatus() {
  const action = currentEmpAccountStatus === 'suspended' ? 'reactivate_employer' : 'suspend_employer';
  Swal.fire({
    title: action === 'suspend_employer' ? 'Suspend this employer account?' : 'Reactivate this employer account?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('manage-employers.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=' + action + '&id=' + currentEmployerId
    })
    .then(r => r.json())
    .then(data => {
      currentEmpAccountStatus = data.status;
      updateEmpActionBtn();
      location.reload();
    });
  });
}
function unlockEmpAccount() {
  Swal.fire({
    title: 'Unlock this account?',
    text: 'The employer will be able to log in again right away.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Unlock',
    confirmButtonColor: '#C0392B'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('manage-employers.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=unlock_employer&id=' + currentEmployerId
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
function closeEmpProfileModal() {
  document.getElementById('empProfileModal').style.display = 'none';
}
</script>
</main>
</body>
</html>