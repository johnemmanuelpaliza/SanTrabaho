<?php
session_start();
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../models/Admin.php';
require_once __DIR__ . '/../includes/check-status.php';

require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SESSION['admin_role'] !== 'super_admin' && ($_SESSION['admin_assigned_module'] ?? null) !== 'verification') {
    header('Location: dashboard.php');
    exit;
}

$admin = new Admin();

if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    if ($_POST['action'] === 'get_requirements') {
        echo json_encode($admin->getRequirementsByOrgType($_POST['org_type'] ?? ''));
        exit;
    }
    if ($_POST['action'] === 'add_requirement') {
        $id = $admin->createRequirement($_POST, (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true, 'id' => $id]);
        exit;
    }
    if ($_POST['action'] === 'delete_requirement') {
        $admin->deleteRequirement((int)$_POST['id']);
        echo json_encode(['success' => true]);
        exit;
    }

    if ($_POST['action'] === 'get_employer_review') {
        $employerId = (int) $_POST['employer_id'];
        $employer = $admin->getEmployerById($employerId);
        $uploaded = $admin->getEmployerDocuments($employerId);

        if ($employer['verification_status'] === 'verified') {
            // Snapshot lang — huwag na i-merge sa live requirements config
            $merged = array_map(fn($doc) => [
                'document_key'  => $doc['document_type'],
                'document_name' => $doc['document_type'],
                'is_required'   => 1,
                'doc'           => $doc,
            ], $uploaded);
        } else {
            $requirements = $admin->getRequirementsByOrgType($employer['industry']);
            $uploadedByKey = [];
            foreach ($uploaded as $doc) {
                $uploadedByKey[$doc['document_type']] = $doc;
            }
            $merged = [];
            foreach ($requirements as $req) {
                $merged[] = [
                    'document_key'  => $req['document_key'],
                    'document_name' => $req['document_name'],
                    'is_required'   => $req['is_required'],
                    'doc'           => $uploadedByKey[$req['document_key']] ?? null,
                ];
            }
        }

        echo json_encode(['employer' => $employer, 'documents' => $merged]);
        exit;
    }


    if ($_POST['action'] === 'review_document') {
        $admin->reviewDocument((int)$_POST['document_id'], $_POST['status'], $_POST['remarks'] ?: null, (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'approve_employer') {
        $admin->approveEmployer((int)$_POST['employer_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'reject_employer') {
        $admin->rejectEmployer((int)$_POST['employer_id'], $_POST['remarks'] ?? '');
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'admin_upload_document' && !empty($_FILES['file'])) {
        $employerId = (int) $_POST['employer_id'];
        $documentKey = $_POST['document_key'];
        $file = $_FILES['file'];
        $dir = __DIR__ . "/../../uploads/employer_docs/{$employerId}/";
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $randomName = bin2hex(random_bytes(16)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        move_uploaded_file($file['tmp_name'], $dir . $randomName);
        $relativePath = "uploads/employer_docs/{$employerId}/{$randomName}";
        $admin->adminUploadDocument($employerId, $documentKey, $relativePath, $file['name'], $file['size'], (int)$_SESSION['admin_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'search_pending_employers') {
        $results = $admin->getPendingEmployers(
            trim($_POST['search'] ?? ''),
            trim($_POST['org_type'] ?? '')
        );
        echo json_encode($results);
        exit;
    }
    if ($_POST['action'] === 'approve_logo') {
        $admin->approveEmployerLogo((int)$_POST['employer_id']);
        echo json_encode(['success' => true]);
        exit;
    }
    if ($_POST['action'] === 'reject_logo') {
        $admin->rejectEmployerLogo((int)$_POST['employer_id'], $_POST['remarks'] ?? '');
        echo json_encode(['success' => true]);
        exit;
    }
}

$pendingEmployers = $admin->getPendingEmployers();
$orgTypes = $admin->getDistinctOrgTypes();
?>
<!DOCTYPE html>
<?php require "../partials/head.php"; ?>
<?php require "../partials/top-bar.php"; ?>
<div id="overlay" onclick="toggleSidebar()"></div>
<?php require "../partials/sidebar.php"; ?>

<main id="mainContent">
  <div class="mb-6">
    <h2 class="text-xl font-semibold" style="color:var(--text)">Employer Verification</h2>
    <p class="text-sm mt-0.5" style="color:var(--muted)">Review and approve pending employer accreditation.</p>
  </div>

  <div class="mt-6" style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
    <h3 class="text-sm font-semibold mb-3" style="color:var(--text)">Document Requirements Manager</h3>

    <label class="text-xs font-medium" style="color:var(--muted)">Business Category</label>
    <select id="reqOrgType" class="pr-field mt-1" onchange="loadRequirements()" style="max-width:320px;">
      <option value="" disabled selected>Select business category</option>
      <?php foreach ([
        'Manufacturing',
        'Retail / Wholesale / Trading',
        'IT / BPO / Professional Services',
        'Food & Beverage / Hospitality',
        'Construction / Engineering',
        'Healthcare / Medical Services',
        'Education / Academe',
        'Government / LGU / GOCC',
        'Local Private Manpower Agency',
        'Overseas Recruitment Agency',
        'Others',
      ] as $type): ?>
        <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
      <?php endforeach; ?>
    </select>

    <p class="text-xs font-medium mt-2" style="color:var(--muted)">Current Requirements</p>
    <div id="reqList" class="mt-2 flex flex-col gap-2"></div>

    <div class="mt-4 pt-4" style="border-top:1px solid var(--border);">
      <p class="text-xs font-medium mb-2" style="color:var(--muted)">Add New Requirement</p>
      <input id="reqDocName" class="pr-field mb-2" placeholder="Document name (e.g. Barangay Certificate)"/>
      <textarea id="reqDesc" class="pr-field mb-2" rows="2" placeholder="Description (optional)"></textarea>
      <div class="flex gap-4 items-center mb-2">
        <label class="text-xs" style="color:var(--muted)"><input type="checkbox" id="reqIsRequired" checked/> Required document</label>
        <label class="text-xs" style="color:var(--muted)"><input type="checkbox" id="reqAppliesAll" onchange="toggleAppliesAll()"/> Applies to all categories</label>
      </div>
      <button class="pr-btn-primary" style="width:auto; padding:0.5rem 1.2rem;" onclick="addRequirement()">Add Requirement</button>
    </div>
  </div>

  <br/>

  <h3 class="text-sm font-semibold mb-2 mt-1" style="color:var(--text)">Pending Employers</h3>
  <div class="flex gap-3 mb-5">
    <input id="empSearchInput" type="text" class="pr-field" style="flex:1;" placeholder="Search by company name or email..." oninput="liveEmployerSearch()"/>
    <select id="empOrgTypeFilter" class="pr-field" style="width:200px;" onchange="liveEmployerSearch()">
      <option value="">All Categories</option>
      <?php foreach ($orgTypes as $type): ?>
        <option value="<?= htmlspecialchars($type) ?>"><?= htmlspecialchars($type) ?></option>
      <?php endforeach; ?>
    </select>
  </div>

  <div id="employerList" class="flex flex-col gap-3">
    <?php if (empty($pendingEmployers)): ?>
      <div class="flex justify-center items-center" style="height: 200px;">
        <p class="text-sm" style="color:var(--muted)">No pending employer verifications.</p>
      </div>
    <?php else: ?>
      <?php foreach ($pendingEmployers as $emp): ?>
        <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
          <div class="flex items-start justify-between">
            <div>
              <div class="flex items-center gap-2">
                <p class="text-sm font-semibold" style="color:var(--text)"><?= htmlspecialchars($emp['company_name']) ?></p>
                <?php if ((int)$emp['is_verified'] === 1): ?>
                  <span style="background:#EAF2FB; color:#3498DB; border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">Profile Update</span>
                <?php else: ?>
                  <span style="background:#F5F5F5; color:var(--muted); border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">New Registration</span>
                <?php endif; ?>
              </div>
              <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($emp['industry']) ?> · <?= htmlspecialchars($emp['business_address']) ?></p>
              <p class="text-xs mt-0.5" style="color:var(--muted)"><?= htmlspecialchars($emp['contact_person']) ?> · <?= htmlspecialchars($emp['contact']) ?></p>
            </div>
            <span style="background:#F5F5F5; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--text);">
              <?= (int)$emp['documents_uploaded'] ?> docs uploaded
            </span>
          </div>
          <button class="pr-btn-primary" style="width:auto; padding:0.5rem 1.2rem; margin-top:12px;" onclick="reviewEmployer(<?= $emp['id'] ?>)">Review</button>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <div id="reviewModal" class="modal-overlay" style="display:none;">
    <div class="modal-box" style="max-width:600px;">
      <h3 id="revCompanyName" class="text-lg font-semibold" style="color:var(--text)"></h3>
      <p id="revIndustry" class="text-xs mt-1" style="color:var(--muted)"></p>

      <div id="revChangesDiff" style="display:none; margin-top:14px; background:var(--gray-bg); border-radius:10px; padding:12px 14px;"></div>

      <div id="revLogoReview" style="display:none; margin-top:14px; background:var(--gray-bg); border-radius:10px; padding:12px 14px;"></div>

      <div id="revDocList" class="mt-4 flex flex-col gap-2"></div>
      <div id="revOverallActions" class="flex gap-2 mt-4" style="border-top:1px solid var(--border); padding-top:16px;"></div>

      <button class="mt-4 text-xs" style="color:var(--muted)" onclick="closeReviewModal()">Close</button>
    </div>
  </div>

<script>
function toggleAppliesAll() {
  const appliesAll = document.getElementById('reqAppliesAll').checked;
  document.getElementById('reqOrgType').disabled = appliesAll;
  if (appliesAll) loadRequirements('__all__');
}

function loadRequirements(forcedType = null) {
  const orgType = forcedType === '__all__' ? '' : document.getElementById('reqOrgType').value;
  if (!orgType && forcedType !== '__all__') {
    document.getElementById('reqList').innerHTML = '';
    return;
  }
  fetch('employer-verification.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_requirements&org_type=' + encodeURIComponent(orgType)
  })
  .then(r => r.json())
  .then(data => {
    const list = document.getElementById('reqList');
    list.innerHTML = data.length ? '' : '<p class="text-xs" style="color:var(--muted)">No file attachments yet for this category.</p>';
    data.forEach(req => {
      list.innerHTML += `<div class="flex items-center justify-between" style="border:1px solid var(--border); border-radius:8px; padding:8px 12px;">
        <span class="text-xs">${req.document_name} ${req.is_required == 1 ? '<b>(Required)</b>' : ''} ${req.applies_to_all == 1 ? '<span style="color:#B8860B;">· Added via Bulk Add</span>' : ''}</span>
        <button onclick="deleteRequirement(${req.id})" style="color:var(--red); font-size:0.72rem;">Remove</button>
      </div>`;
    });
  });
}

function addRequirement() {
  const orgType = document.getElementById('reqOrgType').value;
  const appliesAll = document.getElementById('reqAppliesAll').checked;
  const docName = document.getElementById('reqDocName').value;

  if (!docName.trim()) {
    Swal.fire('Invalid Input', 'Document name cannot be empty or just spaces.', 'error');
    return;
  }
  if (!appliesAll && !orgType.trim()) {
    Swal.fire('Invalid Input', 'Select or enter a business category, or check "Applies to all categories".', 'error');
    return;
  }

  const params = new URLSearchParams({
    action: 'add_requirement',
    org_type: orgType,
    document_name: docName,
    description: document.getElementById('reqDesc').value,
    is_required: document.getElementById('reqIsRequired').checked ? '1' : '',
    applies_to_all: appliesAll ? '1' : ''
  });
  fetch('employer-verification.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: params.toString()
  })
  .then(r => r.json())
  .then(() => {
    loadRequirements(appliesAll ? '__all__' : null);
    document.getElementById('reqDocName').value = '';
    document.getElementById('reqDesc').value = '';
  });
}

function deleteRequirement(id) {
  fetch('employer-verification.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=delete_requirement&id=' + id
  })
  .then(r => r.json())
  .then(() => loadRequirements(document.getElementById('reqAppliesAll').checked ? '__all__' : null));
}

let empSearchDebounce = null;

function liveEmployerSearch() {
  clearTimeout(empSearchDebounce);
  empSearchDebounce = setTimeout(runEmployerSearch, 300);
}

function runEmployerSearch() {
  const search = document.getElementById('empSearchInput').value;
  const orgType = document.getElementById('empOrgTypeFilter').value;

  fetch('employer-verification.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=search_pending_employers&search=' + encodeURIComponent(search) + '&org_type=' + encodeURIComponent(orgType)
  })
  .then(r => r.json())
  .then(renderEmployerList);
}

function renderEmployerList(employers) {
  const container = document.getElementById('employerList');
  if (!employers.length) {
    container.innerHTML = '<div class="flex justify-center items-center" style="height:200px;"><p class="text-sm" style="color:var(--muted)">No pending employer verifications found.</p></div>';
    return;
  }
  container.innerHTML = employers.map(emp => {
  const badge = Number(emp.is_verified) === 1
    ? `<span style="background:#EAF2FB; color:#3498DB; border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">Profile Update</span>`
    : `<span style="background:#F5F5F5; color:var(--muted); border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">New Registration</span>`;
  return `
    <div style="background:#fff; border:1px solid var(--border); border-radius:14px; padding:20px;">
      <div class="flex items-start justify-between">
        <div>
          <div class="flex items-center gap-2">
            <p class="text-sm font-semibold" style="color:var(--text)">${emp.company_name}</p>
            ${badge}
          </div>
          <p class="text-xs mt-0.5" style="color:var(--muted)">${emp.industry} · ${emp.business_address}</p>
          <p class="text-xs mt-0.5" style="color:var(--muted)">${emp.contact_person} · ${emp.contact}</p>
        </div>
        <span style="background:#F5F5F5; border-radius:20px; padding:4px 10px; font-size:0.72rem; font-weight:600; color:var(--text);">
          ${emp.documents_uploaded} docs uploaded
        </span>
      </div>
      <button class="pr-btn-primary" style="width:auto; padding:0.5rem 1.2rem; margin-top:12px;" onclick="reviewEmployer(${emp.id})">Review</button>
    </div>
  `;
}).join('');
}

let currentEmployerId = null;

function reviewEmployer(id) {
  currentEmployerId = id;
  fetch('employer-verification.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'action=get_employer_review&employer_id=' + id
  })
  .then(r => r.json())
  .then(data => {
    const reviewBadge = Number(data.employer.is_verified) === 1
      ? '<span style="background:#EAF2FB; color:#3498DB; border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">Profile Update</span>'
      : '<span style="background:#F5F5F5; color:var(--muted); border-radius:20px; padding:2px 9px; font-size:0.68rem; font-weight:600;">New Registration</span>';
    document.getElementById('revCompanyName').innerHTML = data.employer.company_name + ' <span style="display:inline-block; vertical-align:middle;">' + reviewBadge + '</span>';
    document.getElementById('revIndustry').textContent = data.employer.industry + ' · ' + data.employer.business_address;

    const diffContainer = document.getElementById('revChangesDiff');
    if (data.employer.pending_changes) {
      const pending = JSON.parse(data.employer.pending_changes);
      const fieldLabels = {
        company_name: 'Company Name',
        industry: 'Industry',
        business_address: 'Business Address',
        tin_business_reg: 'TIN / Business Reg. No.',
        company_website: 'Company Website',
      };
      let rows = '';
      Object.keys(fieldLabels).forEach(key => {
        const oldVal = data.employer[key] || '(blank)';
        const newVal = pending[key] || '(blank)';
        if (oldVal === newVal) return;
        rows += `<div style="padding:6px 0; border-bottom:1px solid var(--border);">
          <p class="text-xs font-medium" style="color:var(--text)">${fieldLabels[key]}</p>
          <p class="text-xs mt-0.5" style="color:var(--muted); text-decoration:line-through;">${oldVal}</p>
          <p class="text-xs" style="color:#1E8449; font-weight:500;">${newVal}</p>
        </div>`;
      });
      diffContainer.innerHTML = `<p class="text-xs font-semibold mb-1" style="color:var(--text)">Requested Changes</p>${rows || '<p class="text-xs" style="color:var(--muted)">No field differences detected.</p>'}`;
      diffContainer.style.display = 'block';
    } else {
      diffContainer.innerHTML = '';
      diffContainer.style.display = 'none';
    }

    const logoContainer = document.getElementById('revLogoReview');
    if (data.employer.pending_logo_path) {
      const currentImg = data.employer.logo_path
        ? `<img src="../../${data.employer.logo_path}" style="width:48px;height:48px;border-radius:8px;object-fit:cover;border:1px solid var(--border);">`
        : `<div style="width:48px;height:48px;border-radius:8px;background:#fff;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--red);font-size:0.85rem;">${data.employer.company_name.substring(0,2).toUpperCase()}</div>`;
      const newImg = `<img src="../../${data.employer.pending_logo_path}" style="width:48px;height:48px;border-radius:8px;object-fit:cover;border:2px solid #F1C40F;">`;

      logoContainer.innerHTML = `
        <p class="text-xs font-semibold mb-2" style="color:var(--text)">Profile Picture Change — Pending Review</p>
        <div class="flex items-center gap-3 mb-3">
          <div class="flex flex-col items-center gap-1">
            <span class="text-[10px]" style="color:var(--muted)">Current</span>
            ${currentImg}
          </div>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--muted)" stroke-width="2"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
          <div class="flex flex-col items-center gap-1">
            <span class="text-[10px]" style="color:var(--muted)">New (pending)</span>
            ${newImg}
          </div>
        </div>
        <div class="flex gap-2">
          <button class="pr-btn-primary" style="width:auto; padding:0.4rem 1rem; font-size:0.75rem;" onclick="approveLogoChange()">Approve Picture</button>
          <button class="mj-btn-close" style="width:auto; padding:0.4rem 1rem; font-size:0.75rem;" onclick="rejectLogoChange()">Reject Picture</button>
        </div>
      `;
      logoContainer.style.display = 'block';
    } else {
      logoContainer.innerHTML = '';
      logoContainer.style.display = 'none';
    }

    const list = document.getElementById('revDocList');
    list.innerHTML = data.documents.length ? '' : '<p class="text-xs" style="color:var(--muted)">No document requirements set for this category yet.</p>';

    data.documents.forEach(item => {
      if (item.doc) {
        const badgeColor = item.doc.status === 'approved' ? 'green' : item.doc.status === 'rejected' ? 'var(--red)' : '#B8860B';
        list.innerHTML += `<div style="border:1px solid var(--border); border-radius:8px; padding:10px 12px;">
          <div class="flex items-center justify-between gap-2">
            <div class="flex-1 min-w-0">
              <p class="text-xs font-medium">${item.document_name} ${item.is_required == 1 ? '<b>*</b>' : ''}</p>
              <p class="text-xs" style="color:${badgeColor}">${item.doc.status === 'pending' ? 'Under Review' : item.doc.status.charAt(0).toUpperCase() + item.doc.status.slice(1)}</p>
              ${item.doc.status === 'rejected' && item.doc.remarks ? `<p class="text-xs mt-1" style="color:var(--muted)">Reason: ${item.doc.remarks}</p>` : ''}
              <a href="../../${item.doc.file_path}" target="_blank" class="text-xs" style="color:#3498DB;">View File</a>
            </div>
            <select class="pr-field" style="width:140px;" onchange="confirmDocStatusChange(${item.doc.id}, this.value, this)">
              <option value="pending" ${item.doc.status === 'pending' ? 'selected' : ''}>Under Review</option>
              <option value="approved" ${item.doc.status === 'approved' ? 'selected' : ''}>Approved</option>
              <option value="rejected" ${item.doc.status === 'rejected' ? 'selected' : ''}>Rejected</option>
            </select>
          </div>
        </div>`;
      } else {
        list.innerHTML += `<div style="border:1px solid var(--border); border-radius:8px; padding:10px 12px;">
          <p class="text-xs font-medium">${item.document_name} ${item.is_required == 1 ? '<b>*</b>' : ''}</p>
          <p class="text-xs" style="color:var(--muted)">missing</p>
          <input type="file" class="mj-modal-field mt-2" onchange="uploadDocument(this, '${item.document_key}')"/>
        </div>`;
      }
    });

    const statusColors = { pending: '#B8860B', verified: 'green', rejected: 'var(--red)' };
    const statusLabels = { pending: 'Under Review', verified: 'Verified', rejected: 'Rejected' };
    let statusHtml = `<p class="text-xs">Final Status: <b style="color:${statusColors[data.employer.verification_status]}">${statusLabels[data.employer.verification_status]}</b></p>`;
    if (data.employer.verification_status === 'pending') {
      statusHtml += `
        <button class="pr-btn-primary" style="width:auto; padding:0.6rem 1.4rem;" onclick="approveEmployerOverall()">Approve Employer</button>
        <button class="mj-btn-close" style="padding:0.6rem 1.4rem;" onclick="rejectEmployerOverall()">Reject Employer</button>
      `;
    }
    document.getElementById('revOverallActions').innerHTML = statusHtml;

    document.getElementById('reviewModal').style.display = 'flex';
  });
}

function confirmDocStatusChange(docId, newStatus, selectEl) {
  const doAction = (remarks) => {
    fetch('employer-verification.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'action=review_document&document_id=' + docId + '&status=' + newStatus + '&remarks=' + encodeURIComponent(remarks || '')
    }).then(() => reviewEmployer(currentEmployerId));
  };

  if (newStatus === 'rejected') {
    Swal.fire({
      title: 'Reason for rejection',
      input: 'text',
      inputPlaceholder: 'Required — explain why this document is rejected',
      showCancelButton: true,
      confirmButtonText: 'Reject Document',
      inputValidator: (value) => {
        if (!value || !value.trim()) return 'A rejection reason is required.';
      }
    }).then(res => {
      if (res.isConfirmed) {
        doAction(res.value.trim());
      } else {
        reviewEmployer(currentEmployerId); // reset dropdown kung na-cancel
      }
    });
  } else {
    const label = newStatus === 'approved' ? 'approve' : 'mark as under review';
    Swal.fire({
      title: `Are you sure you want to ${label} this document?`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Confirm'
    }).then(res => {
      if (res.isConfirmed) {
        doAction('');
      } else {
        reviewEmployer(currentEmployerId);
      }
    });
  }
}

function uploadDocument(input, documentKey) {
  const file = input.files[0];
  if (!file) return;
  const formData = new FormData();
  formData.append('action', 'admin_upload_document');
  formData.append('employer_id', currentEmployerId);
  formData.append('document_key', documentKey);
  formData.append('file', file);
  fetch('employer-verification.php', { method: 'POST', body: formData })
    .then(() => reviewEmployer(currentEmployerId));
}

function approveEmployerOverall() {
  Swal.fire({title: 'Approve this employer?', showCancelButton: true, confirmButtonText: 'Approve'}).then(res => {
    if (res.isConfirmed) {
      fetch('employer-verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=approve_employer&employer_id=' + currentEmployerId
      }).then(() => location.reload());
    }
  });
}

function rejectEmployerOverall() {
  Swal.fire({
    title: 'Rejection reason',
    input: 'text',
    inputPlaceholder: 'Required — explain why this employer is rejected',
    showCancelButton: true,
    inputValidator: (value) => { if (!value || !value.trim()) return 'A rejection reason is required.'; }
  }).then(res => {
    if (res.isConfirmed) {
      fetch('employer-verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=reject_employer&employer_id=' + currentEmployerId + '&remarks=' + encodeURIComponent(res.value || '')
      }).then(() => location.reload());
    }
  });
}


function approveLogoChange() {
  Swal.fire({title: 'Approve this profile picture?', showCancelButton: true, confirmButtonText: 'Approve'}).then(res => {
    if (res.isConfirmed) {
      fetch('employer-verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=approve_logo&employer_id=' + currentEmployerId
      })
      .then(r => r.text())
      .then(text => {
        try {
          JSON.parse(text);
          reviewEmployer(currentEmployerId);
        } catch (e) {
          console.error('approve_logo raw response:', text);
          Swal.fire('Server Error', 'Check browser console for the raw server response.', 'error');
        }
      });
    }
  });
}

function rejectLogoChange() {
  Swal.fire({
    title: 'Reason for rejection',
    input: 'text',
    inputPlaceholder: 'Required — explain why this picture is rejected',
    showCancelButton: true,
    confirmButtonText: 'Reject Picture',
    inputValidator: (value) => { if (!value || !value.trim()) return 'A rejection reason is required.'; }
  }).then(res => {
    if (res.isConfirmed) {
      fetch('employer-verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=reject_logo&employer_id=' + currentEmployerId + '&remarks=' + encodeURIComponent(res.value || '')
      })
      .then(r => r.text())
      .then(text => {
        try {
          JSON.parse(text);
          reviewEmployer(currentEmployerId);
        } catch (e) {
          console.error('reject_logo raw response:', text);
          Swal.fire('Server Error', 'Check browser console for the raw server response.', 'error');
        }
      });
    }
  });
}

function closeReviewModal() {
  document.getElementById('reviewModal').style.display = 'none';
}
</script>
</main>
</body>
</html>