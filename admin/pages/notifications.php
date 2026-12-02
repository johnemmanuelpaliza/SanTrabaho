<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$db      = Database::getConnection();
$adminId = (int) $_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_read') {
    header('Content-Type: application/json');
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ? AND user_type = 'admin'");
    $ok = $stmt->execute([(int) $_POST['notif_id'], $adminId]);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'mark_all_read') {
    header('Content-Type: application/json');
    $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = 'admin'");
    $ok = $stmt->execute([$adminId]);
    echo json_encode(['success' => $ok]);
    exit;
}

$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = 'admin' ORDER BY created_at DESC");
$stmt->execute([$adminId]);
$notifications = $stmt->fetchAll();

function getNotifIcon(string $title): string {
    $t = strtolower($title);

    if (str_contains($t, 'registration')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#2ECC71" stroke-width="2" viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>';
    }
    if (str_contains($t, 'accreditation') || str_contains($t, 'employer')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#3498DB" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M13 21V11l6 4v6"/></svg>';
    }
    if (str_contains($t, 'resubmi')) {
        return '<svg class="w-5 h-5" fill="none" stroke="orange" stroke-width="2" viewBox="0 0 24 24"><path d="M1 4v6h6M23 20v-6h-6"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4l-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>';
    }
    if (str_contains($t, 'document submitted')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#F39C12" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 18v-6M9 15h6"/></svg>';
    }
    if (str_contains($t, 'job posting') || str_contains($t, 'vacancy')) {
        return '<svg class="w-5 h-5" fill="none" stroke="green" stroke-width="2" viewBox="0 0 24 24"><path d="M20 7h-9m9 5h-9m9 5h-9M5 7h.01M5 12h.01M5 17h.01"/></svg>';
    }
    if (str_contains($t, 'profile update') || str_contains($t, 'company profile')) {
        return '<svg class="w-5 h-5" fill="none" stroke="#8E44AD" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>';
    }
    if (str_contains($t, 'staff') || str_contains($t, 'audit') || str_contains($t, 'account')) {
        return '<svg class="w-5 h-5" fill="none" stroke="var(--muted)" stroke-width="2" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>';
    }

    return '<svg class="w-5 h-5" fill="none" stroke="var(--muted)" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>';
}

$countAll    = count($notifications);
$countUnread = count(array_filter($notifications, fn($n) => !$n['is_read']));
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
      <p class="text-sm mt-0.5" style="color:var(--muted)">System alerts and updates.</p>
    </div>
    <button class="nt-btn-ghost" onclick="markAllRead()">Mark all as read</button>
  </div>

  <!-- Filter tabs -->
  <div class="flex gap-2 mb-5">
    <button class="nt-tab active" onclick="filterNotifs('all', this)">All <span class="nt-count"><?= $countAll ?></span></button>
    <button class="nt-tab" onclick="filterNotifs('unread', this)">Unread <span class="nt-count"><?= $countUnread ?></span></button>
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
          <div class="nt-icon-wrap"><?= getNotifIcon($n['title']) ?></div>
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
    const show = type === 'all' || (type === 'unread' && card.classList.contains('unread'));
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