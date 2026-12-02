<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';

// Role guard
require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();

ini_set('display_errors', 1);
error_reporting(E_ALL);

$stats          = $employer->getDashboardStats($employerId);
$last7Days      = $employer->getApplicantsLast7Days($employerId);
$appsByJob      = $employer->getApplicationsByJob($employerId);
$recentApps     = $employer->getRecentApplications($employerId);

// Format data para sa Chart.js
$chartLabels = [];
$chartData   = [];
$dateMap     = [];
foreach ($last7Days as $row) {
    $dateMap[$row['date']] = $row['count'];
}
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M j', strtotime($date));
    $chartData[]   = $dateMap[$date] ?? 0;
}

$barLabels = array_column($appsByJob, 'job_title');
$barData   = array_column($appsByJob, 'count');

// Status badge helper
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

// Fetch active AND upcoming announcements for the dashboard carousel
$db = Database::getConnection();
$stmt = $db->prepare("
    SELECT id, title, message, poster_image, start_date, end_date 
    FROM announcements 
    WHERE end_date >= CURDATE() 
    ORDER BY start_date ASC 
    LIMIT 5
");
$stmt->execute();
$activeAnnouncements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<?php require "../partials/sidebar.php"; ?>

<div id="overlay" onclick="toggleSidebar()"></div>

<main id="mainContent">

  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Dashboard</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Welcome back! Here's an overview of your recruitment activity.</p>
  </div>

  <!-- PESO ANNOUNCEMENTS -->
  <?php if (!empty($activeAnnouncements)): ?>
  <div class="mb-6">
    <h3 class="text-sm font-semibold mb-3 flex items-center gap-2" style="color:var(--text)">
      <svg class="w-4 h-4" style="color:var(--red)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"></path></svg>
      PESO Announcements
    </h3>
    
    <div class="ann-carousel" style="position:relative; height:260px; border-radius:16px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
      <div class="ann-track" style="display:flex; height:100%; transition:transform 0.6s cubic-bezier(0.4,0,0.2,1);">
        <?php foreach ($activeAnnouncements as $idx => $ann): ?>
          <?php 
            $isUpcoming = (date('Y-m-d') < $ann['start_date']);
            $badgeColor = $isUpcoming ? '#2E86C1' : '#27AE60';
            $badgeText  = $isUpcoming ? 'Upcoming' : 'Active';
            $bgImage = $ann['poster_image'] ? '../../' . htmlspecialchars($ann['poster_image']) : '';
          ?>
          <div class="ann-slide" style="flex:0 0 100%; width:100%; height:100%; position:relative; <?= $bgImage ? "background-image:url('{$bgImage}'); background-size:cover; background-position:center;" : "background:linear-gradient(135deg,#C0392B,#E74C3C);" ?>">
            <div style="position:absolute; inset:0; background:<?= $bgImage ? 'linear-gradient(to top, rgba(0,0,0,0.85) 0%, rgba(0,0,0,0.4) 50%, rgba(0,0,0,0.15) 100%)' : 'linear-gradient(135deg, rgba(0,0,0,0.1), rgba(0,0,0,0.3))' ?>;"></div>
            
            <span style="position:absolute; top:16px; right:16px; background:<?= $badgeColor ?>; color:#fff; font-size:10px; font-weight:700; padding:4px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:0.5px; z-index:2;"><?= $badgeText ?></span>
            
            <div style="position:absolute; bottom:0; left:0; right:0; padding:20px 24px; color:#fff; z-index:2;">
              <h4 style="font-size:18px; font-weight:700; margin-bottom:6px; line-height:1.3;"><?= htmlspecialchars($ann['title']) ?></h4>
              <p style="font-size:13px; opacity:0.92; line-height:1.5; margin-bottom:8px;"><?= htmlspecialchars(mb_strimwidth($ann['message'], 0, 120, '...')) ?></p>
              <p style="font-size:11px; opacity:0.8; display:flex; align-items:center; gap:4px;">
                <svg style="width:12px; height:12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <?= $isUpcoming ? 'Starts' : 'Until' ?> <?= date('M j, Y', strtotime($ann['end_date'])) ?>
              </p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      
      <?php if (count($activeAnnouncements) > 1): ?>
      <div class="ann-dots" style="position:absolute; bottom:14px; left:50%; transform:translateX(-50%); display:flex; gap:6px; z-index:3;">
        <?php foreach ($activeAnnouncements as $idx => $ann): ?>
          <button class="ann-dot" data-idx="<?= $idx ?>" style="width:8px; height:8px; border-radius:50%; border:none; background:rgba(255,255,255,0.5); cursor:pointer; padding:0; transition:all 0.3s;"></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- STAT CARDS -->
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    <div class="stat-card">
      <div class="flex items-start justify-between mb-3">
        <div class="stat-icon" style="background:#DDEEFF">
          <svg class="w-5 h-5" style="color:#1A73E8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
        </div>
        <span class="text-xs font-medium" style="color:#1A73E8">Active</span>
      </div>
      <p class="text-2xl font-bold" style="color:var(--text)" id="stat-active-jobs"><?= $stats['active_jobs'] ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Active Job Postings</p>
    </div>

    <div class="stat-card">
      <div class="flex items-start justify-between mb-3">
        <div class="stat-icon" style="background:#D5F5E3">
          <svg class="w-5 h-5" style="color:#1E8449" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <span class="text-xs font-medium" style="color:#1E8449">Total</span>
      </div>
      <p class="text-2xl font-bold" style="color:var(--text)" id="stat-total-applicants"><?= $stats['total_applicants'] ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Total Applicants</p>
    </div>

    <div class="stat-card">
      <div class="flex items-start justify-between mb-3">
        <div class="stat-icon" style="background:#FEF9E7">
          <svg class="w-5 h-5" style="color:#B7950B" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <span class="text-xs font-medium" style="color:#B7950B">Pending</span>
      </div>
      <p class="text-2xl font-bold" style="color:var(--text)" id="stat-pending"><?= $stats['pending'] ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Awaiting PESO Approval</p>
    </div>

    <div class="stat-card">
      <div class="flex items-start justify-between mb-3">
        <div class="stat-icon" style="background:var(--red-lt)">
          <svg class="w-5 h-5" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </div>
        <span class="text-xs font-medium" style="color:var(--red)">This month</span>
      </div>
      <p class="text-2xl font-bold" style="color:var(--text)" id="stat-hired"><?= $stats['hired_this_month'] ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Hired Applicants</p>
    </div>

  </div>

  <!-- CHARTS ROW -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-6">
    <div class="chart-card lg:col-span-2">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h3 class="text-sm font-semibold" style="color:var(--text)">Applicants Over Time</h3>
          <p class="text-xs" style="color:var(--muted)">Last 7 days</p>
        </div>
      </div>
      <canvas id="lineChart" height="110"></canvas>
    </div>
    <div class="chart-card">
      <div class="mb-4">
        <h3 class="text-sm font-semibold" style="color:var(--text)">Applications by Job</h3>
        <p class="text-xs" style="color:var(--muted)">Current postings</p>
      </div>
      <canvas id="barChart" height="180"></canvas>
    </div>
  </div>

  <!-- RECENT APPLICATIONS TABLE -->
  <div class="table-card">
    <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color:var(--border)">
      <h3 class="text-sm font-semibold" style="color:var(--text)">Recent Applications</h3>
      <a href="applicants.php" class="text-xs font-medium" style="color:var(--red)">View all →</a>
    </div>
    <div class="overflow-x-auto">
      <table>
        <thead>
          <tr>
            <th>Applicant</th>
            <th>Position Applied</th>
            <th>Date Applied</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($recentApps)): ?>
          <tr>
            <td colspan="5" class="text-center text-xs py-6" style="color:var(--muted)">
              No applications yet.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($recentApps as $app):
            $initials = strtoupper(substr($app['fname'],0,1) . substr($app['lname'],0,1));
            $colors   = ['#3498DB','#27AE60','#8E44AD','#E67E22','#C0392B','#16A085'];
            $color    = $colors[crc32($app['fname']) % count($colors)];
          ?>
          <tr>
            <td>
              <div class="flex items-center gap-2">
                <div class="w-7 h-7 rounded-full flex items-center justify-center text-white text-xs font-bold shrink-0"
                     style="background:<?= $color ?>">
                  <?= htmlspecialchars($initials) ?>
                </div>
                <div>
                  <p class="font-medium text-xs"><?= htmlspecialchars($app['fname'] . ' ' . $app['lname']) ?></p>
                  <p class="text-xs" style="color:var(--muted)"><?= htmlspecialchars($app['email']) ?></p>
                </div>
              </div>
            </td>
            <td class="text-xs"><?= htmlspecialchars($app['job_title']) ?></td>
            <td class="text-xs" style="color:var(--muted)"><?= date('M j, Y', strtotime($app['applied_at'])) ?></td>
            <td><?= statusBadge($app['status']) ?></td>
            <td><a href="applicants.php?id=<?= $app['id'] ?>" class="text-xs font-medium" style="color:var(--red)">View</a></td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</main>

<script>
  // ── Charts (placeholder data muna — papalitan ng real data sa logic brick) ──
  const lineCtx = document.getElementById('lineChart');
  new Chart(lineCtx, {
    type: 'line',
    data: {
      labels: <?= json_encode($chartLabels) ?>,
      datasets: [{
        data: <?= json_encode($chartData) ?>,
        borderColor: '#C0392B',
        backgroundColor: 'rgba(192,57,43,0.08)',
        borderWidth: 2,
        tension: 0.35,
        fill: true,
        pointRadius: 3,
        pointBackgroundColor: '#C0392B'
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false }, ticks: { font: { size: 11 } } },
        y: { grid: { color: '#F0F0EE' }, ticks: { font: { size: 11 } }, beginAtZero: true }
      }
    }
  });

  const barCtx = document.getElementById('barChart');
  new Chart(barCtx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($barLabels) ?>,
      datasets: [{
        data: <?= json_encode($barData) ?>,
        backgroundColor: '#C0392B',
        borderRadius: 6,
        barThickness: 16
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { color: '#F0F0EE' }, ticks: { font: { size: 11 } }, beginAtZero: true },
        y: { grid: { display: false }, ticks: { font: { size: 11 }, color: '#6B6B68' } }
      }
    }
  });
</script>

<script>
(function(){
  const carousel = document.querySelector('.ann-carousel');
  if (!carousel) return;
  const track = carousel.querySelector('.ann-track');
  const slides = carousel.querySelectorAll('.ann-slide');
  const dots = carousel.querySelectorAll('.ann-dot');
  if (slides.length <= 1) return;
  
  let current = 0;
  const total = slides.length;
  let timer;
  
  function goTo(idx) {
    current = (idx + total) % total;
    track.style.transform = `translateX(-${current * 100}%)`;
    dots.forEach((d, i) => {
      const isActive = i === current;
      d.style.background = isActive ? '#fff' : 'rgba(255,255,255,0.5)';
      d.style.width = isActive ? '22px' : '8px';
      d.style.borderRadius = isActive ? '4px' : '50%';
    });
  }
  
  function startAuto() { timer = setInterval(() => goTo(current + 1), 5000); }
  function stopAuto()  { clearInterval(timer); }
  
  dots.forEach(d => d.addEventListener('click', e => {
    goTo(parseInt(e.target.dataset.idx));
    stopAuto(); startAuto();
  }));
  
  carousel.addEventListener('mouseenter', stopAuto);
  carousel.addEventListener('mouseleave', startAuto);
  
  goTo(0);
  startAuto();
})();
</script>

</body>
</html>