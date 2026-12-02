<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId   = (int) $_SESSION['employer_id'];
$employer     = new Employer();
$masterSkills = $employer->getMasterSkills();

if (!$employer->isProfileComplete($employerId)) {
    header('Location: my-profile.php?error=incomplete_profile');
    exit;
}

// Check kung verified — hindi pwedeng mag-post kung hindi pa
if ($employer->getVerificationStatus($employerId) !== 'verified') {
    header('Location: account-verification.php?error=not_verified');
    exit;
}

$error   = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $required = ['job_title','job_description','qualifications','vacancies','employment_type','work_location','application_deadline','education_level','min_experience_years'];
    $status   = $_POST['status'] ?? 'pending';

    // Skip validation kung draft
    if ($status !== 'draft') {
        foreach ($required as $field) {
            if (trim($_POST[$field] ?? '') === '') {
                $error = 'Please complete all required fields.';
                break;
            }
        }

        if (!$error && empty($_POST['skills'])) {
            $error = 'Please select at least one required skill.';
        }

        $salaryMinRaw = trim($_POST['salary_min'] ?? '');
        $salaryMaxRaw = trim($_POST['salary_max'] ?? '');

        // Both-or-neither: pwedeng iwanang blangko ang dalawa, pero kung may laman isa, kailangan parehong may laman
        if (($salaryMinRaw === '') !== ($salaryMaxRaw === '')) {
            $error = 'Please provide both minimum and maximum salary, or leave both blank to not disclose.';
        }

        if (!$error && $salaryMinRaw !== '' && $salaryMaxRaw !== '') {
            if (!is_numeric($salaryMinRaw) || !is_numeric($salaryMaxRaw)) {
                $error = 'Salary must be a valid number.';
            } elseif ((float)$salaryMaxRaw < (float)$salaryMinRaw) {
                $error = 'Maximum salary must be greater than or equal to minimum salary.';
            }
        }

        if (!$error) {
            $deadline = new DateTime($_POST['application_deadline'] ?? '');
            $today    = new DateTime('today');
            if ($deadline <= $today) {
                $error = 'Application deadline must be a future date.';
            }
        }
    }

    if (!$error && !empty($_FILES['poster_image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        $maxSize      = 5 * 1024 * 1024; // 5MB

        if ($_FILES['poster_image']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Failed to upload poster image. Please try again.';
        } elseif (!in_array($_FILES['poster_image']['type'], $allowedTypes)) {
            $error = 'Poster image must be a JPG, PNG, or WEBP file.';
        } elseif ($_FILES['poster_image']['size'] > $maxSize) {
            $error = 'Poster image must not exceed 5MB.';
        } else {
            $uploadDir = __DIR__ . '/../../uploads/job_posters/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $ext      = pathinfo($_FILES['poster_image']['name'], PATHINFO_EXTENSION);
            $filename = bin2hex(random_bytes(16)) . '.' . $ext;
            if (move_uploaded_file($_FILES['poster_image']['tmp_name'], $uploadDir . $filename)) {
                $_POST['poster_image'] = 'uploads/job_posters/' . $filename;
            } else {
                $error = 'Failed to save poster image. Please try again.';
            }
        }
    }

    if (!$error) {
        try {
            $employer->createJobPosting($employerId, $_POST);
            $success = $status === 'draft'
                ? 'Job posting saved as draft.'
                : 'Job posting submitted for PESO approval.';
        } catch (PDOException $e) {
            $error = 'Failed to save job posting. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Post a Job</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Fill out the form below. Your posting will be reviewed by PESO before it goes live.</p>
  </div>

  <form style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:28px;" id="postJobForm" method="post" action="" enctype="multipart/form-data" novalidate>

    <!-- Job Posting Poster -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Job Posting Poster <span class="text-xs" style="color:var(--muted); font-weight:400;">(Optional but recommended)</span></label>
      <p class="text-xs mb-2" style="color:var(--muted)">Upload the same poster/graphic you'll post on Facebook or the PESO bulletin board (e.g. from Canva). This will show on your job card and can be downloaded again after PESO approval.</p>
      <input name="poster_image" id="poster_image" type="file" accept="image/jpeg,image/png,image/webp" class="pj-field"/>
    </div>

    <!-- Job Title -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Job Title <span style="color:var(--red)">*</span></label>
      <input name="job_title" id="job_title" type="text" class="pj-field" value="<?= htmlspecialchars($_POST['job_title'] ?? '') ?>" placeholder="e.g. Production Operator, HR Assistant"/>
    </div>

    <!-- Job Description -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Job Description <span style="color:var(--red)">*</span></label>
      <textarea name="job_description" id="job_description" class="pj-field" rows="4" placeholder="Describe the role, responsibilities, and expectations..."><?= htmlspecialchars($_POST['job_description'] ?? '') ?></textarea>
    </div>

    <!-- Qualifications -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Qualifications Required <span style="color:var(--red)">*</span></label>
      <textarea name="qualifications" id="qualifications" class="pj-field" rows="3" placeholder="e.g. Bachelor's degree in any field, licenses, at least 1 year experience..."><?= htmlspecialchars($_POST['qualifications'] ?? '') ?></textarea>
    </div>

    <!-- Row: Salary + Vacancies -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
      <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Salary Range (PHP/month) <span class="text-xs" style="color:var(--muted); font-weight:400;">(Optional)</span></label>
        <div class="flex items-center gap-2">
          <input name="salary_min" id="salary_min" type="number" class="pj-field" value="<?= htmlspecialchars($_POST['salary_min'] ?? '') ?>" placeholder="Min" style="width:100%"/>
          <span class="text-xs" style="color:var(--muted)">to</span>
          <input name="salary_max" id="salary_max" type="number" class="pj-field" value="<?= htmlspecialchars($_POST['salary_max'] ?? '') ?>" placeholder="Max" style="width:100%"/>
        </div>
        <p class="text-xs mt-1" style="color:var(--muted)">Leave both blank if you prefer not to disclose salary. This will be shown as "Salary not disclosed" to applicants.</p>
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Number of Vacancies <span style="color:var(--red)">*</span></label>
        <input name="vacancies" id="vacancies" type="number" class="pj-field" value="<?= htmlspecialchars($_POST['vacancies'] ?? '') ?>" placeholder="e.g. 3" min="1"/>
      </div>
    </div>

    <!-- Row: Employment Type + Work Location -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
      <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Employment Type <span style="color:var(--red)">*</span></label>
        <select name="employment_type" id="employment_type" class="pj-field pj-select">
          <option value="" disabled <?= empty($_POST['employment_type']) ? 'selected' : '' ?>>Select type</option>
          <option <?= ($_POST['employment_type'] ?? '') === 'Full-time' ? 'selected' : '' ?>>Full-time</option>
          <option <?= ($_POST['employment_type'] ?? '') === 'Part-time' ? 'selected' : '' ?>>Part-time</option>
          <option <?= ($_POST['employment_type'] ?? '') === 'Contract' ? 'selected' : '' ?>>Contract</option>
          <option <?= ($_POST['employment_type'] ?? '') === 'Temporary' ? 'selected' : '' ?>>Temporary</option>
          <option <?= ($_POST['employment_type'] ?? '') === 'Internship' ? 'selected' : '' ?>>Internship</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Work Location <span style="color:var(--red)">*</span></label>
        <input name="work_location" id="work_location" type="text" class="pj-field" value="<?= htmlspecialchars($_POST['work_location'] ?? '') ?>" placeholder="e.g. Brgy. Balibago, Santa Rosa City"/>
      </div>
        </div>

    <!-- Required Skills -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Required Skills <span style="color:var(--red)">*</span></label>
      <p class="text-xs mb-2" style="color:var(--muted)">Select the skills applicants must have. This is used for PESO's applicant matching.</p>
      <div id="skillsCheckboxGroup" class="grid grid-cols-2 sm:grid-cols-3 gap-2" style="max-height:180px; overflow-y:auto; border:1px solid var(--border); border-radius:8px; padding:12px;">
        <?php foreach ($masterSkills as $ms): ?>
          <label class="flex items-center gap-2 text-xs" style="color:var(--text);">
            <input type="checkbox" name="skills[]" value="<?= $ms['id'] ?>"
              <?= in_array($ms['id'], $_POST['skills'] ?? []) ? 'checked' : '' ?>>
            <?= htmlspecialchars($ms['skill_name']) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
        <div>
          <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Minimum Education Level <span style="color:var(--red)">*</span></label>
          <select name="education_level" id="education_level" class="pj-field pj-select">
            <option value="High School" <?= ($_POST['education_level'] ?? '') === 'High School' ? 'selected' : '' ?>>High School</option>
            <option value="Vocational" <?= ($_POST['education_level'] ?? '') === 'Vocational' ? 'selected' : '' ?>>Vocational</option>
            <option value="College Level" <?= ($_POST['education_level'] ?? '') === 'College Level' ? 'selected' : '' ?>>College Level</option>
            <option value="Bachelor's Degree" <?= ($_POST['education_level'] ?? '') === "Bachelor's Degree" ? 'selected' : '' ?>>Bachelor's Degree</option>
            <option value="Master's Degree" <?= ($_POST['education_level'] ?? '') === "Master's Degree" ? 'selected' : '' ?>>Master's Degree</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Min. Years of Experience <span style="color:var(--red)">*</span></label>
          <input name="min_experience_years" id="min_experience_years" type="number" min="0" class="pj-field" value="<?= htmlspecialchars($_POST['min_experience_years'] ?? '') ?>" placeholder="e.g. 1"/>
        </div>
      </div>

    <!-- Application Deadline -->
    <div class="mb-5">
      <label class="block text-xs font-semibold mb-1.5" style="color:var(--text)">Application Deadline <span style="color:var(--red)">*</span></label>
      <input name="application_deadline" id="application_deadline" type="date" class="pj-field" value="<?= htmlspecialchars($_POST['application_deadline'] ?? '') ?>" style="max-width:240px;"/>
    </div>

    <!-- Note -->
    <div class="flex items-start gap-2 rounded-lg px-4 py-3 mb-6" style="background:#FEF9E7; border:1px solid #F9E79F;">
      <svg class="w-4 h-4 shrink-0 mt-0.5" style="color:#B7950B" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <p class="text-xs" style="color:#7D6608;">Your job posting will be set to <strong>Pending</strong> status and must be approved by PESO before it becomes visible to job seekers. This is in compliance with R.A. 8759.</p>
    </div>

    <!-- Actions -->
    <div class="flex items-center gap-3">
      <button type="button" class="pj-btn-primary" onclick="submitJob()">Submit for PESO Approval</button>
      <button type="button" class="pj-btn-ghost" onclick="submitJob(true)">Save as Draft</button>
    </div>

    <input type="hidden" id="job_status" name="status" value="pending"/>
  </form>

<script>
  function submitJob(isDraft = false) {
    if (!isDraft) {
      const fields = [
        { id: 'job_title',            label: 'Job Title' },
        { id: 'job_description',      label: 'Job Description' },
        { id: 'qualifications',       label: 'Qualifications Required' },
        { id: 'vacancies',            label: 'Number of Vacancies' },
        { id: 'employment_type',      label: 'Employment Type' },
        { id: 'work_location',        label: 'Work Location' },
        { id: 'application_deadline', label: 'Application Deadline' },
      ];

      for (const f of fields) {
        const el = document.getElementById(f.id);
        if (!el || !el.value.trim()) {
          Swal.fire({
            icon: 'warning',
            title: 'Incomplete Form',
            text: `Please fill in: ${f.label}`,
            confirmButtonColor: '#C0392B'
          });
          el?.focus();
          return;
        }
      }

      // Salary validation — both-or-neither
      const minVal = document.getElementById('salary_min').value.trim();
      const maxVal = document.getElementById('salary_max').value.trim();
      if ((minVal === '') !== (maxVal === '')) {
        Swal.fire({ icon: 'warning', title: 'Incomplete Salary Range', text: 'Please provide both minimum and maximum salary, or leave both blank to not disclose.', confirmButtonColor: '#C0392B' });
        return;
      }
      if (minVal !== '' && maxVal !== '') {
        const min = parseFloat(minVal);
        const max = parseFloat(maxVal);
        if (min < 0 || max < 0) {
          Swal.fire({ icon: 'warning', title: 'Invalid Salary', text: 'Salary cannot be negative.', confirmButtonColor: '#C0392B' });
          return;
        }
        if (max < min) {
          Swal.fire({ icon: 'warning', title: 'Invalid Salary Range', text: 'Maximum salary must be greater than or equal to minimum.', confirmButtonColor: '#C0392B' });
          return;
        }
      }

      // Deadline validation
      const deadline = new Date(document.getElementById('application_deadline').value);
      const today    = new Date();
      today.setHours(0, 0, 0, 0);
      if (deadline <= today) {
        Swal.fire({ icon: 'warning', title: 'Invalid Deadline', text: 'Application deadline must be a future date.', confirmButtonColor: '#C0392B' });
        return;
      }

      // Vacancies
      if (parseInt(document.getElementById('vacancies').value) < 1) {
        Swal.fire({ icon: 'warning', title: 'Invalid Vacancies', text: 'Number of vacancies must be at least 1.', confirmButtonColor: '#C0392B' });
        return;
      }

      // Skills
      const checkedSkills = document.querySelectorAll('#skillsCheckboxGroup input[type="checkbox"]:checked');
      if (checkedSkills.length === 0) {
        Swal.fire({ icon: 'warning', title: 'No Skills Selected', text: 'Please select at least one required skill.', confirmButtonColor: '#C0392B' });
        return;
      }
    }

    // Set hidden status field then submit
    document.getElementById('job_status').value = isDraft ? 'draft' : 'pending';
    document.getElementById('postJobForm').submit();
  }

  <?php if ($success): ?>
  Swal.fire({
    icon: 'success',
    title: '<?= $success === "Job posting saved as draft." ? "Saved as Draft" : "Submitted!" ?>',
    text: '<?= addslashes($success) ?>',
    confirmButtonColor: '#C0392B'
  }).then(() => window.location.href = 'manage-jobs.php');
  <?php endif; ?>

  <?php if ($error): ?>
  Swal.fire({
    icon: 'error',
    title: 'Submission Failed',
    text: '<?= addslashes($error) ?>',
    confirmButtonColor: '#C0392B'
  });
  <?php endif; ?>
</script>
</main>
</body>
</html>