<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_read') {
    header('Content-Type: application/json');
    $ok = $employer->markNotificationRead($employerId, (int)$_POST['notif_id']);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_all_read') {
    header('Content-Type: application/json');
    $ok = $employer->markAllNotificationsRead($employerId);
    echo json_encode(['success' => $ok]);
    exit;
}

$notifications = $employer->getNotifications($employerId);

function notifCategory(string $type): string {
    return match($type) {
        'new_applicant' => 'applicant',
        'peso_message', 'job_approved', 'job_rejected', 'verification_approved', 'verification_rejected' => 'peso',
        'job_expiring' => 'posting',
        default => 'other',
    };
}

function getNotifIcon(string $type): string {
    $icons = [
        // --- EMPLOYER NOTIFICATIONS ---
        'verification_approved' => '<svg class="w-5 h-5" fill="none" stroke="#16A34A" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15L15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>', // Check Badge style
        
        'verification_rejected' => '<svg class="w-5 h-5" fill="none" stroke="var(--red)" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>', // X-Circle style
        
        'job_approved'          => '<svg class="w-5 h-5" fill="none" stroke="#16A34A" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>', // Document/Success Approval
        
        'job_rejected'          => '<svg class="w-5 h-5" fill="none" stroke="var(--red)" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/>
        </svg>', // Warning/Alert style
        
        'new_applicant'         => '<svg class="w-5 h-5" fill="none" stroke="#2563EB" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.618-3.718m-9.085 0a3 3 0 00-4.618 3.718A9.092 9.092 0 006 18.72M12 12a4 4 0 100-8 4 4 0 000 8zM21 12a3 3 0 11-6 0 3 3 0 016 0zm-12 0a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>', // Dynamic Users Group icon
        
        'job_expiring'          => '<svg class="w-5 h-5" fill="none" stroke="#D97706" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>', // Clock/Time Alert (Muted Amber)
        
        'peso_message'          => '<svg class="w-5 h-5" fill="none" stroke="#D97706" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
        </svg>', // Real Chat/Message Icon (Amber)

        'application_status'    => '<svg class="w-5 h-5" fill="none" stroke="#4B5563" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 111.063 1.063L12 13.06l-.294-.294a.75.75 0 11-1.063-1.064l.607-.606L11.25 11.25zm0-2.409a.75.75 0 111.061 0 .75.75 0 01-1.06 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>'
    ];
    
    return $icons[$type] ?? '<svg class="w-5 h-5" fill="none" stroke="var(--muted)" stroke-width="2" viewBox="0 0 24 24" xmlns="http://w3.org">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 111.063 1.063L12 13.06l-.294-.294a.75.75 0 11-1.063-1.064l.607-.606L11.25 11.25zm0-2.409a.75.75 0 111.061 0 .75.75 0 01-1.06 0zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>';
}


$countAll       = count($notifications);
$countUnread    = count(array_filter($notifications, fn($n) => !$n['is_read']));
$countApplicant = count(array_filter($notifications, fn($n) => notifCategory($n['type']) === 'applicant'));
$countPeso      = count(array_filter($notifications, fn($n) => notifCategory($n['type']) === 'peso'));
$countPosting   = count(array_filter($notifications, fn($n) => notifCategory($n['type']) === 'posting'));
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
      <p class="text-sm mt-0.5" style="color:var(--muted)">Stay updated on your job postings and applicants.</p>
    </div>
    <button class="nt-btn-ghost" onclick="markAllRead()">Mark all as read</button>
  </div>

  <!-- Filter tabs -->
  <div class="flex gap-2 mb-5">
    <button class="nt-tab active" onclick="filterNotifs('all', this)">All <span class="nt-count"><?= $countAll ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('unread', this)">Unread <span class="nt-count"><?= $countUnread ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('applicant', this)">Applicants <span class="nt-count"><?= $countApplicant ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('peso', this)">PESO <span class="nt-count"><?= $countPeso ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('posting', this)">Postings <span class="nt-count"><?= $countPosting ?></span></button>
  </div>

  <!-- Notification list -->
  <div id="notifList" class="flex flex-col gap-2">
    <?php foreach ($notifications as $n): ?>
      <div class="nt-card <?= $n['is_read'] ? '' : 'unread' ?>"
           data-type="<?= htmlspecialchars($n['type']) ?>"
           data-notif-id="<?= $n['id'] ?>"
           data-link="<?= htmlspecialchars($n['link'] ?? '') ?>"
           data-category="<?= notifCategory($n['type']) ?>"
           onclick="handleNotifClick(this)"
           style="cursor:pointer; padding: 16px; border-bottom: 1px solid var(--border);">
        
        <!-- Main row container that handles horizontal alignment -->
        <div class="flex items-start gap-4 w-full">
          
          <!-- Icon wrapper stays cleanly on the left side -->
          <div class="nt-icon-wrap flex-shrink-0" style="margin-top: 2px;">
            <?= getNotifIcon($n['type']) ?>
          </div>
          
          <!-- Text details taking up the remaining space -->
          <div class="flex-1 min-w-0">
            <div class="flex items-start justify-between gap-2">
              <p class="text-sm font-semibold" style="color:var(--text); margin: 0;"><?= htmlspecialchars($n['title']) ?></p>
              <?php if (!$n['is_read']): ?>
                <span class="nt-unread-dot" style="width: 8px; height: 8px; background-color: var(--red); border-radius: 50%; display: inline-block; flex-shrink: 0; margin-top: 6px;"></span>
              <?php endif; ?>
            </div>
            <p class="text-xs mt-1" style="color:var(--muted); margin: 4px 0 0 0;"><?= htmlspecialchars($n['message']) ?></p>
            <span class="text-xs" style="color:var(--muted); display: block; margin-top: 6px;"><?= date('M j, Y, g:i A', strtotime($n['created_at'])) ?></span>
          </div>

        </div>
      </div>
    <?php endforeach; ?>
  </div>


  <!-- Empty state (hidden by default) -->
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
    const matchType   = type === 'all' || card.dataset.category === type;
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