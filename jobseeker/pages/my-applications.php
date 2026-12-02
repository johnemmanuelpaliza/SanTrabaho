<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Jobseeker.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('jobseeker');

$jobseekerId = (int) $_SESSION['jobseeker_id'];
$jobseeker   = new Jobseeker();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_application') {
    header('Content-Type: application/json');
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    echo json_encode(['result' => $jobseeker->cancelApplication($jobseekerId, $applicationId)]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'respond_referral') {
    header('Content-Type: application/json');
    $applicationId = (int) ($_POST['application_id'] ?? 0);
    $decision      = $_POST['decision'] ?? '';
    echo json_encode(['result' => $jobseeker->respondToReferral($jobseekerId, $applicationId, $decision)]);
    exit;
}

$applications = $jobseeker->getApplicationsByJobseeker($jobseekerId);

$statusLabels = [
    'referral_pending' => 'Referral — Action Needed', 'pending' => 'Pending', 'under_review' => 'Under Review',
    'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'hired' => 'Hired', 'rejected' => 'Rejected', 'declined' => 'Declined'
];
$statusColors = [
    'referral_pending' => ['#FFE8CC', '#C2410C'], 'pending' => ['#FFF7E6', '#B7791F'], 'under_review' => ['#E6F0FF', '#1D4ED8'],
    'shortlisted' => ['#F0E6FF', '#7E22CE'], 'interview' => ['#E0F2FE', '#0369A1'], 'hired' => ['#E6FFF0', '#15803D'],
    'rejected' => ['#FFE6E6', '#B91C1C'], 'declined' => ['#F3F4F6', '#6B7280'],
];

// Count applications per status
$counts = ['all' => count($applications)];
foreach ($statusLabels as $key => $label) {
    $counts[$key] = 0;
}
foreach ($applications as $app) {
    if (isset($counts[$app['status']])) $counts[$app['status']]++;
}
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">My Applications</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Track the status of your job applications.</p>
  </div>

  <!-- Filter Tabs -->
  <div id="filterTabs" class="flex flex-wrap gap-2 mb-5">
    <button class="pr-tab active" data-status="all" onclick="filterApps('all', this)">
      All <span class="nt-count"><?= $counts['all'] ?></span>
    </button>
    <?php foreach ($statusLabels as $key => $label): ?>
      <button class="pr-tab" data-status="<?= $key ?>" onclick="filterApps('<?= $key ?>', this)">
        <?= $label ?> <span class="nt-count"><?= $counts[$key] ?></span>
      </button>
    <?php endforeach; ?>
  </div>

  <!-- Application List (Rendered Server-Side) -->
  <div id="applicationList" class="grid grid-cols-1 gap-4">

    <!-- Empty state: always in the DOM, JS toggles it based on the active filter -->
    <div id="appEmpty" class="flex flex-col items-center justify-center py-16 <?= empty($applications) ? '' : 'hidden' ?>" style="color:var(--muted)">
      <svg class="w-10 h-10 mb-3 opacity-30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2"/></svg>
      <p class="text-sm font-medium" id="appEmptyTitle">No applications yet</p>
      <p class="text-xs mt-1" id="appEmptySubtitle">Start applying to jobs to see them here.</p>
    </div>

    <!-- Application cards: renders for every application, regardless of count -->
    <?php foreach ($applications as $index => $app):
      $appliedDate = date('M j, Y', strtotime($app['applied_at']));
      [$bg, $color] = $statusColors[$app['status']];
    ?>
      <div class="app-card"
           data-status="<?= htmlspecialchars($app['status']) ?>"
           style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
        <div class="flex items-start justify-between mb-2">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($app['job_title']) ?></p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">
              <?= htmlspecialchars($app['company_name']) ?> · <?= htmlspecialchars($app['work_location'] ?? '') ?>
            </p>
          </div>
          <span style="background:<?= $bg ?>; color:<?= $color ?>; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600;">
            <?= $statusLabels[$app['status']] ?>
          </span>
        </div>
                <?php if ($app['source'] === 'peso_referral'): ?>
          <span style="background:#EDE9FE; color:#6D28D9; border-radius:20px; padding:3px 10px; font-size:0.68rem; font-weight:600; display:inline-block; margin-top:4px;">
            PESO Referral
          </span>
        <?php endif; ?>
        <p class="text-xs mt-2" style="color:var(--muted)">
          <?= $app['status'] === 'referral_pending' ? 'Referred on' : 'Applied on' ?> <?= $appliedDate ?>
        </p>
        <?php if ($app['status'] === 'interview' && !empty($app['interview_at'])): ?>
          <div style="background:#E0F2FE; border-radius:8px; padding:10px 12px; margin-top:8px;">
            <p class="text-xs font-semibold" style="color:#0369A1;">Interview Schedule</p>
            <p class="text-xs mt-1" style="color:var(--text)"><b>When:</b> <?= date('l, M j, Y \a\t g:i A', strtotime($app['interview_at'])) ?></p>
            <p class="text-xs mt-0.5" style="color:var(--text)"><b>Where:</b> <?= htmlspecialchars($app['interview_location'] ?? '') ?></p>
            <?php if (!empty($app['interview_notes'])): ?>
              <p class="text-xs mt-0.5" style="color:var(--text)"><b>Reminders:</b> <?= htmlspecialchars($app['interview_notes']) ?></p>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if ($app['status'] === 'referral_pending'): ?>
          <p class="text-xs mt-2" style="color:var(--text)">PESO referred you to this job. Would you like to proceed with this application?</p>
          <div class="flex gap-3 mt-2">
            <button onclick="respondToReferral(<?= (int) $app['id'] ?>, 'accept', this)"
                    class="text-xs" style="color:#15803D; font-weight:600; background:none; border:none; cursor:pointer; padding:0;">
              Accept
            </button>
            <button onclick="respondToReferral(<?= (int) $app['id'] ?>, 'decline', this)"
                    class="text-xs" style="color:#B91C1C; font-weight:600; background:none; border:none; cursor:pointer; padding:0;">
              Decline
            </button>
          </div>
        <?php endif; ?>
        <?php if (in_array($app['status'], ['shortlisted','interview','hired','rejected'])): ?>
          <button onclick="showStatusDetails(<?= $index ?>)"
                  class="text-xs mt-2 nt-tab"
                  style="color:#1D4ED8; font-weight:600; background:none; border:none; cursor:pointer; padding:0;">
            View Details
          </button>
        <?php endif; ?>
        <?php if (in_array($app['status'], ['pending','under_review'])): ?>
          <button onclick="cancelApplication(<?= (int) $app['id'] ?>, this)"
                  class="text-xs mt-2"
                  style="color:#B91C1C; font-weight:600; background:none; border:none; cursor:pointer; padding:0;">
            Cancel Application
          </button>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <style>
    .pr-tab {
      padding: 6px 16px; font-size: 0.8rem; font-weight: 500; border-radius: 20px;
      border: 1.5px solid var(--border); background: #fff; color: var(--muted);
      cursor: pointer; font-family: 'DM Sans', sans-serif; transition: all 0.15s;
      display: flex; align-items: center; gap: 6px;
    }
    .pr-tab:hover { border-color: var(--red); color: var(--text); }
    .pr-tab.active { background: var(--red); border-color: var(--red); color: #fff; }
    .nt-count {
      font-size: 0.7rem;
      font-weight: 600;
      background: rgba(0,0,0,0.06);
      color: var(--muted);
      padding: 2px 8px;
      border-radius: 10px;
      line-height: 1.4;
      margin-left: 2px;
    }
    .pr-tab.active .nt-count {
      background: #fff;
      color: var(--red);
    }
    .app-card.hidden { display: none; }
  </style>

<script>
const statusLabels = <?= json_encode($statusLabels) ?>;
const statusColors = <?= json_encode($statusColors) ?>;
const allApps = <?= json_encode(array_values($applications)) ?>;

function filterApps(status, btn) {
  // Update active tab
  document.querySelectorAll('#filterTabs .pr-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');

  const cards = document.querySelectorAll('.app-card');
  const emptyState = document.getElementById('appEmpty');
  let visibleCount = 0;

  cards.forEach(card => {
    const show = (status === 'all') || (card.dataset.status === status);
    card.classList.toggle('hidden', !show);
    if (show) visibleCount++;
  });

  // Toggle empty state
  if (emptyState) {
    emptyState.classList.toggle('hidden', visibleCount > 0);
    document.getElementById('appEmptyTitle').textContent = status === 'all' ? 'No applications yet' : 'No applications found';
    document.getElementById('appEmptySubtitle').textContent = status === 'all' ? 'Start applying to jobs to see them here.' : 'Try a different filter.';
  }
}

function escapeHtml(s) {
  return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
    
const rejectionLabels = {
  skills: 'Skills not fully met', experience: 'Insufficient work experience',
  education: 'Education requirement not met', interview: 'Interview performance',
  incomplete: 'Incomplete application/resume', other_candidate: 'Another candidate was more suitable', other: 'Other'
};

function buildRejectionHtml(app) {
  let rj = null;
  try { rj = app.rejection_reasons ? JSON.parse(app.rejection_reasons) : null; } catch (e) {}
  if (!rj || !rj.reasons || !rj.reasons.length) return '';
  const li = s => `<li style="margin-bottom:3px;">${escapeHtml(s)}</li>`;
  const g = rj.gaps || {};
  const tips = [];
  if (g.missing_skills && g.missing_skills.length) tips.push('Skills to develop: ' + g.missing_skills.join(', '));
  if (g.education) tips.push(`Education: this job requires ${g.education.required} (your profile: ${g.education.current})`);
  if (g.experience) tips.push(`Experience: this job asks for ${g.experience.required} yr(s) (your profile: ${g.experience.current} yr(s))`);
  const notes = (app.status_reason || '').trim();
  return `<div style="text-align:left; font-size:0.85rem; color:var(--text);">
    <p>Your application did not meet the final criteria for this job for the following reasons:</p>
    <ul style="margin:8px 0 8px 18px; list-style:disc;">${rj.reasons.map(k => li(rejectionLabels[k] || k)).join('')}</ul>
    ${notes ? `<p style="margin-top:8px;"><b>Employer notes:</b> ${escapeHtml(notes)}</p>` : ''}
    ${tips.length ? `<p style="margin-top:10px;"><b>Suggested areas to improve</b></p><ul style="margin:6px 0 0 18px; list-style:disc;">${tips.map(li).join('')}</ul>` : ''}
    <p style="margin-top:12px; font-size:0.78rem; color:var(--muted);">Being turned down for one role does not define your potential. Keep building your profile and keep applying. We look forward to you finding the right opportunity.</p>
  </div>`;
}

function showStatusDetails(index) {
  const app = allApps[index];
  if (!app) return;

  const message = app.status_reason && app.status_reason.trim() !== ''
    ? escapeHtml(app.status_reason)
    : 'No additional details provided by the employer yet.';

  Swal.fire({
    title: statusLabels[app.status],
    html: (app.status === 'rejected' && buildRejectionHtml(app)) || `<p style="text-align:left; color:var(--text);">${message}</p>`,
    icon: app.status === 'rejected' ? 'info' : 'success',
    confirmButtonText: 'Close'
  });
}

function respondToReferral(applicationId, decision, btn) {
  const isAccept = decision === 'accept';
  Swal.fire({
    title: isAccept ? 'Accept this referral?' : 'Decline this referral?',
    text: isAccept
      ? "You'll officially become an applicant for this job once accepted."
      : "You won't be considered for this job through this referral.",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: isAccept ? 'Yes, accept' : 'Yes, decline',
    cancelButtonText: 'Go back',
    confirmButtonColor: isAccept ? '#15803D' : '#B91C1C'
  }).then((result) => {
    if (!result.isConfirmed) return;

    fetch(window.location.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=respond_referral&application_id=${applicationId}&decision=${decision}`
    })
      .then(res => res.json())
      .then(data => {
        if (data.result === 'accepted' || data.result === 'declined') {
          Swal.fire(
            isAccept ? 'Accepted' : 'Declined',
            isAccept ? 'You are now an applicant for this job.' : 'You have declined this referral.',
            'success'
          ).then(() => location.reload());
        } else if (data.result === 'already_handled') {
          Swal.fire('Already Handled', 'This referral has already been responded to.', 'info').then(() => location.reload());
        } else {
          Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
      });
  });
}

function cancelApplication(applicationId, btn) {
  Swal.fire({
    title: 'Cancel this application?',
    text: "This cannot be undone. You'll need to apply again if you change your mind.",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Yes, cancel it',
    cancelButtonText: 'Keep application',
    confirmButtonColor: '#B91C1C'
  }).then((result) => {
    if (!result.isConfirmed) return;

    fetch(window.location.href, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=cancel_application&application_id=${applicationId}`
    })
      .then(res => res.json())
      .then(data => {
        if (data.result === 'success') {
          btn.closest('.app-card').remove();
          Swal.fire('Cancelled', 'Your application has been withdrawn.', 'success');
        } else if (data.result === 'locked') {
          Swal.fire('Cannot Cancel', 'This application is already being processed by the employer (shortlisted or beyond) and can no longer be cancelled.', 'info');
        } else {
          Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
        }
      })
      .catch(() => {
        Swal.fire('Error', 'Something went wrong. Please try again.', 'error');
      });
  });
}

// Initialize with 'all' filter
document.addEventListener('DOMContentLoaded', () => {
  const activeTab = document.querySelector('#filterTabs .pr-tab.active');
  if (activeTab) {
    filterApps('all', activeTab);
  }
});
</script>
</main>
</body>
</html>