<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$db = Database::getConnection();

// ---- Stat cards ----
$pendingVerifications = (int) $db->query("SELECT COUNT(*) FROM employers WHERE verification_status = 'pending'")->fetchColumn();
$pendingJobApprovals  = (int) $db->query("SELECT COUNT(*) FROM job_postings WHERE status = 'pending'")->fetchColumn();
$activeJobPostings    = (int) $db->query("SELECT COUNT(*) FROM job_postings WHERE status = 'active'")->fetchColumn();
$totalJobseekers      = (int) $db->query("SELECT COUNT(*) FROM jobseekers")->fetchColumn();
$verifiedEmployers    = (int) $db->query("SELECT COUNT(*) FROM employers WHERE is_verified = 1")->fetchColumn();
$referralsThisMonth   = (int) $db->query("
    SELECT COUNT(*) FROM applications
    WHERE source = 'peso_referral'
      AND MONTH(applied_at) = MONTH(CURDATE())
      AND YEAR(applied_at) = YEAR(CURDATE())
")->fetchColumn();

// ---- Chart 1: Applications over last 7 days ----
$stmt = $db->query("
    SELECT DATE(applied_at) AS d, COUNT(*) AS c
    FROM applications
    WHERE applied_at >= CURDATE() - INTERVAL 6 DAY
    GROUP BY DATE(applied_at)
");
$raw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$chartLabels = [];
$chartData   = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i day"));
    $chartLabels[] = date('M j', strtotime($date));
    $chartData[]   = (int) ($raw[$date] ?? 0);
}

// ---- Chart 2: Job postings by status ----
$stmt = $db->query("
    SELECT status, COUNT(*) AS c
    FROM job_postings
    GROUP BY status
");
$statusRows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$statusOrder  = ['active', 'pending', 'closed', 'expired', 'rejected', 'draft'];
$statusLabels = [];
$statusData   = [];
foreach ($statusOrder as $s) {
    if (isset($statusRows[$s])) {
        $statusLabels[] = ucfirst($s);
        $statusData[]   = (int) $statusRows[$s];
    }
}
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<body>

<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="flex items-center justify-between mb-6">
    <div>
      <h2 class="text-xl font-semibold" style="color:var(--text)">Dashboard</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Overview of PESO recruitment activity.</p>
    </div>
    <a href="lmi-report.php" class="nt-btn-ghost" style="text-decoration:none;">Generate LMI Report</a>
  </div>

  <!-- Stat Cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Pending Verifications</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $pendingVerifications ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Employer accreditation</p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Pending Job Approvals</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $pendingJobApprovals ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Awaiting review</p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Active Job Postings</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $activeJobPostings ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Currently live</p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Total Jobseekers</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $totalJobseekers ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Registered</p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Verified Employers</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $verifiedEmployers ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">Accredited</p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">PESO Referrals</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $referralsThisMonth ?></p>
      <p class="text-xs mt-1" style="color:var(--muted)">This month</p>
    </div>
  </div>

  <!-- Charts -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
      <p class="text-sm font-semibold" style="color:var(--text)">Applications Over Time</p>
      <p class="text-xs mb-3" style="color:var(--muted)">Last 7 days</p>
      <canvas id="applicationsChart" height="180"></canvas>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
      <p class="text-sm font-semibold" style="color:var(--text)">Job Postings by Status</p>
      <p class="text-xs mb-3" style="color:var(--muted)">Current breakdown</p>
      <canvas id="statusChart" height="180"></canvas>
    </div>
  </div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
// Applications Over Time - Line Chart
// Minimalist approach: Using a subtle slate-gray backdrop with a soft primary stroke line
new Chart(document.getElementById('applicationsChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{
      label: 'Applications',
      data: <?= json_encode($chartData) ?>,
      borderColor: '#D97706', // Clean Slate Gray line to break up the dominant dashboard red
      backgroundColor: 'rgba(75, 85, 99, 0.05)', // Super soft background fill
      fill: true,
      tension: 0.35,
      pointRadius: 4,
      pointBackgroundColor: '#DC2626', // Small dark red accents only on interactive nodes
      pointHoverRadius: 6
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: { 
      y: { 
        beginAtZero: true, 
        ticks: { stepSize: 1, color: '#9CA3AF' },
        grid: { color: '#F3F4F6' }
      },
      x: {
        ticks: { color: '#9CA3AF' },
        grid: { display: false }
      }
    }
  }
});

// Job Postings by Status - Horizontal Bar Chart
// Minimalist approach: Cohesive, desaturated professional color palette (Tech/Enterprise feel)
new Chart(document.getElementById('statusChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($statusLabels) ?>,
    datasets: [{
      label: 'Job Postings',
      data: <?= json_encode($statusData) ?>,
      // 1. Dark Red (Active Primary), 2. Muted Amber/Orange, 3. Soft Soft Blue, 4. Warm Gray, 5. Teal/Emerald, 6. Soft Purple
      backgroundColor: [
        '#0D9488', // Accent Active Red (Muted from bright red)
        '#D97706', // Muted Amber
        '#2563EB', // Professional Royal Blue
        '#4B5563', // Slate Gray
        '#BE123C', // Deep Teal
        '#7C3AED'  // Premium Purple
      ],
      borderRadius: 4, // Smoother edges for a modern minimalist look
      barThickness: 24
    }]
  },
  options: {
    indexAxis: 'y',
    plugins: { legend: { display: false } },
    scales: { 
      x: { 
        beginAtZero: true, 
        ticks: { stepSize: 1, color: '#9CA3AF' },
        grid: { color: '#F3F4F6' }
      },
      y: {
        ticks: { color: '#4B5563' },
        grid: { display: false }
      }
    }
  }
});
</script>
</body>
</html>