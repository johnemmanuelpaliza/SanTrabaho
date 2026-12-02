<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Matching.php';

class Employer {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM employers WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findByGoogleId(string $googleId): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM employers WHERE google_id = ? LIMIT 1'
        );
        $stmt->execute([$googleId]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO employers
                (company_name, industry, business_address, tin_business_reg, company_website,
                 contact_person, contact_position, contact, contact_email, email, password)
            VALUES
                (:company_name, :industry, :business_address, :tin_business_reg, :company_website,
                 :contact_person, :contact_position, :contact, :contact_email, :email, :password)
        ');
        $stmt->execute([
            ':company_name'     => trim($data['company_name']),
            ':industry'         => trim($data['industry']),
            ':business_address' => trim($data['business_address']),
            ':tin_business_reg' => trim($data['tin_business_reg']),
            ':company_website'  => !empty($data['company_website']) ? trim($data['company_website']) : null,
            ':contact_person'   => trim($data['contact_person']),
            ':contact_position' => trim($data['contact_position']),
            ':contact'          => trim($data['contact']),
            ':contact_email'    => strtolower(trim($data['contact_email'])),
            ':email'            => strtolower(trim($data['email'])),
            ':password'         => password_hash($data['password'], PASSWORD_BCRYPT),
        ]);
        $employerId = (int) $this->db->lastInsertId();

        $this->notifyAdmins(
            'employer_registered',
            'New Employer Registration',
            "\"{$data['company_name']}\" has registered and is awaiting accreditation review.",
            '/admin/pages/employer-verification.php', 'verification'
        );

        return $employerId;
    }

    public function createFromGoogle(array $googleUser): int {
        $stmt = $this->db->prepare('
            INSERT INTO employers
                (company_name, email, google_id)
            VALUES
                (:company_name, :email, :google_id)
        ');
        $stmt->execute([
            ':company_name' => $googleUser['email'], // placeholder — kukumpletuhin sa My Profile
            ':email'        => strtolower(trim($googleUser['email'])),
            ':google_id'    => $googleUser['sub'],
        ]);
        $employerId = (int) $this->db->lastInsertId();

        $this->notifyAdmins(
            'employer_registered',
            'New Employer Registration',
            "A new employer account ({$googleUser['email']}) has registered via Google and is awaiting accreditation review.",
            '/admin/pages/employer-verification.php', 'verification'
        );

        return $employerId;
    }

    public function markAsVerified(int $id): void {
        $this->db->prepare(
            'UPDATE employers SET is_verified = 1 WHERE id = ?'
        )->execute([$id]);
    }

    public function resetPassword(int $id, string $newPassword): void {
        $this->db->prepare(
            'UPDATE employers SET password = ? WHERE id = ?'
        )->execute([password_hash($newPassword, PASSWORD_BCRYPT), $id]);
    }

    public function changePassword(int $employerId, string $currentPassword, string $newPassword): string {
        $stmt = $this->db->prepare('SELECT password FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $row = $stmt->fetch();

        if (!$row || empty($row['password'])) return 'no_password'; // Google OAuth-only account, walang existing password
        if (!password_verify($currentPassword, $row['password'])) return 'wrong_current';

        $hasUpper  = preg_match('/[A-Z]/', $newPassword);
        $hasLower  = preg_match('/[a-z]/', $newPassword);
        $hasNumber = preg_match('/[0-9]/', $newPassword);
        if (strlen($newPassword) < 8 || !$hasUpper || !$hasLower || !$hasNumber) return 'weak';

        $this->db->prepare('UPDATE employers SET password = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $employerId]);
        return 'success';
    }

    public function setInitialPassword(int $employerId, string $newPassword): string {
        $hasUpper  = preg_match('/[A-Z]/', $newPassword);
        $hasLower  = preg_match('/[a-z]/', $newPassword);
        $hasNumber = preg_match('/[0-9]/', $newPassword);
        if (strlen($newPassword) < 8 || !$hasUpper || !$hasLower || !$hasNumber) return 'weak';

        $this->db->prepare('UPDATE employers SET password = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $employerId]);
        return 'success';
    }

    public function updateCompanyInfo(int $employerId, array $data): bool {
        $required = ['company_name','industry','business_address','tin_business_reg','company_website'];
        foreach ($required as $f) {
            if (empty(trim((string)($data[$f] ?? '')))) return false;
        }

        $newValues = [
            'company_name'     => trim($data['company_name']),
            'industry'         => trim($data['industry']),
            'business_address' => trim($data['business_address']),
            'tin_business_reg' => trim($data['tin_business_reg']),
            'company_website'  => trim($data['company_website']),
        ];

        $stmt = $this->db->prepare('SELECT is_verified FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $row = $stmt->fetch();
        $isVerified = $row && (int)$row['is_verified'] === 1;

        if ($isVerified) {
            // Verified na employer — i-stage muna, huwag pang i-overwrite yung live/public data
            $stmt = $this->db->prepare('
                UPDATE employers SET
                    pending_changes = :pending_changes,
                    verification_status = "pending"
                WHERE id = :employer_id
            ');
            $ok = $stmt->execute([
                ':pending_changes' => json_encode($newValues),
                ':employer_id'     => $employerId,
            ]);

            if ($ok) {
                $this->notifyAdmins(
                    'document_submitted',
                    'Company Profile Update',
                    "\"{$newValues['company_name']}\" submitted changes to their company profile for review.",
                    '/admin/pages/employer-verification.php', 'verification'
                );
            }

            return $ok;
        }

        // Hindi pa verified (unang beses pa lang mag-a-apply) — direktang i-update, walang public data na dapat i-protect
        $stmt = $this->db->prepare('
            UPDATE employers SET
                company_name = :company_name,
                industry = :industry,
                business_address = :business_address,
                tin_business_reg = :tin_business_reg,
                company_website = :company_website
            WHERE id = :employer_id
        ');
        return $stmt->execute([
            ':company_name'     => $newValues['company_name'],
            ':industry'         => $newValues['industry'],
            ':business_address' => $newValues['business_address'],
            ':tin_business_reg' => $newValues['tin_business_reg'],
            ':company_website'  => $newValues['company_website'],
            ':employer_id'      => $employerId,
        ]);
    }

        public function submitLogoForReview(int $employerId, string $logoPath): bool {
        // Kung may naka-stage nang pending picture (hindi pa na-review), i-delete muna bago palitan
        $stmt = $this->db->prepare('SELECT pending_logo_path FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $oldPending = $stmt->fetchColumn();
        if ($oldPending) {
            $oldFullPath = __DIR__ . '/../../' . $oldPending;
            if (is_file($oldFullPath)) unlink($oldFullPath);
        }

        $ok = $this->db->prepare('UPDATE employers SET pending_logo_path = ? WHERE id = ?')
            ->execute([$logoPath, $employerId]);

        if ($ok) {
            $stmtCompany = $this->db->prepare('SELECT company_name FROM employers WHERE id = ? LIMIT 1');
            $stmtCompany->execute([$employerId]);
            $companyName = $stmtCompany->fetchColumn() ?: 'An employer';

            $this->notifyAdmins(
                'document_submitted',
                'Company Logo Submitted for Review',
                "\"{$companyName}\" uploaded a new profile picture/logo for PESO review.",
                '/admin/pages/employer-verification.php', 'verification'
            );
        }

        return $ok;
    }

    public function approveLogo(int $employerId): void {
        $stmt = $this->db->prepare('SELECT pending_logo_path FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $pending = $stmt->fetchColumn();
        if (!$pending) return;

        $this->db->prepare('UPDATE employers SET logo_path = ?, pending_logo_path = NULL WHERE id = ?')
            ->execute([$pending, $employerId]);

        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (?, "employer", "logo_review", "Profile Picture Approved",
                    "Your new profile picture has been approved by PESO and is now live.",
                    "/employer/pages/my-profile.php")
        ')->execute([$employerId]);
    }

    public function rejectLogo(int $employerId, string $remarks = ''): void {
        $stmt = $this->db->prepare('SELECT pending_logo_path FROM employers WHERE id = ? LIMIT 1');
        $stmt->execute([$employerId]);
        $pending = $stmt->fetchColumn();
        if (!$pending) return;

        $fullPath = __DIR__ . '/../../' . $pending;
        if (is_file($fullPath)) unlink($fullPath);

        $this->db->prepare('UPDATE employers SET pending_logo_path = NULL WHERE id = ?')->execute([$employerId]);

        $message = 'Your submitted profile picture was not approved by PESO.'
            . ($remarks ? " Reason: {$remarks}" : '')
            . ' Your profile picture has reverted to its previous state.';

        $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (?, "employer", "logo_review", "Profile Picture Rejected", ?, "/employer/pages/my-profile.php")
        ')->execute([$employerId, $message]);
    }

    public function updateContactInfo(int $employerId, array $data): bool {
        $required = ['contact_person','contact_position','contact_email','contact'];
        foreach ($required as $f) {
            if (empty(trim((string)($data[$f] ?? '')))) return false;
        }
        if (!filter_var(trim($data['contact_email']), FILTER_VALIDATE_EMAIL)) return false;
        if (!preg_match('/^09\d{9}$/', trim($data['contact']))) return false;

        $stmt = $this->db->prepare('
            UPDATE employers SET
                contact_person = :contact_person,
                contact_position = :contact_position,
                contact_email = :contact_email,
                contact = :contact
            WHERE id = :employer_id
        ');
        return $stmt->execute([
            ':contact_person'   => trim($data['contact_person']),
            ':contact_position' => trim($data['contact_position']),
            ':contact_email'    => trim($data['contact_email']),
            ':contact'          => trim($data['contact']),
            ':employer_id'      => $employerId,
        ]);
    }



    public function getDashboardStats(int $employerId): array {
        // Active job postings
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM job_postings 
             WHERE employer_id = ? AND status = "active"'
        );
        $stmt->execute([$employerId]);
        $activeJobs = (int) $stmt->fetchColumn();

        // Total applicants
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM applications a
             JOIN job_postings j ON a.job_id = j.id
             WHERE j.employer_id = ?'
        );
        $stmt->execute([$employerId]);
        $totalApplicants = (int) $stmt->fetchColumn();

        // Pending PESO approval
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM job_postings
             WHERE employer_id = ? AND status = "pending"'
        );
        $stmt->execute([$employerId]);
        $pending = (int) $stmt->fetchColumn();

        // Hired this month
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM applications a
             JOIN job_postings j ON a.job_id = j.id
             WHERE j.employer_id = ?
               AND a.status = "hired"
               AND MONTH(a.updated_at) = MONTH(NOW())
               AND YEAR(a.updated_at) = YEAR(NOW())'
        );
        $stmt->execute([$employerId]);
        $hiredThisMonth = (int) $stmt->fetchColumn();

        return [
            'active_jobs'      => $activeJobs,
            'total_applicants' => $totalApplicants,
            'pending'          => $pending,
            'hired_this_month' => $hiredThisMonth,
        ];
    }

    public function getApplicantsLast7Days(int $employerId): array {
        $stmt = $this->db->prepare(
            'SELECT DATE(a.applied_at) as date, COUNT(*) as count
             FROM applications a
             JOIN job_postings j ON a.job_id = j.id
             WHERE j.employer_id = ?
               AND a.applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
             GROUP BY DATE(a.applied_at)
             ORDER BY DATE(a.applied_at) ASC'
        );
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function getApplicationsByJob(int $employerId): array {
        $stmt = $this->db->prepare(
            'SELECT j.job_title, COUNT(a.id) as count
             FROM job_postings j
             LEFT JOIN applications a ON a.job_id = j.id
             WHERE j.employer_id = ? AND j.status = "active"
             GROUP BY j.id, j.job_title
             ORDER BY count DESC
             LIMIT 5'
        );
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function getRecentApplications(int $employerId, int $limit = 5): array {
    $stmt = $this->db->prepare(
        'SELECT 
           a.id, a.status, a.applied_at,
           j.job_title,
           js.fname, js.lname, js.email
         FROM applications a
         JOIN job_postings j  ON a.job_id       = j.id
         JOIN jobseekers  js  ON a.jobseeker_id = js.id
         WHERE j.employer_id = :eid
         ORDER BY a.applied_at DESC
         LIMIT :lim'
    );
    $stmt->bindValue(':eid', $employerId, PDO::PARAM_INT);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}


    public function getDocuments(int $employerId): array {
        $stmt = $this->db->prepare(
            'SELECT * FROM employer_documents 
             WHERE employer_id = ? 
             ORDER BY uploaded_at DESC'
        );
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function saveDocument(int $employerId, string $docType, string $filePath, string $fileName, int $fileSize): int {
        // Check if may existing na — update instead of insert
        $stmt = $this->db->prepare(
            'SELECT id FROM employer_documents 
             WHERE employer_id = ? AND document_type = ?'
        );
        $stmt->execute([$employerId, $docType]);
        $existing = $stmt->fetch();

        $stmtCompany = $this->db->prepare('SELECT company_name FROM employers WHERE id = ? LIMIT 1');
        $stmtCompany->execute([$employerId]);
        $companyName = $stmtCompany->fetchColumn() ?: 'An employer';

        $this->db->prepare(
            "UPDATE employers
             SET verification_status = 'pending', verification_remarks = NULL
             WHERE id = ? AND verification_status = 'rejected'"
        )->execute([$employerId]);

        if ($existing) {
            $this->db->prepare(
                'UPDATE employer_documents 
                 SET file_path = ?, file_name = ?, file_size = ?, 
                     status = "pending", uploaded_at = NOW()
                 WHERE id = ?'
            )->execute([$filePath, $fileName, $fileSize, $existing['id']]);

            $this->notifyAdmins(
                'document_submitted',
                'Document Resubmitted',
                "\"{$companyName}\" resubmitted the \"{$docType}\" document for review.",
                '/admin/pages/employer-verification.php', 'verification'
            );

            return $existing['id'];
        }

        $this->db->prepare(
            'INSERT INTO employer_documents 
                (employer_id, document_type, file_path, file_name, file_size)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$employerId, $docType, $filePath, $fileName, $fileSize]);
        $docId = (int) $this->db->lastInsertId();

        $this->notifyAdmins(
            'document_submitted',
            'Document Submitted',
            "\"{$companyName}\" submitted the \"{$docType}\" document for review.",
            '/admin/pages/employer-verification.php', 'verification'
        );

        return $docId;
    }

    public function getVerificationStatus(int $employerId): string {
        $stmt = $this->db->prepare(
            'SELECT verification_status FROM employers WHERE id = ? LIMIT 1'
        );
                $stmt->execute([$employerId]);
        return $stmt->fetchColumn() ?: 'pending';
    }

    public function requestReReview(int $employerId): bool {
        $stmt = $this->db->prepare(
            "UPDATE employers
             SET verification_status = 'pending', verification_remarks = NULL
             WHERE id = ? AND verification_status = 'rejected'"
        );
        $stmt->execute([$employerId]);

        if ($stmt->rowCount() === 0) return false;

        $stmtCompany = $this->db->prepare('SELECT company_name FROM employers WHERE id = ? LIMIT 1');
        $stmtCompany->execute([$employerId]);
        $companyName = $stmtCompany->fetchColumn() ?: 'An employer';

        $this->notifyAdmins(
            'document_submitted',
            'Re-review Requested',
            "\"{$companyName}\" requested a re-review of their account verification.",
            '/admin/pages/employer-verification.php', 'verification'
        );

        return true;
    }

    public function isProfileComplete(int $employerId): bool {
        $stmt = $this->db->prepare(
            'SELECT industry, business_address, contact_person, contact FROM employers WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$employerId]);
        $row = $stmt->fetch();
        if (!$row) return false;
        foreach ($row as $val) {
            if (empty(trim((string)$val))) return false;
        }
        return true;
    }

    public function deleteDocument(int $employerId, string $docType): void {
        $stmt = $this->db->prepare(
            'SELECT file_path FROM employer_documents 
             WHERE employer_id = ? AND document_type = ? LIMIT 1'
        );
        $stmt->execute([$employerId, $docType]);
        $doc = $stmt->fetch();

        if ($doc) {
            $fullPath = __DIR__ . '/../../' . $doc['file_path'];
            if (file_exists($fullPath)) unlink($fullPath);
            $this->db->prepare(
                'DELETE FROM employer_documents WHERE employer_id = ? AND document_type = ?'
            )->execute([$employerId, $docType]);
        }
    }

    public function getRequirementsForIndustry(string $industry): array {
        $stmt = $this->db->prepare('SELECT * FROM employer_document_requirements WHERE org_type = ? ORDER BY is_required DESC, document_name ASC');
        $stmt->execute([$industry]);
        return $stmt->fetchAll();
    }

    public function createJobPosting(int $employerId, array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO job_postings (
                employer_id, job_title, job_description, qualifications,
                education_level, min_experience_years,
                salary_min, salary_max, vacancies, employment_type,
                work_location, application_deadline, poster_image, status
            ) VALUES (
                :employer_id, :job_title, :job_description, :qualifications,
                :education_level, :min_experience_years,
                :salary_min, :salary_max, :vacancies, :employment_type,
                :work_location, :application_deadline, :poster_image, :status
            )
        ');
        $stmt->execute([
            ':employer_id'           => $employerId,
            ':job_title'             => trim($data['job_title']),
            ':job_description'       => trim($data['job_description']),
            ':qualifications'        => trim($data['qualifications']),
            ':education_level'       => $data['education_level'],
            ':min_experience_years'  => (int)$data['min_experience_years'],
            ':salary_min'            => !empty($data['salary_min']) ? (float)$data['salary_min'] : null,
            ':salary_max'            => !empty($data['salary_max']) ? (float)$data['salary_max'] : null,
            ':vacancies'             => (int)$data['vacancies'],
            ':employment_type'       => $data['employment_type'],
            ':work_location'         => trim($data['work_location']),
            ':application_deadline'  => $data['application_deadline'],
            ':poster_image'          => !empty($data['poster_image']) ? $data['poster_image'] : null,
            ':status'                => in_array($data['status'], ['draft','pending']) ? $data['status'] : 'pending',
        ]);
        $jobId = (int) $this->db->lastInsertId();

                if (!empty($data['skills']) && is_array($data['skills'])) {
            $skillStmt = $this->db->prepare('
                INSERT INTO job_skills (job_id, skill_id, skill_name)
                SELECT ?, id, skill_name FROM skills_master WHERE id = ?
            ');
            foreach ($data['skills'] as $skillId) {
                $skillStmt->execute([$jobId, (int) $skillId]);
            }
        }

        if ($data['status'] !== 'draft') {
            $stmtCompany = $this->db->prepare('SELECT company_name FROM employers WHERE id = ? LIMIT 1');
            $stmtCompany->execute([$employerId]);
            $companyName = $stmtCompany->fetchColumn() ?: 'An employer';

            $this->notifyAdmins(
                'document_submitted',
                'New Job Posting Pending Approval',
                "\"{$companyName}\" submitted a job posting (\"{$data['job_title']}\") for PESO approval.",
                '/admin/pages/job-approval.php', 'job_approval'
            );
        }

        return $jobId;
    }

    public function getMasterSkills(): array {
        return $this->db->query('SELECT id, skill_name FROM skills_master ORDER BY skill_name ASC')->fetchAll();
    }

    public function expireOverdueJobs(int $employerId): void {
        $this->db->prepare('
            UPDATE job_postings SET status = "expired"
            WHERE employer_id = ? AND status IN ("pending","active") AND application_deadline < CURDATE()
        ')->execute([$employerId]);
    }

    public function getJobsByEmployer(int $employerId): array {
        $stmt = $this->db->prepare('
            SELECT j.*, COUNT(a.id) as applicant_count
            FROM job_postings j
            LEFT JOIN applications a ON a.job_id = j.id
            WHERE j.employer_id = ?
            GROUP BY j.id
            ORDER BY j.created_at DESC
        ');
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function getJobById(int $employerId, int $jobId): array|false {
        $stmt = $this->db->prepare('
            SELECT * FROM job_postings WHERE id = ? AND employer_id = ? LIMIT 1
        ');
        $stmt->execute([$jobId, $employerId]);
        return $stmt->fetch();
    }

    public function updateJobPosting(int $employerId, int $jobId, array $data): bool {
        $stmt = $this->db->prepare('
            UPDATE job_postings SET
                job_title = :job_title,
                job_description = :job_description,
                education_level = :education_level,
                min_experience_years = :min_experience_years,
                salary_min = :salary_min,
                salary_max = :salary_max,
                vacancies = :vacancies,
                employment_type = :employment_type,
                application_deadline = :application_deadline,
                status = CASE WHEN status = "draft" THEN "draft" ELSE "pending" END
            WHERE id = :job_id AND employer_id = :employer_id
        ');

        foreach (['job_title','job_description','employment_type','vacancies','application_deadline'] as $f) {
            if (empty(trim((string)($data[$f] ?? '')))) return false;
        }

        $salaryMinRaw = trim((string)($data['salary_min'] ?? ''));
        $salaryMaxRaw = trim((string)($data['salary_max'] ?? ''));

        if (($salaryMinRaw === '') !== ($salaryMaxRaw === '')) return false; // both-or-neither
        if ($salaryMinRaw !== '' && (float)$salaryMinRaw < 0) return false;
        if ($salaryMaxRaw !== '' && (float)$salaryMaxRaw < 0) return false;
        if ($salaryMinRaw !== '' && $salaryMaxRaw !== '' && (float)$salaryMaxRaw < (float)$salaryMinRaw) return false;
        if ((int)$data['vacancies'] < 1) return false;
        if (strtotime($data['application_deadline']) <= strtotime('today')) return false;

                $ok = $stmt->execute([
            ':job_title'            => trim($data['job_title']),
            ':job_description'      => trim($data['job_description']),
            ':education_level'      => $data['education_level'],
            ':min_experience_years' => (int)$data['min_experience_years'],
            ':salary_min'           => $salaryMinRaw !== '' ? (float)$salaryMinRaw : null,
            ':salary_max'           => $salaryMaxRaw !== '' ? (float)$salaryMaxRaw : null,
            ':vacancies'            => (int)$data['vacancies'],
            ':employment_type'      => $data['employment_type'],
            ':application_deadline' => $data['application_deadline'],
            ':job_id'               => $jobId,
            ':employer_id'          => $employerId,
        ]);

        if ($ok) {
            $stmtCheck = $this->db->prepare('SELECT status FROM job_postings WHERE id = ?');
            $stmtCheck->execute([$jobId]);
            if ($stmtCheck->fetchColumn() === 'pending') {
                $stmtCompany = $this->db->prepare('SELECT company_name FROM employers WHERE id = ? LIMIT 1');
                $stmtCompany->execute([$employerId]);
                $companyName = $stmtCompany->fetchColumn() ?: 'An employer';

                $this->notifyAdmins(
                    'document_submitted',
                    'Job Posting Edited — Needs Re-approval',
                    "\"{$companyName}\" edited the job posting \"{$data['job_title']}\" and it now requires PESO re-approval.",
                    '/admin/pages/job-approval.php', 'job_approval'
                );
            }
        }

        return $ok;
    }

    public function closeJobPosting(int $employerId, int $jobId): bool {
        $stmt = $this->db->prepare('
            UPDATE job_postings SET status = "closed"
            WHERE id = ? AND employer_id = ? AND status = "active"
        ');
        return $stmt->execute([$jobId, $employerId]);
    }

    public function submitDraftJob(int $employerId, int $jobId): bool {
        $stmt = $this->db->prepare('
            UPDATE job_postings SET status = "pending"
            WHERE id = ? AND employer_id = ? AND status = "draft"
        ');
        return $stmt->execute([$jobId, $employerId]);
    }

        public function getApplicantsByEmployer(int $employerId, ?int $jobId = null): array {
        $sql = '
            SELECT 
                a.id, a.status, a.source, a.match_score, a.applied_at,
                a.interview_at, a.interview_location,
                COALESCE(a.resume_path, js.resume_path) AS resume_path,
                j.id as job_id, j.job_title,
                j.education_level AS job_edu, j.min_experience_years, j.status AS job_status,
                js.id as jobseeker_id, js.fname, js.lname, js.email, js.contact,
                js.education_level AS js_edu, js.experience_years
            FROM applications a
            JOIN job_postings j  ON a.job_id       = j.id
            JOIN jobseekers  js  ON a.jobseeker_id = js.id
            WHERE j.employer_id = ?
              AND a.status NOT IN ("referral_pending", "declined")
        ';

        $params = [$employerId];

        if ($jobId) {
            $sql .= ' AND j.id = ?';
            $params[] = $jobId;
        }

        $sql .= ' ORDER BY a.applied_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        if (!$rows) return [];

        // Skills ng lahat ng jobs at jobseekers sa listahan (2 queries lang)
        $jobIds = array_values(array_unique(array_map('intval', array_column($rows, 'job_id'))));
        $jsIds  = array_values(array_unique(array_map('intval', array_column($rows, 'jobseeker_id'))));

        $jobSkills = [];
        $in = implode(',', array_fill(0, count($jobIds), '?'));
        $s = $this->db->prepare("SELECT job_id, skill_id FROM job_skills WHERE job_id IN ($in) AND skill_id IS NOT NULL");
        $s->execute($jobIds);
        foreach ($s->fetchAll() as $r) {
            $jobSkills[(int) $r['job_id']][] = (int) $r['skill_id'];
        }

        $jsSkills = [];
        $in = implode(',', array_fill(0, count($jsIds), '?'));
        $s = $this->db->prepare("SELECT jobseeker_id, skill_id FROM jobseeker_skills WHERE jobseeker_id IN ($in) AND skill_id IS NOT NULL");
        $s->execute($jsIds);
        foreach ($s->fetchAll() as $r) {
            $jsSkills[(int) $r['jobseeker_id']][] = (int) $r['skill_id'];
        }

        // Live score ang gagamitin; yung naka-store ay "score when applied" na lang
        foreach ($rows as &$r) {
            $r['stored_score'] = $r['match_score'] !== null ? (int) $r['match_score'] : null;
            $r['match_score']  = Matching::calculateScore(
                array_values(array_unique($jsSkills[(int) $r['jobseeker_id']] ?? [])),
                array_values(array_unique($jobSkills[(int) $r['job_id']] ?? [])),
                $r['js_edu'],
                $r['job_edu'],
                (int) $r['experience_years'],
                (int) $r['min_experience_years']
            );
        }
        unset($r);

        // Pinakamataas na score muna; pag tabla, pinakabagong apply
        usort($rows, fn($a, $b) =>
            [$b['match_score'], $b['applied_at']] <=> [$a['match_score'], $a['applied_at']]
        );

        return $rows;    }

    public function getApplicantResume(int $employerId, int $applicationId): array|false {
        $stmt = $this->db->prepare('
            SELECT js.fname, js.lname, js.resume_path
            FROM applications a
            JOIN job_postings j ON a.job_id = j.id
            JOIN jobseekers js  ON a.jobseeker_id = js.id
            WHERE a.id = ? AND j.employer_id = ?
            LIMIT 1
        ');
        $stmt->execute([$applicationId, $employerId]);
        $row = $stmt->fetch();
        if (!$row) return false;
        return ['fullname' => $row['fname'] . ' ' . $row['lname'], 'resume_path' => $row['resume_path']];
    }

    public function updateApplicationStatus(int $employerId, int $applicationId, string $status, string $reason, array $interview = [], array $rejectionReasons = []): array {
        // Step-by-step lang. Rejected pwede anytime bago hired. Hired -> shortlisted = Cancel Hire (may reason).
        $transitions = [
            'pending'      => ['under_review', 'rejected'],
            'under_review' => ['shortlisted', 'rejected'],
            'shortlisted'  => ['interview', 'rejected'],
            'interview'    => ['interview', 'hired', 'rejected'], // interview -> interview = reschedule
            'hired'        => ['shortlisted'],                    // Cancel Hire lang
            'rejected'     => [],
        ];

        $stmt = $this->db->prepare('
            SELECT a.status, a.jobseeker_id, a.job_id, j.vacancies, j.status AS job_status, j.job_title, e.company_name,
                   e.contact_person, e.contact, js.fname, js.email AS js_email
            FROM applications a
            JOIN job_postings j ON a.job_id = j.id
            JOIN employers e ON e.id = j.employer_id
            JOIN jobseekers js ON js.id = a.jobseeker_id
            WHERE a.id = ? AND j.employer_id = ? LIMIT 1
        ');
        $stmt->execute([$applicationId, $employerId]);
        $row = $stmt->fetch();
        if (!$row) return ['success' => false, 'error' => 'not_found'];

        $current = $row['status'];
        if (!in_array($status, $transitions[$current] ?? [], true)) {
            return ['success' => false, 'error' => 'invalid_transition'];
        }
        if ($current !== 'hired' && $row['job_status'] !== 'active') {
            return ['success' => false, 'error' => 'job_closed'];
        }
        if ($current === 'hired' && $reason === '') {
            return ['success' => false, 'error' => 'reason_required'];
        }
        $rejectionJson = null;
        if ($status === 'rejected') {
            $allowed = ['skills', 'experience', 'education', 'interview', 'incomplete', 'other_candidate', 'other'];
            $rejectionReasons = array_values(array_intersect($allowed, array_map('strval', $rejectionReasons)));
            if (empty($rejectionReasons)) {
                return ['success' => false, 'error' => 'reasons_required'];
            }
            if (in_array('other', $rejectionReasons, true) && trim($reason) === '') {
                return ['success' => false, 'error' => 'notes_required'];
            }
            $md = $this->getApplicantMatchDetail($employerId, $applicationId);
            $rejectionJson = json_encode([
                'reasons' => $rejectionReasons,
                'gaps'    => [
                    'missing_skills' => $md ? $md['missing_skills'] : [],
                    'education'      => ($md && !$md['breakdown']['meets_education'])
                                        ? ['required' => $md['job_edu'], 'current' => $md['edu']] : null,
                    'experience'     => ($md && !$md['breakdown']['meets_experience'])
                                        ? ['required' => $md['job_min_exp'], 'current' => $md['exp']] : null,
                ],
            ]);
        }

        $interviewAt = $interviewLoc = $interviewNotes = null;
        if ($status === 'interview') {
            $at          = trim((string) ($interview['at'] ?? ''));
            $interviewLoc = trim((string) ($interview['location'] ?? ''));
            $notesRaw    = trim((string) ($interview['notes'] ?? ''));
            $ts          = strtotime($at);
            if ($at === '' || $interviewLoc === '') return ['success' => false, 'error' => 'interview_details_required'];
            if (!$ts || $ts <= time())              return ['success' => false, 'error' => 'interview_date_invalid'];
            $interviewAt    = date('Y-m-d H:i:s', $ts);
            $interviewNotes = $notesRaw !== '' ? $notesRaw : null;
        }

        $this->db->beginTransaction();
        try {
            if ($status === 'interview') {
                $this->db->prepare('
                    UPDATE applications
                    SET status = ?, status_reason = ?, interview_at = ?, interview_location = ?, interview_notes = ?, updated_at = NOW()
                    WHERE id = ?
                ')->execute([$status, $reason ?: null, $interviewAt, $interviewLoc, $interviewNotes, $applicationId]);
            } else {
                $this->db->prepare('
                    UPDATE applications SET status = ?, status_reason = ?, rejection_reasons = ?, updated_at = NOW() WHERE id = ?
                ')->execute([$status, $reason ?: null, $rejectionJson, $applicationId]);
            }

            $this->db->prepare('
                INSERT INTO application_status_history (application_id, old_status, new_status, changed_by, changed_by_role, remarks)
                VALUES (?, ?, ?, ?, "employer", ?)
            ')->execute([$applicationId, $current, $status, $employerId, $reason ?: null]);
            
            $autoClosed = false;
            if ($status === 'hired' || $current === 'hired') {
                $c = $this->db->prepare('SELECT COUNT(*) FROM applications WHERE job_id = ? AND status = "hired"');
                $c->execute([$row['job_id']]);
                $hiredCount = (int) $c->fetchColumn();

                if ($status === 'hired' && $hiredCount >= (int) $row['vacancies']) {
                    $this->db->prepare('UPDATE job_postings SET status = "closed" WHERE id = ? AND status = "active"')
                        ->execute([$row['job_id']]);
                    $autoClosed = true;
                } elseif ($current === 'hired' && $hiredCount < (int) $row['vacancies']) {
                    $this->db->prepare('UPDATE job_postings SET status = "active" WHERE id = ? AND status = "closed" AND application_deadline >= CURDATE()')
                        ->execute([$row['job_id']]);
                }
            }

            $labels = [
                'under_review' => 'is under review',
                'shortlisted'  => 'has been shortlisted',
                'interview'    => 'has been moved to Interview',
                'hired'        => 'has been marked as Hired',
                'rejected'     => 'was not selected',
            ];
            $titles = [
                'under_review' => 'Application Under Review',
                'shortlisted'  => 'You\'ve Been Shortlisted',
                'interview'    => 'Interview Scheduled',
                'hired'        => 'Congratulations, You\'re Hired!',
                'rejected'     => 'Application Update',
            ];

            $message = "Your application for \"{$row['job_title']}\" {$labels[$status]}.";
            if ($status === 'interview') {
                $message .= ' Schedule: ' . date('M j, Y g:i A', strtotime($interviewAt)) . " at {$interviewLoc}.";
            }
            if ($status === 'rejected' && !empty($rejectionReasons)) {
                $rl = ['skills' => 'Skills not fully met', 'experience' => 'Insufficient work experience',
                       'education' => 'Education requirement not met', 'interview' => 'Interview performance',
                       'incomplete' => 'Incomplete application/resume', 'other_candidate' => 'Another candidate was more suitable',
                       'other' => 'Other'];
                $message .= ' Reasons: ' . implode('; ', array_map(fn($k) => $rl[$k], $rejectionReasons)) . '.';
            }
            if ($reason) $message .= " Note: $reason";

            $this->db->prepare('
                INSERT INTO notifications (user_id, user_type, type, title, message, link, is_read, created_at)
                VALUES (?, "jobseeker", "application_status", ?, ?, ?, 0, NOW())
            ')->execute([$row['jobseeker_id'], $titles[$status], $message, '/jobseeker/pages/my-applications.php']);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => 'db_error'];
        }

        // Ginagamit ng email brick (susunod)
        return [
            'success'         => true,
            'old_status'      => $current,
            'status'          => $status,
            'jobseeker_id'    => (int) $row['jobseeker_id'],
            'job_title'       => $row['job_title'],
            'company_name'    => $row['company_name'],
            'interview_at'    => $interviewAt,
            'interview_loc'   => $interviewLoc,
            'interview_notes' => $interviewNotes,
            'reason'          => $reason,
            'rejection_reasons' => $rejectionReasons,
            'jobseeker_name'  => $row['fname'],
            'jobseeker_email' => $row['js_email'],
            'contact_person'  => $row['contact_person'],
            'contact'         => $row['contact'],
        ];
    }

    public function getApplicantMatchDetail(int $employerId, int $applicationId): array|false {
        $stmt = $this->db->prepare('
            SELECT a.match_score, a.job_id, a.jobseeker_id,
                   j.job_title, j.education_level AS job_edu, j.min_experience_years,
                   js.fname, js.lname, js.education_level, js.experience_years
            FROM applications a
            JOIN job_postings j ON j.id = a.job_id
            JOIN jobseekers js  ON js.id = a.jobseeker_id
            WHERE a.id = ? AND j.employer_id = ? LIMIT 1
        ');
        $stmt->execute([$applicationId, $employerId]);
        $r = $stmt->fetch();
        if (!$r) return false;

        $stmt = $this->db->prepare('SELECT skill_id, skill_name FROM job_skills WHERE job_id = ?');
        $stmt->execute([$r['job_id']]);
        $jobSkills = $stmt->fetchAll();

        $stmt = $this->db->prepare('SELECT skill_id, skill_name FROM jobseeker_skills WHERE jobseeker_id = ?');
        $stmt->execute([$r['jobseeker_id']]);
        $jsSkills = $stmt->fetchAll();

        $ids = fn(array $rows) => array_values(array_unique(array_map('intval',
            array_filter(array_column($rows, 'skill_id'), fn($v) => $v !== null))));
        $jobIds = $ids($jobSkills);
        $jsIds  = $ids($jsSkills);

        $bd = Matching::breakdown(
            $jsIds, $jobIds,
            $r['education_level'], $r['job_edu'],
            (int) $r['experience_years'], (int) $r['min_experience_years']
        );

        $matched = $missing = $extra = [];
        foreach ($jobSkills as $s) {
            if ($s['skill_id'] === null) continue;
            if (in_array((int) $s['skill_id'], $jsIds, true)) $matched[] = $s['skill_name'];
            else $missing[] = $s['skill_name'];
        }
        foreach ($jsSkills as $s) {
            if ($s['skill_id'] === null || !in_array((int) $s['skill_id'], $jobIds, true)) $extra[] = $s['skill_name'];
        }

        return [
            'name'           => $r['fname'] . ' ' . $r['lname'],
            'job_title'      => $r['job_title'],
            'stored_score'   => $r['match_score'] !== null ? (int) $r['match_score'] : null,
            'breakdown'      => $bd,
            'job_edu'        => $r['job_edu'],
            'job_min_exp'    => (int) $r['min_experience_years'],
            'job_skill_total'=> count($jobIds),
            'edu'            => $r['education_level'],
            'exp'            => (int) $r['experience_years'],
            'matched_skills' => $matched,
            'missing_skills' => $missing,
            'extra_skills'   => array_slice($extra, 0, 8),
        ];
    }

    public function getJobTitlesForFilter(int $employerId): array {
        $stmt = $this->db->prepare('
            SELECT id, job_title FROM job_postings 
            WHERE employer_id = ? AND status IN ("active","closed")
            ORDER BY job_title ASC
        ');
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function getNotifications(int $employerId): array {
        $stmt = $this->db->prepare('
            SELECT * FROM notifications
            WHERE user_id = ? AND user_type = "employer"
            ORDER BY created_at DESC
        ');
        $stmt->execute([$employerId]);
        return $stmt->fetchAll();
    }

    public function markNotificationRead(int $employerId, int $notifId): bool {
        $stmt = $this->db->prepare('
            UPDATE notifications SET is_read = 1
            WHERE id = ? AND user_id = ? AND user_type = "employer"
        ');
        return $stmt->execute([$notifId, $employerId]);
    }

        public function markAllNotificationsRead(int $employerId): bool {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE user_id = ? AND user_type = 'employer' AND is_read = 0"
        );
        return $stmt->execute([$employerId]);
    }

    private function notifyAdmins(string $type, string $title, string $message, ?string $link, string $module): void {
        $stmt = $this->db->prepare("
            SELECT id FROM admins
            WHERE is_active = 1
              AND (role = 'super_admin' OR COALESCE(assigned_module, 'general') = :module)
        ");
        $stmt->execute([':module' => $module]);
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $insert = $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (:user_id, "admin", :type, :title, :message, :link)
        ');
        foreach ($admins as $adminId) {
            $insert->execute([
                ':user_id' => $adminId,
                ':type'    => $type,
                ':title'   => $title,
                ':message' => $message,
                ':link'    => $link,
            ]);
        }
    }
}