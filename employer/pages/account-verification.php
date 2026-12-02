<?php
session_start();
require_once __DIR__ . '/../../includes/check-status.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Employer.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('employer');

$employerId = (int) $_SESSION['employer_id'];
$employer   = new Employer();

if (!$employer->isProfileComplete($employerId)) {
    header('Location: my-profile.php?error=incomplete_profile');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_doc') {
    header('Content-Type: application/json');
    $docType = $_POST['doc_type'] ?? '';
    $requirements = $employer->getRequirementsForIndustry($employer->findById($employerId)['industry']);
    $allowedKeys = array_column($requirements, 'document_key');
    if (!in_array($docType, $allowedKeys)) {
        echo json_encode(['success' => false, 'message' => 'Invalid document type.']);
        exit;
    }
    $employer->deleteDocument($employerId, $docType);
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_rereview') {
    header('Content-Type: application/json');
    if ($employer->requestReReview($employerId)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Re-review can only be requested for rejected accounts.']);
    }
    exit;
}

// ── Handle AJAX file upload ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['doc_type'])) {
    header('Content-Type: application/json');

    $docType  = $_POST['doc_type'];
    $requirements = $employer->getRequirementsForIndustry($employer->findById($employerId)['industry']);
    $allowed = array_column($requirements, 'document_key');

    if (!in_array($docType, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Invalid document type.']);
        exit;
    }

    if (empty($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'No file received or upload error.']);
        exit;
    }

    $file     = $_FILES['document'];
    $maxSize  = 5 * 1024 * 1024; // 5MB

    // Validate type
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if ($mimeType !== 'application/pdf') {
        echo json_encode(['success' => false, 'message' => 'Invalid file type. PDF only.']);
        exit;
    }

    // Validate size
    if ($file['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum is 5MB.']);
        exit;
    }

    // Create upload directory if not exists
    $uploadDir = __DIR__ . '/../../uploads/employer_docs/' . $employerId . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Generate unique filename
    $fileName  = $docType . '_' . time() . '.pdf';
    $filePath  = 'uploads/employer_docs/' . $employerId . '/' . $fileName;
    $fullPath  = __DIR__ . '/../../' . $filePath;

    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save file. Please try again.']);
        exit;
    }

    $employer->saveDocument($employerId, $docType, $filePath, $file['name'], $file['size']);

    echo json_encode(['success' => true, 'message' => 'Document uploaded successfully.']);
    exit;
}

// ── Load existing documents ──
$documents       = $employer->getDocuments($employerId);
$verificationStatus = $employer->getVerificationStatus($employerId);
$verificationRemarks = $employer->findById($employerId)['verification_remarks'] ?? null;

$requirements = $employer->getRequirementsForIndustry($employer->findById($employerId)['industry']);

$notVerifiedError = isset($_GET['error']) && $_GET['error'] === 'not_verified'
    ? 'You must complete account verification before managing and posting jobs.'
    : null;

// Map documents by type para madaling ma-access sa HTML
$docMap = [];
foreach ($documents as $doc) {
    $docMap[$doc['document_type']] = $doc;
}

// Doc type → form field key mapping
$docTypes = [
    'bir'    => 'bir_certificate',
    'dti'    => 'dti_sec_certificate',
    'permit' => 'business_permit',
    'authid' => 'authorization_letter',
    'jvf'    => 'dole_jvf',
];
?>

<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Account Verification</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Submit the required documents for PESO verification. All files must be in PDF format.</p>
  </div>

  <?php
  $bannerConfig = [
    'pending'  => ['bg'=>'#FEF9E7','border'=>'#F9E79F','icon_color'=>'#B7950B','title_color'=>'#7D6608','text_color'=>'#9A7D0A','title'=>'Verification Pending','text'=>'Submit all required documents below. PESO will review and verify your account within 3–5 business days.'],
    'verified' => ['bg'=>'#EAFAF1','border'=>'#A9DFBF','icon_color'=>'#1E8449','title_color'=>'#1E8449','text_color'=>'#27AE60','title'=>'Account Verified','text'=>'Your account has been verified by PESO. You can now post job vacancies.'],
    'rejected' => ['bg'=>'#FADBD8','border'=>'#F1948A','icon_color'=>'#C0392B','title_color'=>'#922B21','text_color'=>'#C0392B','title'=>'Verification Rejected','text'=>'Your documents were not approved. Please re-upload the correct documents and resubmit.'],
  ];
  $b = $bannerConfig[$verificationStatus];
  ?>

  <div class="flex items-center gap-3 px-5 py-4 mb-6" style="background:<?= $b['bg'] ?>;border:1px solid <?= $b['border'] ?>;border-radius:12px;">
    <svg class="w-5 h-5 shrink-0" style="color:<?= $b['icon_color'] ?>" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div>
      <p class="text-sm font-semibold" style="color:<?= $b['title_color'] ?>"><?= $b['title'] ?></p>
      <p class="text-xs mt-0.5" style="color:<?= $b['text_color'] ?>"><?= $b['text'] ?></p>
      <?php if ($verificationStatus === 'rejected' && !empty($verificationRemarks)): ?>
        <p class="text-xs mt-2" style="color:<?= $b['title_color'] ?>"><b>PESO remarks:</b> <?= htmlspecialchars($verificationRemarks) ?></p>
      <?php endif; ?>
      <?php if ($verificationStatus === 'rejected'): ?>
        <button type="button" onclick="avRequestReReview()" class="mt-3" style="padding:0.5rem 1.1rem;background:var(--red);color:#fff;font-weight:600;font-size:0.8rem;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;">Request Re-review</button>
        <p class="text-xs mt-1" style="color:<?= $b['text_color'] ?>">Use this if you've already fixed the issue (or if all your documents are already approved). Uploading a replacement document also sends you back for review automatically.</p>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($notVerifiedError): ?>
  <div class="flex items-center gap-3 px-5 py-4 mb-4" style="background:#FADBD8;border:1px solid #F1948A;border-radius:12px;">
    <svg class="w-5 h-5 shrink-0" style="color:var(--red)" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <p class="text-sm" style="color:#922B21"><?= htmlspecialchars($notVerifiedError) ?></p>
  </div>
  <?php endif; ?>

<form id="avForm" enctype="multipart/form-data">
  <!-- Documents grid -->
  <div class="flex flex-col gap-4 mb-6">
    <?php
      $iconPalette = [
        ['bg' => '#EBF5FB', 'color' => '#1A5276'],
        ['bg' => '#F5EEF8', 'color' => '#6C3483'],
        ['bg' => '#FEF5E7', 'color' => '#B9770E'],
        ['bg' => '#EAFAF1', 'color' => '#1E8449'],
        ['bg' => '#FDEDEC', 'color' => '#943126'],
      ];
      $i = 0;
    ?>
    <?php if (empty($requirements)): ?>
      <div class="flex justify-center items-center" style="height:150px;">
        <p class="text-sm" style="color:var(--muted)">No document requirements set for your industry yet. Please contact PESO.</p>
      </div>
    <?php endif; ?>
    <?php foreach ($requirements as $req): ?>
      <?php
        $docKey   = $req['document_key'];
        $existing = $docMap[$docKey] ?? null;
        $icon     = $iconPalette[$i % count($iconPalette)];
        $i++;
      ?>
      <div class="av-doc-card" id="doc-<?= htmlspecialchars($docKey) ?>">
        <div class="flex items-start gap-4">
          <div class="av-doc-icon" style="background:<?= $icon['bg'] ?>;">
            <svg class="w-5 h-5" style="color:<?= $icon['color'] ?>" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          </div>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-0.5">
              <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($req['document_name']) ?></p>
              <?php if ($req['is_required']): ?><span class="av-required">Required</span><?php endif; ?>
            </div>
            <p class="text-xs mb-3" style="color:var(--muted)"><?= htmlspecialchars($req['description'] ?: 'PDF only · Max 5MB') ?></p>

            <div class="av-dropzone" id="drop-<?= htmlspecialchars($docKey) ?>" style="<?= $existing ? 'display:none' : '' ?>" ondragover="avDragOver(event)" ondragleave="avDragLeave(event)" ondrop="avDrop(event,'<?= htmlspecialchars($docKey) ?>')" onclick="document.getElementById('file-<?= htmlspecialchars($docKey) ?>').click()">
              <svg class="w-6 h-6 mb-2" style="color:var(--muted)" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              <p class="text-xs font-medium" style="color:var(--text)">Drop file here or <span style="color:var(--red)">browse</span></p>
              <p class="text-xs mt-0.5" style="color:var(--muted)">PDF only · Max 5MB</p>
            </div>
            <input type="file" id="file-<?= htmlspecialchars($docKey) ?>" accept=".pdf" class="hidden" onchange="avFileSelected(this,'<?= htmlspecialchars($docKey) ?>')"/>

            <div id="preview-<?= htmlspecialchars($docKey) ?>" class="av-file-preview <?= $existing ? '' : 'hidden' ?>">
              <?php if ($existing): ?>
              <svg class="w-5 h-5 shrink-0" style="color:#1E8449" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
              <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold" style="color:#1E8449;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                    <?= htmlspecialchars($existing['file_name']) ?>
                </p>
                <p class="text-xs" style="color:#27AE60">
                  <?= number_format($existing['file_size'] / (1024*1024), 2) ?> MB · PDF ·
                  <span class="badge badge-<?= $existing['status'] === 'approved' ? 'green' : ($existing['status'] === 'rejected' ? 'red' : 'yellow') ?>">
                        <?= ucfirst($existing['status']) ?>
                  </span>
                </p>
              </div>
              <button type="button" onclick="avRemoveFile('<?= htmlspecialchars($docKey) ?>')" style="background:none;border:none;cursor:pointer;color:#1E8449;font-size:1rem;padding:0;">✕</button>
              <?php endif; ?>
            </div>
            <div id="error-<?= htmlspecialchars($docKey) ?>" class="av-error hidden"></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Submit button -->
  <?php if ($verificationStatus !== 'verified'): ?>
  <div class="flex items-center gap-4">
    <button type="button" id="submitBtn" onclick="avSubmit()" style="padding:0.68rem 1.6rem;background:var(--red);color:#fff;font-weight:600;font-size:0.875rem;border-radius:8px;border:none;cursor:pointer;font-family:'DM Sans',sans-serif;transition:background 0.2s;">Submit Documents</button>
    <p class="text-xs" style="color:var(--muted)">Make sure all required documents are attached before submitting.</p>
  </div>
  <?php endif; ?>
</form>

<script>
const REQUIRED_DOCS = <?= json_encode(array_column(array_filter($requirements, fn($r) => $r['is_required']), 'document_key')) ?>;
const ALL_DOCS = <?= json_encode(array_column($requirements, 'document_key')) ?>;
</script>

<script>
<?php if ($notVerifiedError): ?>
Swal.fire({
  icon: 'warning',
  title: 'Verification Required',
  text: '<?= addslashes($notVerifiedError) ?>',
  confirmButtonColor: '#C0392B'
});
<?php endif; ?>

function avDragOver(e) {
  e.preventDefault();
  e.currentTarget.classList.add('dragover');
}

function avDragLeave(e) {
  e.currentTarget.classList.remove('dragover');
}

function avDrop(e, docId) {
  e.preventDefault();
  e.currentTarget.classList.remove('dragover');
  const file = e.dataTransfer.files[0];
  if (file) avValidateAndPreview(file, docId);
}

function avFileSelected(input, docId) {
  const file = input.files[0];
  if (file) avValidateAndPreview(file, docId);
}

function avValidateAndPreview(file, docId) {
  const errorEl   = document.getElementById('error-' + docId);
  const previewEl = document.getElementById('preview-' + docId);
  const dropEl    = document.getElementById('drop-' + docId);

  // Reset
  errorEl.classList.add('hidden');
  previewEl.classList.add('hidden');

  // Validate type
  if (file.type !== 'application/pdf') {
    errorEl.textContent = '✕ Invalid file type. Please upload a PDF file only.';
    errorEl.classList.remove('hidden');
    return;
  }

  // Validate size (5MB = 5 * 1024 * 1024)
  if (file.size > 5 * 1024 * 1024) {
    errorEl.textContent = '✕ File too large. Maximum file size is 5MB.';
    errorEl.classList.remove('hidden');
    return;
  }

  // Valid — show preview
  const sizeMB = (file.size / (1024 * 1024)).toFixed(2);
  previewEl.innerHTML = `
    <svg class="w-5 h-5 shrink-0" style="color:#1E8449" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
    <div class="flex-1 min-w-0">
      <p class="text-xs font-semibold" style="color:#1E8449; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${file.name}</p>
      <p class="text-xs" style="color:#27AE60">${sizeMB} MB · PDF</p>
    </div>
    <button type="button" onclick="avRemoveFile('${docId}')" style="background:none;border:none;cursor:pointer;color:#1E8449;font-size:1rem;padding:0;line-height:1;">✕</button>
  `;
  previewEl.classList.remove('hidden');
  dropEl.style.display = 'none';

  updateSubmitButton();
}

function avRemoveFile(docId) {
  const formData = new FormData();
  formData.append('action',   'delete_doc');
  formData.append('doc_type', docId);

  fetch('', { method: 'POST', body: formData })
  .then(res => res.json())
  .then(() => {
    document.getElementById('file-' + docId).value = '';
    document.getElementById('preview-' + docId).classList.add('hidden');
    document.getElementById('preview-' + docId).innerHTML = '';
    document.getElementById('error-' + docId).classList.add('hidden');
    document.getElementById('drop-' + docId).style.display = '';
    updateSubmitButton();
  })
  .catch(() => {
    Swal.fire({
      icon: 'error',
      title: 'Failed',
      text: 'Could not remove file. Please try again.',
      confirmButtonColor: '#C0392B'
    });
  });
}

function updateSubmitButton() {
  const required = REQUIRED_DOCS;
  const submitBtn = document.getElementById('submitBtn');
  if (!submitBtn) return;

  const allPresent = required.every(docId => {
    const preview = document.getElementById('preview-' + docId);
    return !preview.classList.contains('hidden');
  });

  const hasNewFiles = required.some(docId => {
    const input = document.getElementById('file-' + docId);
    return input && input.files[0];
  });

  // Enable lang kapag may bagong file AND kumpleto
  // Disable kapag kulang OR walang bagong file
  submitBtn.disabled = !allPresent || !hasNewFiles;
  submitBtn.style.opacity = submitBtn.disabled ? '0.5' : '1';
  submitBtn.style.cursor  = submitBtn.disabled ? 'not-allowed' : 'pointer';
}

// I-call sa page load para ma-set agad ang initial state
document.addEventListener('DOMContentLoaded', updateSubmitButton);

function avRequestReReview() {
  Swal.fire({
    title: 'Request re-review?',
    text: 'PESO will be notified to review your account again.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Request Re-review',
    confirmButtonColor: '#C0392B'
  }).then(res => {
    if (!res.isConfirmed) return;
    const formData = new FormData();
    formData.append('action', 'request_rereview');
    fetch('', { method: 'POST', body: formData })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          Swal.fire({
            icon: 'success',
            title: 'Re-review Requested',
            text: 'PESO will review your account again within 3–5 business days.',
            confirmButtonColor: '#C0392B'
          }).then(() => location.reload());
        } else {
          Swal.fire({ icon: 'error', title: 'Failed', text: data.message || 'Please try again.', confirmButtonColor: '#C0392B' });
        }
      })
      .catch(() => {
        Swal.fire({ icon: 'error', title: 'Failed', text: 'Could not connect to server.', confirmButtonColor: '#C0392B' });
      });
  });
}

function avSubmit() {
  const required = REQUIRED_DOCS;

  // Check required — either may bagong file o may existing na
  let allValid = true;
  required.forEach(docId => {
    const fileInput = document.getElementById('file-' + docId);
    const preview   = document.getElementById('preview-' + docId);
    const errorEl   = document.getElementById('error-' + docId);
    if (!fileInput.files[0] && preview.classList.contains('hidden')) {
      errorEl.textContent = '✕ This document is required.';
      errorEl.classList.remove('hidden');
      allValid = false;
    }
  });

  if (!allValid) {
    Swal.fire({
      icon: 'warning',
      title: 'Incomplete Documents',
      text: 'Please upload all required documents before submitting.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // Collect only NEW files (hindi na i-re-upload ang existing)
  const allDocs = ALL_DOCS;
  const uploads = [];
  allDocs.forEach(docId => {
    const file = document.getElementById('file-' + docId).files[0];
    if (file) uploads.push({ docId, file, docType: docId });
  });

  if (uploads.length === 0) {
    Swal.fire({
      icon: 'info',
      title: 'No Changes',
      text: 'No new documents to upload.',
      confirmButtonColor: '#C0392B'
    });
    return;
  }

  // Upload one by one
  let completed = 0;
  let failed    = 0;

  uploads.forEach(({ docId, file, docType }) => {
    const formData = new FormData();
    formData.append('document', file);
    formData.append('doc_type', docType);

    fetch('', {
      method: 'POST',
      body: formData
    })
    .then(res => res.json())
    .then(data => {
      completed++;
      if (!data.success) failed++;
      if (completed === uploads.length) {
        if (failed === 0) {
          // I-clear ang lahat ng inputs para hindi ma-re-upload
          ALL_DOCS.forEach(docId => {
            document.getElementById('file-' + docId).value = '';
          });
          Swal.fire({
            icon: 'success',
            title: 'Documents Submitted!',
            text: 'PESO will review your documents within 3–5 business days.',
            confirmButtonColor: '#C0392B'
          }).then(() => location.reload());
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Some uploads failed',
            text: 'Please try again.',
            confirmButtonColor: '#C0392B'
          });
        }
      }
    })
    .catch(() => {
      completed++;
      failed++;
      if (completed === uploads.length) {
        Swal.fire({
          icon: 'error',
          title: 'Upload Failed',
          text: 'Could not connect to server. Please try again.',
          confirmButtonColor: '#C0392B'
        });
      }
    });
  });
}
</script>
</main>
</body>
</html>