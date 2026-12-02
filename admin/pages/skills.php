<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: ../peso-access.php');
    exit;
}

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'referrals') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] === 'get_skills') {
        echo json_encode(['skills' => $admin->getSkillsWithUsage(trim($_POST['search'] ?? ''))]);
        exit;
    }
    
    if ($_POST['action'] === 'delete_skill') {
        echo json_encode($admin->deleteSkill((int) ($_POST['id'] ?? 0)));
        exit;
    }

    if ($_POST['action'] === 'add_skill') {
        echo json_encode($admin->createSkill($_POST['skill_name'] ?? ''));
        exit;
    }
}

$skills = $admin->getSkillsWithUsage();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Skills</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Manage the skills list used by jobseekers and employers. Add a skill when a jobseeker reports that theirs is missing.</p>
  </div>

  <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:18px 20px;" class="mb-5">
    <p class="text-xs font-semibold mb-2" style="color:var(--text)">Add New Skill</p>
    <div class="flex items-center gap-2">
      <input id="newSkillInput" type="text" maxlength="100" class="pj-field" style="max-width:340px;" placeholder="e.g. Welding (NC II)" onkeyup="if(event.key==='Enter') addSkill()"/>
      <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="addSkill()">Add Skill</button>
    </div>
    <p class="text-[11px] mt-2" style="color:var(--muted)">Tip: check the list first to avoid duplicates. Skills can't be renamed or deleted once added, because they are already copied into jobseeker profiles and job posts.</p>
  </div>

  <div class="flex items-center gap-2 mb-4">
    <input id="skillSearch" type="text" placeholder="Search skills..." class="pj-field" style="max-width:260px;" oninput="fetchSkills()"/>
    <span id="skillCount" class="text-xs" style="color:var(--muted)"></span>
  </div>

  <div id="skillsList" class="flex flex-col gap-2"></div>

<script>
const initialSkills = <?= json_encode($skills, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function esc(s) {
  return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function renderSkills(list) {
  const container = document.getElementById('skillsList');
  document.getElementById('skillCount').textContent = list.length + ' skill' + (list.length === 1 ? '' : 's');

  if (!list.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:160px;"><p class="text-sm" style="color:var(--muted)">No skills found.</p></div>';
    return;
  }

  container.innerHTML = list.map(s => {
    const unused = Number(s.jobseeker_count) === 0 && Number(s.job_count) === 0;
    const delBtn = unused
      ? `<button class="mj-btn-close" data-name="${esc(s.skill_name)}" onclick="deleteSkill(${Number(s.id)}, this.dataset.name)">Delete</button>`
      : '';
    return `
      <div class="flex items-center justify-between" style="background:#fff; border:1px solid var(--border); border-radius:10px; padding:12px 16px;">
        <p class="text-sm font-medium" style="color:var(--text)">${esc(s.skill_name)}</p>
        <div class="flex items-center gap-3">
          <p class="text-xs" style="color:var(--muted)">${Number(s.jobseeker_count)} jobseeker${Number(s.jobseeker_count) === 1 ? '' : 's'} · ${Number(s.job_count)} job${Number(s.job_count) === 1 ? '' : 's'}</p>
          ${delBtn}
        </div>
      </div>
    `;
  }).join('');
}

function postAction(body) {
  return fetch(window.location.pathname, {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: body
  }).then(r => r.json());
}

function fetchSkills() {
  const search = document.getElementById('skillSearch').value;
  postAction('action=get_skills&search=' + encodeURIComponent(search))
    .then(data => renderSkills(data.skills));
}

function addSkill() {
  const input = document.getElementById('newSkillInput');
  const name = input.value.trim();

  if (!name) {
    Swal.fire({ icon: 'warning', title: 'Skill name required', text: 'Please type the skill name first.', confirmButtonColor: '#C0392B' });
    return;
  }

  postAction('action=add_skill&skill_name=' + encodeURIComponent(name))
    .then(data => {
      if (data.success) {
        input.value = '';
        Swal.fire({
          toast: true, position: 'bottom-end', icon: 'success',
          title: 'Skill added', showConfirmButton: false, timer: 2200, timerProgressBar: true
        });
        document.getElementById('skillSearch').value = '';
        fetchSkills();
      } else {
        Swal.fire({ icon: 'error', title: 'Could not add skill', text: data.error || 'Something went wrong.', confirmButtonColor: '#C0392B' });
      }
    });
}
    
function deleteSkill(id, name) {
  Swal.fire({
    title: 'Delete skill?',
    text: '"' + name + '" is not used by any jobseeker or job post. This cannot be undone.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Delete',
    confirmButtonColor: '#C0392B',
    cancelButtonColor: '#6B6B68',
    reverseButtons: true
  }).then(res => {
    if (!res.isConfirmed) return;
    postAction('action=delete_skill&id=' + id).then(data => {
      if (data.success) {
        Swal.fire({
          toast: true, position: 'bottom-end', icon: 'success',
          title: 'Skill deleted', showConfirmButton: false, timer: 2200, timerProgressBar: true
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Could not delete', text: data.error || 'Something went wrong.', confirmButtonColor: '#C0392B' });
      }
      fetchSkills();
    });
  });
}

renderSkills(initialSkills);
</script>
</main>
</body>
</html>