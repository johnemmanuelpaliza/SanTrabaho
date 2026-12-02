<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'job_approval') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'get_job_review') {
        $job = $admin->getJobById((int)$_POST['job_id']);
        if ($job && !empty($job['poster_image'])) {
            $posterFile = __DIR__ . '/../../' . $job['poster_image'];
            if (is_file($posterFile)) {
                $job['poster_size']   = filesize($posterFile);
                $job['poster_format'] = strtoupper(pathinfo($posterFile, PATHINFO_EXTENSION));
            } else {
                $job['poster_missing'] = true;
            }
        }
        $skills = $admin->getJobSkills((int)$_POST['job_id']);
        echo json_encode(['job' => $job, 'skills' => $skills]);
        exit;
    }
    if ($_POST['action'] === 'approve_job') {
        $admin->approveJob((int)$_POST['job_id'], (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'reject_job') {
        $admin->rejectJob((int)$_POST['job_id'], $_POST['remarks'] ?? '', (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'get_all_jobs') {
        $jobs = $admin->getAllJobs($_POST['search'] ?? '', $_POST['status'] ?? '');
        echo json_encode(['jobs' => $jobs]);
        exit;
    }
    if ($_POST['action'] === 'take_down_job') {
        $ok = $admin->takeDownJob((int)$_POST['job_id'], $_POST['remarks'] ?? '', (int)$_SESSION['admin_id']);
        echo json_encode(['success' => $ok]);
        exit;
    }
}

$pendingJobs = $admin->getPendingJobs();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Job Approval</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Review and approve pending job postings.</p>
  </div>

  <div class="flex items-center gap-1 mb-4" style="border-bottom:1px solid var(--border);">
    <button id="tabPendingBtn" class="text-sm font-medium" style="padding:8px 4px; margin-right:20px; border-bottom:2px solid var(--red); color:var(--text); background:transparent;" onclick="switchTab('pending')">Pending Approval</button>
    <button id="tabAllBtn" class="text-sm font-medium" style="padding:8px 4px; border-bottom:2px solid transparent; color:var(--muted); background:transparent;" onclick="switchTab('all')">All Job Postings</button>
  </div>

  <div id="pendingPanel">
  <div id="jobList" class="flex flex-col gap-3">
    <?php if (empty($pendingJobs)): ?>
      <div class="flex justify-center items-center" style="height: 200px;">
        <p class="text-sm" style="color:var(--muted)">No pending job postings.</p>
      </div>
    <?php else: ?>
      <?php foreach ($pendingJobs as $job): ?>
        <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($job['job_title']) ?></p>
              <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($job['company_name']) ?> · <?= htmlspecialchars($job['work_location']) ?></p>
              <p class="text-xs mt-0.5" style="color:var(--muted)">
                <?= htmlspecialchars($job['education_level']) ?> · <?= (int)$job['min_experience_years'] ?>+ yrs ·
                <?= ($job['salary_min'] !== null && $job['salary_max'] !== null) ? '₱' . number_format($job['salary_min']) . ' - ₱' . number_format($job['salary_max']) : 'Salary not disclosed' ?>
              </p>
            </div>
            <span style="background:#F5F5F5; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--text);"><?= htmlspecialchars($job['employment_type']) ?></span>
          </div>
          <button class="mj-btn-ghost mt-3" onclick="reviewJob(<?= $job['id'] ?>)">Review</button>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  </div>

  <div id="allPanel" style="display:none;">
    <div class="flex items-center gap-2 mb-4">
      <input id="allSearchInput" type="text" placeholder="Search job title or company..." class="pj-field" style="max-width:260px;" onkeyup="if(event.key==='Enter') fetchAllJobs()"/>
      <select id="allStatusFilter" class="pj-field pj-select" style="max-width:180px;" onchange="fetchAllJobs()">
        <option value="">All Statuses</option>
        <option value="active">Active</option>
        <option value="rejected">Rejected</option>
        <option value="closed">Closed</option>
        <option value="expired">Expired</option>
        <option value="taken_down">Taken Down</option>
        <option value="draft">Draft</option>
      </select>
      <button class="mj-btn-ghost" onclick="fetchAllJobs()">Search</button>
    </div>
    <div id="allJobsList" class="flex flex-col gap-3">
      <p class="text-sm" style="color:var(--muted)">Loading...</p>
    </div>
  </div>

  <div id="jobReviewModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:620px;">

      <div class="flex items-start justify-between">
        <div>
          <h3 id="jrTitle" class="text-lg font-semibold" style="color:var(--text)"></h3>
          <p id="jrCompany" class="text-xs mt-1" style="color:var(--muted)"></p>
        </div>
        <span id="jrEmployerBadge" class="text-xs font-medium" style="padding:3px 10px; border-radius:20px; white-space:nowrap;"></span>
      </div>

      <div class="grid grid-cols-3 gap-3 mt-4" style="border-top:1px solid var(--border); border-bottom:1px solid var(--border); padding:14px 0;">
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Employment Type</p>
          <p id="jrEmploymentType" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Vacancies</p>
          <p id="jrVacancies" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Deadline</p>
          <p id="jrDeadline" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Education</p>
          <p id="jrEducation" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Experience</p>
          <p id="jrExperience" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
        <div>
          <p class="text-[10px] uppercase tracking-wide" style="color:var(--muted)">Salary Range</p>
          <p id="jrSalary" class="text-xs font-medium mt-0.5" style="color:var(--text)"></p>
        </div>
      </div>

      <div id="jrPosterWrap" class="mt-4" style="display:none;">
        <p class="text-xs font-semibold" style="color:var(--text)">Job Posting Poster</p>
        <img id="jrPosterImg" src="" alt="Job poster" style="max-width:100%; border-radius:8px; margin-top:6px; border:1px solid var(--border); display:block;"/>
        <p id="jrPosterMeta" class="text-[11px] mt-1.5" style="color:var(--muted)"></p>
        <a id="jrPosterDownload" href="" download class="mj-btn-ghost mt-2" style="display:inline-block; padding:0.4rem 1rem; font-size:0.72rem;">Download Poster</a>
      </div>

      <div class="mt-4">
        <p class="text-xs font-semibold" style="color:var(--text)">Job Description</p>
        <p id="jrDesc" class="text-xs mt-1" style="color:var(--muted); line-height:1.6;"></p>
      </div>

      <div class="mt-3">
        <p class="text-xs font-semibold" style="color:var(--text)">Qualifications</p>
        <p id="jrQualifications" class="text-xs mt-1" style="color:var(--muted); line-height:1.6;"></p>
      </div>

      <div class="mt-3">
        <p class="text-xs font-semibold" style="color:var(--text)">Skills</p>
        <div id="jrSkills" class="flex flex-wrap gap-1 mt-1.5"></div>
      </div>

      <div class="mt-4" style="background:var(--gray-bg); border-radius:10px; padding:12px 14px;">
        <p class="text-xs font-semibold" style="color:var(--text)">Employer</p>
        <p id="jrEmployerAddress" class="text-xs mt-1" style="color:var(--muted)"></p>
        <p id="jrEmployerContact" class="text-xs mt-0.5" style="color:var(--muted)"></p>
      </div>

      <div class="flex items-center gap-2 mt-4" style="border-top:1px solid var(--border); padding-top:16px;">
        <button id="jrApproveBtn" class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="approveJob()">Approve</button>

        <button id="jrRejectBtn" class="mj-btn-close" style="padding:0.6rem 1.4rem;" onclick="rejectJob()">Reject</button>

        <button id="jrTakeDownBtn" class="mj-btn-close" style="padding:0.6rem 1.4rem; display:none;" onclick="takeDownJob()">Take Down</button>

        <button class="text-xs ml-auto" style="color:var(--muted)" onclick="closeJobReviewModal()">Close</button>
      </div>
    </div>
  </div>

<script>
let currentJobId = null;

function reviewJob(id) {
  currentJobId = id;
  fetch('job-approval.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_job_review&job_id=' + id
  })
  .then(r => r.json())
  .then(data => {
    const job = data.job;

    document.getElementById('jrTitle').textContent = job.job_title;
    document.getElementById('jrCompany').textContent = job.company_name + ' · ' + job.work_location;
    document.getElementById('jrDesc').textContent = job.job_description;
    document.getElementById('jrQualifications').textContent = job.qualifications;
    document.getElementById('jrSkills').innerHTML = data.skills.map(s =>
      `<span style="background:#F5F5F5; border-radius:20px; padding:3px 10px; font-size:0.72rem;">${s}</span>`
    ).join('');

    document.getElementById('jrEmploymentType').textContent = job.employment_type;
    document.getElementById('jrVacancies').textContent = job.vacancies;
    document.getElementById('jrDeadline').textContent = new Date(job.application_deadline).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' });
    document.getElementById('jrEducation').textContent = job.education_level;
    document.getElementById('jrExperience').textContent = job.min_experience_years + '+ yrs';
    document.getElementById('jrSalary').textContent = (job.salary_min !== null && job.salary_max !== null)
      ? '₱' + Number(job.salary_min).toLocaleString() + ' - ₱' + Number(job.salary_max).toLocaleString()
      : 'Not disclosed';

    if (job.poster_image) {
       const posterUrl = '../../' + job.poster_image;
      document.getElementById('jrPosterImg').src = posterUrl;
      document.getElementById('jrPosterDownload').href = posterUrl;
      const metaParts = [];
      if (job.poster_missing) metaParts.push('File not found on server');
      if (job.poster_format) metaParts.push('Format: ' + job.poster_format);
      if (job.poster_size) {
        metaParts.push('Size: ' + (job.poster_size >= 1048576
          ? (job.poster_size / 1048576).toFixed(2) + ' MB'
          : (job.poster_size / 1024).toFixed(1) + ' KB'));
      }
      document.getElementById('jrPosterMeta').textContent = metaParts.join(' · ');
      document.getElementById('jrPosterWrap').style.display = 'block';
    } else {
      document.getElementById('jrPosterWrap').style.display = 'none';
    }

    const verifMap = {
      verified: ['#27AE60', 'Verified Employer'],
      pending:  ['#B7950B', 'Pending Verification'],
      rejected: ['#C0392B', 'Verification Rejected'],
    };
    const [color, label] = verifMap[job.employer_verification_status] || verifMap['pending'];
    const badge = document.getElementById('jrEmployerBadge');
    badge.style.background = color + '1A';
    badge.style.color = color;
    badge.textContent = label;

    document.getElementById('jrEmployerAddress').textContent = job.employer_address;
    document.getElementById('jrEmployerContact').textContent = job.employer_contact_person + ' · ' + job.employer_contact;

    document.getElementById('jrApproveBtn').style.display  = job.status === 'pending' ? 'inline-block' : 'none';
    document.getElementById('jrRejectBtn').style.display   = job.status === 'pending' ? 'inline-block' : 'none';
    document.getElementById('jrTakeDownBtn').style.display = job.status === 'active'  ? 'inline-block' : 'none';

    document.getElementById('jobReviewModal').style.display = 'flex';
  });
}


function closeJobReviewModal() {
  document.getElementById('jobReviewModal').style.display = 'none';
}


function approveJob() {
  Swal.fire({
    title: 'Approve this job posting?',
    text: 'This job will immediately become visible to jobseekers.',
    showCancelButton: true,
    confirmButtonText: 'Approve',
    confirmButtonColor: '#27AE60',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true
  }).then(res => {
    if (res.isConfirmed) {
      fetch('job-approval.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=approve_job&job_id=' + currentJobId
      }).then(() => location.reload());
    }
  });
}

function rejectJob() {
  Swal.fire({
    title: 'Reject this job posting?',
    html: '<p style="font-size:0.8rem; color:#6B6B68; text-align:left; margin-bottom:6px;">Let the employer know what needs to be fixed.</p>',
    input: 'textarea',
    inputPlaceholder: 'e.g. Incomplete job description, salary range unclear...',
    showCancelButton: true,
    confirmButtonText: 'Reject Posting',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true,
    inputValidator: (value) => !value && 'Please provide a reason for rejection.'
  }).then(res => {
    if (res.isConfirmed) {
      fetch('job-approval.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=reject_job&job_id=' + currentJobId + '&remarks=' + encodeURIComponent(res.value || '')
      }).then(() => location.reload());
    }
  });
}

function takeDownJob() {
  Swal.fire({
    title: 'Take down this job posting?',
    html: '<p style="font-size:0.8rem; color:#6B6B68; text-align:left; margin-bottom:6px;">This will remove it from Browse Jobs immediately. Let the employer know why.</p>',
    input: 'textarea',
    inputPlaceholder: 'e.g. Reported as discriminatory, violates labor standards...',
    showCancelButton: true,
    confirmButtonText: 'Take Down',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true,
    inputValidator: (value) => !value && 'Please provide a reason for taking this down.'
  }).then(res => {
    if (res.isConfirmed) {
      fetch('job-approval.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=take_down_job&job_id=' + currentJobId + '&remarks=' + encodeURIComponent(res.value || '')
      }).then(() => location.reload());
    }
  });
}

function switchTab(tab) {
  const pendingBtn = document.getElementById('tabPendingBtn');
  const allBtn      = document.getElementById('tabAllBtn');

  if (tab === 'pending') {
    document.getElementById('pendingPanel').style.display = 'block';
    document.getElementById('allPanel').style.display = 'none';
    pendingBtn.style.borderBottomColor = '#C0392B';
    pendingBtn.style.color = 'var(--text)';
    allBtn.style.borderBottomColor = 'transparent';
    allBtn.style.color = 'var(--muted)';
  } else {
    document.getElementById('pendingPanel').style.display = 'none';
    document.getElementById('allPanel').style.display = 'block';
    allBtn.style.borderBottomColor = '#C0392B';
    allBtn.style.color = 'var(--text)';
    pendingBtn.style.borderBottomColor = 'transparent';
    pendingBtn.style.color = 'var(--muted)';
    fetchAllJobs();
  }
}

function statusBadge(status) {
  const map = {
    active:      ['#27AE60', 'Active'],
    rejected:    ['#C0392B', 'Rejected'],
    closed:      ['#6B6B68', 'Closed'],
    expired:     ['#B7950B', 'Expired'],
    taken_down:  ['#C0392B', 'Taken Down'],
    draft:       ['#6B6B68', 'Draft'],
    pending:     ['#B7950B', 'Pending'],
  };
  const [color, label] = map[status] || ['#6B6B68', status];
  return `<span style="background:${color}1A; color:${color}; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600;">${label}</span>`;
}

function fetchAllJobs() {
  const search = document.getElementById('allSearchInput').value;
  const status = document.getElementById('allStatusFilter').value;

  fetch('job-approval.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_all_jobs&search=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status)
  })
  .then(r => r.json())
  .then(data => renderAllJobs(data.jobs));
}

function renderAllJobs(jobs) {
  const container = document.getElementById('allJobsList');
  if (!jobs.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:200px;"><p class="text-sm" style="color:var(--muted)">No job postings found.</p></div>';
    return;
  }
  container.innerHTML = jobs.map(job => `
    <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
      <div class="flex items-start justify-between">
        <div>
          <p class="text-sm font-semibold" style="color:var(--text)">${job.job_title}</p>
          <p class="text-xs mt-0.5" style="color:var(--muted)">${job.company_name} · ${job.work_location}</p>
        </div>
        ${statusBadge(job.status)}
      </div>
      <button class="mj-btn-ghost mt-3" onclick="reviewJob(${job.id})">View</button>
    </div>
  `).join('');
}
</script>
</main>
</body>
</html>