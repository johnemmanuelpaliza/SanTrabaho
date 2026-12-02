<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/AuditLog.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin') {
    header('Location: dashboard.php');
    exit;
}

$ACTION_LABELS = [
    'auth.login'            => 'Login',
    'auth.logout'           => 'Logout',
    'report.download'       => 'Report Downloaded',
    'audit.export'          => 'Audit Log Exported',
    'skill.create'          => 'Skill Added',
    'skill.delete'          => 'Skill Deleted',
    'auth.lockout'          => 'Account Locked',
    'employer.approve'      => 'Employer Verified',
    'employer.reject'       => 'Employer Rejected',
    'document.approve'      => 'Document Approved',
    'document.reject'       => 'Document Rejected',
    'document.admin_upload' => 'Document Uploaded by Admin',
    'logo.approve'          => 'Logo Approved',
    'logo.reject'           => 'Logo Rejected',
    'requirement.create'    => 'Requirement Added',
    'requirement.delete'    => 'Requirement Deleted',
    'job.approve'           => 'Job Approved',
    'job.reject'            => 'Job Rejected',
    'job.take_down'         => 'Job Taken Down',
    'referral.create'       => 'Referral Created',
    'jobseeker.suspend'     => 'Jobseeker Suspended',
    'jobseeker.reactivate'  => 'Jobseeker Reactivated',
    'employer.suspend'      => 'Employer Suspended',
    'employer.reactivate'   => 'Employer Reactivated',
    'staff.create'          => 'Staff Created',
    'staff.reset_password'  => 'Staff Password Reset',
    'staff.suspend'         => 'Staff Suspended',
    'staff.reactivate'      => 'Staff Reactivated',
    'announcement.create'   => 'Announcement Created',
    'announcement.update'   => 'Announcement Updated',
    'announcement.close'    => 'Announcement Closed',
];

function alTone(string $action): string {
    $pos  = strrpos($action, '.');
    $verb = $pos === false ? $action : substr($action, $pos + 1);
    if (in_array($verb, ['approve', 'create', 'reactivate', 'login'], true)) return 'ok';
    if (in_array($verb, ['reject', 'delete', 'suspend', 'take_down', 'lockout'], true)) return 'bad';
    return 'neutral';
}

function alUrl(array $filters, int $page, array $extra = []): string {
    $q = array_filter($filters, fn($v) => $v !== '' && $v !== 0) + $extra;
    if ($page > 1) $q['page'] = $page;
    return '?' . http_build_query($q);
}

$g = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$dateOk = fn(string $d): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';

$filters = [
    'admin_id'  => (int) $g('admin_id') ?: '',
    'module'    => isset(AuditLog::MODULES[$g('module')]) ? $g('module') : '',
    'action'    => isset($ACTION_LABELS[$g('action')]) ? $g('action') : '',
    'date_from' => $dateOk($g('date_from')),
    'date_to'   => $dateOk($g('date_to')),
    'search'    => $g('search'),
];

// CSV export (follows the current filters)
if ($g('export') === 'csv') {
    $rows = AuditLog::getLogs($filters, 100000, 0);
    AuditLog::record('general', 'audit.export', 'report', null, 'Exported audit log to CSV (' . count($rows) . ' records)', 'Audit Log');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audit-log-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date & Time', 'Staff', 'Role', 'Module', 'Action', 'Target', 'Details', 'IP Address'], ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['created_at'],
            $r['admin_name'],
            $r['admin_role'] === 'super_admin' ? 'Super Admin' : 'Staff Admin',
            AuditLog::MODULES[$r['module']] ?? $r['module'],
            $ACTION_LABELS[$r['action']] ?? $r['action'],
            $r['target_label'] ?? '',
            $r['description'],
            $r['ip_address'] ?? '',
        ], ',', '"', '\\');
    }
    fclose($out);
    exit;
}

$perPage = 20;
$total   = AuditLog::countLogs($filters);
$pages   = max(1, (int) ceil($total / $perPage));
$page    = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$logs    = AuditLog::getLogs($filters, $perPage, ($page - 1) * $perPage);
$actors  = AuditLog::getActors();
$hasFilter = array_filter($filters, fn($v) => $v !== '' && $v !== 0) !== [];
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <style>
    .al-field { width:100%; padding:0.5rem 0.7rem; border:1.5px solid var(--border); border-radius:8px; font-size:0.85rem; color:var(--text); background:#fff; outline:none; }
    .al-field:focus { border-color: var(--red); }
    .al-label { display:block; font-size:0.72rem; font-weight:500; color:var(--muted); margin-bottom:4px; }
    .al-btn { padding:0.5rem 1.1rem; border-radius:8px; font-size:0.85rem; font-weight:600; border:1.5px solid var(--border); background:#fff; color:var(--text); cursor:pointer; text-decoration:none; display:inline-block; }
    .al-btn-primary { background:var(--red); border-color:var(--red); color:#fff; }
    .al-card { background:#fff; border:1px solid var(--border); border-radius:12px; }
    .al-table { width:100%; border-collapse:collapse; font-size:0.82rem; }
    .al-table th { text-align:left; padding:10px 14px; font-size:0.7rem; text-transform:uppercase; letter-spacing:0.05em; color:var(--muted); border-bottom:1px solid var(--border); white-space:nowrap; }
    .al-table td { padding:11px 14px; border-bottom:1px solid var(--border); vertical-align:top; color:var(--text); }
    .al-table tr:last-child td { border-bottom:none; }
    .al-badge { display:inline-block; padding:3px 10px; border-radius:20px; font-size:0.7rem; font-weight:600; white-space:nowrap; }
    .al-ok      { background:#E9F7EF; color:#1E8449; }
    .al-bad     { background:var(--red-lt); color:var(--red); }
    .al-neutral { background:#F0F0EE; color:#4A4A47; }
    .al-mod     { background:#EEF3FB; color:#2E5C99; }
  </style>

  <div class="mb-6 flex items-center justify-between flex-wrap gap-3">
    <div>
      <h2 class="text-xl font-semibold" style="color:var(--text)">Audit Log</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Track the actions performed by PESO staff.</p>
    </div>
    <a class="al-btn" href="<?= htmlspecialchars(alUrl($filters, 1, ['export' => 'csv'])) ?>">Export CSV</a>
  </div>

  <!-- Filters -->
  <form method="get" class="al-card mb-4" style="padding:16px;">
    <div class="grid gap-3" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));">
      <div>
        <label class="al-label">Staff</label>
        <select name="admin_id" class="al-field">
          <option value="">All staff</option>
          <?php foreach ($actors as $a): ?>
            <option value="<?= (int) $a['admin_id'] ?>" <?= (int) $filters['admin_id'] === (int) $a['admin_id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($a['admin_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="al-label">Module</label>
        <select name="module" class="al-field">
          <option value="">All modules</option>
          <?php foreach (AuditLog::MODULES as $key => $label): ?>
            <option value="<?= $key ?>" <?= $filters['module'] === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="al-label">Action</label>
        <select name="action" class="al-field">
          <option value="">All actions</option>
          <?php foreach ($ACTION_LABELS as $key => $label): ?>
            <option value="<?= $key ?>" <?= $filters['action'] === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="al-label">From</label>
        <input type="date" name="date_from" class="al-field" value="<?= htmlspecialchars($filters['date_from']) ?>">
      </div>
      <div>
        <label class="al-label">To</label>
        <input type="date" name="date_to" class="al-field" value="<?= htmlspecialchars($filters['date_to']) ?>">
      </div>
      <div>
        <label class="al-label">Search</label>
        <input type="text" name="search" class="al-field" placeholder="Name, target, details..." value="<?= htmlspecialchars($filters['search']) ?>">
      </div>
    </div>
    <div class="flex items-center gap-2 mt-3">
      <button type="submit" class="al-btn al-btn-primary">Apply Filters</button>
      <?php if ($hasFilter): ?><a href="audit-log.php" class="al-btn">Reset</a><?php endif; ?>
      <span class="text-xs ml-auto" style="color:var(--muted)"><?= number_format($total) ?> record<?= $total === 1 ? '' : 's' ?></span>
    </div>
  </form>

  <!-- Table -->
  <div class="al-card" style="overflow:hidden;">
    <div style="overflow-x:auto;">
      <table class="al-table">
        <thead>
          <tr>
            <th>Date &amp; Time</th>
            <th>Staff</th>
            <th>Module</th>
            <th>Action</th>
            <th>Target</th>
            <th>Details</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$logs): ?>
            <tr><td colspan="7" style="text-align:center; padding:40px; color:var(--muted);">No audit records found.</td></tr>
          <?php endif; ?>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td style="white-space:nowrap;">
                <?= date('M j, Y', strtotime($l['created_at'])) ?><br>
                <span style="color:var(--muted); font-size:0.72rem;"><?= date('g:i A', strtotime($l['created_at'])) ?></span>
              </td>
              <td>
                <span style="font-weight:600;"><?= htmlspecialchars($l['admin_name']) ?></span><br>
                <span style="color:var(--muted); font-size:0.72rem;"><?= $l['admin_role'] === 'super_admin' ? 'Super Admin' : 'Staff Admin' ?></span>
              </td>
              <td><span class="al-badge al-mod"><?= htmlspecialchars(AuditLog::MODULES[$l['module']] ?? $l['module']) ?></span></td>
              <td><span class="al-badge al-<?= alTone($l['action']) ?>"><?= htmlspecialchars($ACTION_LABELS[$l['action']] ?? $l['action']) ?></span></td>
              <td>
                <?= $l['target_label'] ? htmlspecialchars($l['target_label']) : '—' ?><br>
                <span style="color:var(--muted); font-size:0.72rem;"><?= htmlspecialchars(ucfirst($l['target_type'])) ?><?= $l['target_id'] ? ' #' . (int) $l['target_id'] : '' ?></span>
              </td>
              <td style="max-width:320px;"><?= htmlspecialchars($l['description']) ?></td>
              <td style="color:var(--muted); white-space:nowrap;"><?= htmlspecialchars($l['ip_address'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
    <div class="flex items-center justify-between mt-4">
      <?php if ($page > 1): ?>
        <a class="al-btn" href="<?= htmlspecialchars(alUrl($filters, $page - 1)) ?>">&larr; Previous</a>
      <?php else: ?><span></span><?php endif; ?>
      <span class="text-xs" style="color:var(--muted)">Page <?= $page ?> of <?= $pages ?></span>
      <?php if ($page < $pages): ?>
        <a class="al-btn" href="<?= htmlspecialchars(alUrl($filters, $page + 1)) ?>">Next &rarr;</a>
      <?php else: ?><span></span><?php endif; ?>
    </div>
  <?php endif; ?>
</main>
</body>
</html>