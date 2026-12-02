<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Jobseeker.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('jobseeker');

$jobseekerId = (int) $_SESSION['jobseeker_id'];
$jobseeker   = new Jobseeker();

$jobId = (int) ($_GET['id'] ?? 0);
$job   = $jobseeker->getJobById($jobId);

if (!$job) {
    header('Location: browse-jobs.php');
    exit;
}

$jobSkills  = $jobseeker->getJobSkills($jobId);
$hasApplied = $jobseeker->hasApplied($jobseekerId, $jobId);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'apply') {
    header('Content-Type: application/json');

    if ($hasApplied) {
        echo json_encode(['success' => false, 'reason' => 'already_applied']);
        exit;
    }
    if ($job['status'] !== 'active' || strtotime($job['application_deadline']) < strtotime(date('Y-m-d'))) {
        echo json_encode(['success' => false, 'reason' => 'closed']);
        exit;
    }

    $coverLetter = trim($_POST['cover_letter'] ?? '');
    $ok = $jobseeker->applyToJob($jobseekerId, $jobId, $coverLetter);
    echo json_encode(['success' => $ok]);
    exit;
}
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <a href="browse-jobs.php" class="text-xs" style="color:var(--muted)">&larr; Back to Browse Jobs</a>

  <div class="mt-4" style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:28px;">
    <div class="flex items-start justify-between mb-4">
      <div>
        <h2 class="text-xl font-semibold" style="color:var(--text)">
          <?php if (!empty($job['logo_path'])): ?>
            <img src="../../<?= htmlspecialchars($job['logo_path']) ?>" alt="" style="width:32px;height:32px;border-radius:8px;object-fit:cover;display:inline-block;vertical-align:-7px;margin-right:8px;">
          <?php else: ?>
            <span style="display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:#F5F5F5;border:1px solid var(--border);font-size:0.85rem;font-weight:700;color:var(--red);vertical-align:-7px;margin-right:8px;"><?= htmlspecialchars(strtoupper(substr($job['company_name'],0,2))) ?></span>
          <?php endif; ?>
          <?= htmlspecialchars($job['job_title']) ?>
        </h2>
        <p class="text-sm mt-1" style="color:var(--muted)">
          <?= htmlspecialchars($job['company_name']) ?>
          <?php if ($job['is_verified']): ?>
            <svg class="inline w-4 h-4" fill="none" stroke="green" stroke-width="2.5" viewBox="0 0 24 24" style="vertical-align:-3px;"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
          <?php endif; ?>
          · <?= htmlspecialchars($job['work_location']) ?> · <?= (int)$job['vacancies'] ?> vacancy(ies)
        </p>
      </div>
      <span style="background:#F5F5F5; border-radius:20px; padding:5px 12px; font-size:0.78rem; font-weight:600; color:var(--text);"><?= htmlspecialchars($job['employment_type']) ?></span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5" style="border-top:1px solid var(--border); border-bottom:1px solid var(--border); padding:16px 0;">
      <div>
        <p class="text-xs" style="color:var(--muted)">Salary Range</p>
        <p class="text-sm font-semibold" style="color:var(--text)">
          <?php if ($job['salary_min'] && $job['salary_max']): ?>
            ₱<?= number_format($job['salary_min']) ?> - ₱<?= number_format($job['salary_max']) ?>
          <?php else: ?>
            Salary not disclosed
          <?php endif; ?>
        </p>
      </div>
      <div>
        <p class="text-xs" style="color:var(--muted)">Education</p>
        <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($job['education_level']) ?></p>
      </div>
      <div>
        <p class="text-xs" style="color:var(--muted)">Experience</p>
        <p class="text-sm font-semibold" style="color:var(--text)"><?= (int)$job['min_experience_years'] ?>+ years</p>
      </div>
      <div>
        <p class="text-xs" style="color:var(--muted)">Deadline</p>
        <?php $daysLeft = (int) floor((strtotime($job['application_deadline']) - strtotime(date('Y-m-d'))) / 86400); ?>
        <p class="text-sm font-semibold" style="color:<?= $daysLeft <= 3 ? 'var(--red)' : 'var(--text)' ?>;">
          <?= date('M j, Y', strtotime($job['application_deadline'])) ?>
          <?= $daysLeft <= 3 ? ' (Closing soon!)' : '' ?>
        </p>
      </div>
    </div>

    <div class="mb-5">
      <p class="text-sm font-semibold mb-2" style="color:var(--text)">Job Description</p>
      <p class="text-sm" style="color:var(--muted); white-space:pre-line;"><?= htmlspecialchars($job['job_description']) ?></p>
    </div>

    <div class="mb-5">
      <p class="text-sm font-semibold mb-2" style="color:var(--text)">Qualifications</p>
      <p class="text-sm" style="color:var(--muted); white-space:pre-line;"><?= htmlspecialchars($job['qualifications']) ?></p>
    </div>

    <?php if (!empty($jobSkills)): ?>
    <div class="mb-6">
      <p class="text-sm font-semibold mb-2" style="color:var(--text)">Required Skills</p>
      <div class="flex flex-wrap gap-2">
        <?php foreach ($jobSkills as $skill): ?>
          <span style="background:#F5F5F5; border:1px solid var(--border); border-radius:20px; padding:5px 12px; font-size:0.8rem; color:var(--text);"><?= htmlspecialchars($skill) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php
      $isExpired = strtotime($job['application_deadline']) < strtotime(date('Y-m-d'));
      $isClosed  = $job['status'] !== 'active';
    ?>
    <?php if ($hasApplied): ?>
      <button class="pr-btn" style="width:auto; padding:0.7rem 1.8rem;" disabled>Already Applied</button>
    <?php elseif ($isExpired || $isClosed): ?>
      <button class="pr-btn" style="width:auto; padding:0.7rem 1.8rem;" disabled>Applications Closed</button>
    <?php else: ?>
      <button class="pr-btn-primary" style="width:auto; padding:0.7rem 1.8rem;" onclick="applyToJob(<?= $jobId ?>)">Apply Now</button>
    <?php endif; ?>
  </div>

<script>
function applyToJob(jobId) {
  Swal.fire({
    icon: 'question',
    title: 'Apply for this job?',
    text: 'Your current resume and profile will be sent to the employer.',
    showCancelButton: true,
    confirmButtonText: 'Yes, Apply',
    confirmButtonColor: '#C0392B',
    cancelButtonText: 'Cancel'
  }).then(async (result) => {
    if (!result.isConfirmed) return;

    const body = new URLSearchParams({ ajax: 'apply' });
    const res = await fetch('job-details.php?id=' + jobId, { method: 'POST', body });
    const data = await res.json();

    if (data.success) {
      Swal.fire({
        icon: 'success',
        title: 'Application Submitted',
        text: 'The employer will review your application soon.',
        confirmButtonColor: '#C0392B'
      }).then(() => location.reload());
    } else {
      Swal.fire({ icon: 'error', title: 'Failed', text: 'Something went wrong. Please try again.', confirmButtonColor: '#C0392B' });
    }
  });
}
</script>
</main>
</body>
</html>