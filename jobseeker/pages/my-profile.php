<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Jobseeker.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('jobseeker');

$jobseekerId = (int) $_SESSION['jobseeker_id'];
$jobseeker   = new Jobseeker();
$data        = $jobseeker->findById($jobseekerId);
$skills      = $jobseeker->getSkills($jobseekerId);
$masterSkills = $jobseeker->getMasterSkills();
$hasPassword = !empty($data['password']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'add_skill') {
    header('Content-Type: application/json');
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    if ($skillId <= 0) {
        echo json_encode(['success' => false]);
        exit;
    }
    $newId = $jobseeker->addSkill($jobseekerId, $skillId);
    if ($newId === 0) {
        echo json_encode(['success' => false, 'reason' => 'duplicate_or_invalid']);
        exit;
    }
    $stmt = $jobseeker->getSkills($jobseekerId);
    $added = array_values(array_filter($stmt, fn($s) => $s['id'] == $newId))[0] ?? null;
    echo json_encode(['success' => true, 'id' => $newId, 'skill_name' => $added['skill_name'] ?? '']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'remove_skill') {
    header('Content-Type: application/json');
    $skillId = (int) ($_POST['skill_id'] ?? 0);
    $ok = $jobseeker->removeSkill($skillId, $jobseekerId);
    echo json_encode(['success' => $ok]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'upload_resume') {
    header('Content-Type: application/json');

    if (empty($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'reason' => 'upload_error']);
        exit;
    }

    $file = $_FILES['resume'];

    if ($file['type'] !== 'application/pdf') {
        echo json_encode(['success' => false, 'reason' => 'invalid_type']);
        exit;
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'reason' => 'too_large']);
        exit;
    }

    $folder = __DIR__ . "/../../uploads/jobseeker_resumes/{$jobseekerId}/";
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    // Delete old resume file (kung meron) para hindi mag-iwan ng orphan file
    if (!empty($data['resume_path'])) {
        $oldFile = __DIR__ . '/../../' . $data['resume_path'];
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    $randomName = bin2hex(random_bytes(16)) . '.pdf';
    $destPath   = $folder . $randomName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['success' => false, 'reason' => 'move_failed']);
        exit;
    }

    $relativePath = "uploads/jobseeker_resumes/{$jobseekerId}/{$randomName}";
    $jobseeker->saveResume($jobseekerId, $relativePath);

    echo json_encode(['success' => true, 'path' => $relativePath]);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'change_password') {
    header('Content-Type: application/json');
    if ($_POST['new_password'] !== $_POST['confirm_password']) {
        echo json_encode(['result' => 'mismatch']);
        exit;
    }
    $result = $jobseeker->changePassword($jobseekerId, $_POST['current_password'], $_POST['new_password']);
    echo json_encode(['result' => $result]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'set_password') {
    header('Content-Type: application/json');
    if ($_POST['new_password'] !== $_POST['confirm_password']) {
        echo json_encode(['result' => 'mismatch']);
        exit;
    }
    $result = $jobseeker->setInitialPassword($jobseekerId, $_POST['new_password']);
    echo json_encode(['result' => $result]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && $_POST['ajax'] === 'save_personal') {
    header('Content-Type: application/json');

    $required = ['fname', 'lname', 'province', 'city', 'contact'];
    foreach ($required as $field) {
        if (empty(trim($_POST[$field] ?? ''))) {
            echo json_encode(['success' => false, 'reason' => 'incomplete']);
            exit;
        }
    }

    if (!preg_match('/^09\d{9}$/', trim($_POST['contact']))) {
        echo json_encode(['success' => false, 'reason' => 'invalid_contact']);
        exit;
    }

    $jobseeker->updatePersonalInfo($jobseekerId, $_POST);
    echo json_encode(['success' => true]);
    exit;
}
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">My Profile</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Manage your personal information and account details.</p>
  </div>

  <!-- Recommended Profile Completion Banner -->
  <div class="mb-6 rounded-xl border p-4 sm:p-5 flex flex-col sm:flex-row items-start gap-4" 
       style="background: var(--red-lt); border: 1px solid rgba(192, 57, 43, 0.2); border-left: 4px solid var(--red);">
    <div class="flex-shrink-0 mt-0.5">
      <!-- Check/Circle Icon -->
      <svg class="w-6 h-6" style="color: var(--red);" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
    </div>
    <div>
      <h3 class="text-sm font-bold mb-1" style="color: var(--red-dk);">Maximize Your Job Match Potential!</h3>
      <p class="text-sm leading-relaxed" style="color: var(--red-dk);">
        To help PESO Santa Rosa accurately match you with available job vacancies, please ensure your profile is complete. 
        <strong>Upload your resume</strong>, and add your <strong>skills, education, and work experience</strong> below. 
        A complete profile significantly increases your chances of getting referred to employers.
      </p>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <!-- LEFT: Identity Card (placeholder, wired sa DB sa susunod na brick) -->
    <div class="lg:col-span-1 flex flex-col gap-5">
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden;">
        <div style="height:80px; background: linear-gradient(135deg, #C0392B 0%, #2C3E50 100%);"></div>
        <div style="padding:0 20px 20px; margin-top:-28px;">
          <div style="width:56px; height:56px; border-radius:12px; background:#fff; border:2px solid var(--border); display:flex; align-items:center; justify-content:center; margin-bottom:10px; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
            <span style="font-size:1.3rem; font-weight:700; color:var(--red); font-family:'DM Serif Display',serif;"><?= htmlspecialchars(strtoupper(substr($data['fname'],0,1) . substr($data['lname'],0,1))) ?></span>
          </div>
          <p class="font-semibold text-sm" style="color:var(--text)"><?= htmlspecialchars($data['fname'] . ' ' . $data['lname']) ?></p>
          <p class="text-xs mt-0.5" style="color:var(--muted)">Jobseeker</p>
        </div>
      </div>

      <!-- Contact PESO -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
        <p class="text-sm font-semibold" style="color:var(--text)">Need Help?</p>
        <p class="text-xs mt-1 mb-3" style="color:var(--muted)">Reach out to the PESO Santa Rosa office for concerns about your account or applications.</p>
        <a href="mailto:peso.santarosa@example.gov.ph" class="text-xs" style="display:flex; align-items:center; gap:8px; color:var(--text); margin-bottom:8px; text-decoration:none;">
          <svg class="w-4 h-4" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 4h16v16H4z"/><path d="m22 6-10 7L2 6"/></svg>
          peso.santarosa@example.gov.ph
        </a>
        <a href="tel:+63495555555" class="text-xs" style="display:flex; align-items:center; gap:8px; color:var(--text); text-decoration:none;">
          <svg class="w-4 h-4" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
          (049) 555-5555
        </a>
      </div>
    </div>



    <!-- RIGHT: Edit form -->
    <div class="lg:col-span-2 flex flex-col gap-5">

      <!-- Personal Info -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Personal Information</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Update your personal and contact details.</p>
          </div>
          <button class="pr-btn" onclick="toggleEdit('personalForm', this); initAddressCascade();">Edit</button>
        </div>

        <div id="personalForm" class="flex flex-col gap-4">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">First Name</label>
              <input id="pf_fname" name="fname" type="text" class="pr-field" value="<?= htmlspecialchars($data['fname'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Last Name</label>
              <input id="pf_lname" name="lname" type="text" class="pr-field" value="<?= htmlspecialchars($data['lname'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Middle Name</label>
              <input id="pf_mname" name="mname" type="text" class="pr-field" value="<?= htmlspecialchars($data['mname'] ?? '') ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Suffix</label>
              <input id="pf_suffix" name="suffix" type="text" class="pr-field" value="<?= htmlspecialchars($data['suffix'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Birthdate</label>
              <input id="pf_bdate" type="text" class="pr-field" value="<?= !empty($data['bdate']) ? date('F j, Y', strtotime($data['bdate'])) : '' ?>" disabled/>
            </div>
            <div>
              <label class="pr-label">Gender</label>
              <input id="pf_gender" type="text" class="pr-field" value="<?= htmlspecialchars($data['gender'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div>
            <label class="pr-label">Street</label>
            <input id="pf_street" name="street" type="text" class="pr-field" value="<?= htmlspecialchars($data['street'] ?? '') ?>" disabled/>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Region</label>
              <select id="pf_region" name="region" class="pr-field pr-select" disabled>
                <option value="" selected disabled>Not set</option>
              </select>
            </div>
            <div>
              <label class="pr-label">Province</label>
              <select id="pf_province" name="province" class="pr-field pr-select" data-current="<?= htmlspecialchars($data['province'] ?? '') ?>" disabled>
                <option value="<?= htmlspecialchars($data['province'] ?? '') ?>" selected><?= htmlspecialchars($data['province'] ?? 'Not set') ?></option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">City</label>
              <select id="pf_city" name="city" class="pr-field pr-select" data-current="<?= htmlspecialchars($data['city'] ?? '') ?>" disabled>
                <option value="<?= htmlspecialchars($data['city'] ?? '') ?>" selected><?= htmlspecialchars($data['city'] ?? 'Not set') ?></option>
              </select>
            </div>
            <div>
              <label class="pr-label">Contact Number</label>
              <input id="pf_contact" name="contact" type="tel" class="pr-field" value="<?= htmlspecialchars($data['contact'] ?? '') ?>" disabled/>
            </div>
          </div>

          <div>
            <label class="pr-label">Email Address</label>
            <input id="pf_email" type="email" class="pr-field" value="<?= htmlspecialchars($data['email'] ?? '') ?>" disabled/>
          </div>

          <div id="personalActions" class="hidden flex gap-2 mt-1">
            <button class="pr-btn-primary" onclick="saveSection('personalForm', this)">Save Changes</button>
            <button class="pr-btn-ghost" onclick="cancelEdit('personalForm')">Cancel</button>
          </div>

        </div>
      </div>

      <!-- Education & Experience -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Education & Experience</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Used for job matching against employer requirements.</p>
          </div>
          <button class="pr-btn" onclick="toggleEdit('eduForm', this)">Edit</button>
        </div>

        <div id="eduForm" class="flex flex-col gap-4">

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">Highest Education Level</label>
              <select id="ef_education_level" name="education_level" class="pr-field pr-select" disabled>
                <?php
                $eduLevels = ['High School', 'Vocational', 'College Level', "Bachelor's Degree", "Master's Degree"];
                foreach ($eduLevels as $level):
                ?>
                  <option value="<?= htmlspecialchars($level) ?>" <?= ($data['education_level'] ?? '') === $level ? 'selected' : '' ?>><?= htmlspecialchars($level) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="pr-label">Years of Experience</label>
              <input id="ef_experience_years" name="experience_years" type="number" min="0" max="99" class="pr-field" value="<?= htmlspecialchars($data['experience_years'] ?? 0) ?>" disabled/>
            </div>
          </div>

          <div id="eduActions" class="hidden flex gap-2 mt-1">
            <button class="pr-btn-primary" onclick="saveSection('eduForm', this)">Save Changes</button>
            <button class="pr-btn-ghost" onclick="cancelEdit('eduForm')">Cancel</button>
          </div>

        </div>
      </div>


      <!-- Skills -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Skills</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Add skills relevant to your desired jobs.</p>
          </div>
        </div>

        <div class="flex flex-wrap gap-2 mb-4" id="skillsList">
          <?php foreach ($skills as $skill): ?>
            <span data-id="<?= $skill['id'] ?>" style="display:inline-flex; align-items:center; gap:6px; background:#F5F5F5; border:1px solid var(--border); border-radius:20px; padding:5px 12px; font-size:0.8rem; color:var(--text);">
              <?= htmlspecialchars($skill['skill_name']) ?>
              <button type="button" onclick="removeSkill(<?= $skill['id'] ?>, this)" style="color:var(--muted); font-weight:600; line-height:1;">&times;</button>
            </span>
          <?php endforeach; ?>
        </div>

        <div class="flex gap-2">
          <select id="newSkillSelect" class="pr-field pr-select" style="flex:1;">
            <option value="" disabled selected>Select a skill to add...</option>
            <?php foreach ($masterSkills as $ms): ?>
              <option value="<?= $ms['id'] ?>"><?= htmlspecialchars($ms['skill_name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.2rem;" onclick="addSkill()">Add</button>
        </div>
        <p class="text-xs mt-2" style="color:var(--muted)">Can't find your skill? Contact PESO staff to have it added to the list — this keeps matching accurate across all employers.</p>
      </div>

      <!-- Resume -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Resume</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Upload your resume in PDF format (maximum of 5MB).</p>
          </div>
        </div>

        <?php if (!empty($data['resume_path'])): ?>
          <div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:10px; padding:12px 16px;">
            <a href="../../<?= htmlspecialchars($data['resume_path']) ?>" target="_blank" class="text-sm font-medium" style="color:var(--red);">
              📄 View Current Resume
            </a>
            <button class="pr-btn" onclick="document.getElementById('resumeInput').click()">Replace</button>
          </div>
        <?php else: ?>
          <div class="flex items-center justify-center flex-col gap-2" style="border:1px dashed var(--border); border-radius:10px; padding:24px;">
            <p class="text-sm" style="color:var(--muted)">No resume uploaded yet.</p>
            <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.2rem;" onclick="document.getElementById('resumeInput').click()">Upload Resume</button>
          </div>
        <?php endif; ?>

        <input type="file" id="resumeInput" accept="application/pdf" style="display:none;" onchange="uploadResume(this)"/>
      </div>


      <!-- Account Security -->
      <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:24px;">
        <div class="flex items-center justify-between mb-5">
          <div>
            <p class="text-sm font-semibold" style="color:var(--text)">Account Security</p>
            <p class="text-xs mt-0.5" style="color:var(--muted)">Change your password.</p>
          </div>
        </div>

        <?php if ($hasPassword): ?>
        <div class="flex flex-col gap-4">
          <div>
            <label class="pr-label">Current Password</label>
            <div class="relative">
              <input id="pw_current" type="password" class="pr-field pr-10" placeholder="Enter current password"/>
              <button type="button" onclick="togglePassword('pw_current', 'eyeIconCur')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                <svg id="eyeIconCur" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
              </button>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="pr-label">New Password</label>
              <div class="relative">
                <input id="pw_new" type="password" class="pr-field pr-10" placeholder="Min. 8 characters" oninput="validateNewPassword()"/>
                <button type="button" onclick="togglePassword('pw_new', 'eyeIconNew')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIconNew" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
              <div class="flex gap-1 mt-1.5 px-0.5">
                <div id="bar1" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                <div id="bar2" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                <div id="bar3" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
              </div>
              <div class="text-[10px] grid grid-cols-2 gap-x-2 gap-y-0.5 mt-1 text-gray-400 px-0.5">
                <span id="req-length" class="transition-colors">✕ 8+ Characters</span>
                <span id="req-upper" class="transition-colors">✕ Uppercase (A-Z)</span>
                <span id="req-lower" class="transition-colors">✕ Lowercase (a-z)</span>
                <span id="req-number" class="transition-colors">✕ Number (0-9)</span>
              </div>
            </div>
            <div>
              <label class="pr-label">Confirm New Password</label>
              <div class="relative">
                <input id="pw_confirm" type="password" class="pr-field pr-10" placeholder="Re-enter new password"/>
                <button type="button" onclick="togglePassword('pw_confirm', 'eyeIconConf')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                  <svg id="eyeIconConf" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                  </svg>
                </button>
              </div>
            </div>
          </div>
          <div>
            <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="changePassword()">Update Password</button>
          </div>
        </div>
        <?php else: ?>
          <div class="text-xs text-yellow-600">
            You signed up using Google. To set a password for manual login, enter one below.
          </div>
          <div class="flex flex-col gap-4 mt-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="pr-label">New Password</label>
                <div class="relative">
                  <input id="pw_new" type="password" class="pr-field pr-10" placeholder="Min. 8 characters" oninput="validateNewPassword()"/>
                  <button type="button" onclick="togglePassword('pw_new', 'eyeIconNew')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                    <svg id="eyeIconNew" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </div>
                <div class="flex gap-1 mt-1.5 px-0.5">
                  <div id="bar1" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                  <div id="bar2" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                  <div id="bar3" class="h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300"></div>
                </div>
                <div class="text-[10px] grid grid-cols-2 gap-x-2 gap-y-0.5 mt-1 text-gray-400 px-0.5">
                  <span id="req-length" class="transition-colors">✕ 8+ Characters</span>
                  <span id="req-upper" class="transition-colors">✕ Uppercase (A-Z)</span>
                  <span id="req-lower" class="transition-colors">✕ Lowercase (a-z)</span>
                  <span id="req-number" class="transition-colors">✕ Number (0-9)</span>
                </div>
              </div>
              <div>
                <label class="pr-label">Confirm New Password</label>
                <div class="relative">
                  <input id="pw_confirm" type="password" class="pr-field pr-10" placeholder="Re-enter new password"/>
                  <button type="button" onclick="togglePassword('pw_confirm', 'eyeIconConf')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-500 hover:text-red-700">
                    <svg id="eyeIconConf" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
            <div>
              <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="setPassword()">Set Password</button>
            </div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>

<script>
function toggleEdit(formId, btn) {
  const form = document.getElementById(formId);
  const actionsId = formId.replace('Form', 'Actions');
  const actions = document.getElementById(actionsId);
  form.querySelectorAll('input:not(#pf_bdate):not(#pf_gender):not(#pf_email), select').forEach(f => f.disabled = false);
  actions.classList.remove('hidden');
  btn.style.display = 'none';
}

const PSGC_BASE = 'https://psgc.gitlab.io/api';
let addressCascadeInitialized = false;

function fillProfileSelect(select, items, currentValue) {
  select.innerHTML = '<option value="" selected disabled>Select one</option>' +
    items.map(item => {
      const isMatch = currentValue && item.name.toLowerCase() === currentValue.toLowerCase();
      return `<option value="${item.name}" data-code="${item.code}" ${isMatch ? 'selected' : ''}>${item.name}</option>`;
    }).join('');
}

async function findRegionForProvince(provinceName) {
  const regions = await (await fetch(`${PSGC_BASE}/regions/`)).json();
  const results = await Promise.all(
    regions.map(r => fetch(`${PSGC_BASE}/regions/${r.code}/provinces/`)
      .then(res => res.json())
      .then(provs => ({ region: r, provs })))
  );
  const match = results.find(r => r.provs.some(p => p.name.toLowerCase() === provinceName.toLowerCase()));
  return match ? match.region : null;
}

async function initAddressCascade() {
  if (addressCascadeInitialized) return;
  addressCascadeInitialized = true;

  const regionSelect   = document.getElementById('pf_region');
  const provinceSelect = document.getElementById('pf_province');
  const citySelect      = document.getElementById('pf_city');

  const currentProvince = provinceSelect.dataset.current || '';
  const currentCity     = citySelect.dataset.current || '';

  try {
    const regions = await (await fetch(`${PSGC_BASE}/regions/`)).json();
    regions.sort((a, b) => a.name.localeCompare(b.name));

    let matchedRegion = null;
    if (currentProvince) {
      matchedRegion = await findRegionForProvince(currentProvince);
    }
    fillProfileSelect(regionSelect, regions, matchedRegion ? matchedRegion.name : '');

    if (matchedRegion) {
      await loadProfileProvinces(matchedRegion.code, currentProvince, currentCity);
    } else {
      provinceSelect.innerHTML = '<option value="" selected disabled>Select region first</option>';
    }
  } catch (e) {
    regionSelect.innerHTML = '<option value="" selected disabled>Failed to load regions</option>';
  }

  regionSelect.addEventListener('change', function() {
    const code = this.selectedOptions[0].dataset.code;
    loadProfileProvinces(code, '', '');
  });

  provinceSelect.addEventListener('change', function() {
    const code = this.selectedOptions[0].dataset.code;
    loadProfileCities(code, '');
  });
}

async function loadProfileProvinces(regionCode, currentProvince, currentCity) {
  const provinceSelect = document.getElementById('pf_province');
  const citySelect      = document.getElementById('pf_city');
  provinceSelect.innerHTML = '<option value="" selected disabled>Loading...</option>';
  citySelect.innerHTML = '<option value="" selected disabled>Select province first</option>';

  try {
    const provinces = await (await fetch(`${PSGC_BASE}/regions/${regionCode}/provinces/`)).json();

    if (provinces.length === 0) {
      // NCR-style region — walang province layer, diretso city/municipality
      const regionSelect = document.getElementById('pf_region');
      const regionName = regionSelect.selectedOptions[0].text;
      provinceSelect.innerHTML = `<option value="${regionName}" selected>${regionName}</option>`;
      await loadProfileCities(regionCode, currentCity, true);
    } else {
      provinces.sort((a, b) => a.name.localeCompare(b.name));
      fillProfileSelect(provinceSelect, provinces, currentProvince);
      const matchedProvince = provinces.find(p => p.name.toLowerCase() === currentProvince.toLowerCase());
      if (matchedProvince) {
        await loadProfileCities(matchedProvince.code, currentCity, false);
      }
    }
  } catch (e) {
    provinceSelect.innerHTML = '<option value="" selected disabled>Failed to load provinces</option>';
  }
}

async function loadProfileCities(code, currentCity, isRegionCode = false) {
  const citySelect = document.getElementById('pf_city');
  citySelect.innerHTML = '<option value="" selected disabled>Loading...</option>';

  const endpoint = isRegionCode
    ? `${PSGC_BASE}/regions/${code}/cities-municipalities/`
    : `${PSGC_BASE}/provinces/${code}/cities-municipalities/`;

  try {
    const cities = await (await fetch(endpoint)).json();
    cities.sort((a, b) => a.name.localeCompare(b.name));
    fillProfileSelect(citySelect, cities, currentCity);
  } catch (e) {
    citySelect.innerHTML = '<option value="" selected disabled>Failed to load cities</option>';
  }
}

function cancelEdit(formId) {
  const form = document.getElementById(formId);
  const actionsId = formId.replace('Form', 'Actions');
  const actions = document.getElementById(actionsId);
  form.querySelectorAll('input, select').forEach(f => f.disabled = true);
  actions.classList.add('hidden');
  form.closest('div[style]').querySelector('.pr-btn').style.display = '';
}

async function saveSection(formId, btn) {
  if (formId !== 'personalForm') {
    // Education save — hiwalay pang brick, hindi pa ito
    return;
  }

  const body = new URLSearchParams({
    ajax: 'save_personal',
    fname: document.getElementById('pf_fname').value.trim(),
    lname: document.getElementById('pf_lname').value.trim(),
    mname: document.getElementById('pf_mname').value.trim(),
    suffix: document.getElementById('pf_suffix').value.trim(),
    street: document.getElementById('pf_street').value.trim(),
    province: document.getElementById('pf_province').value,
    city: document.getElementById('pf_city').value,
    contact: document.getElementById('pf_contact').value.trim(),
  });

  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();

  if (data.success) {
    const toast = document.createElement('div');
    toast.textContent = '✓ Changes saved successfully.';
    toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#1E8449;color:#fff;padding:10px 18px;border-radius:8px;font-size:0.82rem;font-weight:500;z-index:9999;font-family:DM Sans,sans-serif;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2000);
    cancelEdit(formId);
  } else {
    const reasons = {
      incomplete: 'Please complete all required fields (First Name, Last Name, Province, City, Contact Number).',
      invalid_contact: 'Please enter a valid PH mobile number (e.g. 09XX XXX XXXX).',
    };
    Swal.fire({
      icon: 'error',
      title: 'Save Failed',
      text: reasons[data.reason] || 'Something went wrong. Please try again.',
      confirmButtonColor: '#C0392B'
    });
  }
}

async function addSkill() {
  const select = document.getElementById('newSkillSelect');
  const skillId = select.value;
  if (!skillId) return;

  const body = new URLSearchParams({ ajax: 'add_skill', skill_id: skillId });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();

  if (data.success) {
    const span = document.createElement('span');
    span.dataset.id = data.id;
    span.style.cssText = 'display:inline-flex; align-items:center; gap:6px; background:#F5F5F5; border:1px solid var(--border); border-radius:20px; padding:5px 12px; font-size:0.8rem; color:var(--text);';
    span.innerHTML = `${data.skill_name} <button type="button" onclick="removeSkill(${data.id}, this)" style="color:var(--muted); font-weight:600; line-height:1;">&times;</button>`;
    document.getElementById('skillsList').appendChild(span);
    select.selectedIndex = 0;
  } else if (data.reason === 'duplicate_or_invalid') {
    Swal.fire({ icon: 'info', title: 'Already Added', text: 'This skill is already in your list.', confirmButtonColor: '#C0392B' });
  }
}

async function removeSkill(skillId, btn) {
  const body = new URLSearchParams({ ajax: 'remove_skill', skill_id: skillId });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();

  if (data.success) {
    btn.closest('span').remove();
  }
}

async function uploadResume(input) {
  const file = input.files[0];
  if (!file) return;

  if (file.type !== 'application/pdf') {
    Swal.fire({ icon: 'error', title: 'Invalid File', text: 'Only PDF files are allowed.', confirmButtonColor: '#C0392B' });
    input.value = '';
    return;
  }

  if (file.size > 5 * 1024 * 1024) {
    Swal.fire({ icon: 'warning', title: 'File Too Large', text: 'Maximum file size is 5MB.', confirmButtonColor: '#C0392B' });
    input.value = '';
    return;
  }

  const formData = new FormData();
  formData.append('ajax', 'upload_resume');
  formData.append('resume', file);

  const res = await fetch('my-profile.php', { method: 'POST', body: formData });
  const data = await res.json();

  if (data.success) {
    const toast = document.createElement('div');
    toast.textContent = '✓ Resume uploaded successfully.';
    toast.style.cssText = 'position:fixed;bottom:24px;right:24px;background:#1E8449;color:#fff;padding:10px 18px;border-radius:8px;font-size:0.82rem;font-weight:500;z-index:9999;font-family:DM Sans,sans-serif;box-shadow:0 4px 12px rgba(0,0,0,0.15);';
    document.body.appendChild(toast);
    setTimeout(() => { toast.remove(); location.reload(); }, 1500);
  } else {
    Swal.fire({ icon: 'error', title: 'Upload Failed', text: 'Something went wrong. Please try again.', confirmButtonColor: '#C0392B' });
  }
}

async function changePassword() {
  const body = new URLSearchParams({
    ajax: 'change_password',
    current_password: document.getElementById('pw_current').value,
    new_password: document.getElementById('pw_new').value,
    confirm_password: document.getElementById('pw_confirm').value,
  });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();

  const messages = {
    success: ['success', 'Password Updated', 'Your password has been changed successfully.'],
    wrong_current: ['error', 'Incorrect Password', 'Your current password is incorrect.'],
    weak: ['warning', 'Weak Password', 'New password must be at least 8 characters with uppercase, lowercase, and a number.'],
    mismatch: ['error', 'Password Mismatch', 'New password and confirmation do not match.'],
    no_password: ['info', 'Google Account', 'This account uses Google Sign-In and has no password set.'],
  };
  const [icon, title, text] = messages[data.result] || ['error', 'Failed', 'Something went wrong.'];
  Swal.fire({ icon, title, text, confirmButtonColor: '#C0392B' });

  if (data.result === 'success') {
    ['pw_current','pw_new','pw_confirm'].forEach(id => document.getElementById(id).value = '');
  }
}

async function setPassword() {
  const body = new URLSearchParams({
    ajax: 'set_password',
    new_password: document.getElementById('pw_new').value,
    confirm_password: document.getElementById('pw_confirm').value,
  });
  const res = await fetch('my-profile.php', { method: 'POST', body });
  const data = await res.json();
  const messages = {
    success: ['success', 'Password Set', 'You can now log in manually using this password.'],
    weak: ['warning', 'Weak Password', 'Must be at least 8 characters with uppercase, lowercase, and a number.'],
    mismatch: ['error', 'Mismatch', 'Passwords do not match.'],
  };
  const [icon, title, text] = messages[data.result] || ['error', 'Failed', 'Something went wrong.'];
  Swal.fire({ icon, title, text, confirmButtonColor: '#C0392B' });
  if (data.result === 'success') location.reload();
}

function togglePassword(fieldId, iconId) {
  const field = document.getElementById(fieldId);
  field.type = field.type === 'password' ? 'text' : 'password';
}

function updateReqStatus(id, passed) {
  const el = document.getElementById(id);
  el.textContent = (passed ? '✓ ' : '✕ ') + el.textContent.slice(2);
  el.style.color = passed ? '#1E8449' : '';
}

function validateNewPassword() {
  const password = document.getElementById('pw_new').value;
  const hasLength = password.length >= 8;
  const hasUpper  = /[A-Z]/.test(password);
  const hasLower  = /[a-z]/.test(password);
  const hasNumber = /[0-9]/.test(password);

  updateReqStatus('req-length', hasLength);
  updateReqStatus('req-upper', hasUpper);
  updateReqStatus('req-lower', hasLower);
  updateReqStatus('req-number', hasNumber);

  let passedRules = 0;
  if (hasLength) passedRules++;
  if (hasUpper) passedRules++;
  if (hasLower) passedRules++;
  if (hasNumber) passedRules++;

  const b1 = document.getElementById('bar1');
  const b2 = document.getElementById('bar2');
  const b3 = document.getElementById('bar3');
  [b1, b2, b3].forEach(b => { b.className = 'h-1 flex-1 bg-gray-200 rounded-full transition-all duration-300'; });

  if (passedRules > 0 && passedRules <= 2) {
    b1.classList.remove('bg-gray-200'); b1.classList.add('bg-red-500');
  } else if (passedRules === 3) {
    [b1, b2].forEach(b => { b.classList.remove('bg-gray-200'); b.classList.add('bg-yellow-500'); });
  } else if (passedRules === 4) {
    [b1, b2, b3].forEach(b => { b.classList.remove('bg-gray-200'); b.classList.add('bg-green-500'); });
  }
}
</script>
</main>
</body>
</html>