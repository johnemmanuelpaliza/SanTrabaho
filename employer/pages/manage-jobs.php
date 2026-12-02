<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';


if (isset($_GET['ajax']) || isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    if (empty($_SESSION['employer_id'])) { http_response_code(401); exit; }
    $employerId = (int) $_SESSION['employer_id'];
    $employer   = new Employer();
    $action     = $_REQUEST['ajax'];

    if ($action === 'get')    { echo json_encode($employer->getJobById($employerId, (int)$_GET['job_id'])); exit; }
    if ($action === 'update') { echo json_encode(['success' => $employer->updateJobPosting($employerId, (int)$_POST['job_id'], $_POST)]); exit; }
    if ($action === 'close')  { echo json_encode(['success' => $employer->closeJobPosting($employerId, (int)$_POST['job_id'])]); exit; }
    if ($action === 'submit') { echo json_encode(['success' => $employer->submitDraftJob($employerId, (int)$_POST['job_id'])]); exit; }
    exit;
}

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();
if (!$employer->isProfileComplete($employerId)) {
    header('Location: my-profile.php?error=incomplete_profile');
    exit;
}
$employer->expireOverdueJobs($employerId);
if ($employer->getVerificationStatus($employerId) !== 'verified') {
    header('Location: account-verification.php?error=not_verified');
    exit;
}
$jobs = $employer->getJobsByEmployer($employerId);
$jobCounts = ['all' => count($jobs), 'active' => 0, 'pending' => 0, 'closed' => 0, 'draft' => 0];foreach ($jobs as $j) {
    if (isset($jobCounts[$j['status']])) $jobCounts[$j['status']]++;
}

function statusBadge(string $status): string {
    return match($status) {
        'pending'      => '<span class="badge badge-gray">Pending</span>',
        'under_review' => '<span class="badge badge-yellow">Under Review</span>',
        'shortlisted'  => '<span class="badge badge-green">Shortlisted</span>',
        'hired'        => '<span class="badge badge-green">Hired</span>',
        'rejected'     => '<span class="badge badge-red">Rejected</span>',
        default        => '<span class="badge badge-gray">' . ucfirst($status) . '</span>',
    };
}
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<?php require "../partials/sidebar.php"; ?>

<div id="overlay" onclick="toggleSidebar()"></div>

<main id="mainContent">

  <!-- Edit Modal -->
  <div id="editJobModal" class="mj-modal-overlay" onclick="closeEditModal(event)">
    <div class="mj-modal">
      <div class="flex items-center justify-between mb-5">
        <p class="text-sm font-semibold" style="color:var(--text)">Edit Job Posting</p>
        <button onclick="document.getElementById('editJobModal').style.display='none'" style="background:none;border:none;cursor:pointer;color:var(--muted);font-size:1.1rem;">✕</button>
      </div>
      <div class="flex flex-col gap-4">
        <div>
          <label class="mj-modal-label">Job Title</label>
          <input id="edit_job_title" type="text" class="mj-modal-field" placeholder="Job Title" />
        </div>
        <div>
          <label class="mj-modal-label">Job Description</label>
          <textarea id="edit_job_description" class="mj-modal-field" rows="3" style="resize:vertical" placeholder="Job Description"></textarea>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mj-modal-label">Min. Education Level</label>
            <select id="edit_education_level" class="mj-modal-field mj-modal-select">
              <option value="High School">High School</option>
              <option value="Vocational">Vocational</option>
              <option value="College Level">College Level</option>
              <option value="Bachelor's Degree">Bachelor's Degree</option>
              <option value="Master's Degree">Master's Degree</option>
            </select>
          </div>
          <div>
            <label class="mj-modal-label">Min. Years of Experience</label>
            <input id="edit_min_experience_years" type="number" min="0" class="mj-modal-field"/>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mj-modal-label">Min Salary (PHP)</label>
            <input id="edit_salary_min" type="number" class="mj-modal-field" placeholder="18000"/>
          </div>
          <div>
            <label class="mj-modal-label">Max Salary (PHP)</label>
            <input id="edit_salary_max" type="number" class="mj-modal-field" placeholder="22000"/>
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="mj-modal-label">Employment Type</label>
            <select id="edit_employment_type" class="mj-modal-field mj-modal-select">
              <option selected>Full-time</option>
              <option>Part-time</option>
              <option>Contractual</option>
              <option>Project-based</option>
            </select>
          </div>
          <div>
            <label class="mj-modal-label">No. of Vacancies</label>
            <input id="edit_vacancies" type="number" class="mj-modal-field" placeholder="5" min="1"/>
          </div>
        </div>
        <div>
          <label class="mj-modal-label">Application Deadline</label>
          <input id="edit_deadline" type="date" class="mj-modal-field" placeholder="2026-05-30"/>
        </div>
        <div class="flex gap-3 mt-1">
          <input type="hidden" id="edit_job_id"/>
          <button onclick="saveJobEdit()" style="flex:1;padding:0.65rem;background:var(--red);color:#fff;font-weight:600;font-size:0.875rem;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.2s;">Save Changes</button>
          <button onclick="document.getElementById('editJobModal').style.display='none'" style="flex:1;padding:0.65rem;background:transparent;color:var(--muted);font-weight:500;font-size:0.875rem;border-radius:8px;border:1.5px solid var(--border);cursor:pointer;font-family:'DM Sans',sans-serif;">Cancel</button>
        </div>
      </div>
    </div>
  </div>




  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Manage Jobs</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">View and manage all your job postings.</p>
  </div>

  <!-- Filter tabs -->
  <div class="flex gap-2 mb-5">
    <button class="mj-tab active" onclick="filterJobs('all', this)">All <span class="mj-count"><?= $jobCounts['all'] ?></span></button>
    <button class="mj-tab" onclick="filterJobs('active', this)">Active <span class="mj-count"><?= $jobCounts['active'] ?></span></button>
    <button class="mj-tab" onclick="filterJobs('pending', this)">Pending <span class="mj-count"><?= $jobCounts['pending'] ?></span></button>
    <button class="mj-tab" onclick="filterJobs('closed', this)">Closed <span class="mj-count"><?= $jobCounts['closed'] ?></span></button>
    <button class="mj-tab" onclick="filterJobs('draft', this)">Drafts <span class="mj-count"><?= $jobCounts['draft'] ?></span></button>
  </div>

  <!-- Job cards -->
  <div id="jobList" class="flex flex-col gap-3">

    <?php foreach ($jobs as $job): ?>
      <div class="mj-card" data-status="<?= htmlspecialchars($job['status']) ?>" data-job-id="<?= $job['id'] ?>">
        <div class="flex items-start justify-between gap-4">
          <div class="flex-1">
            <div class="flex items-center gap-2 mb-1">
              <?= statusBadge($job['status']) ?>
              <span class="text-xs" style="color:var(--muted)">
                Posted <?= date('M j, Y', strtotime($job['created_at'])) ?> · Deadline <?= date('M j, Y', strtotime($job['application_deadline'])) ?>
              </span>
            </div>
            <h3 class="text-sm font-semibold mb-1" style="color:var(--text)"><?= htmlspecialchars($job['job_title']) ?></h3>
            <div class="flex flex-wrap gap-3 text-xs" style="color:var(--muted)">
              <span><?= htmlspecialchars($job['work_location']) ?></span>
              <span><?= htmlspecialchars($job['employment_type']) ?></span>
              <?php if ($job['salary_min'] !== null && $job['salary_max'] !== null): ?>
                <span>₱<?= number_format($job['salary_min']) ?> – ₱<?= number_format($job['salary_max']) ?>/mo</span>
              <?php else: ?>
                <span style="color:var(--muted)">Salary not disclosed</span>
              <?php endif; ?>
              <span><?= (int)$job['vacancies'] ?> vacancies</span>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <?php if ($job['status'] === 'active' || $job['status'] === 'closed' || $job['status'] === 'expired'): ?>
              <span class="text-xs font-semibold" style="color:var(--text)"><?= (int)$job['applicant_count'] ?> applicants</span>
            <?php else: ?>
              <?php if ($job['status'] === 'rejected' && !empty($job['admin_remarks'])): ?>
                <button type="button" onclick="showRejectReason(this)" data-reason="<?= htmlspecialchars($job['admin_remarks'], ENT_QUOTES) ?>" title="View rejection reason"
                  style="background:none;border:none;cursor:pointer;color:var(--red);display:inline-flex;align-items:center;padding:0;line-height:0;">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                  </svg>
                </button>
              <?php endif; ?>
              <span class="text-xs" style="color:var(--muted)">Not yet live</span>
            <?php endif; ?>
            <div class="mj-actions">
              <?php if ($job['status'] === 'active'): ?>
              <a href="applicants.php?job_id=<?= $job['id'] ?>" class="mj-btn-ghost">View Applicants</a>
              <?php endif; ?>
              <?php if ($job['status'] === 'draft'): ?>
              <button class="mj-btn-ghost" onclick="submitDraft(<?= $job['id'] ?>)">Submit for Approval</button>
              <?php endif; ?>
              <button class="mj-btn-ghost" onclick="openEditModal(<?= $job['id'] ?>)">Edit</button>
              <?php if ($job['status'] === 'active'): ?>
              <button class="mj-btn-close" onclick="closeJob(<?= $job['id'] ?>)">Close</button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>

  </div>

<script>
function filterJobs(status, btn) {
  document.querySelectorAll('.mj-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');

  document.querySelectorAll('.mj-card').forEach(card => {
    if (status === 'all' || card.dataset.status === status) {
      card.classList.remove('hidden');
    } else {
      card.classList.add('hidden');
    }
  });
}

async function openEditModal(jobId) {
  const res = await fetch(`manage-jobs.php?ajax=get&job_id=${jobId}`);
  const job = await res.json();
  document.getElementById('edit_job_id').value = jobId;
  document.getElementById('edit_job_title').value = job.job_title;
  document.getElementById('edit_job_description').value = job.job_description;
  document.getElementById('edit_education_level').value = job.education_level;
  document.getElementById('edit_min_experience_years').value = job.min_experience_years;
  document.getElementById('edit_salary_min').value = job.salary_min ?? '';
  document.getElementById('edit_salary_max').value = job.salary_max ?? '';
  document.getElementById('edit_employment_type').value = job.employment_type;
  document.getElementById('edit_vacancies').value = job.vacancies;
  document.getElementById('edit_deadline').value = job.application_deadline;
  document.getElementById('editJobModal').style.display = 'flex';
}

async function saveJobEdit() {
  const requiredIds = ['edit_job_title','edit_job_description','edit_employment_type','edit_vacancies','edit_deadline'];
  for (const id of requiredIds) {
    if (!document.getElementById(id).value.trim()) {
      Swal.fire({ icon: 'warning', title: 'Incomplete', text: 'Please fill in all fields.', confirmButtonColor: '#C0392B' });
      return;
    }
  }

  const editMinVal = document.getElementById('edit_salary_min').value.trim();
  const editMaxVal = document.getElementById('edit_salary_max').value.trim();
  if ((editMinVal === '') !== (editMaxVal === '')) {
    Swal.fire({ icon: 'warning', title: 'Incomplete Salary Range', text: 'Please provide both minimum and maximum salary, or leave both blank to not disclose.', confirmButtonColor: '#C0392B' });
    return;
  }
  if (editMinVal !== '' && editMaxVal !== '') {
    if (parseFloat(editMinVal) < 0 || parseFloat(editMaxVal) < 0) {
      Swal.fire({ icon: 'warning', title: 'Invalid Salary', text: 'Salary cannot be negative.', confirmButtonColor: '#C0392B' }); return;
    }
    if (parseFloat(editMaxVal) < parseFloat(editMinVal)) {
      Swal.fire({ icon: 'warning', title: 'Invalid Salary Range', text: 'Maximum salary must be greater than or equal to minimum.', confirmButtonColor: '#C0392B' }); return;
    }
  }
  if (parseInt(document.getElementById('edit_vacancies').value) < 1) {
    Swal.fire({ icon: 'warning', title: 'Invalid Vacancies', text: 'Must be at least 1.', confirmButtonColor: '#C0392B' }); return;
  }
  if (new Date(document.getElementById('edit_deadline').value) <= new Date(new Date().setHours(0,0,0,0))) {
    Swal.fire({ icon: 'warning', title: 'Invalid Deadline', text: 'Must be a future date.', confirmButtonColor: '#C0392B' }); return;
  }

  const body = new URLSearchParams({
    ajax: 'update',
    job_id: document.getElementById('edit_job_id').value,
    job_title: document.getElementById('edit_job_title').value,
    job_description: document.getElementById('edit_job_description').value,
    education_level: document.getElementById('edit_education_level').value,
    min_experience_years: document.getElementById('edit_min_experience_years').value,
    salary_min: document.getElementById('edit_salary_min').value,
    salary_max: document.getElementById('edit_salary_max').value,
    employment_type: document.getElementById('edit_employment_type').value,
    vacancies: document.getElementById('edit_vacancies').value,
    application_deadline: document.getElementById('edit_deadline').value,
  });
  const res = await fetch('manage-jobs.php?ajax=update', { method: 'POST', body });
  const data = await res.json();
  document.getElementById('editJobModal').style.display = 'none';
  if (data.success) {
    Swal.fire({ icon: 'success', title: 'Updated', text: 'Job posting updated — pending PESO approval.', confirmButtonColor: '#C0392B' })
      .then(() => location.reload());
  } else {
    Swal.fire({ icon: 'error', title: 'Failed', text: 'Could not update job posting.', confirmButtonColor: '#C0392B' });
  }
}

function closeEditModal(e) {
  if (e.target.id === 'editJobModal') {
    document.getElementById('editJobModal').style.display = 'none';
  }
}

async function closeJob(jobId) {
  const result = await Swal.fire({
    icon: 'question',
    title: 'Close this job?',
    text: 'This posting will no longer accept applicants.',
    showCancelButton: true,
    confirmButtonText: 'Close Job',
    confirmButtonColor: '#C0392B'
  });
  if (!result.isConfirmed) return;
  const body = new URLSearchParams({ ajax: 'close', job_id: jobId });
  const res = await fetch('manage-jobs.php?ajax=close', { method: 'POST', body });
  const data = await res.json();
  if (data.success) location.reload();
}

async function submitDraft(jobId) {
  const result = await Swal.fire({
    icon: 'question',
    title: 'Submit for Approval?',
    text: 'This draft will be sent to PESO for review.',
    showCancelButton: true,
    confirmButtonText: 'Submit',
    confirmButtonColor: '#C0392B'
  });
  if (!result.isConfirmed) return;
  const body = new URLSearchParams({ ajax: 'submit', job_id: jobId });
  const res = await fetch('manage-jobs.php?ajax=submit', { method: 'POST', body });
  const data = await res.json();
  if (data.success) location.reload();
}

function showRejectReason(btn) {
  Swal.fire({
    icon: 'error',
    title: 'Rejection Reason',
    text: btn.dataset.reason,
    confirmButtonColor: '#C0392B'
  });
}
</script>
</main>
</body>
</html>