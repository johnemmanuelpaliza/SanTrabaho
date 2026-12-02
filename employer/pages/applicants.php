<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';
require_once __DIR__ . '/../../classes/Mail.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();

if (!$employer->isProfileComplete($employerId)) {
    header('Location: my-profile.php?error=incomplete_profile');
    exit;
}

if ($employer->getVerificationStatus($employerId) !== 'verified') {
    header('Location: account-verification.php?error=not_verified');
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_resume') {
    header('Content-Type: application/json');
    $applicantId = (int) ($_GET['applicant_id'] ?? 0);
    $data = $employer->getApplicantResume($employerId, $applicantId);
    echo json_encode($data ?: ['resume_path' => null]);
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_match') {
    header('Content-Type: application/json');
    $d = $employer->getApplicantMatchDetail($employerId, (int) ($_GET['application_id'] ?? 0));
    echo json_encode($d ? ['success' => true, 'data' => $d] : ['success' => false]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'update_status') {
    header('Content-Type: application/json');
    $result = $employer->updateApplicationStatus(
        $employerId,
        (int)$_POST['application_id'],
        $_POST['status'] ?? '',
        trim($_POST['reason'] ?? ''),
        [
            'at'       => $_POST['interview_at'] ?? '',
            'location' => $_POST['interview_location'] ?? '',
            'notes'    => $_POST['interview_notes'] ?? '',
        ],
        json_decode($_POST['reasons'] ?? '[]', true) ?: []
    );
    if (!empty($result['success']) && in_array($result['status'], ['interview', 'hired', 'rejected'], true)
        && !empty($result['jobseeker_email'])) {
        try {
            $result['email_sent'] = Mail::sendApplicationUpdate(
                $result['jobseeker_email'], $result['jobseeker_name'], $result['status'], $result
            );
        } catch (Throwable $e) {
            $result['email_sent'] = false;
        }
    }
    unset($result['jobseeker_email']);
    echo json_encode($result);
    exit;
}

$jobIdFilter = isset($_GET['job_id']) ? (int)$_GET['job_id'] : null;
$applicants  = $employer->getApplicantsByEmployer($employerId, $jobIdFilter);
$jobTitles   = $employer->getJobTitlesForFilter($employerId);
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Applicants</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Review and manage applicants across all your job postings.</p>
  </div>

  <!-- Search + Filter row -->
  <div class="flex flex-wrap gap-3 mb-5">
    <div class="relative flex-1" style="min-width:200px; max-width:320px;">
      <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      <input type="text" placeholder="Search applicant name..." class="ap-field" style="padding-left:2.2rem;" id="fSearch" oninput="applyFilters()"/>
    </div>
    <select class="ap-field ap-select" style="max-width:200px;" id="fJob" onchange="applyFilters()">
      <option value="all" <?= !$jobIdFilter ? 'selected' : '' ?>>All Positions</option>
      <?php foreach ($jobTitles as $jt): ?>
      <option value="<?= $jt['id'] ?>" <?= $jobIdFilter === (int)$jt['id'] ? 'selected' : '' ?>><?= htmlspecialchars($jt['job_title']) ?></option>
      <?php endforeach; ?>
    </select>
    <select class="ap-field ap-select" style="max-width:180px;" id="fStatus" onchange="applyFilters()">
      <option value="all">All Statuses</option>
      <option value="pending">New</option>
      <option value="under_review">Under Review</option>
      <option value="shortlisted">Shortlisted</option>
      <option value="interview">Interview</option>
      <option value="hired">Hired</option>
      <option value="rejected">Rejected</option>
    </select>

    <select id="fMin" class="ap-field ap-select" style="max-width:180px;" onchange="applyFilters()">
      <option value="0">Any match</option>
      <option value="40">40% and up</option>
      <option value="60">60% and up</option>
      <option value="80">Top matches (80%+)</option>
    </select>
  </div>

  <!-- Applicant cards -->
  <div id="applicantList" class="flex flex-col gap-3">
    <?php if (empty($applicants)): ?>
    <p class="text-xs text-center py-8" style="color:var(--muted)">No applicants yet.</p>
    <?php else: foreach ($applicants as $app):
      $initials = strtoupper(substr($app['fname'],0,1) . substr($app['lname'],0,1));
      $colors   = ['#3498DB','#27AE60','#8E44AD','#E67E22','#C0392B','#16A085'];
      $color    = $colors[crc32($app['fname']) % count($colors)];
      $fullName = $app['fname'] . ' ' . $app['lname'];
    ?>
    <div class="ap-card" data-name="<?= strtolower(htmlspecialchars($fullName)) ?>" data-job="<?= $app['job_id'] ?>" data-status="<?= htmlspecialchars($app['status']) ?>" data-applicant-id="<?= $app['id'] ?>" data-score="<?= $app['match_score'] === null ? -1 : (int) $app['match_score'] ?>">
      <div class="flex items-center gap-4">
        <div class="ap-avatar" style="background:<?= $color ?>"><?= htmlspecialchars($initials) ?></div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($fullName) ?></p>
            <span class="ap-badge" style="background:#EBF5FB; color:#1A5276;"><?= htmlspecialchars($app['job_title']) ?></span>
            <?php $ms = $app['match_score']; $mc = $ms === null ? '#7F8C8D' : ($ms >= 70 ? '#1E8449' : ($ms >= 40 ? '#D97706' : '#7F8C8D')); ?>
            <button type="button" onclick="openMatch(<?= (int) $app['id'] ?>)" class="ap-badge"
              style="background:#fff; border:1px solid <?= $mc ?>; color:<?= $mc ?>; font-weight:600; cursor:pointer;">
              <?= $ms === null ? 'No score' : (int) $ms . '% match' ?>
            </button>
          </div>
          <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($app['email']) ?> · <?= htmlspecialchars($app['contact']) ?></p>
          <p class="text-xs mt-1" style="color:var(--muted)">Applied: <?= date('M j, Y', strtotime($app['applied_at'])) ?></p>
          <?php if ($app['status'] === 'interview' && !empty($app['interview_at'])): ?>
          <p class="text-xs mt-1" style="color:#1D4ED8;">Interview: <?= date('M j, Y g:i A', strtotime($app['interview_at'])) ?> · <?= htmlspecialchars($app['interview_location']) ?></p>
          <?php endif; ?>
        </div>
        <div class="flex items-center gap-3 shrink-0">
          <?php if ($app['status'] === 'hired'): ?>
            <div class="flex items-center gap-2">
              <span class="ap-badge" style="background:#EAFAF1; color:#1E8449; font-weight:600;">✓ Hired</span>
              <button type="button" onclick="cancelHire(this)" data-applicant-id="<?= $app['id'] ?>"
                style="color:var(--red); background:none; border:none; cursor:pointer; font-size:0.72rem; text-decoration:underline; font-family:'DM Sans',sans-serif;">Cancel Hire</button>
            </div>
          <?php else: ?>
            <?php if ($app['status'] === 'rejected'): ?>
              <span class="ap-badge" style="background:#FDEDEC; color:#B91C1C; font-weight:600;">Rejected</span>
            <?php else:
              $cur = $app['status'];
              $jobLocked = ($app['job_status'] ?? '') !== 'active';
              $stepNext   = ['pending'=>['under_review','rejected'], 'under_review'=>['shortlisted','rejected'],
                             'shortlisted'=>['interview','rejected'], 'interview'=>['hired','rejected']];
              $stepLabels = ['pending'=>'New','under_review'=>'Under Review','shortlisted'=>'Shortlisted',
                             'interview'=>'Interview','hired'=>'Hired','rejected'=>'Rejected'];
            ?>
              <?php if ($jobLocked): ?>
                <span class="ap-badge" style="background:#F3F4F6; color:#6B6B68;" title="This job is closed.">Job closed</span>
              <?php else: ?>
                <select class="ap-status-select" data-current="<?= htmlspecialchars($cur) ?>" onchange="updateStatus(this)">
                  <option selected value="<?= htmlspecialchars($cur) ?>"><?= $stepLabels[$cur] ?? $cur ?></option>
                  <?php foreach (($stepNext[$cur] ?? []) as $n): ?>
                    <option value="<?= $n ?>"><?= $stepLabels[$n] ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if ($cur === 'interview'): ?>
                  <button type="button" class="ap-btn-view" onclick="rescheduleInterview(this)">Reschedule</button>
                <?php endif; ?>
              <?php endif; ?>
            <?php endif; ?>
          <?php endif; ?>
          <?php if (!empty($app['resume_path'])): ?>
            <a href="../../<?= htmlspecialchars($app['resume_path']) ?>" target="_blank" rel="noopener" class="ap-btn-view">View Resume</a>
          <?php else: ?>
            <span class="ap-btn-view" style="opacity:0.45; cursor:not-allowed; pointer-events:none;">No Resume</span>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php endforeach; endif; ?>
  </div>


  <style>
    .ap-field {
      width: 100%;
      padding: 0.6rem 0.85rem;
      border: 1.5px solid var(--border);
      border-radius: 8px;
      font-size: 0.875rem;
      color: var(--text);
      background: #fff;
      outline: none;
      font-family: 'DM Sans', sans-serif;
      transition: border-color 0.2s;
    }
    .ap-field:focus { border-color: var(--red); }
    .ap-select {
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.8rem center;
      padding-right: 2rem;
    }
    .ap-card {
      background: #fff;
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 16px 20px;
      transition: box-shadow 0.15s;
    }
    .ap-card:hover { box-shadow: 0 2px 12px rgba(0,0,0,0.06); }
    .ap-card.hidden { display: none; }

    .ap-avatar {
      width: 40px; height: 40px;
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      color: #fff;
      font-size: 0.8rem;
      font-weight: 700;
      flex-shrink: 0;
    }
    .ap-badge {
      display: inline-block;
      padding: 2px 10px;
      border-radius: 20px;
      font-size: 0.72rem;
      font-weight: 500;
    }
    .ap-status-select {
      padding: 5px 28px 5px 10px;
      font-size: 0.78rem;
      font-weight: 500;
      border-radius: 7px;
      border: 1.5px solid var(--border);
      background: #fff;
      color: var(--text);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      appearance: none;
      background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='%236B6B68' stroke-width='2.5'%3E%3Cpolyline points='6 9 12 15 18 9'/%3E%3C/svg%3E");
      background-repeat: no-repeat;
      background-position: right 0.6rem center;
      outline: none;
    }
    .ap-btn-view {
      padding: 5px 14px;
      font-size: 0.78rem;
      font-weight: 600;
      border-radius: 7px;
      border: 1.5px solid var(--red);
      background: transparent;
      color: var(--red);
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      white-space: nowrap;
      transition: background 0.15s;
    }
    .ap-btn-view:hover { background: var(--red-lt); }

    /* Modal */
    .ap-modal-overlay {
      display: none;
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.35);
      z-index: 100;
      align-items: center;
      justify-content: center;
    }
    .ap-modal-overlay.open { display: flex; }
    .ap-modal {
      background: #fff;
      border-radius: 14px;
      padding: 28px;
      width: 100%;
      max-width: 480px;
      max-height: 85vh;
      overflow-y: auto;
      margin: 16px;
    }
  </style>

<script>
function applyFilters() {
  const q   = document.getElementById('fSearch').value.toLowerCase();
  const job = document.getElementById('fJob').value;
  const st  = document.getElementById('fStatus').value;
  const min = parseInt(document.getElementById('fMin').value, 10);
  document.querySelectorAll('.ap-card').forEach(card => {
    const show = card.dataset.name.includes(q)
      && (job === 'all' || card.dataset.job === job)
      && (st === 'all' || card.dataset.status === st)
      && (min === 0 || parseInt(card.dataset.score, 10) >= min);
    card.classList.toggle('hidden', !show);
  });
}

const statusLabels = { pending: 'New', under_review: 'Under Review', shortlisted: 'Shortlisted', interview: 'Interview', hired: 'Hired', rejected: 'Rejected' };
const reasonPlaceholders = {
  rejected: 'Optional note for the applicant...',
  shortlisted: 'Optional note...',
  hired: 'e.g. Please expect an email for onboarding details...',
  under_review: 'Optional note...'
};
const errorMessages = {
  invalid_transition: 'That status change is not allowed. Follow the step-by-step flow.',
  reason_required: 'A reason is required.',
  reasons_required: 'Select at least one reason for rejection.',
  notes_required: 'Please specify the reason in the notes when selecting "Other".',
  interview_details_required: 'Date/time and location are required.',
  interview_date_invalid: 'Interview date must be in the future.',
  not_found: 'Application not found.',
  job_closed: 'This job is closed. Reopen it by cancelling a hire if you need to continue.'
};

function nowLocalISO() {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 16);
}

async function askInterview() {
  const r = await Swal.fire({
    title: 'Schedule Interview',
    html: `<div style="text-align:left; font-size:0.8rem; color:#6B6B68;">
      <label>Date &amp; time</label>
      <input id="ivAt" type="datetime-local" class="swal2-input" min="${nowLocalISO()}" style="width:100%; margin:4px 0 10px;">
      <label>Location or meeting link</label>
      <input id="ivLoc" class="swal2-input" placeholder="e.g. HR Office, 2F / Google Meet link" style="width:100%; margin:4px 0 10px;">
      <label>Reminders (optional)</label>
      <textarea id="ivNotes" class="swal2-textarea" placeholder="e.g. Bring a printed resume" style="width:100%; margin:4px 0 0;"></textarea>
    </div>`,
    showCancelButton: true,
    confirmButtonText: 'Send Invitation',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true,
    focusConfirm: false,
    preConfirm: () => {
      const at = document.getElementById('ivAt').value;
      const loc = document.getElementById('ivLoc').value.trim();
      if (!at || !loc) { Swal.showValidationMessage('Date/time and location are required.'); return false; }
      return { at, loc, notes: document.getElementById('ivNotes').value.trim() };
    }
  });
  return r.isConfirmed ? r.value : null;
}

async function askRejection() {
  const opts = [
    ['skills', 'Skills not fully met'],
    ['experience', 'Insufficient work experience'],
    ['education', 'Education requirement not met'],
    ['interview', 'Interview performance'],
    ['incomplete', 'Incomplete application/resume'],
    ['other_candidate', 'Another candidate was more suitable'],
    ['other', 'Other']
  ];
  const r = await Swal.fire({
    title: 'Reject this applicant?',
    width: 460,
    html: `<div style="text-align:left; font-size:0.8rem; color:#6B6B68;">
      <p style="margin-bottom:8px;">Select at least one reason. The applicant will see this and be emailed.</p>
      ${opts.map(([k, l]) => `<label style="display:flex; gap:8px; align-items:center; padding:4px 0; color:#1A1A18; cursor:pointer;"><input type="checkbox" class="rjChk" value="${k}"> ${l}</label>`).join('')}
      <label style="display:block; margin-top:10px;">Additional notes (optional)</label>
      <textarea id="rjNotes" class="swal2-textarea" placeholder="Optional note for the applicant..." style="width:100%; margin:4px 0 0;"></textarea>
    </div>`,
    showCancelButton: true,
    confirmButtonText: 'Reject Applicant',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true,
    focusConfirm: false,
    preConfirm: () => {
      const reasons = [...document.querySelectorAll('.rjChk:checked')].map(c => c.value);
      const notes = document.getElementById('rjNotes').value.trim();
      if (!reasons.length) { Swal.showValidationMessage('Select at least one reason.'); return false; }
      if (reasons.includes('other') && !notes) { Swal.showValidationMessage('Please specify the reason in the notes when selecting "Other".'); return false; }
      return { reasons, notes };
    }
  });
  return r.isConfirmed ? r.value : null;
}
    
async function changeStatus(applicationId, newStatus, onCancel) {
  let reason = '', iv = null, rj = null;

  if (newStatus === 'interview') {
    iv = await askInterview();
    if (!iv) { onCancel(); return; }
  } else if (newStatus === 'rejected') {
    rj = await askRejection();
    if (!rj) { onCancel(); return; }
    reason = rj.notes;
  } else {
    const final = newStatus === 'hired' || newStatus === 'rejected';
    const r = await Swal.fire({
      title: `Mark as ${statusLabels[newStatus]}?`,
      html: `<p style="font-size:0.8rem; color:#6B6B68; text-align:left; margin-bottom:6px;">${final ? 'This is a final status and the applicant will be emailed. ' : ''}Add an optional note.</p>`,
      input: 'textarea',
      inputPlaceholder: reasonPlaceholders[newStatus] || 'Optional note...',
      showCancelButton: true,
      confirmButtonText: 'Confirm',
      confirmButtonColor: '#C0392B',
      cancelButtonColor: '#6B6B68',
      reverseButtons: true
    });
    if (!r.isConfirmed) { onCancel(); return; }
    reason = r.value || '';
  }

  const body = new URLSearchParams({ ajax: 'update_status', application_id: applicationId, status: newStatus, reason });
  if (rj) body.append('reasons', JSON.stringify(rj.reasons));
  if (iv) {
    body.append('interview_at', iv.at);
    body.append('interview_location', iv.loc);
    body.append('interview_notes', iv.notes);
  }

  let data;
  try {
    const res = await fetch('applicants.php', { method: 'POST', body });
    data = await res.json();
  } catch (e) { data = { success: false }; }

  if (data.success) {
    const emailed = ['interview', 'hired', 'rejected'].includes(newStatus);
    const text = !emailed ? '' : (data.email_sent ? 'Applicant was notified by email.' : 'Saved. Email could not be sent, but the in-app notification was delivered.');
    Swal.fire({ title: 'Status Updated', text, icon: 'success', confirmButtonColor: '#C0392B', timer: 2000, showConfirmButton: false })
      .then(() => location.reload());
  } else {
    onCancel();
    Swal.fire({ icon: 'error', title: 'Failed', text: errorMessages[data.error] || 'Could not update status.', confirmButtonColor: '#C0392B' });
  }
}

function updateStatus(select) {
  const prev = select.dataset.current;
  const id = select.closest('.ap-card').dataset.applicantId;
  select.blur();
  setTimeout(() => changeStatus(id, select.value, () => { select.value = prev; }), 0);
}

function rescheduleInterview(btn) {
  changeStatus(btn.closest('.ap-card').dataset.applicantId, 'interview', () => {});
}

async function openMatch(applicationId) {
  let out;
  try {
    const res = await fetch(`applicants.php?ajax=get_match&application_id=${applicationId}`);
    out = await res.json();
  } catch (e) { out = { success: false }; }
  if (!out.success) {
    Swal.fire({ icon: 'error', title: 'Failed', text: 'Could not load match details.', confirmButtonColor: '#C0392B' });
    return;
  }

  const d = out.data, bd = d.breakdown, mx = bd.max;
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const col = p => p >= 70 ? '#1E8449' : (p >= 40 ? '#D97706' : '#7F8C8D');
  const tick = ok => ok ? '<b style="color:#1E8449">✓</b>' : '<b style="color:#C0392B">✗</b>';
  const chip = (s, bg, c) => `<span style="background:${bg}; color:${c}; border-radius:12px; padding:2px 8px; font-size:0.7rem; margin:2px; display:inline-block;">${esc(s)}</span>`;
  const bar = (label, v, m) => {
    const pct = m ? Math.round(v / m * 100) : 0;
    return `<div style="margin-bottom:8px;"><div style="display:flex; justify-content:space-between; font-size:0.75rem;"><span>${label}</span><span>${v}/${m}</span></div>
      <div style="background:#F3F4F6; border-radius:6px; height:6px; overflow:hidden;"><div style="width:${pct}%; height:100%; background:${col(pct)};"></div></div></div>`;
  };
  const list = (arr, bg, c) => arr.length ? arr.map(s => chip(s, bg, c)).join('') : '<span style="font-size:0.75rem; color:#6B6B68;">None</span>';
  const stored = (d.stored_score !== null && d.stored_score !== bd.total)
    ? `<p style="font-size:0.7rem; color:#B45309; margin-top:6px;">Score when applied: ${d.stored_score}% (profile was updated since).</p>` : '';

  Swal.fire({
    title: `${esc(d.name)}`,
    width: 560,
    confirmButtonText: 'Close',
    confirmButtonColor: '#C0392B',
    html: `<div style="text-align:left; font-size:0.8rem;">
      <div style="display:flex; justify-content:space-between; align-items:center;">
        <span style="font-size:1.6rem; font-weight:700; color:${col(bd.total)};">${bd.total}%</span>
        <span style="color:#6B6B68;">Match for ${esc(d.job_title)}</span>
      </div>
      ${stored}
      <div style="margin-top:10px;">${bar('Skills', bd.skills, mx.skills)}${bar('Education', bd.education, mx.education)}${bar('Experience', bd.experience, mx.experience)}</div>
      <table style="width:100%; border-collapse:collapse; margin-top:8px; font-size:0.75rem;">
        <tr style="color:#6B6B68;"><th align="left"></th><th align="left">Job requires</th><th align="left">Applicant</th><th></th></tr>
        <tr style="border-top:1px solid #eee;"><td style="padding:6px 0;"><b>Education</b></td><td>${esc(d.job_edu)}</td><td>${esc(d.edu)}</td><td>${tick(bd.meets_education)}</td></tr>
        <tr style="border-top:1px solid #eee;"><td style="padding:6px 0;"><b>Experience</b></td><td>${d.job_min_exp > 0 ? d.job_min_exp + ' yr(s)' : 'None'}</td><td>${d.exp} yr(s)</td><td>${tick(bd.meets_experience)}</td></tr>
        <tr style="border-top:1px solid #eee;"><td style="padding:6px 0;"><b>Skills</b></td><td>${d.job_skill_total} skill(s)</td><td>${d.matched_skills.length}/${d.job_skill_total} matched</td><td>${d.job_skill_total > 0 ? tick(d.missing_skills.length === 0) : '—'}</td></tr>
      </table>
      <p style="margin:10px 0 2px;"><b>Matched skills</b></p>${list(d.matched_skills, '#EAF6EC', '#1E8449')}
      <p style="margin:8px 0 2px;"><b>Missing skills</b></p>${list(d.missing_skills, '#FDEDEC', '#C0392B')}
      ${d.extra_skills.length ? `<p style="margin:8px 0 2px;"><b>Other skills</b></p>${list(d.extra_skills, '#F3F4F6', '#6B6B68')}` : ''}
      <p style="font-size:0.7rem; color:#6B6B68; margin-top:10px;">The match score is a guide only. Resume and interview are still your final basis.</p>
    </div>`
  });
}

async function viewResume(applicantId) {
  const res = await fetch(`applicants.php?ajax=get_resume&applicant_id=${applicantId}`);
  const data = await res.json();
  if (!data.resume_path) {
    Swal.fire({ icon: 'info', title: 'No Resume', text: 'This applicant has no uploaded resume.', confirmButtonColor: '#C0392B' });
    return;
  }
  document.getElementById('modalName').textContent = data.fullname + ' — Resume';
  document.getElementById('resumeFrame').src = data.resume_path;
  const modal = document.getElementById('resumeModal');
  modal.classList.add('open');
  modal.style.display = 'flex';
}

function closeResumeBtn() {
  document.getElementById('resumeModal').style.display = 'none';
  document.getElementById('resumeModal').classList.remove('open');
  document.getElementById('resumeFrame').src = '';
}

function closeResume(e) {
  if (e.target.id === 'resumeModal') closeResumeBtn();
}

async function cancelHire(btn) {
  const applicationId = btn.dataset.applicantId;

  const { value: reason, isConfirmed } = await Swal.fire({
    title: 'Cancel this hire?',
    html: `<p style="font-size:0.8rem; color:#6B6B68; text-align:left; margin-bottom:6px;">This applicant will be moved back to Shortlisted. Please explain why (e.g. applicant declined, hired elsewhere, no-show).</p>`,
    input: 'textarea',
    inputPlaceholder: 'e.g. Applicant accepted another job offer...',
    showCancelButton: true,
    confirmButtonText: 'Cancel Hire',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true,
    inputValidator: (value) => !value && 'Please provide a reason.'
  });

  if (!isConfirmed) return;

  const body = new URLSearchParams({ ajax: 'update_status', application_id: applicationId, status: 'shortlisted', reason: reason || '' });
  const res = await fetch('applicants.php', { method: 'POST', body });
  const data = await res.json();

  if (data.success) {
    location.reload();
  } else {
    Swal.fire({ icon: 'error', title: 'Failed', text: 'Could not cancel hire.', confirmButtonColor: '#C0392B' });
  }
}
</script>
</main>
</body>
</html>