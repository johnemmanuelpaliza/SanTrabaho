<?php
session_start();
date_default_timezone_set('Asia/Manila');
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../includes/check-status.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../../models/AuditLog.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$admin = new Admin();

$dateTo   = $_GET['date_to']   ?? date('Y-m-d');
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');

$report = $admin->getLmiReportData($dateFrom, $dateTo);

if (($_GET['export'] ?? '') === 'pdf') {
    require_once __DIR__ . '/../../vendor/autoload.php';

        function imgToBase64($path) {
        if (!$path || !file_exists($path)) return '';
        $type = pathinfo($path, PATHINFO_EXTENSION);
        $data = file_get_contents($path);
        return 'data:image/' . $type . ';base64,' . base64_encode($data);
    }

    function chartToBase64(array $chartConfig, int $width = 500, int $height = 280): string {
        $url = 'https://quickchart.io/chart?width=' . $width . '&height=' . $height
             . '&backgroundColor=white&format=png&c=' . urlencode(json_encode($chartConfig));
        $data = @file_get_contents($url);
        if ($data === false) return '';
        return 'data:image/png;base64,' . base64_encode($data);
    }

    $santaRosaLogo = imgToBase64(__DIR__ . '/../../assets/SantaRosa_logo.png');
    $pesoLogo      = imgToBase64(__DIR__ . '/../../assets/PESO_logo.png');

    // --- Chart data prep (shared labels/values) ---
    $jobTitleLabels   = array_column($report['top_job_titles'], 'job_title');
    $jobTitleValues   = array_map('intval', array_column($report['top_job_titles'], 'total_vacancies'));
    $skillLabels      = array_column($report['top_skills'], 'skill_name');
    $skillValues      = array_map('intval', array_column($report['top_skills'], 'demand_count'));
    $employmentLabels = array_column($report['employment_type_distribution'], 'employment_type');
    $employmentValues = array_map('intval', array_column($report['employment_type_distribution'], 'job_count'));
    $trendLabels      = array_column($report['postings_trend'], 'month');
    $trendValues      = array_map('intval', array_column($report['postings_trend'], 'job_count'));
    $educationLabels  = array_column($report['vacancies_by_education'], 'education_level');
    $educationValues  = array_map('intval', array_column($report['vacancies_by_education'], 'total_vacancies'));
    $chartPalette     = ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4338ca'];

    $jobTitlesChartImg = chartToBase64([
        'type' => 'horizontalBar',
        'data' => ['labels' => $jobTitleLabels, 'datasets' => [['label' => 'Vacancies', 'data' => $jobTitleValues, 'backgroundColor' => '#2563eb']]],
        'options' => ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]],
    ]);
    $skillsChartImg = chartToBase64([
        'type' => 'bar',
        'data' => ['labels' => $skillLabels, 'datasets' => [['label' => 'Demand Count', 'data' => $skillValues, 'backgroundColor' => '#16a34a']]],
        'options' => ['indexAxis' => 'y', 'plugins' => ['legend' => ['display' => false]]],
    ]);
    $employmentChartImg = chartToBase64([
        'type' => 'doughnut',
        'data' => ['labels' => $employmentLabels, 'datasets' => [['data' => $employmentValues, 'backgroundColor' => array_slice($chartPalette, 0, count($employmentValues))]]],
    ]);
    $trendChartImg = chartToBase64([
        'type' => 'line',
        'data' => ['labels' => $trendLabels, 'datasets' => [['label' => 'Job Postings', 'data' => $trendValues, 'borderColor' => '#dc2626', 'fill' => false]]],
        'options' => ['plugins' => ['legend' => ['display' => false]]],
    ]);
    $educationChartImg = chartToBase64([
        'type' => 'bar',
        'data' => ['labels' => $educationLabels, 'datasets' => [['label' => 'Total Vacancies', 'data' => $educationValues, 'backgroundColor' => '#f59e0b']]],
        'options' => ['plugins' => ['legend' => ['display' => false]]],
    ]);

    $rowsIndustry = '';
    foreach ($report['vacancies_by_industry'] as $r) {
        $rowsIndustry .= '<tr><td>' . htmlspecialchars($r['industry']) . '</td><td>' . $r['job_count'] . '</td><td>' . $r['total_vacancies'] . '</td></tr>';
    }
    if ($rowsIndustry === '') $rowsIndustry = '<tr><td colspan="3">No data for this period.</td></tr>';

    $rowsEducation = '';
    foreach ($report['vacancies_by_education'] as $r) {
        $rowsEducation .= '<tr><td>' . htmlspecialchars($r['education_level']) . '</td><td>' . $r['job_count'] . '</td><td>' . $r['total_vacancies'] . '</td></tr>';
    }
    if ($rowsEducation === '') $rowsEducation = '<tr><td colspan="3">No data for this period.</td></tr>';

    $rowsSkills = '';
    foreach ($report['top_skills'] as $r) {
        $rowsSkills .= '<tr><td>' . htmlspecialchars($r['skill_name']) . '</td><td>' . $r['demand_count'] . '</td></tr>';
    }
    if ($rowsSkills === '') $rowsSkills = '<tr><td colspan="2">No data for this period.</td></tr>';

    $periodLabel = date('F j, Y', strtotime($report['date_from'])) . ' to ' . date('F j, Y', strtotime($report['date_to']));

    $html = '
    <html><head><meta charset="UTF-8"><style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1a1a1a; }
        h1 { font-size: 16px; margin-bottom: 2px; }
        h2 { font-size: 12px; margin-top: 20px; margin-bottom: 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
        .header { text-align: center; margin-bottom: 16px; }
        .header p { margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px 8px; text-align: left; }
        th { background: #f2f2f2; }
        .stats { width: 100%; margin-bottom: 10px; }
        .stats td { border: none; padding: 4px 8px; }
    </style></head><body>
        <div class="header">
            <img src="' . $santaRosaLogo . '" alt="Santa Rosa Logo" style="height:40px;width:40px;object-fit:contain;">
            <img src="' . $pesoLogo . '" alt="PESO Logo" style="height:40px;width:40px;object-fit:contain;">
            <h1>PESO Santa Rosa City</h1>
            <p>Labor Market Information Report</p>
            <p>Period Covered: ' . $periodLabel . '</p>
            <p>Generated: ' . date('F j, Y g:i A') . '</p>
        </div>

        <h2>Summary</h2>
        <table class="stats">
            <tr><td>Jobseekers Registered</td><td>' . $report['jobseekers_registered'] . '</td>
                <td>Employers Accredited</td><td>' . $report['employers_accredited'] . '</td></tr>
            <tr><td>Total Applications</td><td>' . $report['total_applications'] . '</td>
                <td>PESO Referrals Made</td><td>' . $report['referrals_made'] . '</td></tr>
            <tr><td>Placements (Hired)</td><td>' . $report['placements'] . '</td>
                <td></td><td></td></tr>
        </table>

        <h2>Job Vacancies by Industry</h2>
        <table><thead><tr><th>Industry</th><th>No. of Postings</th><th>Total Vacancies</th></tr></thead>
        <tbody>' . $rowsIndustry . '</tbody></table>

        <h2>Most In-Demand Job Titles</h2>
        <img src="' . $jobTitlesChartImg . '" style="width:100%;max-width:500px;">

        <h2>Job Vacancies by Required Education Level</h2>
        <table><thead><tr><th>Education Level</th><th>No. of Postings</th><th>Total Vacancies</th></tr></thead>
        <tbody>' . $rowsEducation . '</tbody></table>
        <img src="' . $educationChartImg . '" style="width:100%;max-width:500px;">

        <h2>Top In-Demand Skills</h2>
        <table><thead><tr><th>Skill</th><th>Demand Count</th></tr></thead>
        <tbody>' . $rowsSkills . '</tbody></table>
        <img src="' . $skillsChartImg . '" style="width:100%;max-width:500px;">

        <h2>Employment Type Distribution</h2>
        <img src="' . $employmentChartImg . '" style="width:100%;max-width:400px;">

        <h2>Job Postings Trend (Monthly)</h2>
        <img src="' . $trendChartImg . '" style="width:100%;max-width:500px;">
    </body></html>';

    $dompdf = new \Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    AuditLog::record(
        'general',
        'report.download',
        'report',
        null,
        'Downloaded LMI Report (' . $report['date_from'] . ' to ' . $report['date_to'] . ')',
        'LMI Report'
    );
    $dompdf->stream('LMI-Report_' . $report['date_from'] . '_to_' . $report['date_to'] . '.pdf', ['Attachment' => true]);
    exit;
}
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">

  <div class="flex items-center justify-between mb-6">
    <div>
      <h2 class="text-xl font-semibold" style="color:var(--text)">Labor Market Information Report</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Generate a printable LMI summary for a given period.</p>
    </div>
  </div>

  <!-- Date range filter -->
  <form method="GET" class="flex items-end gap-3 mb-6" style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:16px;">
    <div>
      <label class="text-xs font-medium" style="color:var(--muted)">From</label>
      <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
             class="block mt-1 px-3 py-2 text-sm" style="border:1px solid var(--border); border-radius:8px;">
    </div>
    <div>
      <label class="text-xs font-medium" style="color:var(--muted)">To</label>
      <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
             class="block mt-1 px-3 py-2 text-sm" style="border:1px solid var(--border); border-radius:8px;">
    </div>
    <button type="submit" class="nt-btn-ghost">Apply</button>
    <button type="button" class="nt-btn-ghost" onclick="exportPdf()">Download PDF</button>
  </form>

  <!-- Summary stat cards -->
  <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Jobseekers Registered</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $report['jobseekers_registered'] ?></p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Employers Accredited</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $report['employers_accredited'] ?></p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Total Applications</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $report['total_applications'] ?></p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">PESO Referrals Made</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $report['referrals_made'] ?></p>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:18px;">
      <p class="text-xs" style="color:var(--muted)">Placements (Hired)</p>
      <p class="text-2xl font-semibold mt-1" style="color:var(--text)"><?= $report['placements'] ?></p>
    </div>
  </div>

    <!-- Most In-Demand Job Titles (chart) -->
  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;" class="mb-6">
    <p class="text-sm font-semibold mb-3" style="color:var(--text)">Most In-Demand Job Titles</p>
    <canvas id="jobTitlesChart" height="220"></canvas>
  </div>

  <!-- Vacancies by Education Level -->
  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;" class="mb-6">
    <p class="text-sm font-semibold mb-3" style="color:var(--text)">Job Vacancies by Required Education Level</p>
    <table class="w-full text-sm">
      <thead>
        <tr style="border-bottom:1px solid var(--border); color:var(--muted); text-align:left;">
          <th class="py-2">Industry</th>
          <th class="py-2">No. of Postings</th>
          <th class="py-2">Total Vacancies</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($report['vacancies_by_industry'])): ?>
          <tr><td colspan="3" class="py-3" style="color:var(--muted)">No data for this period.</td></tr>
        <?php else: foreach ($report['vacancies_by_industry'] as $row): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td class="py-2" style="color:var(--text)"><?= htmlspecialchars($row['industry']) ?></td>
            <td class="py-2" style="color:var(--text)"><?= $row['job_count'] ?></td>
            <td class="py-2" style="color:var(--text)"><?= $row['total_vacancies'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Vacancies by Education Level -->
  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;" class="mb-6">
    <p class="text-sm font-semibold mb-3" style="color:var(--text)">Job Vacancies by Required Education Level</p>
    <table class="w-full text-sm">
      <thead>
        <tr style="border-bottom:1px solid var(--border); color:var(--muted); text-align:left;">
          <th class="py-2">Education Level</th>
          <th class="py-2">No. of Postings</th>
          <th class="py-2">Total Vacancies</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($report['vacancies_by_education'])): ?>
          <tr><td colspan="3" class="py-3" style="color:var(--muted)">No data for this period.</td></tr>
        <?php else: foreach ($report['vacancies_by_education'] as $row): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td class="py-2" style="color:var(--text)"><?= htmlspecialchars($row['education_level']) ?></td>
            <td class="py-2" style="color:var(--text)"><?= $row['job_count'] ?></td>
            <td class="py-2" style="color:var(--text)"><?= $row['total_vacancies'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
    <canvas id="educationChart" height="220" class="mt-4"></canvas>
  </div>

  <!-- Top In-Demand Skills -->
  <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
    <p class="text-sm font-semibold mb-3" style="color:var(--text)">Top In-Demand Skills</p>
    <table class="w-full text-sm">
      <thead>
        <tr style="border-bottom:1px solid var(--border); color:var(--muted); text-align:left;">
          <th class="py-2">Skill</th>
          <th class="py-2">Demand Count</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($report['top_skills'])): ?>
          <tr><td colspan="2" class="py-3" style="color:var(--muted)">No data for this period.</td></tr>
        <?php else: foreach ($report['top_skills'] as $row): ?>
          <tr style="border-bottom:1px solid var(--border);">
            <td class="py-2" style="color:var(--text)"><?= htmlspecialchars($row['skill_name']) ?></td>
            <td class="py-2" style="color:var(--text)"><?= $row['demand_count'] ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
    <canvas id="skillsChart" height="220" class="mt-4"></canvas>
  </div>

  <!-- Employment Type Distribution & Postings Trend (charts) -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
      <p class="text-sm font-semibold mb-3" style="color:var(--text)">Employment Type Distribution</p>
      <canvas id="employmentChart" height="220"></canvas>
    </div>
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
      <p class="text-sm font-semibold mb-3" style="color:var(--text)">Job Postings Trend (Monthly)</p>
      <canvas id="trendChart" height="220"></canvas>
    </div>
  </div>

</main>

<script>
function exportPdf() {
  const from = document.querySelector('input[name="date_from"]').value;
  const to   = document.querySelector('input[name="date_to"]').value;
  window.location.href = `lmi-report.php?date_from=${from}&date_to=${to}&export=pdf`;
}
</script>

<script>
const jobTitleLabels   = <?= json_encode(array_column($report['top_job_titles'], 'job_title')) ?>;
const jobTitleValues   = <?= json_encode(array_map('intval', array_column($report['top_job_titles'], 'total_vacancies'))) ?>;
const educationLabels  = <?= json_encode(array_column($report['vacancies_by_education'], 'education_level')) ?>;
const educationValues  = <?= json_encode(array_map('intval', array_column($report['vacancies_by_education'], 'total_vacancies'))) ?>;
const skillLabels      = <?= json_encode(array_column($report['top_skills'], 'skill_name')) ?>;
const skillValues      = <?= json_encode(array_map('intval', array_column($report['top_skills'], 'demand_count'))) ?>;
const employmentLabels = <?= json_encode(array_column($report['employment_type_distribution'], 'employment_type')) ?>;
const employmentValues = <?= json_encode(array_map('intval', array_column($report['employment_type_distribution'], 'job_count'))) ?>;
const trendLabels      = <?= json_encode(array_column($report['postings_trend'], 'month')) ?>;
const trendValues      = <?= json_encode(array_map('intval', array_column($report['postings_trend'], 'job_count'))) ?>;
const chartPalette = ['#2563eb', '#16a34a', '#f59e0b', '#dc2626', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4338ca'];

new Chart(document.getElementById('jobTitlesChart'), {
  type: 'bar',
  data: { labels: jobTitleLabels, datasets: [{ label: 'Vacancies', data: jobTitleValues, backgroundColor: '#2563eb' }] },
  options: { indexAxis: 'y', plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('educationChart'), {
  type: 'bar',
  data: { labels: educationLabels, datasets: [{ label: 'Total Vacancies', data: educationValues, backgroundColor: '#f59e0b' }] },
  options: { plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('skillsChart'), {
  type: 'bar',
  data: { labels: skillLabels, datasets: [{ label: 'Demand Count', data: skillValues, backgroundColor: '#16a34a' }] },
  options: { indexAxis: 'y', plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('employmentChart'), {
  type: 'doughnut',
  data: { labels: employmentLabels, datasets: [{ data: employmentValues, backgroundColor: chartPalette.slice(0, employmentValues.length) }] }
});
new Chart(document.getElementById('trendChart'), {
  type: 'line',
  data: { labels: trendLabels, datasets: [{ label: 'Job Postings', data: trendValues, borderColor: '#dc2626', fill: false }] },
  options: { plugins: { legend: { display: false } } }
});
</script>
</body>
</html>