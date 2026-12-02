<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Jobseeker.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('jobseeker');

$jobseekerId = (int) $_SESSION['jobseeker_id'];
$jobseeker   = new Jobseeker();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_read') {
    header('Content-Type: application/json');
    $ok = $jobseeker->markNotificationRead($jobseekerId, (int)$_POST['notif_id']);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_all_read') {
    header('Content-Type: application/json');
    $ok = $jobseeker->markAllNotificationsRead($jobseekerId);
    echo json_encode(['success' => $ok]);
    exit;
}

$notifications = $jobseeker->getNotifications($jobseekerId);

$countAll    = count($notifications);
$countUnread = count(array_filter($notifications, fn($n) => !$n['is_read']));
$countStatus = count(array_filter($notifications, fn($n) => $n['type'] === 'application_status'));
?>


<?php
function getNotifIcon(string $type, string $title): string {
    $t = strtolower($title);

    if (str_contains($t, 'referral')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#F1C40F" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
    }
    if (str_contains($t, 'review')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#3498DB" stroke-width="2" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    }
    if (str_contains($t, 'shortlist')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#8E44AD" stroke-width="2" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>';
    }
    if (str_contains($t, 'hired') || str_contains($t, 'congrat')) {
        return '<svg class="w-5 h-5" fill="none" stroke="green" stroke-width="2" viewBox="0 0 24 24"><path d="M12 15a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/><path d="M8.21 13.89L7 23l5-3 5 3-1.21-9.12"/></svg>';
    }
    if (str_contains($t, 'not selected') || str_contains($t, 'rejected')) {
        return '<svg class="w-5 h-5" fill="none" stroke="var(--red)" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>';
    }

    return '<svg class="w-5 h-5" fill="none" stroke="var(--muted)" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>';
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
      <h2 class="text-xl font-semibold" style="color:var(--text)">Notifications</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Stay updated on your job applications.</p>
    </div>
    <button class="nt-btn-ghost" onclick="markAllRead()">Mark all as read</button>
  </div>

  <!-- Filter tabs -->
  <div class="flex gap-2 mb-5">
    <button class="nt-tab active" onclick="filterNotifs('all', this)">All <span class="nt-count"><?= $countAll ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('unread', this)">Unread <span class="nt-count"><?= $countUnread ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('application_status', this)">Application Updates <span class="nt-count"><?= $countStatus ?></span></button>
  </div>

  <!-- Notification list -->
  <div id="notifList" class="flex flex-col gap-2">
      <?php foreach ($notifications as $n): ?>
      <div class="nt-card <?= $n['is_read'] ? '' : 'unread' ?>"
           data-type="<?= htmlspecialchars($n['type']) ?>"
           data-notif-id="<?= $n['id'] ?>"
           data-link="<?= htmlspecialchars($n['link'] ?? '') ?>"
           onclick="handleNotifClick(this)"
           style="cursor:pointer;">
        <div class="flex items-start gap-4">
          <div class="nt-icon-wrap"><?= getNotifIcon($n['type'], $n['title']) ?></div>
          <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between gap-2">
              <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($n['title']) ?></p>
              <?php if (!$n['is_read']): ?><span class="nt-unread-dot"></span><?php endif; ?>
            </div>
            <p class="text-xs mt-1" style="color:var(--muted)"><?= htmlspecialchars($n['message']) ?></p>
            <span class="text-xs" style="color:var(--muted)"><?= date('M j, Y, g:i A', strtotime($n['created_at'])) ?></span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div id="notifEmpty" class="hidden flex flex-col items-center justify-center py-16" style="color:var(--muted)">
    <svg class="w-10 h-10 mb-3 opacity-30" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
    <p class="text-sm font-medium">No notifications here</p>
    <p class="text-xs mt-1">You're all caught up!</p>
  </div>

<script>
function filterNotifs(type, btn) {
  document.querySelectorAll('.nt-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');

  const cards = document.querySelectorAll('.nt-card');
  let visibleCount = 0;

  cards.forEach(card => {
    const matchType   = type === 'all' || card.dataset.type === type;
    const matchUnread = type !== 'unread' || card.classList.contains('unread');
    const show = type === 'unread' ? matchUnread : matchType;
    card.classList.toggle('hidden', !show);
    if (show) visibleCount++;
  });

  document.getElementById('notifEmpty').classList.toggle('hidden', visibleCount > 0);
}

function handleNotifClick(card) {
  const notifId = card.dataset.notifId;
  const link = card.dataset.link;

  fetch('notifications.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: `ajax=mark_read&notif_id=${notifId}`
  }).then(() => {
    card.classList.remove('unread');
    const dot = card.querySelector('.nt-unread-dot');
    if (dot) dot.remove();

    if (link) {
      window.location.href = link;
    }
  });
}

function markAllRead() {
  fetch('notifications.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'ajax=mark_all_read'
  }).then(() => {
    document.querySelectorAll('.nt-card.unread').forEach(card => {
      card.classList.remove('unread');
      const dot = card.querySelector('.nt-unread-dot');
      if (dot) dot.remove();
    });
    const badge = document.getElementById('notifBadge');
    if (badge) badge.style.display = 'none';
    const topDot = document.querySelector('.notif-dot');
    if (topDot) topDot.style.display = 'none';
  });
}

filterNotifs('all', document.querySelector('.nt-tab.active'));
</script>
</main>
</body>
</html>