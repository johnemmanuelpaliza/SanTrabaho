<?php
/**
 * SanTrabaho — Public Landing Page
 * PESO Santa Rosa City — E-JobConnect (ejobconnect)
 *
 * NOTE: This connects using config/Database.php. Adjust the two lines
 * below (marked ADJUST) if your Database class exposes a different
 * method name (e.g. Database::getInstance() instead of new Database()).
 */

require_once __DIR__ . '/config/Database.php';

// ADJUST if your Database.php uses a different pattern
$pdo = Database::getConnection();

// Live stats for the header strip
$activeJobsCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM job_postings WHERE status = 'active' AND application_deadline >= CURDATE()"
)->fetchColumn();

$verifiedEmployersCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM employers WHERE verification_status = 'verified'"
)->fetchColumn();

$registeredJobseekersCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM jobseekers"
)->fetchColumn();

// Active job postings — the "bulletin board"
$stmt = $pdo->query(
    "SELECT jp.id, jp.job_title, jp.job_description, jp.education_level, jp.min_experience_years,
            jp.salary_min, jp.salary_max, jp.vacancies, jp.employment_type,
            jp.work_location, jp.application_deadline, jp.created_at,
            e.company_name, e.industry, e.logo_path,
            GROUP_CONCAT(DISTINCT js.skill_name SEPARATOR ',') AS skills,
            GROUP_CONCAT(DISTINCT js.skill_id ORDER BY js.skill_id SEPARATOR ',') AS skill_ids
     FROM job_postings jp
     INNER JOIN employers e ON e.id = jp.employer_id
     LEFT JOIN job_skills js ON js.job_id = jp.id
     WHERE jp.status = 'active' AND jp.application_deadline >= CURDATE()
     GROUP BY jp.id
     ORDER BY jp.created_at DESC"
);
$jobPostings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Browse by Industry — live counts from active postings
$categoryStmt = $pdo->query(
    "SELECT e.industry, COUNT(*) AS job_count
     FROM job_postings jp
     INNER JOIN employers e ON e.id = jp.employer_id
     WHERE jp.status = 'active' AND jp.application_deadline >= CURDATE()
     GROUP BY e.industry
     ORDER BY job_count DESC
     LIMIT 8"
);
$categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Partner Employers — verified employers strip
$employerStmt = $pdo->query(
    "SELECT company_name, industry, logo_path
     FROM employers
     WHERE verification_status = 'verified'
     ORDER BY created_at DESC
     LIMIT 10"
);
$partnerEmployers = $employerStmt->fetchAll(PDO::FETCH_ASSOC);

// PESO Announcements (Active & Upcoming)
$annStmt = $pdo->query(
    "SELECT id, title, message, poster_image, start_date, end_date 
     FROM announcements 
     WHERE end_date >= CURDATE() 
     ORDER BY start_date ASC 
     LIMIT 5"
);
$announcements = $annStmt->fetchAll(PDO::FETCH_ASSOC);

function peso_format($min, $max) {
    if (!$min && !$max) return 'Negotiable';
    if ($min && $max) return '₱' . number_format($min) . ' – ₱' . number_format($max);
    return '₱' . number_format($min ?: $max) . '+';
}

$jobseekerLoginUrl = 'https://santrabaho.freepage.cc/jobseeker/login.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SanTrabaho | PESO Santa Rosa City</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: {
      extend: {
        fontFamily: { sans: ['Inter', 'sans-serif'] },
        colors: {
          maroon: { 50: '#fffbfb', 100: '#ffebe9', 400: '#f06e5d', 500: '#e05343', 600: '#bc3b2c', 700: '#94291c', 800: '#6b1b11', 900: '#450e07' },
          slate:  { 850:'#1b2330' },
          gold:   { 400:'#e8b23a', 500:'#d69a1f' },
        }
      }
    }
  }
</script>
</head>
<body class="bg-neutral-50 text-slate-800 font-sans antialiased">

<!-- Official gov strip -->
<div class="bg-slate-850 text-neutral-300 text-xs">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-1.5 flex items-center gap-2">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c0-4-3-5-3-9a3 3 0 116 0c0 4-3 5-3 9zM5 3h14M5 3v18M19 3v18"/></svg>
    <span>An official web portal of the <span class="text-white font-medium">Public Employment Service Office — Santa Rosa City</span></span>
  </div>
</div>

<!-- Header -->
<header class="bg-white border-b border-neutral-200 sticky top-0 z-40">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="flex items-center -space-x-2">
        <img src="./assets/SantaRosa_logo.png" alt="Santa Rosa Logo" class="h-10 w-10 object-contain rounded-full ring-2 ring-white">
        <img src="./assets/PESO_logo.png" alt="PESO Logo" class="h-10 w-10 object-contain rounded-full ring-2 ring-white">
      </div>
      <span class="h-8 w-px bg-neutral-200"></span>
      <div class="leading-tight">
        <p class="text-base font-extrabold tracking-wide text-maroon-700">SanTrabaho</p>
        <p class="text-[11px] text-neutral-500">PESO • Santa Rosa City</p>
      </div>
    </div>

    <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-600">
      <a href="#jobs" class="hover:text-maroon-600 transition">Job Openings</a>
      <a href="#how-it-works" class="hover:text-maroon-600 transition">How It Works</a>
      <a href="#about" class="hover:text-maroon-600 transition">About PESO</a>
    </nav>

    <div class="flex items-center gap-2">
      <a href="<?= htmlspecialchars($jobseekerLoginUrl) ?>" class="px-4 py-2 text-sm font-semibold text-white bg-maroon-600 rounded-lg hover:bg-maroon-700 transition">
        Login
      </a>
    </div>
  </div>
</header>

<!-- Hero -->
<section class="relative overflow-hidden bg-gradient-to-br from-maroon-800 via-maroon-600 to-slate-850">
  <div class="absolute inset-0 opacity-10 [background-image:radial-gradient(circle,white_1px,transparent_1px)] [background-size:20px_20px]"></div>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-16 sm:py-20 relative">
    <p class="text-gold-400 font-semibold tracking-wide text-sm uppercase mb-3">PESO Santa Rosa City · Recruitment Bulletin</p>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white leading-tight max-w-2xl">
      Find the right job, faster — powered by PESO Santa Rosa City.
    </h1>
    <p class="mt-4 text-neutral-200 max-w-xl">
      Browse PESO-verified job openings from accredited employers in Santa Rosa City. Just like the bulletin board outside the PESO office — now online, updated in real time.
    </p>
    <div class="mt-8 flex flex-wrap gap-3">
      <a href="#jobs" class="px-6 py-3 bg-white text-maroon-700 font-semibold rounded-lg hover:bg-neutral-100 transition">Browse Job Openings</a>
      <a href="<?= htmlspecialchars($jobseekerLoginUrl) ?>" class="px-6 py-3 bg-maroon-900/40 text-white border border-white/30 font-semibold rounded-lg hover:bg-maroon-900/60 transition">Create Jobseeker Account</a>
    </div>

    <!-- Live stats -->
    <div class="mt-12 grid grid-cols-3 gap-4 max-w-xl">
      <div>
        <p class="text-3xl font-extrabold text-white"><?= number_format($activeJobsCount) ?></p>
        <p class="text-xs text-neutral-300 mt-1">Active Job Openings</p>
      </div>
      <div>
        <p class="text-3xl font-extrabold text-white"><?= number_format($registeredJobseekersCount) ?></p>
        <p class="text-xs text-neutral-300 mt-1">Registered Jobseekers</p>
      </div>
    </div>
  </div>
</section>

<?php if (!empty($announcements)): ?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
    <div class="flex items-center gap-2 mb-4">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-maroon-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
        <h2 class="text-xl font-bold text-slate-850">PESO Announcements</h2>
    </div>
    
    <div class="relative overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-sm" style="height: 280px;">
        <div class="flex h-full transition-transform duration-500 ease-in-out" id="ann-track">
            <?php foreach ($announcements as $idx => $ann): 
                $isUpcoming = (date('Y-m-d') < $ann['start_date']);
                $badgeColor = $isUpcoming ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700';
                $badgeText = $isUpcoming ? 'Upcoming' : 'Active';
                $bgImage = !empty($ann['poster_image']) ? '' . htmlspecialchars($ann['poster_image']) : '';
            ?>
            <div class="w-full flex-shrink-0 relative" style="background: <?= $bgImage ? "url('{$bgImage}') center/cover no-repeat" : "linear-gradient(135deg, #94291c, #e05343)" ?>">
                <div class="absolute inset-0" style="background: <?= $bgImage ? 'linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.3) 60%, rgba(0,0,0,0.1) 100%)' : 'rgba(0,0,0,0.2)' ?>;"></div>
                
                <span class="absolute top-4 right-4 <?= $badgeColor ?> text-[10px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wide"><?= $badgeText ?></span>
                
                <div class="absolute bottom-0 left-0 right-0 p-6 text-white">
                    <h3 class="text-lg font-bold leading-tight mb-2"><?= htmlspecialchars($ann['title']) ?></h3>
                    <p class="text-sm opacity-90 line-clamp-2 mb-2"><?= htmlspecialchars(mb_strimwidth($ann['message'], 0, 120, '...')) ?></p>
                    <p class="text-xs opacity-80 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        <?= $isUpcoming ? 'Starts' : 'Until' ?> <?= date('M j, Y', strtotime($ann['end_date'])) ?>
                    </p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (count($announcements) > 1): ?>
        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 flex gap-1.5" id="ann-dots">
            <?php foreach ($announcements as $idx => $ann): ?>
                <button class="ann-dot w-2 h-2 rounded-full bg-white/50 transition-all duration-300 hover:bg-white" data-idx="<?= $idx ?>"></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<script>
(function(){
    const track = document.getElementById('ann-track');
    if (!track) return;
    const dots = document.querySelectorAll('.ann-dot');
    if (dots.length <= 1) return;
    
    let current = 0;
    const total = dots.length;
    let timer;
    
    function goTo(idx) {
        current = (idx + total) % total;
        track.style.transform = `translateX(-${current * 100}%)`;
        dots.forEach((d, i) => {
            const isActive = i === current;
            d.classList.toggle('bg-white', isActive);
            d.classList.toggle('bg-white/50', !isActive);
            d.style.width = isActive ? '1.5rem' : '0.5rem';
            d.style.borderRadius = isActive ? '9999px' : '50%';
        });
    }
    
    function startAuto() { timer = setInterval(() => goTo(current + 1), 5000); }
    function stopAuto() { clearInterval(timer); }
    
    dots.forEach(d => d.addEventListener('click', e => {
        goTo(parseInt(e.target.dataset.idx));
        stopAuto(); startAuto();
    }));
    
    track.addEventListener('mouseenter', stopAuto);
    track.addEventListener('mouseleave', startAuto);
    
    goTo(0);
    startAuto();
})();
</script>
<?php endif; ?>

<!-- Job Bulletin Board -->
<section id="jobs" class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
  <div class="flex items-end justify-between mb-8 flex-wrap gap-3">
    <div>
      <h2 class="text-2xl font-bold text-slate-850">Job Openings Bulletin</h2>
      <p class="text-neutral-500 text-sm mt-1">All postings below are reviewed and approved by PESO Santa Rosa City.</p>
    </div>
    <span class="text-xs font-medium text-maroon-700 bg-maroon-50 border border-maroon-100 px-3 py-1.5 rounded-full">
      <?= number_format($activeJobsCount) ?> open position<?= $activeJobsCount === 1 ? '' : 's' ?>
    </span>
  </div>

  <?php if (!empty($jobPostings)): ?>
  <style>
    .match-mode.is-active { background:#bc3b2c; color:#fff; }
  </style>
  <div class="bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 mb-6">
    <div class="flex flex-col sm:flex-row gap-3 mb-4">
      <select id="job-sort" class="px-3 py-2.5 text-sm border border-neutral-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-maroon-400">
        <option value="deadline">Deadline (soonest first)</option>
        <option value="newest">Newest posted</option>
      </select>
    </div>

    <div class="flex items-center justify-between flex-wrap gap-2 mt-4 pt-3 border-t border-neutral-100">
      <div class="flex items-center gap-2 flex-wrap">
        <p id="job-result-count" class="text-xs text-neutral-500"></p>
        <span id="industry-pill" class="hidden inline-flex items-center gap-1 text-[11px] font-medium text-maroon-700 bg-maroon-50 border border-maroon-100 px-2.5 py-1 rounded-full">
          Industry: <span id="industry-pill-label"></span>
          <button type="button" id="industry-pill-clear" class="ml-1 font-bold hover:text-maroon-900" aria-label="Clear industry">×</button>
        </span>
      </div>
      <button type="button" id="job-clear" class="hidden text-xs font-semibold text-maroon-700 hover:underline">Clear all filters</button>
    </div>
  </div>

  <div id="job-no-results" class="hidden text-center py-14 bg-white border border-dashed border-neutral-300 rounded-2xl mb-5">
    <p class="text-slate-700 font-semibold">No jobs match your filters.</p>
    <p class="text-neutral-500 text-sm mt-1">Try unchecking a skill or switching to "Any selected".</p>
  </div>
  <?php endif; ?>

  <?php if (empty($jobPostings)): ?>
    <div class="text-center py-20 bg-white border border-dashed border-neutral-300 rounded-2xl">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 mx-auto mb-3 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2-13H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V7l-5-4z"/><path stroke-linecap="round" stroke-linejoin="round" d="M14 3v4a1 1 0 001 1h4"/></svg>
      <p class="text-slate-700 font-semibold">No job postings available as of now.</p>
      <p class="text-neutral-500 text-sm mt-1">Please check back soon — the bulletin is updated as employers post new openings.</p>
    </div>
  <?php else: ?>
    <div id="job-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
      <?php foreach ($jobPostings as $job):
        $skills = $job['skills'] ? array_filter(array_map('trim', explode(',', $job['skills']))) : [];
        $shownSkills = array_slice($skills, 0, 3);
        $extraSkills = max(0, count($skills) - count($shownSkills));
        $applyUrl = $jobseekerLoginUrl . '?job_id=' . urlencode($job['id']);
        $skillKeys = $job['skill_ids'] ? array_filter(array_map('trim', explode(',', $job['skill_ids']))) : [];
        $searchText = mb_strtolower($job['job_title'] . ' ' . $job['company_name']);
        $salarySort = (int) ($job['salary_max'] ?: $job['salary_min'] ?: 0);
      ?>
      <article class="job-card w-full min-w-0 bg-white border border-neutral-200 rounded-2xl p-4 sm:p-5 flex flex-col hover:shadow-lg hover:border-maroon-200 transition"
         data-skills="<?= htmlspecialchars(implode('|', $skillKeys)) ?>"
         data-deadline="<?= htmlspecialchars($job['application_deadline']) ?>"
         data-created="<?= htmlspecialchars($job['created_at']) ?>"
         data-salary="<?= $salarySort ?>"
         data-industry="<?= htmlspecialchars($job['industry']) ?>"
         data-search="<?= htmlspecialchars($searchText) ?>">
        <div class="flex items-start gap-3 mb-3">
          <?php if (!empty($job['logo_path'])): ?>
            <img src="<?= htmlspecialchars($job['logo_path']) ?>" alt="" class="h-11 w-11 rounded-lg object-cover border border-neutral-200">
          <?php else: ?>
            <div class="h-11 w-11 rounded-lg bg-maroon-50 text-maroon-700 font-bold flex items-center justify-center border border-maroon-100">
              <?= htmlspecialchars(strtoupper(substr($job['company_name'], 0, 1))) ?>
            </div>
          <?php endif; ?>
          <div class="min-w-0">
            <h3 class="font-bold text-slate-850 leading-snug truncate"><?= htmlspecialchars($job['job_title']) ?></h3>
            <p class="text-sm text-neutral-500 truncate"><?= htmlspecialchars($job['company_name']) ?></p>
          </div>
        </div>

        <div class="flex flex-wrap gap-1.5 mb-3 text-[11px]">
          <span class="px-2 py-1 bg-neutral-100 text-slate-600 rounded-md font-medium"><?= htmlspecialchars($job['employment_type']) ?></span>
          
          <span class="px-2 py-1 bg-maroon-50 text-maroon-700 rounded-md font-medium border border-maroon-100">
            <?= htmlspecialchars($job['education_level']) ?>
          </span>
          
          <span class="px-2 py-1 bg-neutral-100 text-slate-600 rounded-md font-medium inline-flex items-center gap-1">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-4.5-7-8.5-7-11.5a7 7 0 1114 0c0 3-2.5 7-7 11.5z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
            <?= htmlspecialchars($job['work_location']) ?>
          </span>
          
          <span class="px-2 py-1 bg-neutral-100 text-slate-600 rounded-md font-medium">
            <?= $job['min_experience_years'] > 0 ? $job['min_experience_years'] . '+ yrs exp' : 'Fresh grads welcome' ?>
          </span>
        </div>

        <?php if ($shownSkills): ?>
        <div class="flex flex-wrap gap-1.5 mb-3">
          <?php foreach ($shownSkills as $s): ?>
            <span class="px-2 py-0.5 text-[11px] bg-gold-400/15 text-gold-500 rounded-full font-medium"><?= htmlspecialchars($s) ?></span>
          <?php endforeach; ?>
          <?php if ($extraSkills > 0): ?>
            <span class="px-2 py-0.5 text-[11px] bg-neutral-100 text-neutral-500 rounded-full font-medium">+<?= $extraSkills ?> more</span>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <p class="text-xs text-neutral-600 leading-relaxed mb-3 line-clamp-2">
          <?= htmlspecialchars(mb_strimwidth(strip_tags($job['job_description']), 0, 120, '...')) ?>
        </p>

        <div class="mt-auto pt-3 border-t border-neutral-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
          <div class="min-w-0">
            <p class="text-sm font-bold text-maroon-700 break-words"><?= peso_format($job['salary_min'], $job['salary_max']) ?></p>
            <p class="text-[11px] text-neutral-400">Deadline: <?= date('M d, Y', strtotime($job['application_deadline'])) ?></p>
          </div>
          <a href="<?= htmlspecialchars($applyUrl) ?>" class="w-full sm:w-auto text-center px-4 py-2 text-sm font-semibold text-white bg-maroon-600 rounded-lg hover:bg-maroon-700 transition">
            Apply
          </a>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Browse by Category -->
<?php if (!empty($categories)): ?>
<section class="bg-white border-y border-neutral-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
    <h2 class="text-2xl font-bold text-slate-850 mb-8">Browse by Industry</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <?php foreach ($categories as $cat): ?>
        <a href="#jobs" data-industry="<?= htmlspecialchars($cat['industry']) ?>" class="industry-link p-4 border border-neutral-200 rounded-xl hover:border-maroon-300 hover:bg-maroon-50/40 transition group">
          <div class="h-9 w-9 rounded-lg bg-maroon-50 text-maroon-600 flex items-center justify-center mb-3 group-hover:bg-maroon-100 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M3 7v11a2 2 0 002 2h14a2 2 0 002-2V7M3 7l2-4h14l2 4M9 11h6"/></svg>
          </div>
          <p class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($cat['industry']) ?></p>
          <p class="text-xs text-neutral-500 mt-0.5"><?= $cat['job_count'] ?> opening<?= $cat['job_count'] == 1 ? '' : 's' ?></p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- How It Works -->
<section id="how-it-works" class="bg-white border-y border-neutral-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
    <h2 class="text-2xl font-bold text-slate-850 text-center mb-10">How SanTrabaho Works</h2>
    <div class="grid sm:grid-cols-3 gap-8">
      <div class="text-center">
        <div class="h-12 w-12 mx-auto rounded-full bg-maroon-50 text-maroon-700 font-bold flex items-center justify-center mb-4">1</div>
        <h3 class="font-semibold text-slate-800 mb-1">Register</h3>
        <p class="text-sm text-neutral-500">Create a free jobseeker account and complete your profile — education, experience, and skills.</p>
      </div>
      <div class="text-center">
        <div class="h-12 w-12 mx-auto rounded-full bg-maroon-50 text-maroon-700 font-bold flex items-center justify-center mb-4">2</div>
        <h3 class="font-semibold text-slate-800 mb-1">Browse & Apply</h3>
        <p class="text-sm text-neutral-500">Explore PESO-verified job openings from accredited Santa Rosa City employers and apply directly.</p>
      </div>
      <div class="text-center">
        <div class="h-12 w-12 mx-auto rounded-full bg-maroon-50 text-maroon-700 font-bold flex items-center justify-center mb-4">3</div>
        <h3 class="font-semibold text-slate-800 mb-1">Get Matched & Hired</h3>
        <p class="text-sm text-neutral-500">Track your application status and get referred by PESO staff to employers that fit your profile.</p>
      </div>
    </div>
  </div>
</section>

<!-- Partner Employers -->
<?php if (!empty($partnerEmployers)): ?>
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
  <h2 class="text-2xl font-bold text-slate-850 text-center mb-2">PESO-Accredited Partner Employers</h2>
  <p class="text-neutral-500 text-sm text-center mb-10">Verified companies currently hiring through SanTrabaho.</p>

  <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-4">
    <?php foreach ($partnerEmployers as $emp): ?>
      <div class="flex flex-col items-center text-center gap-2 p-4 border border-neutral-200 rounded-xl bg-white">
        <p class="text-xs font-semibold text-slate-700 truncate w-full"><?= htmlspecialchars($emp['company_name']) ?></p>
        <p class="text-[11px] text-neutral-400 truncate w-full"><?= htmlspecialchars($emp['industry']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- FAQ -->
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
  <h2 class="text-2xl font-bold text-slate-850 text-center mb-2">Frequently Asked Questions</h2>
  <p class="text-neutral-500 text-sm text-center mb-10">Common questions from jobseekers and employers.</p>

  <div class="max-w-2xl mx-auto space-y-3">
    <details class="group bg-white border border-neutral-200 rounded-xl px-5 py-4 open:border-maroon-200">
      <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-slate-800 text-sm">
        Is SanTrabaho free to use?
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      </summary>
      <p class="mt-3 text-sm text-neutral-600">Yes. Registration and job applications through SanTrabaho are completely free for jobseekers, as part of PESO Santa Rosa City's mandated employment facilitation services.</p>
    </details>

    <details class="group bg-white border border-neutral-200 rounded-xl px-5 py-4 open:border-maroon-200">
      <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-slate-800 text-sm">
        Do I need to visit the PESO office to apply?
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      </summary>
      <p class="mt-3 text-sm text-neutral-600">No. You can register, browse job openings, and apply entirely online. A PESO visit is only needed if you're contacted for a referral or specific employer requirement.</p>
    </details>

    <details class="group bg-white border border-neutral-200 rounded-xl px-5 py-4 open:border-maroon-200">
      <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-slate-800 text-sm">
        Are all job postings verified?
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      </summary>
      <p class="mt-3 text-sm text-neutral-600">Yes. Every employer must be accredited and every job order reviewed by PESO staff before it becomes publicly visible on this bulletin.</p>
    </details>

    <details class="group bg-white border border-neutral-200 rounded-xl px-5 py-4 open:border-maroon-200">
      <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-slate-800 text-sm">
        How do I check my application status?
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      </summary>
      <p class="mt-3 text-sm text-neutral-600">Log in to your jobseeker account and go to "My Applications" for real-time status updates, from submission to shortlisting or hiring.</p>
    </details>

    <details class="group bg-white border border-neutral-200 rounded-xl px-5 py-4 open:border-maroon-200">
      <summary class="flex items-center justify-between cursor-pointer list-none font-semibold text-slate-800 text-sm">
        Can employers outside Santa Rosa City post here?
        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-neutral-400 transition group-open:rotate-45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/></svg>
      </summary>
      <p class="mt-3 text-sm text-neutral-600">SanTrabaho prioritizes employers operating within Santa Rosa City to directly support local job placement, in line with PESO's mandate.</p>
    </details>
  </div>
</section>

<!-- About -->
<section id="about" class="max-w-7xl mx-auto px-4 sm:px-6 py-16">
  <div class="grid md:grid-cols-2 gap-10 items-center">
    <div>
      <h2 class="text-2xl font-bold text-slate-850 mb-4">About PESO Santa Rosa City</h2>
      <p class="text-neutral-600 text-sm leading-relaxed">
        The Public Employment Service Office (PESO) of Santa Rosa City facilitates employment
        facilitation, referral, and placement matching for local jobseekers and employers,
        pursuant to RA 8759 and RA 10691. SanTrabaho centralizes employer accreditation,
        job order approval, jobseeker registration, and referral — the same process you'd
        encounter walking into the PESO office, now available online.
      </p>
    </div>
    <div class="bg-neutral-100 rounded-2xl p-6 border border-neutral-200">
      <p class="text-sm font-semibold text-slate-700 mb-3">Visit us</p>
        <ul class="space-y-3 text-sm text-neutral-600">
        <li class="flex items-start gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mt-0.5 shrink-0 text-maroon-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21c-4.5-4.5-7-8.5-7-11.5a7 7 0 1114 0c0 3-2.5 7-7 11.5z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
          PESO Office, Santa Rosa City Hall, Santa Rosa, Laguna
        </li>
        <li class="flex items-start gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mt-0.5 shrink-0 text-maroon-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
          peso@santarosacity.gov.ph
        </li>
        <li class="flex items-start gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mt-0.5 shrink-0 text-maroon-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 3"/></svg>
          Monday – Friday, 8:00 AM – 5:00 PM
        </li>
      </ul>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="bg-slate-850 text-neutral-400 text-sm">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <img src="assets/seal-santarosa.png" alt="" class="h-8 w-8 rounded-full" onerror="this.style.display='none'">
      <p class="text-white font-semibold">SanTrabaho</p>
    </div>
    <p class="text-xs">© <?= date('Y') ?> Santa Rosa City Government & PESO. All rights reserved.</p>
  </div>
</footer>

<script>
(function () {
  const grid = document.getElementById('job-grid');
  if (!grid) return;

  const cards     = [...grid.querySelectorAll('.job-card')];
  const checks    = [...document.querySelectorAll('.skill-check')];
  const modeBtns  = [...document.querySelectorAll('.match-mode')];
  const sortSel   = document.getElementById('job-sort');
  const countEl   = document.getElementById('job-result-count');
  const selCount  = document.getElementById('skill-selected-count');
  const emptyEl   = document.getElementById('job-no-results');
  const clearBtn  = document.getElementById('job-clear');
  const indPill   = document.getElementById('industry-pill');
  const indLabel  = document.getElementById('industry-pill-label');
  const indClear  = document.getElementById('industry-pill-clear');

  const state = { skills: new Set(), mode: 'any', q: '', industry: '' };

  const skillsOf = c => c.dataset.skills ? c.dataset.skills.split('|') : [];
  const score    = c => { const sk = skillsOf(c); return [...state.skills].filter(s => sk.includes(s)).length; };

  function matches(c) {
    if (state.skills.size) {
      const hit = score(c);
      if (state.mode === 'all' ? hit !== state.skills.size : hit === 0) return false;
    }
    if (state.industry && c.dataset.industry !== state.industry) return false;
    if (state.q && !c.dataset.search.includes(state.q)) return false;
    return true;
  }

  const sorters = {
    deadline: (a, b) => a.dataset.deadline.localeCompare(b.dataset.deadline) || b.dataset.created.localeCompare(a.dataset.created),
    match:    (a, b) => (score(b) - score(a)) || a.dataset.deadline.localeCompare(b.dataset.deadline),
    newest:   (a, b) => b.dataset.created.localeCompare(a.dataset.created),
    salary:   (a, b) => (b.dataset.salary - a.dataset.salary) || a.dataset.deadline.localeCompare(b.dataset.deadline)
  };

  function render() {
    const sorted = [...cards].sort(sorters[sortSel.value]);
    let shown = 0;
    sorted.forEach(c => {
      const ok = matches(c);
      c.classList.toggle('hidden', !ok);
      if (ok) shown++;
      grid.appendChild(c);
    });

    countEl.textContent = 'Showing ' + shown + ' of ' + cards.length + ' job' + (cards.length === 1 ? '' : 's');
    emptyEl.classList.toggle('hidden', shown !== 0);
    grid.classList.toggle('hidden', shown === 0);

    indPill.classList.toggle('hidden', !state.industry);
    indLabel.textContent = state.industry;

    if (selCount) selCount.textContent = state.skills.size ? '(' + state.skills.size + ' selected)' : '';
    clearBtn.classList.toggle('hidden', !(state.skills.size || state.q || state.industry));
  }

  checks.forEach(chk => chk.addEventListener('change', () => {
    chk.checked ? state.skills.add(chk.value) : state.skills.delete(chk.value);
    // Auto-switch to "Best match" sort while user hasn't touched the dropdown
    if (state.skills.size && sortSel.value === 'deadline' && !sortSel.dataset.touched) sortSel.value = 'match';
    if (!state.skills.size && sortSel.value === 'match' && !sortSel.dataset.touched) sortSel.value = 'deadline';
    render();
  }));

  modeBtns.forEach(b => b.addEventListener('click', () => {
    state.mode = b.dataset.mode;
    modeBtns.forEach(x => x.classList.toggle('is-active', x === b));
    render();
  }));

  sortSel.addEventListener('change', () => { sortSel.dataset.touched = '1'; render(); });

  document.querySelectorAll('.industry-link').forEach(a => a.addEventListener('click', () => {
    state.industry = a.dataset.industry;
    render();
  }));
  indClear.addEventListener('click', () => { state.industry = ''; render(); });

  clearBtn.addEventListener('click', () => {
    state.skills.clear(); state.q = ''; state.industry = '';
    checks.forEach(c => c.checked = false);
    if (!sortSel.dataset.touched) sortSel.value = 'deadline';
    render();
  });

  render();
})();
</script>
</body>
</html>