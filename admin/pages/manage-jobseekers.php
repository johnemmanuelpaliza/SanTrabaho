<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && !in_array($_SESSION['admin_assigned_module'] ?? null, ['referrals', 'general'])) {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'get_jobseeker_profile') {
        $id = (int) $_POST['id'];
        echo json_encode([
            'jobseeker'    => $admin->getJobseekerProfile($id),
            'skills'       => $admin->getJobseekerSkills($id),
            'applications' => $admin->getJobseekerApplications($id),
            'lock_seconds' => $admin->getAccountLockSeconds('jobseeker', $id),
            'can_unlock'   => $_SESSION['admin_role'] === 'super_admin',
        ]);
        exit;
    }
    if ($_POST['action'] === 'suspend_jobseeker') {
        $admin->suspendJobseeker((int) $_POST['id']);
        echo json_encode(['success' => true, 'status' => 'suspended']);
        exit;
    }
    if ($_POST['action'] === 'reactivate_jobseeker') {
        $admin->reactivateJobseeker((int) $_POST['id']);
        echo json_encode(['success' => true, 'status' => 'active']);
        exit;
    }
    if ($_POST['action'] === 'unlock_jobseeker') {
        if ($_SESSION['admin_role'] !== 'super_admin') {
            echo json_encode(['success' => false, 'error' => 'Not allowed.']);
            exit;
        }
        echo json_encode($admin->unlockAccount('jobseeker', (int) $_POST['id']));
        exit;
    }
    if ($_POST['action'] === 'search_jobseekers') {
        $results = $admin->getAllJobseekers(
            trim($_POST['search'] ?? ''),
            trim($_POST['status'] ?? ''),
            trim($_POST['province'] ?? ''),
            trim($_POST['education'] ?? ''),
            $_POST['skills'] ?? [],
            trim($_POST['date_from'] ?? ''),
            trim($_POST['date_to'] ?? '')
        );
        echo json_encode($results);
        exit;
    }
}

$search     = trim($_GET['search'] ?? '');
$status     = trim($_GET['status'] ?? '');
$province   = trim($_GET['province'] ?? '');
$education  = trim($_GET['education'] ?? '');
$skills     = $_GET['skills'] ?? [];
$dateFrom   = trim($_GET['date_from'] ?? '');
$dateTo     = trim($_GET['date_to'] ?? '');
$jobseekers = $admin->getAllJobseekers($search, $status, $province, $education, $skills, $dateFrom, $dateTo);
$allSkills  = $admin->getDistinctSkills();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Manage Jobseekers</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">View and search registered jobseeker records.</p>
  </div>

  <div class="flex gap-3 mb-3 flex-wrap">
    <input id="searchInput" type="text" class="pr-field" style="flex:1; min-width:220px;" placeholder="Search by name or email..." value="<?= htmlspecialchars($search) ?>" oninput="liveSearch()"/>
    <select id="statusFilter" class="pr-field" style="width:160px;" onchange="liveSearch()">
      <option value="" <?= $status === '' ? 'selected' : '' ?>>All Status</option>
      <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
      <option value="suspended" <?= $status === 'suspended' ? 'selected' : '' ?>>Suspended</option>
    </select>
    <select id="educationFilter" class="pr-field" style="width:170px;" onchange="liveSearch()">
      <option value="">All Education Levels</option>
      <option value="High School" <?= $education === 'High School' ? 'selected' : '' ?>>High School</option>
      <option value="Vocational" <?= $education === 'Vocational' ? 'selected' : '' ?>>Vocational</option>
      <option value="College Level" <?= $education === 'College Level' ? 'selected' : '' ?>>College Level</option>
      <option value="Bachelor's Degree" <?= $education === "Bachelor's Degree" ? 'selected' : '' ?>>Bachelor's Degree</option>
      <option value="Master's Degree" <?= $education === "Master's Degree" ? 'selected' : '' ?>>Master's Degree</option>
    </select>
  </div>

  <div class="flex gap-3 mb-5 flex-wrap items-center">
    <select id="regionFilter" class="pr-field" style="width:190px;" onchange="onRegionChange()">
      <option value="">All Regions</option>
    </select>
    <select id="provinceFilter" class="pr-field" style="width:190px;" onchange="liveSearch()" disabled>
      <option value="">All Provinces</option>
    </select>

    <div class="pr-field flex items-center gap-2" style="width:220px; position:relative; cursor:pointer;" onclick="toggleSkillsDropdown(event)">
      <span id="skillsFilterLabel" style="color:var(--muted); font-size:0.85rem;">All Skills</span>
      <div id="skillsDropdown" style="display:none; position:absolute; top:110%; left:0; background:#fff; border:1px solid var(--border); border-radius:8px; padding:8px; max-height:220px; overflow-y:auto; z-index:20; width:100%;">
        <?php foreach ($allSkills as $skill): ?>
          <label class="flex items-center gap-2 text-xs" style="padding:4px 2px; cursor:pointer;">
            <input type="checkbox" class="skillCheckbox" value="<?= htmlspecialchars($skill) ?>" <?= in_array($skill, $skills, true) ? 'checked' : '' ?> onchange="onSkillsChange()"/>
            <?= htmlspecialchars($skill) ?>
          </label>
        <?php endforeach; ?>
        <?php if (empty($allSkills)): ?>
          <p class="text-xs" style="color:var(--muted); padding:4px 2px;">No skills recorded yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="flex items-center gap-1.5">
      <label for="dateFromFilter" class="text-xs" style="color:var(--muted)">Registered from</label>
      <input id="dateFromFilter" type="date" class="pr-field" style="width:150px;" value="<?= htmlspecialchars($_GET['date_from'] ?? '') ?>" onchange="liveSearch()"/>
    </div>
    <div class="flex items-center gap-1.5">
      <label for="dateToFilter" class="text-xs" style="color:var(--muted)">to</label>
      <input id="dateToFilter" type="date" class="pr-field" style="width:150px;" value="<?= htmlspecialchars($_GET['date_to'] ?? '') ?>" onchange="liveSearch()"/>
    </div>
  </div>

  <div id="jobseekerList" class="flex flex-col gap-2">
    <?php if (empty($jobseekers)): ?>
      <div class="flex justify-center items-center" style="height: 200px;">
        <p class="text-sm" style="color:var(--muted)">No jobseekers found.</p>
      </div>
    <?php else: ?>
      <?php foreach ($jobseekers as $js): ?>
        <div class="flex items-center justify-between" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px 18px; cursor:pointer;" onclick="viewProfile(<?= $js['id'] ?>)">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($js['fname'] . ' ' . $js['lname']) ?></p>
            <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($js['email']) ?> · <?= htmlspecialchars($js['education_level']) ?> · <?= (int)$js['experience_years'] ?>y exp</p>
          </div>
          <div class="flex gap-2">
            <span style="background:<?= $js['is_verified'] ? '#E8F5E9' : '#F5F5F5' ?>; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:<?= $js['is_verified'] ? 'green' : 'var(--muted)' ?>;">
              <?= $js['is_verified'] ? 'Verified' : 'Unverified' ?>
            </span>
            <?php if ($js['account_status'] === 'suspended'): ?>
              <span style="background:var(--red-lt); border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--red);">Suspended</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div id="profileModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:560px;">
      <h3 id="pmName" class="text-lg font-semibold" style="color:var(--text)"></h3>
      <p id="pmContact" class="text-xs mt-1" style="color:var(--muted)"></p>
      <p id="pmEducation" class="text-xs mt-2" style="color:var(--text)"></p>

      <p class="text-xs font-medium mt-3" style="color:var(--muted)">Skills</p>
      <div id="pmSkills" class="flex flex-wrap gap-1 mt-1"></div>

      <p class="text-xs font-medium mt-3" style="color:var(--muted)">Applications</p>
      <div id="pmApplications" class="flex flex-col gap-1 mt-1"></div>
      <div id="pmLockBox" class="items-center justify-between" style="display:none; margin-top:12px; background:#FFF3E0; border:1px solid #FFE0B2; border-radius:8px; padding:10px 12px;">
        <span id="pmLockText" class="text-xs" style="color:#B45309;"></span>
        <button id="pmUnlockBtn" class="text-xs font-medium" style="color:var(--red); display:none;" onclick="unlockAccount()">Unlock</button>
      </div>

      <div class="flex justify-between items-center mt-4">
        <button id="pmActionBtn" class="text-xs" onclick="toggleStatus()"></button>
        <button class="text-xs" style="color:var(--muted)" onclick="closeProfileModal()">Close</button>
      </div>
    </div>
  </div>

<script>
let currentJobseekerId = null;
let currentAccountStatus = null;
let searchDebounce = null;

const PSGC_BASE = 'https://psgc.gitlab.io/api';

function loadRegions() {
  fetch(PSGC_BASE + '/regions/')
    .then(r => r.json())
    .then(regions => {
      regions.sort((a, b) => a.name.localeCompare(b.name));
      const sel = document.getElementById('regionFilter');
      regions.forEach(r => {
        const opt = document.createElement('option');
        opt.value = r.code;
        opt.textContent = r.name;
        sel.appendChild(opt);
      });
    })
    .catch(() => {});
}
loadRegions();

function onRegionChange() {
  const regionCode = document.getElementById('regionFilter').value;
  const provinceSel = document.getElementById('provinceFilter');
  provinceSel.innerHTML = '<option value="">All Provinces</option>';

  if (!regionCode) {
    provinceSel.disabled = true;
    liveSearch();
    return;
  }

  fetch(PSGC_BASE + '/regions/' + regionCode + '/provinces/')
    .then(r => r.json())
    .then(provinces => {
      provinces.sort((a, b) => a.name.localeCompare(b.name));
      provinces.forEach(p => {
        const opt = document.createElement('option');
        opt.value = p.name;
        opt.textContent = p.name;
        provinceSel.appendChild(opt);
      });
      provinceSel.disabled = false;
      liveSearch();
    })
    .catch(() => { provinceSel.disabled = true; });
}

function toggleSkillsDropdown(e) {
  e.stopPropagation();
  const dd = document.getElementById('skillsDropdown');
  dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', () => {
  document.getElementById('skillsDropdown').style.display = 'none';
});

function getSelectedSkills() {
  return Array.from(document.querySelectorAll('.skillCheckbox:checked')).map(cb => cb.value);
}

function onSkillsChange() {
  const selected = getSelectedSkills();
  document.getElementById('skillsFilterLabel').textContent = selected.length ? selected.length + ' skill(s) selected' : 'All Skills';
  liveSearch();
}

function liveSearch() {
  clearTimeout(searchDebounce);
  searchDebounce = setTimeout(runSearch, 300);
}

function runSearch() {
  const search = document.getElementById('searchInput').value;
  const status = document.getElementById('statusFilter').value;
  const education = document.getElementById('educationFilter').value;
  const province = document.getElementById('provinceFilter').value;
  const dateFrom = document.getElementById('dateFromFilter').value;
  const dateTo = document.getElementById('dateToFilter').value;
  const skills = getSelectedSkills();

  let body = 'action=search_jobseekers&search=' + encodeURIComponent(search)
    + '&status=' + encodeURIComponent(status)
    + '&education=' + encodeURIComponent(education)
    + '&province=' + encodeURIComponent(province)
    + '&date_from=' + encodeURIComponent(dateFrom)
    + '&date_to=' + encodeURIComponent(dateTo);
  skills.forEach(s => { body += '&skills[]=' + encodeURIComponent(s); });

  fetch('manage-jobseekers.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: body
  })
  .then(r => r.json())
  .then(renderJobseekerList);
}

function renderJobseekerList(jobseekers) {
  const container = document.getElementById('jobseekerList');
  if (!jobseekers.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:200px;"><p class="text-sm" style="color:var(--muted)">No jobseekers found.</p></div>';
    return;
  }
  container.innerHTML = jobseekers.map(js => `
    <div class="flex items-center justify-between" style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:14px 18px; cursor:pointer;" onclick="viewProfile(${js.id})">
      <div>
        <p class="text-sm font-semibold" style="color:var(--text)">${js.fname} ${js.lname}</p>
        <p class="text-xs mt-0.5" style="color:var(--muted)">${js.email} · ${js.education_level} · ${js.experience_years}y exp</p>
      </div>
      <div class="flex gap-2">
        <span style="background:${js.is_verified == 1 ? '#E8F5E9' : '#F5F5F5'}; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:${js.is_verified == 1 ? 'green' : 'var(--muted)'};">
          ${js.is_verified == 1 ? 'Verified' : 'Unverified'}
        </span>
        ${js.account_status === 'suspended' ? '<span style="background:var(--red-lt); border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--red);">Suspended</span>' : ''}
      </div>
    </div>
  `).join('');
}

function viewProfile(id) {
  fetch('manage-jobseekers.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_jobseeker_profile&id=' + id
  })
  .then(r => r.json())
  .then(data => {
    const js = data.jobseeker;
    currentJobseekerId = js.id;
    currentAccountStatus = js.account_status;

    document.getElementById('pmName').textContent = js.fname + ' ' + js.lname;
    document.getElementById('pmContact').textContent = js.email + (js.contact ? ' · ' + js.contact : '');

    const address = [
      js.street, js.barangay,
      js.city, js.province
    ].filter(Boolean).join(', ');

    document.getElementById('pmEducation').innerHTML = `
      <div class="grid grid-cols-2 gap-x-6 gap-y-2.5">

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Education
          </span>
          <p class="text-xs mt-0.5">
            ${js.education_level}
          </p>
        </div>

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Experience
          </span>
          <p class="text-xs mt-0.5">
            ${js.experience_years} years
          </p>
        </div>

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Gender
          </span>
          <p class="text-xs mt-0.5">
            ${js.gender || '—'}
          </p>
        </div>

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Birth Date
          </span>
          <p class="text-xs mt-0.5">
            ${js.bdate || '—'}
          </p>
        </div>

        <div class="col-span-2">
          <span class="text-[11px]"
            style="color:var(--muted)">
            Address
          </span>
          <p class="text-xs mt-0.5">
            ${address || 'No address on file'}
          </p>
        </div>

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Registered
          </span>
          <p class="text-xs mt-0.5">
            ${js.created_at}
          </p>
        </div>

        <div>
          <span class="text-[11px]"
            style="color:var(--muted)">
            Resume
          </span>
          ${
            js.resume_path
              ? `<a href="../../${js.resume_path}"
                    target="_blank"
                    class="text-xs mt-0.5 inline-block"
                    style="color:var(--red)">
                   View Resume
                 </a>`
              : `<p class="text-xs mt-0.5"
                    style="color:var(--muted)">
                   Not uploaded
                 </p>`
          }
        </div>

      </div>
    `;

    document.getElementById('pmSkills').innerHTML =
    data.skills.length
      ? `<div class="flex flex-wrap gap-1.5">
          ${data.skills.map(s => `
            <span class="text-[11px] px-2.5 py-1
                         rounded-full"
                  style="
                    background:#F8F8F8;
                    color:var(--text);
                    border:1px solid var(--border);
                  ">
              ${s}
            </span>
          `).join('')}
        </div>`
      : `<p class="text-xs"
             style="color:var(--muted)">
           No skills listed.
         </p>`;

    document.getElementById('pmApplications').innerHTML = data.applications.length
      ? data.applications.map(a => `<div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px;">
          <span class="text-xs">${a.job_title} — ${a.company_name}</span>
          <span class="text-xs" style="color:var(--muted)">${a.status}</span>
        </div>`).join('')
      : '<p class="text-xs" style="color:var(--muted)">No applications yet.</p>';

    updateActionBtn();
      
    const lockBox = document.getElementById('pmLockBox');
    if (data.lock_seconds > 0) {
      const mins = Math.max(1, Math.ceil(data.lock_seconds / 60));
      document.getElementById('pmLockText').textContent = 'Login locked after too many failed attempts. Auto-unlocks in about ' + mins + ' min.';
      document.getElementById('pmUnlockBtn').style.display = data.can_unlock ? 'inline-block' : 'none';
      lockBox.style.display = 'flex';
    } else {
      lockBox.style.display = 'none';
    }
      
    document.getElementById('profileModal').style.display = 'flex';
  });
}

function updateActionBtn() {
  const btn = document.getElementById('pmActionBtn');
  if (currentAccountStatus === 'suspended') {
    btn.textContent = 'Reactivate Account';
    btn.style.color = 'green';
  } else {
    btn.textContent = 'Suspend Account';
    btn.style.color = 'var(--red)';
  }
}

function toggleStatus() {
  const action = currentAccountStatus === 'suspended' ? 'reactivate_jobseeker' : 'suspend_jobseeker';
  Swal.fire({
    title: action === 'suspend_jobseeker' ? 'Suspend this account?' : 'Reactivate this account?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('manage-jobseekers.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=' + action + '&id=' + currentJobseekerId
    })
    .then(r => r.json())
    .then(data => {
      currentAccountStatus = data.status;
      updateActionBtn();
      location.reload();
    });
  });
}
function unlockAccount() {
  Swal.fire({
    title: 'Unlock this account?',
    text: 'The user will be able to log in again right away.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Unlock',
    confirmButtonColor: '#C0392B'
  }).then((result) => {
    if (!result.isConfirmed) return;
    fetch('manage-jobseekers.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=unlock_jobseeker&id=' + currentJobseekerId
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
function closeProfileModal() {
  document.getElementById('profileModal').style.display = 'none';
}
</script>
</main>
</body>
</html>