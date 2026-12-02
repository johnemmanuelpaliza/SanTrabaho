<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Matching.php';
require_once __DIR__ . '/AuditLog.php';
require_once __DIR__ . '/../includes/login-throttle.php';

class Admin {

    private PDO $db;

     public function __construct() {
        $this->db = Database::getConnection();
    }

    public const MODULE_LABELS = [
        'verification' => 'Verification Officer',
        'job_approval' => 'Job Post Reviewer',
        'referrals'    => 'Referral Officer',
        'general'      => 'General Staff',
    ];

    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM admins WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM admins WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function createStaff(array $data, int $createdBy): int {
        $module = array_key_exists($data['assigned_module'] ?? '', self::MODULE_LABELS)
            ? $data['assigned_module']
            : 'general';

        $stmt = $this->db->prepare('
            INSERT INTO admins (fname, lname, email, password, role, assigned_module, created_by)
            VALUES (:fname, :lname, :email, :password, :role, :assigned_module, :created_by)
        ');
        $stmt->execute([
            ':fname'           => trim($data['fname']),
            ':lname'           => trim($data['lname']),
            ':email'           => strtolower(trim($data['email'])),
            ':password'        => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role'            => 'staff_admin',
            ':assigned_module' => $module,
            ':created_by'      => $createdBy,
        ]);
        $newId = (int) $this->db->lastInsertId();
        AuditLog::record('general', 'staff.create', 'admin', $newId, "Created PESO staff account (" . (self::MODULE_LABELS[$module] ?? $module) . ')');
        return $newId;
    }

    public function getPendingEmployers(string $search = '', string $orgType = ''): array {
        $sql = "
            SELECT e.*,
                (SELECT COUNT(*) FROM employer_documents ed WHERE ed.employer_id = e.id) AS documents_uploaded
            FROM employers e
            WHERE (e.verification_status = 'pending' OR e.pending_logo_path IS NOT NULL)
        ";
        $params = [];
        if ($search !== '') {
            $sql .= " AND (e.company_name LIKE ? OR e.email LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($orgType !== '') {
            $sql .= " AND e.industry = ?";
            $params[] = $orgType;
        }
        $sql .= " ORDER BY e.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getEmployerById(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getEmployerDocuments(int $employerId): array {
        $stmt = $this->db->prepare('SELECT * FROM employer_documents WHERE employer_id = ? ORDER BY document_type ASC');
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function reviewDocument(int $documentId, string $status, ?string $remarks, int $reviewedBy): void {
        $this->db->prepare('
            UPDATE employer_documents
            SET status = ?, remarks = ?, reviewed_at = NOW(), reviewed_by = ?
            WHERE id = ?
        ')->execute([$status, $remarks, $reviewedBy, $documentId]);

        $stmt = $this->db->prepare('SELECT employer_id, document_type FROM employer_documents WHERE id = ?');
        $stmt->execute([$documentId]);
        $doc = $stmt->fetch();

        $title = $status === 'approved' ? 'Document Approved' : 'Document Rejected';
        $message = $status === 'approved'
            ? "Your \"{$doc['document_type']}\" document has been approved."
            : "Your \"{$doc['document_type']}\" document was rejected. Reason: " . ($remarks ?: 'Not specified');

        $this->notifyEmployer($doc['employer_id'], 'document_review', $title, $message);
        $emp = $this->getEmployerById((int) $doc['employer_id']);
        AuditLog::record('verification', $status === 'approved' ? 'document.approve' : 'document.reject', 'document', $documentId,
            ($status === 'approved' ? 'Approved' : 'Rejected') . " document \"{$doc['document_type']}\" of " . ($emp['company_name'] ?? 'employer')
            . ($status !== 'approved' && $remarks ? ". Reason: {$remarks}" : ''));
    }

    public function approveEmployer(int $employerId): void {
        $employer = $this->getEmployerById($employerId);

        if (!empty($employer['pending_changes'])) {
            $changes = json_decode($employer['pending_changes'], true);
            $this->db->prepare('
                UPDATE employers SET
                    company_name = :company_name,
                    industry = :industry,
                    business_address = :business_address,
                    tin_business_reg = :tin_business_reg,
                    company_website = :company_website,
                    pending_changes = NULL,
                    verification_status = "verified",
                    verification_remarks = NULL,
                    is_verified = 1
                WHERE id = :employer_id
            ')->execute([
                ':company_name'     => $changes['company_name'],
                ':industry'         => $changes['industry'],
                ':business_address' => $changes['business_address'],
                ':tin_business_reg' => $changes['tin_business_reg'],
                ':company_website'  => $changes['company_website'],
                ':employer_id'      => $employerId,
            ]);
        } else {
            $this->db->prepare("
                UPDATE employers SET verification_status = 'verified', verification_remarks = NULL, is_verified = 1 WHERE id = ?
            ")->execute([$employerId]);
        }

        $this->notifyEmployer(
            $employerId,
            'verification_approved',
            'Account Verified',
            'Your employer account has been verified by PESO. You can now post job vacancies.'
        );
        AuditLog::record('verification', 'employer.approve', 'employer', $employerId, 'Approved employer verification');
    }

    public function rejectEmployer(int $employerId, string $remarks): void {
        $this->db->prepare("
            UPDATE employers SET verification_status = 'rejected', verification_remarks = ?, pending_changes = NULL WHERE id = ?
        ")->execute([$remarks !== '' ? $remarks : null, $employerId]);

        $this->notifyEmployer($employerId, 'verification_rejected', 'Account Verification Rejected', $remarks);
        AuditLog::record('verification', 'employer.reject', 'employer', $employerId, 'Rejected employer verification. Reason: ' . ($remarks !== '' ? $remarks : 'Not specified'));
    }

    public function approveEmployerLogo(int $employerId): void {
        $stmt = $this->db->prepare('SELECT pending_logo_path FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $pending = $stmt->fetchColumn();
        if (!$pending) return;

        $this->db->prepare('UPDATE employers SET logo_path = ?, pending_logo_path = NULL WHERE id = ?')
            ->execute([$pending, $employerId]);
            AuditLog::record('verification', 'logo.approve', 'employer', $employerId, 'Approved company logo');

        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (?, "employer", "logo_review", "Profile Picture Approved",
                    "Your new profile picture has been approved by PESO and is now live.",
                    "/employer/pages/my-profile.php")
        ')->execute([$employerId]);
    }

    public function rejectEmployerLogo(int $employerId, string $remarks = ''): void {
        $stmt = $this->db->prepare('SELECT pending_logo_path FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $pending = $stmt->fetchColumn();
        if (!$pending) return;

        $fullPath = __DIR__ . '/../../' . $pending;
        if (is_file($fullPath)) unlink($fullPath);

        $this->db->prepare('UPDATE employers SET pending_logo_path = NULL WHERE id = ?')->execute([$employerId]);
        AuditLog::record('verification', 'logo.reject', 'employer', $employerId, 'Rejected company logo' . ($remarks ? ". Reason: {$remarks}" : ''));

        $message = 'Your submitted profile picture was not approved by PESO.'
            . ($remarks ? " Reason: {$remarks}" : '')
            . ' Your profile picture has reverted to its previous state.';

        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (?, "employer", "logo_review", "Profile Picture Rejected", ?, "/employer/pages/my-profile.php")
        ')->execute([$employerId, $message]);
    }

    private function notifyEmployer(int $employerId, string $type, string $title, string $message): void {
        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (:user_id, "employer", :type, :title, :message, :link)
        ')->execute([
            ':user_id' => $employerId,
            ':type'    => $type,
            ':title'   => $title,
            ':message' => $message,
            ':link'    => '/employer/pages/account-verification.php',
        ]);
    }




    public function getRequirementsByOrgType(string $orgType): array {
        $stmt = $this->db->prepare('
            SELECT * FROM employer_document_requirements
            WHERE org_type = ?
            ORDER BY applies_to_all DESC, document_name ASC
        ');
        $stmt->execute([$orgType]);
        return $stmt->fetchAll();
    }

    public function getDistinctOrgTypes(): array {
        $stmt = $this->db->query('SELECT DISTINCT org_type FROM employer_document_requirements ORDER BY org_type ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function createRequirement(array $data, int $createdBy): int {
        $documentName = trim($data['document_name']);
        $documentKey  = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $documentName));
        $documentKey  = trim($documentKey, '_');
        $appliesToAll = !empty($data['applies_to_all']) ? 1 : 0;
        $description  = !empty(trim($data['description'] ?? '')) ? trim($data['description']) : null;
        $isRequired   = isset($data['is_required']) ? 1 : 0;

        $orgTypes = $appliesToAll
            ? ['Manufacturing','Retail / Wholesale / Trading','IT / BPO / Professional Services','Food & Beverage / Hospitality','Construction / Engineering','Healthcare / Medical Services','Education / Academe','Government / LGU / GOCC','Local Private Manpower Agency','Overseas Recruitment Agency','Others']
            : [trim($data['org_type'])];

        $stmt = $this->db->prepare('
            INSERT INTO employer_document_requirements (org_type, applies_to_all, document_name, document_key, description, is_required, created_by)
            VALUES (:org_type, :applies_to_all, :document_name, :document_key, :description, :is_required, :created_by)
        ');

        $lastId = 0;
        foreach ($orgTypes as $orgType) {
            $stmt->execute([
                ':org_type'       => $orgType,
                ':applies_to_all' => $appliesToAll,
                ':document_name'  => $documentName,
                ':document_key'   => $documentKey,
                ':description'    => $description,
                ':is_required'    => $isRequired,
                ':created_by'     => $createdBy,
            ]);
            $lastId = (int) $this->db->lastInsertId();
        }
        AuditLog::record('verification', 'requirement.create', 'requirement', $lastId, "Added document requirement \"{$documentName}\"", $documentName);
        return $lastId;
    }

    public function deleteRequirement(int $id): void {
        $stmt = $this->db->prepare('SELECT document_name FROM employer_document_requirements WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn() ?: null;

        $this->db->prepare('DELETE FROM employer_document_requirements WHERE id = ?')->execute([$id]);

        AuditLog::record('verification', 'requirement.delete', 'requirement', $id, 'Deleted document requirement' . ($name ? " \"{$name}\"" : ''), $name);
    }

    public function adminUploadDocument(int $employerId, string $documentType, string $filePath, string $fileName, int $fileSize, int $adminId): int {
        $stmt = $this->db->prepare('
            INSERT INTO employer_documents (employer_id, document_type, file_path, file_name, file_size, status, uploaded_by, reviewed_by, reviewed_at)
            VALUES (:employer_id, :document_type, :file_path, :file_name, :file_size, "approved", "admin", :reviewed_by, NOW())
        ');
        $stmt->execute([
            ':employer_id'   => $employerId,
            ':document_type' => $documentType,
            ':file_path'     => $filePath,
            ':file_name'     => $fileName,
            ':file_size'     => $fileSize,
            ':reviewed_by'   => $adminId,
        ]);
        $docId = (int) $this->db->lastInsertId();
        AuditLog::record('verification', 'document.admin_upload', 'employer', $employerId, "Uploaded document \"{$documentType}\" on behalf of employer");
        return $docId;
    }





    public function getPendingJobs(): array {
        $stmt = $this->db->query("
            SELECT jp.*, e.company_name, e.industry
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.status = 'pending'
            ORDER BY jp.created_at ASC
        ");
        return $stmt->fetchAll();
    }

    public function getAllJobs(string $search = '', string $status = ''): array {
        $sql = "
            SELECT jp.*, e.company_name, e.industry
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
        ";
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = "(jp.job_title LIKE ? OR e.company_name LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($status !== '') {
            $conditions[] = "jp.status = ?";
            $params[] = $status;
        }
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY jp.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getJobById(int $id): array|false {
        $stmt = $this->db->prepare("
            SELECT jp.*,
                   e.company_name, e.industry,
                   e.verification_status AS employer_verification_status,
                   e.business_address    AS employer_address,
                   e.contact_person      AS employer_contact_person,
                   e.contact              AS employer_contact
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.id = ? LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getJobSkills(int $jobId): array {
        $stmt = $this->db->prepare('SELECT skill_name FROM job_skills WHERE job_id = ?');
        $stmt->execute([$jobId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function approveJob(int $jobId, int $reviewedBy): void {
        $this->db->prepare("
            UPDATE job_postings SET status = 'active', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?
        ")->execute([$reviewedBy, $jobId]);

        $job = $this->getJobById($jobId);
        $this->notifyEmployerJob($job['employer_id'], 'job_approved', 'Job Posting Approved',
            "Your job posting \"{$job['job_title']}\" is now live.");
        AuditLog::record('job_approval', 'job.approve', 'job', $jobId, 'Approved job posting');
    }

    public function rejectJob(int $jobId, string $remarks, int $reviewedBy): void {
        $this->db->prepare("
            UPDATE job_postings SET status = 'rejected', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?
        ")->execute([$remarks, $reviewedBy, $jobId]);

        $job = $this->getJobById($jobId);
        $this->notifyEmployerJob($job['employer_id'], 'job_rejected', 'Job Posting Rejected', $remarks);
        AuditLog::record('job_approval', 'job.reject', 'job', $jobId, "Rejected job posting. Reason: {$remarks}");
    }

    public function takeDownJob(int $jobId, string $remarks, int $reviewedBy): bool {
        $stmt = $this->db->prepare("
            UPDATE job_postings SET status = 'taken_down', admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW()
            WHERE id = ? AND status = 'active'
        ");
        $ok = $stmt->execute([$remarks, $reviewedBy, $jobId]);

        if ($ok && $stmt->rowCount() > 0) {
            $job = $this->getJobById($jobId);
            $this->notifyEmployerJob($job['employer_id'], 'job_taken_down', 'Job Posting Taken Down',
                "Your job posting \"{$job['job_title']}\" was taken down by PESO. Reason: {$remarks}");
            AuditLog::record('job_approval', 'job.take_down', 'job', $jobId, "Took down job posting. Reason: {$remarks}");
        }

        return $ok;
    }

    private function notifyEmployerJob(int $employerId, string $type, string $title, string $message): void {
        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (:user_id, "employer", :type, :title, :message, :link)
        ')->execute([
            ':user_id' => $employerId,
            ':type'    => $type,
            ':title'   => $title,
            ':message' => $message,
            ':link'    => '/employer/pages/manage-jobs.php',
        ]);
    }




    public function searchJobseekers(string $query): array {
        $stmt = $this->db->prepare("
            SELECT id, fname, lname, email, education_level, experience_years
            FROM jobseekers
            WHERE account_status = 'active' AND (CONCAT(fname, ' ', lname) LIKE ? OR email LIKE ?)
            ORDER BY lname ASC
            LIMIT 20
        ");
        $like = "%{$query}%";
        $stmt->execute([$like, $like]);
        return $stmt->fetchAll();
    }

    public function getActiveJobs(): array {
        $stmt = $this->db->query("
            SELECT jp.*, e.company_name
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.status = 'active' AND jp.application_deadline >= CURDATE()
            ORDER BY jp.created_at DESC
        ");
        return $stmt->fetchAll();
    }

    public function hasApplied(int $jobId, int $jobseekerId): bool {
        $stmt = $this->db->prepare('SELECT id FROM applications WHERE job_id = ? AND jobseeker_id = ? LIMIT 1');
        $stmt->execute([$jobId, $jobseekerId]);
        return (bool) $stmt->fetch();
    }

    public function createReferral(int $jobId, int $jobseekerId): int {
        $stmt = $this->db->prepare("
            INSERT INTO applications (job_id, jobseeker_id, source, status)
            VALUES (:job_id, :jobseeker_id, 'peso_referral', 'referral_pending')
        ");
        $stmt->execute([':job_id' => $jobId, ':jobseeker_id' => $jobseekerId]);
        $applicationId = (int) $this->db->lastInsertId();

        $job = $this->getJobById($jobId);

        // Jobseeker lang muna ang notified — employer notified pag tinanggap na
        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (:user_id, "jobseeker", "application_status", :title, :message, :link)
        ')->execute([
            ':user_id'  => $jobseekerId,
            ':title'    => 'PESO Referral — Action Needed',
            ':message'  => "PESO wants to refer you to \"{$job['job_title']}\" at {$job['company_name']}. Please accept or decline this referral.",
            ':link'     => '/jobseeker/pages/my-applications.php',
        ]);

        AuditLog::record('referrals', 'referral.create', 'referral', $applicationId, 'Referred a jobseeker to a job posting');
        return $applicationId;
    }




    public function getAllJobseekers(string $search = '', string $status = '', string $province = '', string $education = '', array $skills = [], string $dateFrom = '', string $dateTo = ''): array {
        $sql = "
            SELECT DISTINCT j.id, j.fname, j.lname, j.email, j.contact, j.city, j.province,
                   j.education_level, j.experience_years, j.is_verified, j.account_status, j.created_at
            FROM jobseekers j
        ";
        $conditions = [];
        $params = [];
        if (!empty($skills)) {
            $sql .= " INNER JOIN jobseeker_skills sk ON sk.jobseeker_id = j.id";
            $placeholders = implode(',', array_fill(0, count($skills), '?'));
            $conditions[] = "sk.skill_name IN ({$placeholders})";
            foreach ($skills as $skill) {
                $params[] = $skill;
            }
        }
        if ($search !== '') {
            $conditions[] = "(CONCAT(j.fname, ' ', j.lname) LIKE ? OR j.email LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($status !== '') {
            $conditions[] = "j.account_status = ?";
            $params[] = $status;
        }
        if ($province !== '') {
            $conditions[] = "j.province = ?";
            $params[] = $province;
        }
        if ($education !== '') {
            $conditions[] = "j.education_level = ?";
            $params[] = $education;
        }
        if ($dateFrom !== '') {
            $conditions[] = "j.created_at >= ?";
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $conditions[] = "j.created_at <= ?";
            $params[] = $dateTo . ' 23:59:59';
        }
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY j.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDistinctSkills(): array {
        $stmt = $this->db->query('SELECT DISTINCT skill_name FROM jobseeker_skills ORDER BY skill_name ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getJobseekerProfile(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM jobseekers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getJobseekerSkills(int $id): array {
        $stmt = $this->db->prepare('SELECT skill_name FROM jobseeker_skills WHERE jobseeker_id = ?');
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getJobseekerApplications(int $id): array {
        $stmt = $this->db->prepare("
            SELECT a.*, jp.job_title, e.company_name
            FROM applications a
            JOIN job_postings jp ON jp.id = a.job_id
            JOIN employers e ON e.id = jp.employer_id
            WHERE a.jobseeker_id = ?
            ORDER BY a.applied_at DESC
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    public function suspendJobseeker(int $id): void {
        $this->db->prepare("UPDATE jobseekers SET account_status = 'suspended' WHERE id = ?")->execute([$id]);
        AuditLog::record('general', 'jobseeker.suspend', 'jobseeker', $id, 'Suspended jobseeker account');
    }

    public function reactivateJobseeker(int $id): void {
        $this->db->prepare("UPDATE jobseekers SET account_status = 'active' WHERE id = ?")->execute([$id]);
        AuditLog::record('general', 'jobseeker.reactivate', 'jobseeker', $id, 'Reactivated jobseeker account');
    }




     public function getAllEmployers(string $search = '', string $status = '', string $verif = '', string $industry = '', string $dateFrom = '', string $dateTo = ''): array {
        $sql = "SELECT id, company_name, industry, contact_person, contact, email, verification_status, account_status, created_at FROM employers";
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = "(company_name LIKE ? OR email LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }
        if ($status !== '') {
            $conditions[] = "account_status = ?";
            $params[] = $status;
        }
        if ($verif !== '') {
            $conditions[] = "verification_status = ?";
            $params[] = $verif;
        }
        if ($industry !== '') {
            $conditions[] = "industry = ?";
            $params[] = $industry;
        }
        if ($dateFrom !== '') {
            $conditions[] = "created_at >= ?";
            $params[] = $dateFrom . ' 00:00:00';
        }
        if ($dateTo !== '') {
            $conditions[] = "created_at <= ?";
            $params[] = $dateTo . ' 23:59:59';
        }
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDistinctEmployerIndustries(): array {
        $stmt = $this->db->query('SELECT DISTINCT industry FROM employers ORDER BY industry ASC');
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getEmployerJobs(int $employerId): array {
        $stmt = $this->db->prepare('SELECT id, job_title, status, vacancies, created_at FROM job_postings WHERE employer_id = ? ORDER BY created_at DESC');
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function suspendEmployer(int $id): void {
        $this->db->prepare("UPDATE employers SET account_status = 'suspended' WHERE id = ?")->execute([$id]);
        AuditLog::record('general', 'employer.suspend', 'employer', $id, 'Suspended employer account');
    }

    public function reactivateEmployer(int $id): void {
        $this->db->prepare("UPDATE employers SET account_status = 'active' WHERE id = ?")->execute([$id]);
        AuditLog::record('general', 'employer.reactivate', 'employer', $id, 'Reactivated employer account');
    }
    
        public function getAccountLockSeconds(string $userType, int $id): int {
        if (!in_array($userType, ['jobseeker', 'employer'], true)) return 0;
        $table = $userType === 'employer' ? 'employers' : 'jobseekers';
        $stmt = $this->db->prepare("SELECT email FROM $table WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $email = $stmt->fetchColumn();
        if (!$email) return 0;
        return LoginThrottle::emailLockSeconds($email, $userType);
    }

    public function unlockAccount(string $userType, int $id): array {
        if (!in_array($userType, ['jobseeker', 'employer'], true)) {
            return ['success' => false, 'error' => 'Invalid account type.'];
        }
        $table = $userType === 'employer' ? 'employers' : 'jobseekers';
        $stmt = $this->db->prepare("SELECT email FROM $table WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $email = $stmt->fetchColumn();
        if (!$email) return ['success' => false, 'error' => 'Account not found.'];

        if (LoginThrottle::emailLockSeconds($email, $userType) <= 0) {
            return ['success' => false, 'error' => 'This account is not currently locked.'];
        }

        LoginThrottle::unlock($email, $userType);
        AuditLog::record('general', 'auth.unlock', $userType, $id, 'Unlocked ' . $userType . ' account after failed login lockout');
        return ['success' => true];
    }

    public function getAllAdmins(): array {
        $stmt = $this->db->query("
            SELECT a.*, CONCAT(c.fname, ' ', c.lname) AS created_by_name
            FROM admins a
            LEFT JOIN admins c ON c.id = a.created_by
            ORDER BY a.role ASC, a.created_at ASC
        ");
        return $stmt->fetchAll();
    }
    
        public function validateStaffData(array $data): ?string {
        $fname = trim($data['fname'] ?? '');
        $lname = trim($data['lname'] ?? '');
        $email = strtolower(trim($data['email'] ?? ''));
        $pw    = (string) ($data['password'] ?? '');

        if ($fname === '' || $lname === '') return 'First name and last name are required.';
        if (mb_strlen($fname) > 100 || mb_strlen($lname) > 100) return 'Names must not exceed 100 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) return 'Please enter a valid email address.';
        if (!array_key_exists($data['assigned_module'] ?? '', self::MODULE_LABELS)) return 'Please select a valid role.';
        if (strlen($pw) < 8 || !preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
            return 'Password must have uppercase, lowercase, a number, and be at least 8 characters.';
        }
        return null;
    }

    public function updateStaffModule(int $id, string $module): array {
        if (!array_key_exists($module, self::MODULE_LABELS)) {
            return ['success' => false, 'message' => 'Invalid role.'];
        }
        $stmt = $this->db->prepare('SELECT role, assigned_module FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $row['role'] !== 'staff_admin') {
            return ['success' => false, 'message' => 'Staff account not found.'];
        }
        if ($row['assigned_module'] === $module) {
            return ['success' => false, 'message' => 'No changes made.'];
        }

        $this->db->prepare("UPDATE admins SET assigned_module = ? WHERE id = ? AND role = 'staff_admin'")
            ->execute([$module, $id]);

        $old = self::MODULE_LABELS[$row['assigned_module'] ?? ''] ?? 'None';
        AuditLog::record('general', 'staff.update_role', 'admin', $id,
            'Changed staff role from ' . $old . ' to ' . self::MODULE_LABELS[$module]);
        return ['success' => true];
    }

    public function suspendAdmin(int $id): void {
        $this->db->prepare("UPDATE admins SET is_active = 0 WHERE id = ? AND role = 'staff_admin'")->execute([$id]);
        AuditLog::record('general', 'staff.suspend', 'admin', $id, 'Suspended PESO staff account');
    }

    public function reactivateAdmin(int $id): void {
        $this->db->prepare("UPDATE admins SET is_active = 1 WHERE id = ? AND role = 'staff_admin'")->execute([$id]);
        AuditLog::record('general', 'staff.reactivate', 'admin', $id, 'Reactivated PESO staff account');
    }
        public function unlockAdmin(int $id): array {
        $stmt = $this->db->prepare("SELECT email FROM admins WHERE id = ? AND role = 'staff_admin' LIMIT 1");
        $stmt->execute([$id]);
        $email = $stmt->fetchColumn();
        if (!$email) return ['success' => false, 'error' => 'Staff account not found.'];

        if (LoginThrottle::emailLockSeconds($email, 'admin') <= 0) {
            return ['success' => false, 'error' => 'This account is not currently locked.'];
        }

        LoginThrottle::unlock($email, 'admin');
        AuditLog::record('general', 'auth.unlock', 'admin', $id, 'Unlocked PESO staff account after failed login lockout');
        return ['success' => true];
    }
    public function notifyAdmins(string $type, string $title, string $message, ?string $link, string $module): void {
        $stmt = $this->db->prepare("
            SELECT id FROM admins
            WHERE is_active = 1
              AND (role = 'super_admin' OR COALESCE(assigned_module, 'general') = :module)
        ");
        $stmt->execute([':module' => $module]);
        $adminIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $insert = $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (:user_id, "admin", :type, :title, :message, :link)
        ');
        foreach ($adminIds as $id) {
            $insert->execute([
                ':user_id' => $id,
                ':type'    => $type,
                ':title'   => $title,
                ':message' => $message,
                ':link'    => $link,
            ]);
        }
    }

    public function getLmiReportData(string $dateFrom, string $dateTo): array {
        $params = [
            ':date_from' => $dateFrom . ' 00:00:00',
            ':date_to'   => $dateTo   . ' 23:59:59',
        ];

        // Job vacancies posted within period, grouped by industry
        $stmt = $this->db->prepare("
            SELECT e.industry, COUNT(jp.id) AS job_count, SUM(jp.vacancies) AS total_vacancies
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.created_at BETWEEN :date_from AND :date_to
            GROUP BY e.industry
            ORDER BY total_vacancies DESC
        ");
        $stmt->execute($params);
        $vacanciesByIndustry = $stmt->fetchAll();

        // Job vacancies by required education level
        $stmt = $this->db->prepare("
            SELECT education_level, COUNT(*) AS job_count, SUM(vacancies) AS total_vacancies
            FROM job_postings
            WHERE created_at BETWEEN :date_from AND :date_to
            GROUP BY education_level
        ");
        $stmt->execute($params);
        $vacanciesByEducation = $stmt->fetchAll();

        // Top in-demand skills
        $stmt = $this->db->prepare("
            SELECT js.skill_name, COUNT(*) AS demand_count
            FROM job_skills js
            JOIN job_postings jp ON jp.id = js.job_id
            WHERE jp.created_at BETWEEN :date_from AND :date_to
            GROUP BY js.skill_name
            ORDER BY demand_count DESC
            LIMIT 10
        ");
                $stmt->execute($params);
        $topSkills = $stmt->fetchAll();

        // Most in-demand job titles
        $stmt = $this->db->prepare("
            SELECT job_title, COUNT(*) AS job_count, SUM(vacancies) AS total_vacancies
            FROM job_postings
            WHERE created_at BETWEEN :date_from AND :date_to
            GROUP BY job_title
            ORDER BY total_vacancies DESC
            LIMIT 10
        ");
        $stmt->execute($params);
        $topJobTitles = $stmt->fetchAll();

        // Employment type distribution
        $stmt = $this->db->prepare("
            SELECT employment_type, COUNT(*) AS job_count, SUM(vacancies) AS total_vacancies
            FROM job_postings
            WHERE created_at BETWEEN :date_from AND :date_to
            GROUP BY employment_type
        ");
        $stmt->execute($params);
        $employmentTypeDistribution = $stmt->fetchAll();

        // Job postings trend, monthly
        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS job_count, SUM(vacancies) AS total_vacancies
            FROM job_postings
            WHERE created_at BETWEEN :date_from AND :date_to
            GROUP BY month
            ORDER BY month ASC
        ");
        $stmt->execute($params);
        $postingsTrend = $stmt->fetchAll();

        // Jobseekers registered
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM jobseekers WHERE created_at BETWEEN :date_from AND :date_to");
        $stmt->execute($params);
        $jobseekersRegistered = (int) $stmt->fetchColumn();

        // Employers newly accredited (verified) within period
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM employers
            WHERE verification_status = 'verified' AND updated_at BETWEEN :date_from AND :date_to
        ");
        $stmt->execute($params);
        $employersAccredited = (int) $stmt->fetchColumn();

        // Referrals made by PESO staff
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM applications WHERE source = 'peso_referral' AND applied_at BETWEEN :date_from AND :date_to
        ");
        $stmt->execute($params);
        $referralsMade = (int) $stmt->fetchColumn();

        // Placements (hired)
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM applications WHERE status = 'hired' AND updated_at BETWEEN :date_from AND :date_to
        ");
        $stmt->execute($params);
        $placements = (int) $stmt->fetchColumn();

        // Total applications (direct + referral) within period
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM applications WHERE applied_at BETWEEN :date_from AND :date_to");
        $stmt->execute($params);
        $totalApplications = (int) $stmt->fetchColumn();

                return [
            'date_from'              => $dateFrom,
            'date_to'                => $dateTo,
            'jobseekers_registered'  => $jobseekersRegistered,
            'employers_accredited'   => $employersAccredited,
            'referrals_made'         => $referralsMade,
            'placements'             => $placements,
            'total_applications'     => $totalApplications,
            'vacancies_by_industry'  => $vacanciesByIndustry,
            'vacancies_by_education' => $vacanciesByEducation,
            'top_skills'             => $topSkills,
            'top_job_titles'                 => $topJobTitles,
            'employment_type_distribution'   => $employmentTypeDistribution,
            'postings_trend'                 => $postingsTrend,
        ];
    }

    public function getSuggestedJobseekers(int $jobId, array $filters = [], int $limit = 10, int $offset = 0): array {
        $cap    = 2000; // safety limit lang ito; lahat ng eligible ay i-s-score
        $limit  = max(1, min(50, $limit));
        $offset = max(0, $offset);
        $empty  = ['total' => 0, 'capped' => false, 'job_skill_total' => 0, 'items' => []];

        $stmt = $this->db->prepare("SELECT education_level, min_experience_years FROM job_postings WHERE id = ?");
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$job) return $empty;

        $stmt = $this->db->prepare("SELECT DISTINCT skill_id FROM job_skills WHERE job_id = ? AND skill_id IS NOT NULL");
        $stmt->execute([$jobId]);
        $jobSkillIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $empty['job_skill_total'] = count($jobSkillIds);

        // --- Sanitize filters ---
        $eduOrder  = ['High School', 'Vocational', 'College Level', "Bachelor's Degree", "Master's Degree"];
        $minScore  = max(0, min(100, (int) ($filters['min_score'] ?? 0)));
        $minEdu    = in_array($filters['education'] ?? '', $eduOrder, true) ? $filters['education'] : '';
        $minExp    = max(0, (int) ($filters['min_exp'] ?? 0));
        $city      = trim((string) ($filters['city'] ?? ''));
        $province  = trim((string) ($filters['province'] ?? ''));
        $hasResume = !empty($filters['has_resume']);
        $completeOnly = !empty($filters['complete_only']);

        // --- Step 1: SQL prefilter (hard conditions + skill overlap count) ---
        $params = [];
        if ($jobSkillIds) {
            $in = implode(',', array_fill(0, count($jobSkillIds), '?'));
            $skillJoin = "LEFT JOIN (
                              SELECT jobseeker_id, COUNT(DISTINCT skill_id) AS matched
                              FROM jobseeker_skills
                              WHERE skill_id IN ($in)
                              GROUP BY jobseeker_id
                          ) m ON m.jobseeker_id = j.id";
            $matchedCol = 'COALESCE(m.matched, 0)';
            $params = array_merge($params, $jobSkillIds);
        } else {
            $skillJoin  = '';
            $matchedCol = '0';
        }

        $eduField = "FIELD(j.education_level, 'High School','Vocational','College Level','Bachelor''s Degree','Master''s Degree')";

        $sql = "
            SELECT j.id, j.fname, j.lname, j.email, j.education_level, j.experience_years,
                   j.barangay, j.city, j.province,
                   (j.resume_path IS NOT NULL AND j.resume_path <> '') AS has_resume,
                   j.is_profile_complete,
                   $matchedCol AS skills_matched
            FROM jobseekers j
            $skillJoin
            WHERE j.account_status = 'active'
              AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = ? AND a.jobseeker_id = j.id)
        ";
        $params[] = $jobId;

        if ($minEdu !== '') {
            $sql .= " AND $eduField >= " . (array_search($minEdu, $eduOrder, true) + 1);
        }
        if ($minExp > 0) {
            $sql .= " AND j.experience_years >= ?";
            $params[] = $minExp;
        }
        if ($city !== '') {
            $sql .= " AND j.city LIKE ?";
            $params[] = "%{$city}%";
        }
        if ($province !== '') {
            $sql .= " AND j.province LIKE ?";
            $params[] = "%{$province}%";
        }
        if ($hasResume) {
            $sql .= " AND j.resume_path IS NOT NULL AND j.resume_path <> ''";
        }
        if ($completeOnly) {
            $sql .= " AND j.is_profile_complete = 1";
        }
        $sql .= " ORDER BY skills_matched DESC, $eduField DESC, j.experience_years DESC, j.id ASC LIMIT " . ($cap + 1);

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $candidates = $stmt->fetchAll();

        $capped = count($candidates) > $cap;
        if ($capped) $candidates = array_slice($candidates, 0, $cap);
        if (!$candidates) return $empty;

        // --- Step 2: isang query lang para sa skills ng lahat ng candidates ---
        $ids = array_column($candidates, 'id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT jobseeker_id, skill_id FROM jobseeker_skills WHERE jobseeker_id IN ($in) AND skill_id IS NOT NULL");
        $stmt->execute($ids);
        $skillsByJs = [];
        foreach ($stmt->fetchAll() as $r) {
            $skillsByJs[(int) $r['jobseeker_id']][] = (int) $r['skill_id'];
        }

        // --- Step 3: score gamit ang Matching (single source of truth) ---
        $scored = [];
        foreach ($candidates as $js) {
            $score = Matching::calculateScore(
                $skillsByJs[(int) $js['id']] ?? [],
                $jobSkillIds,
                $js['education_level'],
                $job['education_level'],
                (int) $js['experience_years'],
                (int) $job['min_experience_years']
            );
            if ($score < $minScore) continue;

            $js['match_score']    = $score;
            $js['skills_matched'] = (int) $js['skills_matched'];
            $js['has_resume']     = (bool) $js['has_resume'];
            $js['profile_complete'] = (bool) $js['is_profile_complete'];
            $scored[] = $js;
        }

        usort($scored, fn($a, $b) =>
            [$b['match_score'], $b['skills_matched'], (int) $b['experience_years']]
            <=>
            [$a['match_score'], $a['skills_matched'], (int) $a['experience_years']]
        );

        return [
            'total'           => count($scored),
            'capped'          => $capped,
            'job_skill_total' => count($jobSkillIds),
            'items'           => array_slice($scored, $offset, $limit),
        ];
    }

    public function createReferralsBulk(int $jobId, array $jobseekerIds, int $max = 20): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $jobseekerIds))));
        $truncated = count($ids) > $max;
        $ids = array_slice($ids, 0, $max);

        $referred = 0;
        $skipped  = [];
        foreach ($ids as $jsId) {
            $reason = $this->getReferralBlockReason($jobId, $jsId);
            if ($reason === null && $this->hasApplied($jobId, $jsId)) {
                $reason = 'Already has an application for this job.';
            }
            if ($reason !== null) {
                $skipped[] = ['id' => $jsId, 'reason' => $reason];
                continue;
            }
            try {
                $this->createReferral($jobId, $jsId);
                $referred++;
            } catch (Throwable $e) {
                $skipped[] = ['id' => $jsId, 'reason' => 'Could not create referral.'];
            }
        }

        return ['referred' => $referred, 'skipped' => $skipped, 'truncated' => $truncated];
    }

    public function getReferralBlockReason(int $jobId, int $jobseekerId): ?string {
        $stmt = $this->db->prepare("
            SELECT status, (application_deadline < CURDATE()) AS is_expired
            FROM job_postings WHERE id = ? LIMIT 1
        ");
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$job) return 'Job posting not found.';
        if ($job['status'] !== 'active') return 'This job posting is no longer active.';
        if ((int) $job['is_expired'] === 1) return 'The application deadline for this job has already passed.';

        $stmt = $this->db->prepare("SELECT account_status FROM jobseekers WHERE id = ? LIMIT 1");
        $stmt->execute([$jobseekerId]);
        $js = $stmt->fetch();
        if (!$js) return 'Jobseeker not found.';
        if ($js['account_status'] !== 'active') return 'This jobseeker account is not active.';

        return null;
    }

    

    public function getJobseekerDetailForReferral(int $jobId, int $jobseekerId): array|false {
        $stmt = $this->db->prepare("SELECT * FROM jobseekers WHERE id = ? LIMIT 1");
        $stmt->execute([$jobseekerId]);
        $js = $stmt->fetch();
        if (!$js) return false;

        $stmt = $this->db->prepare("
            SELECT jp.job_title, jp.education_level, jp.min_experience_years, jp.work_location, e.company_name
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.id = ? LIMIT 1
        ");
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$job) return false;

        $stmt = $this->db->prepare("SELECT skill_name, skill_id FROM job_skills WHERE job_id = ?");
        $stmt->execute([$jobId]);
        $jobSkills = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT skill_name, skill_id FROM jobseeker_skills WHERE jobseeker_id = ?");
        $stmt->execute([$jobseekerId]);
        $jsSkills = $stmt->fetchAll();

        // Parehong filtering sa getSuggestedJobseekers() para pareho ang score sa list at modal
        $clean = fn(array $rows) => array_values(array_unique(array_map('intval',
            array_filter(array_column($rows, 'skill_id'), fn($v) => $v !== null)
        )));
        $jobSkillIds = $clean($jobSkills);
        $jsSkillIds  = $clean($jsSkills);

        $breakdown = Matching::breakdown(
            $jsSkillIds,
            $jobSkillIds,
            $js['education_level'],
            $job['education_level'],
            (int) $js['experience_years'],
            (int) $job['min_experience_years']
        );

        // Matched/missing: skill_id ang basehan (kapareho ng scoring); name lang kung walang skill_id
        $jsNamesLower = array_map(fn($s) => strtolower(trim($s['skill_name'])), $jsSkills);
        $matchedSkills = [];
        $missingSkills = [];
        foreach ($jobSkills as $skill) {
            $isMatch = $skill['skill_id'] !== null
                ? in_array((int) $skill['skill_id'], $jsSkillIds, true)
                : in_array(strtolower(trim($skill['skill_name'])), $jsNamesLower, true);
            if ($isMatch) $matchedSkills[] = $skill['skill_name'];
            else          $missingSkills[] = $skill['skill_name'];
        }

        // Extra skills ng candidate na wala sa requirements
        $jobNamesLower = array_map(fn($s) => strtolower(trim($s['skill_name'])), $jobSkills);
        $extraSkills = [];
        foreach ($jsSkills as $s) {
            $inJob = ($s['skill_id'] !== null && in_array((int) $s['skill_id'], $jobSkillIds, true))
                  || in_array(strtolower(trim($s['skill_name'])), $jobNamesLower, true);
            if (!$inJob) $extraSkills[] = $s['skill_name'];
        }
        $extraSkills = array_slice($extraSkills, 0, 8);

        // Referral/application status ng jobseeker (para hindi ma-spam / makita kung hired na)
        $stmt = $this->db->prepare("
            SELECT
                SUM(status = 'referral_pending')                          AS pending_referrals,
                SUM(status IN ('pending','under_review','shortlisted','interview')) AS active_applications,
                SUM(status = 'hired')                                     AS hired
            FROM applications WHERE jobseeker_id = ?
        ");
        $stmt->execute([$jobseekerId]);
        $stats = $stmt->fetch() ?: [];

        return [
            'id'               => $js['id'],
            'fname'            => $js['fname'],
            'lname'            => $js['lname'],
            'mname'            => $js['mname'],
            'suffix'           => $js['suffix'],
            'email'            => $js['email'],
            'contact'          => $js['contact'],
            'street'           => $js['street'],
            'barangay'         => $js['barangay'],
            'city'             => $js['city'],
            'province'         => $js['province'],
            'education_level'  => $js['education_level'],
            'experience_years' => $js['experience_years'],
            'resume_path'      => $js['resume_path'],
            'match_score'      => $breakdown['total'],
            'breakdown'        => $breakdown,
            'matched_skills'   => $matchedSkills,
            'missing_skills'   => $missingSkills,
            'extra_skills'     => $extraSkills,
            'job' => [
                'title'                => $job['job_title'],
                'company'              => $job['company_name'],
                'work_location'        => $job['work_location'],
                'education_level'      => $job['education_level'],
                'min_experience_years' => (int) $job['min_experience_years'],
                'skill_total'          => count($jobSkills),
            ],
            'referral_stats' => [
                'pending_referrals'   => (int) ($stats['pending_referrals'] ?? 0),
                'active_applications' => (int) ($stats['active_applications'] ?? 0),
                'hired'               => (int) ($stats['hired'] ?? 0),
            ],
            'already_applied' => $this->hasApplied($jobId, $jobseekerId),
        ];
    }
    
    public function deleteSkill(int $id): array {
        $stmt = $this->db->prepare('SELECT skill_name FROM skills_master WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if ($name === false) {
            return ['success' => false, 'error' => 'Skill not found.'];
        }

        $use = $this->db->prepare('SELECT
            (SELECT COUNT(*) FROM jobseeker_skills WHERE skill_id = ?) +
            (SELECT COUNT(*) FROM job_skills WHERE skill_id = ?)');
        $use->execute([$id, $id]);
        if ((int) $use->fetchColumn() > 0) {
            return ['success' => false, 'error' => 'This skill is in use and cannot be deleted.'];
        }

        try {
            $this->db->prepare('DELETE FROM skills_master WHERE id = ?')->execute([$id]);
        } catch (PDOException $e) {
            return ['success' => false, 'error' => 'This skill is in use and cannot be deleted.'];
        }

        AuditLog::record('general', 'skill.delete', 'skill', $id, "Deleted unused skill \"{$name}\"", $name);
        return ['success' => true];
    }

    public function getSkillsWithUsage(string $search = ''): array {
        $sql = 'SELECT sm.id, sm.skill_name,
                       (SELECT COUNT(*) FROM jobseeker_skills js WHERE js.skill_id = sm.id) AS jobseeker_count,
                       (SELECT COUNT(*) FROM job_skills jk WHERE jk.skill_id = sm.id) AS job_count
                FROM skills_master sm';
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE sm.skill_name LIKE ?';
            $params[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY sm.skill_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createSkill(string $name): array {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '') {
            return ['success' => false, 'error' => 'Skill name is required.'];
        }
        if (mb_strlen($name) > 100) {
            return ['success' => false, 'error' => 'Skill name must not exceed 100 characters.'];
        }

        $dup = $this->db->prepare('SELECT skill_name FROM skills_master WHERE LOWER(skill_name) = LOWER(?)');
        $dup->execute([$name]);
        $existing = $dup->fetchColumn();
        if ($existing !== false) {
            return ['success' => false, 'error' => 'That skill already exists as "' . $existing . '".'];
        }

        $this->db->prepare('INSERT INTO skills_master (skill_name) VALUES (?)')->execute([$name]);
        $newId = (int) $this->db->lastInsertId();
        AuditLog::record('general', 'skill.create', 'skill', $newId, "Added skill \"{$name}\"", $name);
        return ['success' => true, 'id' => $newId];
    }


    public function createAnnouncement(array $data, int $createdBy): int {
        $stmt = $this->db->prepare('
            INSERT INTO announcements (title, message, poster_image, start_date, end_date, created_by)
            VALUES (:title, :message, :poster_image, :start_date, :end_date, :created_by)
        ');
        $stmt->execute([
            ':title'        => trim($data['title']),
            ':message'      => trim($data['message']),
            ':poster_image' => !empty($data['poster_image']) ? $data['poster_image'] : null,
            ':start_date'   => $data['start_date'],
            ':end_date'     => $data['end_date'],
            ':created_by'   => $createdBy,
        ]);
        $newId = (int) $this->db->lastInsertId();
        AuditLog::record('general', 'announcement.create', 'announcement', $newId, 'Created announcement');
        return $newId;
    }

    public function updateAnnouncement(int $id, array $data): bool {
        $stmt = $this->db->prepare('
            UPDATE announcements SET
                title = :title,
                message = :message,
                poster_image = :poster_image,
                start_date = :start_date,
                end_date = :end_date
            WHERE id = :id
        ');
        $ok = $stmt->execute([
            ':title'        => trim($data['title']),
            ':message'      => trim($data['message']),
            ':poster_image' => !empty($data['poster_image']) ? $data['poster_image'] : null,
            ':start_date'   => $data['start_date'],
            ':end_date'     => $data['end_date'],
            ':id'           => $id,
        ]);
        if ($ok) AuditLog::record('general', 'announcement.update', 'announcement', $id, 'Updated announcement');
        return $ok;
    }

    public function closeAnnouncementEarly(int $id): bool {
        // Hindi literal delete — i-set lang end_date to yesterday para ma-treat as "Expired"
        $ok = $this->db->prepare("
            UPDATE announcements SET end_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id = ?
        ")->execute([$id]);
        if ($ok) AuditLog::record('general', 'announcement.close', 'announcement', $id, 'Closed announcement early');
        return $ok;
    }

    public function getAnnouncementById(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM announcements WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getAllAnnouncements(string $search = '', string $status = ''): array {
        $sql = "
            SELECT a.*, CONCAT(ad.fname, ' ', ad.lname) AS created_by_name
            FROM announcements a
            LEFT JOIN admins ad ON ad.id = a.created_by
        ";
        $conditions = [];
        $params = [];
        if ($search !== '') {
            $conditions[] = "a.title LIKE ?";
            $params[] = "%{$search}%";
        }
        if ($status === 'active') {
            $conditions[] = "CURDATE() BETWEEN a.start_date AND a.end_date";
        } elseif ($status === 'upcoming') {
            $conditions[] = "CURDATE() < a.start_date";
        } elseif ($status === 'expired') {
            $conditions[] = "CURDATE() > a.end_date";
        }
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY a.start_date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}