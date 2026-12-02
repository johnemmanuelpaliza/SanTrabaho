<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'referrals') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'search_jobseekers') {
        echo json_encode($admin->searchJobseekers($_POST['query'] ?? ''));
        exit;
    }
        if ($_POST['action'] === 'create_referral') {
        $jobId = (int) $_POST['job_id'];
        $jobseekerId = (int) $_POST['jobseeker_id'];
        $blockReason = $admin->getReferralBlockReason($jobId, $jobseekerId);
        if ($blockReason !== null) {
            echo json_encode(['success' => false, 'message' => $blockReason]);
            exit;
        }
        if ($admin->hasApplied($jobId, $jobseekerId)) {
            echo json_encode(['success' => false, 'message' => 'Jobseeker already has an application for this job.']);
            exit;
        }
        $admin->createReferral($jobId, $jobseekerId);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($_POST['action'] === 'create_referrals_bulk') {
        $jobId = (int) ($_POST['job_id'] ?? 0);
        $ids   = json_decode($_POST['jobseeker_ids'] ?? '[]', true);
        if (!$jobId || !is_array($ids) || !$ids) {
            echo json_encode(['success' => false, 'message' => 'Select at least one candidate.']);
            exit;
        }
        echo json_encode(['success' => true] + $admin->createReferralsBulk($jobId, $ids));
        exit;
    }

    if ($_POST['action'] === 'get_suggestions') {
        $jobId = (int) $_POST['job_id'];
        echo json_encode($admin->getSuggestedJobseekers($jobId, [
            'min_score'  => $_POST['min_score']  ?? 0,
            'education'  => $_POST['education']  ?? '',
            'min_exp'    => $_POST['min_exp']    ?? 0,
            'city'       => $_POST['city']       ?? '',
            'province'   => $_POST['province']   ?? '',
            'has_resume' => $_POST['has_resume'] ?? 0,
        ], 10, (int) ($_POST['offset'] ?? 0)));
        exit;
    }
    if ($_POST['action'] === 'get_jobseeker_detail') {
        $jobId       = (int) $_POST['job_id'];
        $jobseekerId = (int) $_POST['jobseeker_id'];
        $detail = $admin->getJobseekerDetailForReferral($jobId, $jobseekerId);
        if (!$detail) {
            echo json_encode(['success' => false, 'message' => 'Jobseeker or job not found.']);
            exit;
        }
        echo json_encode(['success' => true, 'data' => $detail]);
        exit;
    }
}

$activeJobs = $admin->getActiveJobs();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Referrals</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Refer a jobseeker to an active job posting.</p>
  </div>

  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px; max-width:760px;">
    <label class="mj-modal-label">Select Job Posting</label>
        <select id="refJobSelect" class="mj-modal-field mj-modal-select" onchange="loadSuggestions()">
      <option value="">-- Select a job --</option>
      <?php foreach ($activeJobs as $job): ?>
        <option value="<?= $job['id'] ?>"><?= htmlspecialchars($job['job_title']) ?> — <?= htmlspecialchars($job['company_name']) ?></option>
      <?php endforeach; ?>
    </select>

    <div id="refSuggestions" class="mt-4" style="display:none;">
      <label class="mj-modal-label">Suggested Candidates</label>
      <p class="text-xs mb-2" style="color:var(--muted)">Ranked by skills, education, and experience match.</p>


      <div class="grid grid-cols-2 gap-2 mb-3">
        <div>
          <label class="text-xs" style="color:var(--muted)">Minimum match</label>
          <select id="refMinScore" class="mj-modal-field mj-modal-select" onchange="loadSuggestions()">
            <option value="0">Any</option>
            <option value="40" selected>40% and up</option>
            <option value="60">60% and up</option>
            <option value="80">80% and up</option>
          </select>
        </div>
        <div>
          <label class="text-xs" style="color:var(--muted)">Education (at least)</label>
          <select id="refEdu" class="mj-modal-field mj-modal-select" onchange="loadSuggestions()">
            <option value="">Any</option>
            <option value="High School">High School</option>
            <option value="Vocational">Vocational</option>
            <option value="College Level">College Level</option>
            <option value="Bachelor's Degree">Bachelor's Degree</option>
            <option value="Master's Degree">Master's Degree</option>
          </select>
        </div>
        <div>
          <label class="text-xs" style="color:var(--muted)">Min. experience (years)</label>
          <input id="refMinExp" type="number" min="0" class="mj-modal-field" placeholder="0" oninput="debouncedLoadSuggestions()"/>
        </div>
        <div>
          <label class="text-xs" style="color:var(--muted)"></label>
          <input type="hidden" id="refCity" class="mj-modal-field" placeholder="e.g. Santa Rosa" oninput="debouncedLoadSuggestions()"/>
        </div>
        <div>
          <label class="text-xs" style="color:var(--muted)"></label>
          <input type="hidden" id="refProvince" class="mj-modal-field" placeholder="e.g. Laguna" oninput="debouncedLoadSuggestions()"/>
        </div>
        <div class="flex items-end justify-between gap-2" style="padding-bottom:6px;">
          <label class="text-xs flex items-center gap-2" style="color:var(--text); cursor:pointer;">
            <input id="refHasResume" type="checkbox" onchange="loadSuggestions()"/> Has resume
          </label>
          <button type="button" class="mj-btn-ghost" onclick="resetSuggestionFilters()">Reset</button>
        </div>
      </div>
      <p id="refSuggestionsSummary" class="text-xs mb-2" style="color:var(--muted)"></p>
      <div class="flex items-center justify-between gap-2 mb-2" style="background:var(--gray-bg); border-radius:8px; padding:8px 12px; position:sticky; top:0; z-index:5;">
        <label class="text-xs flex items-center gap-2" style="cursor:pointer;">
          <input id="refSelectAll" type="checkbox" onchange="toggleSelectAll(this.checked)"/> Select all loaded
        </label>
        <button id="refBulkBtn" type="button" class="pr-btn-primary" style="width:auto; padding:0.4rem 1rem; opacity:0.5;" disabled onclick="submitBulkReferral()">Refer selected (0)</button>
      </div>
      <div id="refSuggestionsList" class="flex flex-col gap-1"></div>
      <button id="refLoadMore" type="button" class="mj-btn-ghost mt-2" style="display:none;" onclick="loadSuggestions(true)">Load more</button>


    </div>

    <label class="mj-modal-label mt-4">Search Jobseeker</label>
    <input id="refJobseekerSearch" class="mj-modal-field" placeholder="Search by name or email..." oninput="debouncedSearchJobseekers()"/>
    <div id="refJobseekerResults" class="mt-2 flex flex-col gap-1"></div>

    <div id="refSelectedJobseeker" class="mt-3" style="display:none;">
      <div class="flex items-center justify-between" style="background:var(--gray-bg); border-radius:8px; padding:8px 12px;">
        <span id="refSelectedName" class="text-xs font-medium"></span>
        <button onclick="clearSelectedJobseeker()" class="mj-btn-ghost">Change</button>
      </div>
    </div>

    <button class="pr-btn-primary mt-4" style="width:auto; padding:0.6rem 1.4rem;" onclick="submitReferral()">Create Referral</button>
  </div>

  <div id="referralDetailModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:560px; max-height:85vh; overflow-y:auto;">
      <h3 id="rdName" class="text-lg font-semibold" style="color:var(--text)"></h3>
      <div id="rdBody" class="mt-3"></div>
      <div class="flex items-center justify-between mt-5">
        <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" id="rdReferBtn" onclick="confirmReferralFromModal()">Refer This Jobseeker</button>
        <button class="text-xs" style="color:var(--muted)" onclick="closeReferralDetailModal()">Close</button>
      </div>
    </div>
  </div>

<script>
let selectedJobseekerId = null;
let selectedJobseekerName = null;

function matchBadgeColor(score) {
  if (score >= 70) return '#1E8449';
  if (score >= 40) return '#D97706';
  return '#7F8C8D';
}

const BULK_MAX = 20;
const bulkSelected = new Set();

function updateBulkBar() {
  const n = bulkSelected.size;
  const btn = document.getElementById('refBulkBtn');
  btn.textContent = `Refer selected (${n})`;
  btn.disabled = n === 0;
  btn.style.opacity = n === 0 ? 0.5 : 1;
}

function togglePick(cb) {
  const id = Number(cb.value);
  if (cb.checked) {
    if (bulkSelected.size >= BULK_MAX) {
      cb.checked = false;
      Swal.fire({ toast: true, position: 'bottom-end', icon: 'info', title: `Max ${BULK_MAX} per batch`, showConfirmButton: false, timer: 2000 });
      return;
    }
    bulkSelected.add(id);
  } else {
    bulkSelected.delete(id);
  }
  updateBulkBar();
}

function toggleSelectAll(checked) {
  document.querySelectorAll('.ref-pick').forEach(cb => {
    const id = Number(cb.value);
    if (checked && bulkSelected.size < BULK_MAX) { cb.checked = true; bulkSelected.add(id); }
    else if (!checked) { cb.checked = false; bulkSelected.delete(id); }
    else cb.checked = bulkSelected.has(id);
  });
  updateBulkBar();
}

async function submitBulkReferral() {
  const jobSel = document.getElementById('refJobSelect');
  const jobId  = jobSel.value;
  const n      = bulkSelected.size;
  if (!jobId || n === 0) return;

  const c = await Swal.fire({
    title: 'Confirm Bulk Referral',
    html: `Refer <b>${n}</b> jobseeker(s) to <b>${escapeHtml(jobSel.selectedOptions[0].textContent)}</b>?<br><span style="font-size:0.8rem;color:#6B6B68;">They will be notified and must accept before the employer sees them.</span>`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, Refer'
  });
  if (!c.isConfirmed) return;

  let data;
  try {
    const res = await fetch('referrals.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: new URLSearchParams({ action: 'create_referrals_bulk', job_id: jobId, jobseeker_ids: JSON.stringify([...bulkSelected]) }).toString()
    });
    data = await res.json();
  } catch (e) { data = { success: false }; }

  if (!data.success) {
    Swal.fire('Error', data.message || 'Failed to create referrals.', 'error');
    return;
  }

  const reasons = [...new Set((data.skipped || []).map(s => s.reason))];
  const skippedHtml = reasons.length
    ? `<p style="font-size:0.8rem; margin-top:8px;">${data.skipped.length} skipped:<br>${reasons.map(escapeHtml).join('<br>')}</p>` : '';
  Swal.fire({
    title: `${data.referred} referred`,
    html: skippedHtml,
    icon: data.referred > 0 ? 'success' : 'warning'
  });

  loadSuggestions();
}

let suggestOffset = 0;
let suggestTimer = null;
let suggestReqId = 0;

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function debouncedLoadSuggestions() {
  clearTimeout(suggestTimer);
  suggestTimer = setTimeout(() => loadSuggestions(), 400);
}

function resetSuggestionFilters() {
  document.getElementById('refMinScore').value = '40';
  document.getElementById('refEdu').value = '';
  document.getElementById('refMinExp').value = '';
  document.getElementById('refCity').value = '';
  document.getElementById('refProvince').value = '';
  document.getElementById('refHasResume').checked = false;
  loadSuggestions();
}

function suggestionRowHtml(js, jobSkillTotal) {
  const name = js.fname + ' ' + js.lname;
  const loc = [js.city, js.province].filter(Boolean).join(', ') || 'No address';
  const skillsTxt = jobSkillTotal > 0 ? ` · ${Number(js.skills_matched)}/${Number(jobSkillTotal)} skills` : '';
  const resumeBadge = js.has_resume
    ? ' <span style="background:var(--gray-bg); border-radius:10px; padding:1px 7px; font-size:0.65rem;">Resume</span>'
    : '';
  return `<div class="flex items-center justify-between gap-3" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px; cursor:pointer;"
      data-id="${Number(js.id)}" data-name="${escapeHtml(name)}"
      onclick="openJobseekerDetail(this.dataset.id, this.dataset.name)">
      <input type="checkbox" class="ref-pick" value="${Number(js.id)}" ${bulkSelected.has(Number(js.id)) ? 'checked' : ''} onclick="event.stopPropagation(); togglePick(this)" style="flex-shrink:0;"/>
      <div class="min-w-0" style="flex:1;">
        <p class="text-xs font-medium" style="color:var(--text)">${escapeHtml(name)}</p>
        <p class="text-xs" style="color:var(--muted)">${escapeHtml(js.education_level)} · ${Number(js.experience_years)}y exp · ${escapeHtml(loc)}${skillsTxt}${resumeBadge}</p>
      </div>
      <span class="text-xs font-semibold shrink-0" style="color:${matchBadgeColor(js.match_score)};">${Number(js.match_score)}% match</span>
    </div>`;
}

function loadSuggestions(append = false) {
  const jobId   = document.getElementById('refJobSelect').value;
  const wrap    = document.getElementById('refSuggestions');
  const list    = document.getElementById('refSuggestionsList');
  const summary = document.getElementById('refSuggestionsSummary');
  const moreBtn = document.getElementById('refLoadMore');

  if (!jobId) { wrap.style.display = 'none'; return; }
  wrap.style.display = 'block';

  if (!append) {
    suggestOffset = 0;
    summary.textContent = '';
    bulkSelected.clear();
    updateBulkBar();
    document.getElementById('refSelectAll').checked = false;
    moreBtn.style.display = 'none';
    list.innerHTML = '<p class="text-xs" style="color:var(--muted)">Loading suggestions...</p>';
  }

  const reqId = ++suggestReqId;
  const body = new URLSearchParams({
    action:     'get_suggestions',
    job_id:     jobId,
    min_score:  document.getElementById('refMinScore').value,
    education:  document.getElementById('refEdu').value,
    min_exp:    document.getElementById('refMinExp').value || 0,
    city:       document.getElementById('refCity').value.trim(),
    province:   document.getElementById('refProvince').value.trim(),
    has_resume: document.getElementById('refHasResume').checked ? 1 : 0,
    offset:     suggestOffset
  });

  fetch('referrals.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: body.toString()
  })
  .then(r => r.json())
  .then(data => {
    if (reqId !== suggestReqId) return; // luma nang request, ignore
    const items = data.items || [];

    if (!append) list.innerHTML = '';
    if (!append && !items.length) {
      list.innerHTML = '<p class="text-xs" style="color:var(--muted)">No matching jobseekers found. Try lowering the filters.</p>';
      return;
    }

    items.forEach(js => list.insertAdjacentHTML('beforeend', suggestionRowHtml(js, data.job_skill_total)));
    suggestOffset += items.length;

    summary.textContent = `Showing ${suggestOffset} of ${data.total} match${data.total === 1 ? '' : 'es'}`
      + (data.capped ? ' · top 300 candidates evaluated' : '');
    moreBtn.style.display = suggestOffset < data.total ? 'inline-block' : 'none';
  })
  .catch(() => {
    if (reqId !== suggestReqId) return;
    list.innerHTML = '<p class="text-xs" style="color:var(--red)">Failed to load suggestions. Please try again.</p>';
  });
}

let searchTimer = null;
let searchReqId = 0;

function debouncedSearchJobseekers() {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(searchJobseekers, 350);
}

function searchJobseekers() {
  const query = document.getElementById('refJobseekerSearch').value.trim();
  const results = document.getElementById('refJobseekerResults');
  if (query.length < 2) { results.innerHTML = ''; return; }

  const reqId = ++searchReqId;
  fetch('referrals.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=search_jobseekers&query=' + encodeURIComponent(query)
  })
  .then(r => r.json())
  .then(data => {
    if (reqId !== searchReqId) return;
    results.innerHTML = data.length ? '' : '<p class="text-xs" style="color:var(--muted)">No jobseekers found.</p>';
    data.forEach(js => {
      const name = js.fname + ' ' + js.lname;
      results.insertAdjacentHTML('beforeend', `<div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px; cursor:pointer;"
        data-id="${Number(js.id)}" data-name="${escapeHtml(name)}"
        onclick="openJobseekerDetail(this.dataset.id, this.dataset.name)">
        <span class="text-xs">${escapeHtml(name)} — ${escapeHtml(js.email)}</span>
        <span class="text-xs" style="color:var(--muted)">${escapeHtml(js.education_level)} · ${Number(js.experience_years)}y exp</span>
      </div>`);
    });
  });
}

function openJobseekerDetail(id, name) {
  const jobId = document.getElementById('refJobSelect').value;
  if (!jobId) {
    Swal.fire('Select a Job First', 'Please select a job posting before viewing a candidate.', 'warning');
    return;
  }

  document.getElementById('rdName').textContent = name;
  document.getElementById('rdBody').innerHTML = '<p class="text-xs" style="color:var(--muted)">Loading...</p>';
  document.getElementById('rdReferBtn').style.display = '';
  document.getElementById('referralDetailModal').style.display = 'flex';

  fetch('referrals.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_jobseeker_detail&job_id=' + jobId + '&jobseeker_id=' + id
  })
  .then(r => r.json())
  .then(res => {
    if (!res.success) {
      document.getElementById('rdBody').innerHTML = '<p class="text-xs" style="color:var(--red)">Failed to load candidate details.</p>';
      return;
    }
    const d  = res.data;
    const bd = d.breakdown;
    const mx = bd.max;
    selectedJobseekerId = d.id;
    selectedJobseekerName = name;

    const fullAddress = [d.street, d.barangay, d.city, d.province].filter(Boolean).join(', ') || '—';
    const resumeLink = d.resume_path
      ? `<a href="/${escapeHtml(d.resume_path)}" target="_blank" class="text-xs font-medium" style="color:var(--red);">View Resume</a>`
      : '<span class="text-xs" style="color:var(--muted)">No resume uploaded</span>';

    const tick = ok => ok
      ? '<span style="color:#1E8449; font-weight:700;">✓</span>'
      : '<span style="color:var(--red); font-weight:700;">✗</span>';
    const chip = (s, bg, color) =>
      `<span style="background:${bg}; color:${color}; border-radius:12px; padding:2px 8px; font-size:0.68rem; margin:2px; display:inline-block;">${escapeHtml(s)}</span>`;
    const bar = (label, val, max) => {
      const pct = max ? Math.round((val / max) * 100) : 0;
      return `<div class="mb-2">
        <div class="flex justify-between text-xs" style="color:var(--text)"><span>${label}</span><span>${Number(val)}/${Number(max)}</span></div>
        <div style="background:var(--gray-bg); border-radius:6px; height:6px; overflow:hidden;">
          <div style="width:${pct}%; height:100%; background:${matchBadgeColor(pct)};"></div>
        </div>
      </div>`;
    };

    const matchedHtml = d.matched_skills.length ? d.matched_skills.map(s => chip(s, '#EAF6EC', '#1E8449')).join('') : '<span class="text-xs" style="color:var(--muted)">None</span>';
    const missingHtml = d.missing_skills.length ? d.missing_skills.map(s => chip(s, 'var(--red-lt)', 'var(--red)')).join('') : '<span class="text-xs" style="color:var(--muted)">None</span>';
    const extraHtml   = d.extra_skills.length   ? d.extra_skills.map(s => chip(s, 'var(--gray-bg)', 'var(--muted)')).join('') : '';

    const j  = d.job;
    const rs = d.referral_stats;
    const reqExp = j.min_experience_years > 0 ? j.min_experience_years + ' yr(s)' : 'None';
    const skillsOk = d.missing_skills.length === 0;

    const alreadyBanner = d.already_applied
      ? `<div class="text-xs mb-3" style="background:#FEF3C7; color:#92400E; border-radius:8px; padding:8px 12px;">This jobseeker already has an application/referral for this job.</div>`
      : '';
    if (d.already_applied) document.getElementById('rdReferBtn').style.display = 'none';

    const hiredWarn = rs.hired > 0
      ? `<p class="text-xs mt-1" style="color:#B45309;">Has a Hired record in another job — confirm availability before referring.</p>`
      : '';

    document.getElementById('rdBody').innerHTML = `
      ${alreadyBanner}
      <div class="flex justify-between items-center mb-1">
        <span class="text-2xl font-bold" style="color:${matchBadgeColor(d.match_score)};">${Number(d.match_score)}%</span>
        <span class="text-xs" style="color:var(--muted)">Overall Match</span>
      </div>
      <p class="text-xs mb-3" style="color:var(--muted)">For: ${escapeHtml(j.title)} — ${escapeHtml(j.company)}</p>

      ${bar('Skills', bd.skills, mx.skills)}
      ${bar('Education', bd.education, mx.education)}
      ${bar('Experience', bd.experience, mx.experience)}

      <table class="text-xs w-full mt-3" style="border-collapse:collapse;">
        <thead>
          <tr style="color:var(--muted); text-align:left;">
            <th style="padding:4px 0; font-weight:500;"></th>
            <th style="padding:4px 0; font-weight:500;">Job requires</th>
            <th style="padding:4px 0; font-weight:500;">Candidate</th>
            <th style="padding:4px 0; width:24px;"></th>
          </tr>
        </thead>
        <tbody style="color:var(--text);">
          <tr style="border-top:1px solid var(--border);">
            <td style="padding:6px 0; font-weight:600;">Education</td>
            <td>${escapeHtml(j.education_level)}</td>
            <td>${escapeHtml(d.education_level)}</td>
            <td>${tick(bd.meets_education)}</td>
          </tr>
          <tr style="border-top:1px solid var(--border);">
            <td style="padding:6px 0; font-weight:600;">Experience</td>
            <td>${reqExp}</td>
            <td>${Number(d.experience_years)} yr(s)</td>
            <td>${tick(bd.meets_experience)}</td>
          </tr>
          <tr style="border-top:1px solid var(--border);">
            <td style="padding:6px 0; font-weight:600;">Skills</td>
            <td>${Number(j.skill_total)} skill(s)</td>
            <td>${d.matched_skills.length}/${Number(j.skill_total)} matched</td>
            <td>${j.skill_total > 0 ? tick(skillsOk) : '—'}</td>
          </tr>
        </tbody>
      </table>

      <p class="text-xs font-semibold mt-3 mb-1" style="color:var(--text)">Matched Skills</p>
      <div>${matchedHtml}</div>
      <p class="text-xs font-semibold mt-2 mb-1" style="color:var(--text)">Missing Skills</p>
      <div>${missingHtml}</div>
      ${extraHtml ? `<p class="text-xs font-semibold mt-2 mb-1" style="color:var(--text)">Other Skills</p><div>${extraHtml}</div>` : ''}

      <p class="text-xs font-semibold mt-4 mb-1" style="color:var(--text)">Referral Status</p>
      <p class="text-xs" style="color:var(--muted)">Pending referrals: <b>${rs.pending_referrals}</b> · Active applications: <b>${rs.active_applications}</b> · Hired: <b>${rs.hired}</b></p>
      ${hiredWarn}

      <p class="text-xs font-semibold mt-4 mb-1" style="color:var(--text)">Contact</p>
      <p class="text-xs mb-1"><b>Email:</b> ${escapeHtml(d.email)}</p>
      <p class="text-xs mb-1"><b>Contact:</b> ${escapeHtml(d.contact || '—')}</p>
      <p class="text-xs mb-1"><b>Address:</b> ${escapeHtml(fullAddress)}</p>
      <p class="text-xs"><b>Resume:</b> ${resumeLink}</p>
    `;
  });
}

function closeReferralDetailModal() {
  document.getElementById('referralDetailModal').style.display = 'none';
}

function confirmReferralFromModal() {
  const jobText = document.getElementById('refJobSelect').selectedOptions[0].textContent;
  closeReferralDetailModal();
  document.getElementById('refSelectedName').textContent = selectedJobseekerName;
  document.getElementById('refSelectedJobseeker').style.display = 'block';
  document.getElementById('refJobseekerSearch').value = '';
  document.getElementById('refJobseekerResults').innerHTML = '';

  Swal.fire({
    title: 'Confirm Referral',
    html: `Refer <b>${selectedJobseekerName}</b> to <b>${jobText}</b>?`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, Refer'
  }).then(result => {
    if (result.isConfirmed) submitReferral();
  });
}

function clearSelectedJobseeker() {
  selectedJobseekerId = null;
  selectedJobseekerName = null;
  document.getElementById('refSelectedJobseeker').style.display = 'none';
}

function submitReferral() {
  const jobId = document.getElementById('refJobSelect').value;
  if (!jobId || !selectedJobseekerId) {
    Swal.fire('Error', 'Select a job posting and a jobseeker first.', 'error');
    return;
  }
  fetch('referrals.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=create_referral&job_id=' + jobId + '&jobseeker_id=' + selectedJobseekerId
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      Swal.fire('Success', 'Referral created.', 'success').then(() => location.reload());
    } else {
      Swal.fire('Error', data.message || 'Failed to create referral.', 'error');
    }
  });
}
</script>
</main>
</body>
</html>