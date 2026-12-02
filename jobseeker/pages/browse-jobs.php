<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Jobseeker.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('jobseeker');

$jobseekerId = (int) $_SESSION['jobseeker_id'];
$jobseeker   = new Jobseeker();

$search         = trim($_GET['search'] ?? '');
$employmentType = trim($_GET['type'] ?? '');
$skillIds       = array_map('intval', $_GET['skills'] ?? []);
$masterSkills   = $jobseeker->getMasterSkills();
$datePosted     = in_array($_GET['posted'] ?? '', ['24h', '3d', '7d', '30d'], true) ? $_GET['posted'] : '';
$sort           = in_array($_GET['sort'] ?? '', ['newest', 'oldest', 'deadline'], true) ? $_GET['sort'] : 'newest';
$perPage        = 10;
$page           = max(1, (int) ($_GET['page'] ?? 1));

$totalJobs      = $jobseeker->countActiveJobPostings($search, $employmentType, $skillIds, $datePosted);
$totalPages     = max(1, (int) ceil($totalJobs / $perPage));
$page           = min($page, $totalPages);
$offset         = ($page - 1) * $perPage;
$jobs           = $jobseeker->getActiveJobPostings($search, $employmentType, $skillIds, $datePosted, $sort, $perPage, $offset);

$hasFilters     = ($search !== '' || $employmentType !== '' || !empty($skillIds) || $datePosted !== '' || $sort !== 'newest');
$mySkillCount   = count($jobseeker->getSkills($jobseekerId));
// Recommended: page 1 lang at walang active filter, para hindi magulo
$recommended    = (!$hasFilters && $page === 1) ? $jobseeker->getRecommendedJobs($jobseekerId, 4) : [];

$firstShown     = $totalJobs === 0 ? 0 : $offset + 1;
$lastShown      = min($offset + $perPage, $totalJobs);

// URL ng page na pinapanatili ang filters
function browsePageUrl(int $p): string {
    $q = $_GET;
    $q['page'] = $p;
    return 'browse-jobs.php?' . http_build_query($q);
}

// "Posted 2 days ago"
function postedAgo(?string $datetime): string {
    if (!$datetime) return '';
    $diff = time() - strtotime($datetime);
    if ($diff < 3600)   return 'Posted just now';
    if ($diff < 86400)  { $h = (int) floor($diff / 3600);  return "Posted $h hour" . ($h > 1 ? 's' : '') . ' ago'; }
    if ($diff < 2592000){ $d = (int) floor($diff / 86400); return "Posted $d day"  . ($d > 1 ? 's' : '') . ' ago'; }
    return 'Posted ' . date('M j, Y', strtotime($datetime));
}
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Browse Jobs</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Find opportunities that match your profile.</p>
  </div>

    <!-- Search + Filter -->
  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px;" class="mb-5">
    <div class="flex gap-2 mb-3">
      <div class="relative flex-1">
        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <input id="searchInput" type="text" class="pr-field" style="padding-left:2.2rem; width:100%;" placeholder="Search job title or company..." value="<?= htmlspecialchars($search) ?>"/>
      </div>
      <button type="button" class="pr-btn-primary" style="width:auto; padding:0 1.2rem;" onclick="applyFilters()">Search</button>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <div>
        <label class="text-xs font-medium block mb-1" style="color:var(--muted)">Employment Type</label>
        <select id="typeFilter" class="pr-field pr-select" style="width:100%;">
          <option value="">All Types</option>
          <?php foreach (['Full-time','Part-time','Contract','Temporary','Internship'] as $type): ?>
            <option value="<?= $type ?>" <?= $employmentType === $type ? 'selected' : '' ?>><?= $type ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="text-xs font-medium block mb-1" style="color:var(--muted)">Date Posted</label>
        <select id="postedFilter" class="pr-field pr-select" style="width:100%;">
          <option value="" <?= $datePosted === '' ? 'selected' : '' ?>>Any time</option>
          <option value="24h" <?= $datePosted === '24h' ? 'selected' : '' ?>>Last 24 hours</option>
          <option value="3d" <?= $datePosted === '3d' ? 'selected' : '' ?>>Last 3 days</option>
          <option value="7d" <?= $datePosted === '7d' ? 'selected' : '' ?>>Last 7 days</option>
          <option value="30d" <?= $datePosted === '30d' ? 'selected' : '' ?>>Last 30 days</option>
        </select>
      </div>

      <div>
        <label class="text-xs font-medium block mb-1" style="color:var(--muted)">Sort By</label>
        <select id="sortFilter" class="pr-field pr-select" style="width:100%;">
          <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
          <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
          <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Deadline (soonest)</option>
        </select>
      </div>

      <div style="position:relative;">
        <label class="text-xs font-medium block mb-1" style="color:var(--muted)">Skills</label>
        <button type="button" class="pr-field pr-select" style="width:100%; text-align:left; cursor:pointer; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" onclick="toggleSkillsDropdown(event)">
          <?= !empty($skillIds) ? count($skillIds) . ' skill(s) selected' : 'All skills' ?>
        </button>
        <div id="skillsDropdown" style="display:none; position:absolute; top:calc(100% + 4px); left:0; right:0; z-index:20; background:#fff; border:1px solid var(--border); border-radius:10px; box-shadow:0 4px 16px rgba(0,0,0,0.1);">
          <div style="max-height:220px; overflow-y:auto; padding:10px;">
            <?php if (empty($masterSkills)): ?>
              <p class="text-xs" style="color:var(--muted)">No skills available.</p>
            <?php else: foreach ($masterSkills as $skill): ?>
              <label class="flex items-center gap-2 text-xs py-1" style="color:var(--text); cursor:pointer;">
                <input type="checkbox" name="skillsFilterCheckbox" value="<?= $skill['id'] ?>" <?= in_array($skill['id'], $skillIds) ? 'checked' : '' ?>>
                <?= htmlspecialchars($skill['skill_name']) ?>
              </label>
            <?php endforeach; endif; ?>
          </div>
          <div style="border-top:1px solid var(--border); padding:8px;">
            <button type="button" class="pr-btn-primary" style="padding:0.45rem;" onclick="applyFilters()">Apply</button>
          </div>
        </div>
      </div>
    </div>

    <?php if ($hasFilters): ?>
      <div class="mt-3 text-right">
        <a href="browse-jobs.php" class="text-xs font-medium" style="color:var(--red);">Clear all filters</a>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($recommended)): ?>
  <!-- Recommended for You -->
  <div class="mb-6">
    <div class="mb-3">
      <h3 class="text-base font-semibold" style="color:var(--text)">Recommended for You</h3>
      <p class="text-xs mt-0.5" style="color:var(--muted)">Jobs that match the skills in your profile.</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <?php foreach ($recommended as $rec):
        $ms = (int) $rec['match_score'];
        $mc = $ms >= 70 ? '#1E8449' : ($ms >= 40 ? '#D97706' : '#7F8C8D');
      ?>
        <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:14px; cursor:pointer; display:flex; flex-direction:column; gap:6px;" onclick="location.href='job-details.php?id=<?= (int) $rec['id'] ?>'">
          <div class="flex items-start justify-between gap-2">
            <p class="text-sm font-semibold" style="color:var(--text); line-height:1.25;"><?= htmlspecialchars($rec['job_title']) ?></p>
            <span style="border:1px solid <?= $mc ?>; color:<?= $mc ?>; border-radius:20px; padding:2px 8px; font-size:0.7rem; font-weight:700; white-space:nowrap;"><?= $ms ?>% match</span>
          </div>
          <p class="text-xs" style="color:var(--muted)"><?= htmlspecialchars($rec['company_name']) ?> · <?= htmlspecialchars($rec['work_location']) ?></p>
          <div class="flex flex-wrap gap-1">
            <?php foreach (array_slice($rec['matched_skills'], 0, 3) as $ms2): ?>
              <span style="background:#EAF6EC; color:#1E8449; border-radius:12px; padding:2px 8px; font-size:0.68rem;"><?= htmlspecialchars($ms2) ?></span>
            <?php endforeach; ?>
            <?php if (count($rec['matched_skills']) > 3): ?>
              <span style="color:var(--muted); font-size:0.68rem; padding:2px 2px;">+<?= count($rec['matched_skills']) - 3 ?> more</span>
            <?php endif; ?>
          </div>
          <p class="text-xs" style="color:var(--muted); margin-top:auto;"><?= htmlspecialchars(postedAgo($rec['posted_at'] ?? null)) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php elseif (!$hasFilters && $page === 1 && $mySkillCount === 0): ?>
  <div class="mb-6" style="background:#FFF8E1; border:1px solid #FFE0B2; border-radius:12px; padding:12px 16px;">
    <p class="text-xs" style="color:#B45309;">
      Add your skills in <a href="my-profile.php" style="font-weight:600; text-decoration:underline;">My Profile</a> to see jobs recommended for you.
    </p>
  </div>
  <?php endif; ?>

  <div class="flex items-center justify-between mb-3">
    <h3 class="text-base font-semibold" style="color:var(--text)"><?= $hasFilters ? 'Search Results' : 'All Jobs' ?></h3>
    <p class="text-xs" style="color:var(--muted)">
      <?= $totalJobs === 0 ? 'No jobs found' : "Showing {$firstShown}–{$lastShown} of {$totalJobs} job" . ($totalJobs > 1 ? 's' : '') ?>
    </p>
  </div>

  <!-- Job Cards -->
  <div id="jobList" class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?php if (empty($jobs)): ?>
      <div class="col-span-1 md:col-span-2 flex justify-center items-center" style="height: 200px;">
        <p class="text-sm text-lg" style="color:var(--muted)">No job postings found.</p>
      </div>
    <?php else: ?>
      <?php foreach ($jobs as $job): ?>
        <?php
          $daysLeft = (int) floor((strtotime($job['application_deadline']) - strtotime(date('Y-m-d'))) / 86400);
          $alreadyApplied = $jobseeker->hasApplied($jobseekerId, $job['id']);
        ?>
        <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px; cursor:pointer;" onclick="location.href='job-details.php?id=<?= $job['id'] ?>'">
          <div class="flex items-start justify-between mb-2">
            <div>
              <p class="text-sm font-semibold" style="color:var(--text)">
                <?php if (!empty($job['logo_path'])): ?>
                  <img src="../../<?= htmlspecialchars($job['logo_path']) ?>" alt="" style="width:26px;height:26px;border-radius:6px;object-fit:cover;display:inline-block;vertical-align:-7px;margin-right:6px;">
                <?php else: ?>
                  <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:6px;background:#F5F5F5;border:1px solid var(--border);font-size:0.7rem;font-weight:700;color:var(--red);vertical-align:-7px;margin-right:6px;"><?= htmlspecialchars(strtoupper(substr($job['company_name'],0,2))) ?></span>
                <?php endif; ?>
                <?= htmlspecialchars($job['job_title']) ?>
              </p>
              <p class="text-xs mt-0.5" style="color:var(--muted)">
                <?= htmlspecialchars($job['company_name']) ?>
                <?php if ($job['employer_verified']): ?>
                  <svg class="inline w-3.5 h-3.5" fill="none" stroke="green" stroke-width="2.5" viewBox="0 0 24 24" style="vertical-align:-2px;"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <?php endif; ?>
                · <?= htmlspecialchars($job['work_location']) ?>
              </p>
            </div>
            <div class="flex flex-col gap-1 items-end">
              <span style="background:#F5F5F5; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--text);"><?= htmlspecialchars($job['employment_type']) ?></span>
              <?php if ($alreadyApplied): ?>
                <span style="background:#E8F5E9; border-radius:20px; padding:4px 10px; font-size:0.68rem; font-weight:600; color:green;">Applied</span>
              <?php endif; ?>
            </div>
          </div>
          <p class="text-xs" style="color:var(--muted)">
            <?= htmlspecialchars($job['education_level']) ?> · <?= (int)$job['min_experience_years'] ?>+ yrs exp ·
            <?= ($job['salary_min'] && $job['salary_max']) ? '₱' . number_format($job['salary_min']) . ' - ₱' . number_format($job['salary_max']) : 'Salary not disclosed' ?>
            · <?= (int)$job['vacancies'] ?> vacancy(ies)
          </p>
          <?php if (!empty($job['skills'])): ?>
            <p class="text-xs mt-1.5" style="color:var(--muted)">Skills: <?= htmlspecialchars($job['skills']) ?></p>
          <?php endif; ?>
          <!-- Match % — susunod na feature (matching algorithm brick, hindi pa built) -->
          <p class="text-xs mt-2" style="color:<?= $daysLeft <= 3 ? 'var(--red)' : 'var(--muted)' ?>; font-weight:<?= $daysLeft <= 3 ? '600' : '400' ?>;">
            <?= htmlspecialchars(postedAgo($job['posted_at'] ?? null)) ?> · Deadline: <?= date('M j, Y', strtotime($job['application_deadline'])) ?>
            <?= $daysLeft <= 3 ? ' · Closing soon!' : '' ?>
          </p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
    
  <?php if ($totalPages > 1):
    $winStart = max(1, min($page - 2, $totalPages - 4));
    $winEnd   = min($totalPages, $winStart + 4);
  ?>
  <style>
    .pg-btn { min-width:36px; height:36px; padding:0 10px; display:inline-flex; align-items:center; justify-content:center; border:1.5px solid var(--border); border-radius:8px; background:#fff; color:var(--text); font-size:0.8rem; font-weight:500; text-decoration:none; }
    .pg-btn:hover { border-color:var(--red); color:var(--red); }
    .pg-btn.active { background:var(--red); border-color:var(--red); color:#fff; font-weight:700; }
    .pg-btn.disabled { opacity:0.4; pointer-events:none; }
  </style>
  <nav class="flex flex-wrap items-center justify-center gap-1.5 mt-6" aria-label="Job pages">
    <a class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars(browsePageUrl(1)) ?>" title="First page">«</a>
    <a class="pg-btn <?= $page <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars(browsePageUrl(max(1, $page - 1))) ?>" title="Previous page">‹</a>
    <?php for ($p = $winStart; $p <= $winEnd; $p++): ?>
      <a class="pg-btn <?= $p === $page ? 'active' : '' ?>" href="<?= htmlspecialchars(browsePageUrl($p)) ?>"><?= $p ?></a>
    <?php endfor; ?>
    <a class="pg-btn <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= htmlspecialchars(browsePageUrl(min($totalPages, $page + 1))) ?>" title="Next page">›</a>
    <a class="pg-btn <?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= htmlspecialchars(browsePageUrl($totalPages)) ?>" title="Last page">»</a>
  </nav>
  <p class="text-xs text-center mt-2" style="color:var(--muted)">Page <?= $page ?> of <?= $totalPages ?></p>
  <?php endif; ?>
    
<script>
function toggleSkillsDropdown(e) {
  e.stopPropagation();
  const dd = document.getElementById('skillsDropdown');
  dd.style.display = dd.style.display === 'block' ? 'none' : 'block';
}

document.addEventListener('click', function(e) {
  const dd = document.getElementById('skillsDropdown');
  if (dd.style.display === 'block' && !dd.contains(e.target)) dd.style.display = 'none';
});

function applyFilters() {
  const search = document.getElementById('searchInput').value.trim();
  const type   = document.getElementById('typeFilter').value;
  const posted = document.getElementById('postedFilter').value;
  const sort   = document.getElementById('sortFilter').value;
  const checkedSkills = Array.from(document.querySelectorAll('input[name="skillsFilterCheckbox"]:checked')).map(cb => cb.value);

  const params = new URLSearchParams();
  if (search) params.set('search', search);
  if (type) params.set('type', type);
  if (posted) params.set('posted', posted);
  if (sort && sort !== 'newest') params.set('sort', sort);
  checkedSkills.forEach(id => params.append('skills[]', id));
  // walang page param: laging bumabalik sa page 1 kapag nagpalit ng filter
  location.href = 'browse-jobs.php' + (params.toString() ? '?' + params.toString() : '');
}

document.getElementById('searchInput').addEventListener('keydown', function(e) {
  if (e.key === 'Enter') applyFilters();
});
['typeFilter', 'postedFilter', 'sortFilter'].forEach(id => {
  document.getElementById(id).addEventListener('change', applyFilters);
});
</script>
</main>
</body>
</html>