<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'general') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'get_all_announcements') {
        $announcements = $admin->getAllAnnouncements($_POST['search'] ?? '', $_POST['status'] ?? '');
        echo json_encode(['announcements' => $announcements]);
        exit;
    }

    if ($_POST['action'] === 'get_announcement') {
        $announcement = $admin->getAnnouncementById((int)$_POST['id']);
        echo json_encode(['announcement' => $announcement]);
        exit;
    }

    if ($_POST['action'] === 'close_early') {
        $ok = $admin->closeAnnouncementEarly((int)$_POST['id']);
        echo json_encode(['success' => $ok]);
        exit;
    }

    if ($_POST['action'] === 'create_announcement' || $_POST['action'] === 'update_announcement') {
        $isUpdate = $_POST['action'] === 'update_announcement';
        $id       = $isUpdate ? (int)($_POST['id'] ?? 0) : null;

        $title     = trim($_POST['title'] ?? '');
        $message   = trim($_POST['message'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate   = $_POST['end_date'] ?? '';

        if ($title === '' || $message === '' || $startDate === '' || $endDate === '') {
            echo json_encode(['success' => false, 'error' => 'Please complete all required fields.']);
            exit;
        }
        if (strtotime($endDate) < strtotime($startDate)) {
            echo json_encode(['success' => false, 'error' => 'End date must be on or after the start date.']);
            exit;
        }
        
        // Bawal ang past dates (Asia/Manila time, hindi server time)
        $todayPH = (new DateTime('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
        if ($endDate < $todayPH) {
            echo json_encode(['success' => false, 'error' => 'End date cannot be in the past.']);
            exit;
        }
        if ($startDate < $todayPH) {
            // Sa edit, pwedeng manatili ang dating start date ng ongoing na announcement
            $oldStart = $isUpdate ? ($admin->getAnnouncementById($id)['start_date'] ?? null) : null;
            if ($oldStart !== $startDate) {
                echo json_encode(['success' => false, 'error' => 'Start date cannot be in the past.']);
                exit;
            }
        }

        $existingPoster = null;
        $posterPath     = null;

        if ($isUpdate) {
            $existing = $admin->getAnnouncementById($id);
            if (!$existing) {
                echo json_encode(['success' => false, 'error' => 'Announcement not found.']);
                exit;
            }
            $existingPoster = $existing['poster_image'];
            $posterPath     = $existingPoster; // default: keep current poster kung walang bagong upload
        }

        if (!empty($_FILES['poster_image']['name'])) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            $maxSize      = 5 * 1024 * 1024; // 5MB

            if ($_FILES['poster_image']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'error' => 'Failed to upload poster image. Please try again.']);
                exit;
            } elseif (!in_array($_FILES['poster_image']['type'], $allowedTypes)) {
                echo json_encode(['success' => false, 'error' => 'Poster image must be a JPG, PNG, or WEBP file.']);
                exit;
            } elseif ($_FILES['poster_image']['size'] > $maxSize) {
                echo json_encode(['success' => false, 'error' => 'Poster image must not exceed 5MB.']);
                exit;
            } else {
                $uploadDir = __DIR__ . '/../../uploads/announcements/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $ext      = pathinfo($_FILES['poster_image']['name'], PATHINFO_EXTENSION);
                $filename = bin2hex(random_bytes(16)) . '.' . $ext;
                if (move_uploaded_file($_FILES['poster_image']['tmp_name'], $uploadDir . $filename)) {
                    if ($existingPoster) {
                        $oldFullPath = __DIR__ . '/../../' . $existingPoster;
                        if (is_file($oldFullPath)) unlink($oldFullPath);
                    }
                    $posterPath = 'uploads/announcements/' . $filename;
                } else {
                    echo json_encode(['success' => false, 'error' => 'Failed to save poster image. Please try again.']);
                    exit;
                }
            }
        }

        $data = [
            'title'        => $title,
            'message'      => $message,
            'poster_image' => $posterPath,
            'start_date'   => $startDate,
            'end_date'     => $endDate,
        ];

        $ok = $isUpdate
            ? $admin->updateAnnouncement($id, $data)
            : (bool) $admin->createAnnouncement($data, (int)$_SESSION['admin_id']);

        echo json_encode(['success' => $ok]);
        exit;
    }
}

$announcements = $admin->getAllAnnouncements();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="flex items-start justify-between mb-6">
    <div>
      <h2 class="text-xl font-semibold" style="color:var(--text)">Announcements</h2>
      <p class="text-sm mt-0.5" style="color:var(--muted)">Post job fairs and other PESO announcements. Shown to jobseekers and employers while active.</p>
    </div>
    <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="openCreateModal()">+ New Announcement</button>
  </div>

  <div class="flex items-center gap-2 mb-4">
    <input id="searchInput" type="text" placeholder="Search title..." class="pj-field" style="max-width:260px;" onkeyup="if(event.key==='Enter') fetchAnnouncements()"/>
    <select id="statusFilter" class="pj-field pj-select" style="max-width:180px;" onchange="fetchAnnouncements()">
      <option value="">All Statuses</option>
      <option value="active">Active</option>
      <option value="upcoming">Upcoming</option>
      <option value="expired">Expired</option>
    </select>
    <button class="mj-btn-ghost" onclick="fetchAnnouncements()">Search</button>
  </div>

  <div id="announcementsList" class="flex flex-col gap-3">
    <?php if (empty($announcements)): ?>
      <div class="flex justify-center items-center" style="height: 200px;">
        <p class="text-sm" style="color:var(--muted)">No announcements yet.</p>
      </div>
    <?php else: ?>
      <?php foreach ($announcements as $a): ?>
        <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
          <div class="flex items-start justify-between">
            <div style="max-width:75%;">
              <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($a['title']) ?></p>
              <p class="text-xs mt-0.5" style="color:var(--muted)">
                <?= date('M j, Y', strtotime($a['start_date'])) ?> — <?= date('M j, Y', strtotime($a['end_date'])) ?>
                <?= $a['created_by_name'] ? ' · Posted by ' . htmlspecialchars($a['created_by_name']) : '' ?>
              </p>
              <p class="text-xs mt-1.5" style="color:var(--muted); line-height:1.5;"><?= htmlspecialchars(mb_strimwidth($a['message'], 0, 140, '...')) ?></p>
            </div>
            <span class="ann-status-badge text-xs font-medium" data-start="<?= $a['start_date'] ?>" data-end="<?= $a['end_date'] ?>" style="padding:4px 10px; border-radius:20px; white-space:nowrap;"></span>
          </div>
          <div class="flex items-center gap-2 mt-3">
            <button class="mj-btn-ghost" onclick="openEditModal(<?= $a['id'] ?>)">Edit</button>
            <button class="ann-close-btn mj-btn-close" data-id="<?= $a['id'] ?>" data-end="<?= $a['end_date'] ?>" style="display:none;" onclick="closeEarly(<?= $a['id'] ?>)">Close Early</button>
            <?php if ($a['poster_image']): ?>
              <a href="../../<?= htmlspecialchars($a['poster_image']) ?>" download class="mj-btn-ghost" style="text-decoration:none;">Download Poster</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Create / Edit Modal -->
  <div id="announcementModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:560px;">
      <h3 id="modalTitle" class="text-lg font-semibold" style="color:var(--text)">New Announcement</h3>

      <form id="announcementForm" enctype="multipart/form-data">
        <div class="mt-4">
          <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Title <span style="color:var(--red)">*</span></label>
          <input name="title" id="ann_title" type="text" class="pj-field" placeholder="e.g. Santa Rosa City Job Fair 2026"/>
        </div>

        <div class="mt-4">
          <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Message <span style="color:var(--red)">*</span></label>
          <textarea name="message" id="ann_message" class="pj-field" rows="4" placeholder="Details about the event/activity..."></textarea>
        </div>

        <div class="grid grid-cols-2 gap-4 mt-4">
          <div>
            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Start Date <span style="color:var(--red)">*</span></label>
            <input name="start_date" id="ann_start_date" type="date" class="pj-field"/>
          </div>
          <div>
            <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">End Date <span style="color:var(--red)">*</span></label>
            <input name="end_date" id="ann_end_date" type="date" class="pj-field"/>
          </div>
        </div>

        <div class="mt-4">
          <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Poster Image <span class="text-xs" style="color:var(--muted); font-weight:400;">(Optional)</span></label>
          
          <div id="ann_current_poster_wrap" style="display:none; margin-bottom:12px; padding:10px; background:#f9fafb; border:1px dashed var(--border); border-radius:8px; text-align:center;">
            <p class="text-[10px] font-semibold mb-2" style="color:var(--muted)">CURRENT POSTER</p>
            <img id="ann_current_poster_preview" src="" alt="Current Poster" class="max-h-32 mx-auto rounded mb-2 object-cover">
            <p class="text-[10px]" style="color:var(--red)">Upload a new file below to replace this image.</p>
          </div>

          <input name="poster_image" id="ann_poster_image" type="file" accept="image/jpeg,image/png,image/webp" class="pj-field"/>
        </div>

        <div class="flex items-center gap-2 mt-6" style="border-top:1px solid var(--border); padding-top:16px;">
          <button type="button" id="ann_submit_btn" class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="submitAnnouncementForm()">Post Announcement</button>
          <button type="button" class="text-xs ml-auto" style="color:var(--muted)" onclick="closeModal()">Cancel</button>
        </div>
      </form>
    </div>
  </div>

<script>
let currentEditId = null;

function todayStr() {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
}

function computeStatus(start, end) {
  const today = todayStr();
  if (today < start) return 'upcoming';
  if (today > end) return 'expired';
  return 'active';
}

function statusBadge(status) {
  const map = {
    active:   ['#27AE60', 'Active'],
    upcoming: ['#2E86C1', 'Upcoming'],
    expired:  ['#6B6B68', 'Expired'],
  };
  return map[status] || map['expired'];
}

function paintBadges() {
  document.querySelectorAll('.ann-status-badge').forEach(el => {
    const status = computeStatus(el.dataset.start, el.dataset.end);
    const [color, label] = statusBadge(status);
    el.style.background = color + '1A';
    el.style.color = color;
    el.textContent = label;
  });
  document.querySelectorAll('.ann-close-btn').forEach(btn => {
    const status = computeStatus(document.querySelector(`.ann-status-badge[data-end="${btn.dataset.end}"]`)?.dataset.start || '', btn.dataset.end);
    btn.style.display = (status === 'active' || status === 'upcoming') ? 'inline-block' : 'none';
  });
}
paintBadges();

function fetchAnnouncements() {
  const search = document.getElementById('searchInput').value;
  const status = document.getElementById('statusFilter').value;

  fetch('announcements.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_all_announcements&search=' + encodeURIComponent(search) + '&status=' + encodeURIComponent(status)
  })
  .then(r => r.json())
  .then(data => renderAnnouncements(data.announcements));
}

function renderAnnouncements(list) {
  const container = document.getElementById('announcementsList');
  if (!list.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:200px;"><p class="text-sm" style="color:var(--muted)">No announcements found.</p></div>';
    return;
  }
  container.innerHTML = list.map(a => {
    const excerpt = a.message.length > 140 ? a.message.slice(0, 140) + '...' : a.message;
    const posterBtn = a.poster_image
      ? `<a href="../../${a.poster_image}" download class="mj-btn-ghost" style="text-decoration:none;">Download Poster</a>`
      : '';
    return `
      <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:18px 20px;">
        <div class="flex items-start justify-between">
          <div style="max-width:75%;">
            <p class="text-sm font-semibold" style="color:var(--text)">${a.title}</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">
              ${new Date(a.start_date).toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'numeric'})} —
              ${new Date(a.end_date).toLocaleDateString('en-PH',{year:'numeric',month:'short',day:'numeric'})}
              ${a.created_by_name ? ' · Posted by ' + a.created_by_name : ''}
            </p>
            <p class="text-xs mt-1.5" style="color:var(--muted); line-height:1.5;">${excerpt}</p>
          </div>
          <span class="ann-status-badge text-xs font-medium" data-start="${a.start_date}" data-end="${a.end_date}" style="padding:4px 10px; border-radius:20px; white-space:nowrap;"></span>
        </div>
        <div class="flex items-center gap-2 mt-3">
          <button class="mj-btn-ghost" onclick="openEditModal(${a.id})">Edit</button>
          <button class="ann-close-btn mj-btn-close" data-id="${a.id}" data-end="${a.end_date}" style="display:none;" onclick="closeEarly(${a.id})">Close Early</button>
          ${posterBtn}
        </div>
      </div>
    `;
  }).join('');
  paintBadges();
}

function openCreateModal() {
  currentEditId = null;
  document.getElementById('modalTitle').textContent = 'New Announcement';
  document.getElementById('ann_submit_btn').textContent = 'Post Announcement';
  document.getElementById('announcementForm').reset();
  document.getElementById('ann_start_date').min = todayStr();
  document.getElementById('ann_end_date').min = todayStr();
  document.getElementById('ann_current_poster_wrap').style.display = 'none';
  document.getElementById('announcementModal').style.display = 'flex';
}

function openEditModal(id) {
  fetch('announcements.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_announcement&id=' + id
  })
  .then(r => r.json())
  .then(data => {
    const a = data.announcement;
    currentEditId = a.id;
    document.getElementById('modalTitle').textContent = 'Edit Announcement';
    document.getElementById('ann_submit_btn').textContent = 'Save Changes';
    document.getElementById('ann_title').value = a.title;
    document.getElementById('ann_message').value = a.message;
    document.getElementById('ann_start_date').value = a.start_date;
    document.getElementById('ann_end_date').value = a.end_date;
    document.getElementById('ann_start_date').min = a.start_date < todayStr() ? a.start_date : todayStr();
    document.getElementById('ann_end_date').min = todayStr();
    document.getElementById('ann_poster_image').value = ''; // Reset file input

    // Fix: Show visual preview of current poster if it exists
    if (a.poster_image) {
      document.getElementById('ann_current_poster_preview').src = '../../' + a.poster_image;
      document.getElementById('ann_current_poster_wrap').style.display = 'block';
    } else {
      document.getElementById('ann_current_poster_wrap').style.display = 'none';
    }

    document.getElementById('announcementModal').style.display = 'flex';
  });
}

function closeModal() {
  document.getElementById('announcementModal').style.display = 'none';
}

function submitAnnouncementForm() {
  const title = document.getElementById('ann_title').value.trim();
  const message = document.getElementById('ann_message').value.trim();
  const startDate = document.getElementById('ann_start_date').value;
  const endDate = document.getElementById('ann_end_date').value;

  if (!title || !message || !startDate || !endDate) {
    Swal.fire({ icon: 'warning', title: 'Incomplete Form', text: 'Please fill in all required fields.', confirmButtonColor: '#C0392B' });
    return;
  }
    
  const today = todayStr();
  if (endDate < today) {
    Swal.fire({ icon: 'warning', title: 'Invalid Date', text: 'End date cannot be in the past.', confirmButtonColor: '#C0392B' });
    return;
  }
  if (!currentEditId && startDate < today) {
    Swal.fire({ icon: 'warning', title: 'Invalid Date', text: 'Start date cannot be in the past.', confirmButtonColor: '#C0392B' });
    return;
  }
    
  if (endDate < startDate) {
    Swal.fire({ icon: 'warning', title: 'Invalid Dates', text: 'End date must be on or after the start date.', confirmButtonColor: '#C0392B' });
    return;
  }

  const formData = new FormData(document.getElementById('announcementForm'));
  formData.append('action', currentEditId ? 'update_announcement' : 'create_announcement');
  if (currentEditId) formData.append('id', currentEditId);

  fetch('announcements.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        closeModal();
        Swal.fire({
          toast: true, position: 'bottom-end', icon: 'success',
          title: currentEditId ? 'Announcement updated' : 'Announcement posted',
          showConfirmButton: false, timer: 2500, timerProgressBar: true
        });
        fetchAnnouncements();
      } else {
        Swal.fire({ icon: 'error', title: 'Failed', text: data.error || 'Something went wrong. Please try again.', confirmButtonColor: '#C0392B' });
      }
    });
}

function closeEarly(id) {
  Swal.fire({
    title: 'Close this announcement early?',
    text: 'It will immediately show as Expired and disappear from the jobseeker/employer view. The record stays here for PESO history.',
    showCancelButton: true,
    confirmButtonText: 'Close Announcement',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true
  }).then(res => {
    if (res.isConfirmed) {
      fetch('announcements.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=close_early&id=' + id
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            toast: true, position: 'bottom-end', icon: 'success',
            title: 'Announcement closed', showConfirmButton: false, timer: 2200, timerProgressBar: true
          });
          fetchAnnouncements();
        }
      });
    }
  });
}
</script>
</main>
</body>
</html>