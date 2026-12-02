<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Matching.php';

class Jobseeker {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM jobseekers WHERE email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findById(int $id): array|false {
        $stmt = $this->db->prepare(
            'SELECT * FROM jobseekers WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getSkills(int $jobseekerId): array {
        $stmt = $this->db->prepare(
            'SELECT id, skill_id, skill_name FROM jobseeker_skills WHERE jobseeker_id = ? ORDER BY skill_name ASC'
        );
        $stmt->execute([$jobseekerId]);
        return $stmt->fetchAll();
    }

    public function addSkill(int $jobseekerId, int $skillId): int {
        // Reject kung mayroon nang skill na to sa jobseeker (avoid duplicates)
        $check = $this->db->prepare('SELECT id FROM jobseeker_skills WHERE jobseeker_id = ? AND skill_id = ?');
        $check->execute([$jobseekerId, $skillId]);
        if ($check->fetch()) return 0;

        $name = $this->db->prepare('SELECT skill_name FROM skills_master WHERE id = ?');
        $name->execute([$skillId]);
        $skillName = $name->fetchColumn();
        if (!$skillName) return 0; // invalid skill_id, hindi galing sa master list

        $stmt = $this->db->prepare(
            'INSERT INTO jobseeker_skills (jobseeker_id, skill_id, skill_name) VALUES (?, ?, ?)'
        );
        $stmt->execute([$jobseekerId, $skillId, $skillName]);
        return (int) $this->db->lastInsertId();
    }

    public function removeSkill(int $skillId, int $jobseekerId): bool {
        $stmt = $this->db->prepare(
            'DELETE FROM jobseeker_skills WHERE id = ? AND jobseeker_id = ?'
        );
        return $stmt->execute([$skillId, $jobseekerId]);
    }

    public function getMasterSkills(): array {
        return $this->db->query('SELECT id, skill_name FROM skills_master ORDER BY skill_name ASC')->fetchAll();
    }

    public function saveResume(int $jobseekerId, string $resumePath): bool {
        return $this->db->prepare(
            'UPDATE jobseekers SET resume_path = ? WHERE id = ?'
        )->execute([$resumePath, $jobseekerId]);
    }

    public function updatePersonalInfo(int $jobseekerId, array $data): bool {
        $stmt = $this->db->prepare('
            UPDATE jobseekers SET
                fname = :fname, lname = :lname, mname = :mname, suffix = :suffix,
                street = :street, province = :province, city = :city, contact = :contact
            WHERE id = :id
        ');
        return $stmt->execute([
            ':fname'    => trim($data['fname']),
            ':lname'    => trim($data['lname']),
            ':mname'    => !empty(trim($data['mname'] ?? '')) ? trim($data['mname']) : null,
            ':suffix'   => !empty(trim($data['suffix'] ?? '')) ? trim($data['suffix']) : null,
            ':street'   => !empty(trim($data['street'] ?? '')) ? trim($data['street']) : null,
            ':province' => trim($data['province']),
            ':city'     => trim($data['city']),
            ':contact'  => trim($data['contact']),
            ':id'       => $jobseekerId,
        ]);
    }

    public function create(array $data): int {
        $stmt = $this->db->prepare('
            INSERT INTO jobseekers
                (fname, lname, mname, suffix, bdate, gender,
                 street, barangay, city, province, contact, email, password)
            VALUES
                (:fname, :lname, :mname, :suffix, :bdate, :gender,
                 :street, :barangay, :city, :province, :contact, :email, :password)
        ');
        $stmt->execute([
            ':fname'    => trim($data['fname']),
            ':lname'    => trim($data['lname']),
            ':mname'    => !empty($data['mname'])   ? trim($data['mname'])   : null,
            ':suffix'   => !empty($data['suffix'])  ? trim($data['suffix'])  : null,
            ':bdate'    => $data['bdate'],
            ':gender'   => $data['gender'],
            ':street'   => !empty($data['street']) ? trim($data['street']) : null,
            ':barangay' => !empty($data['barangay']) ? trim($data['barangay']) : null,
            ':city'     => trim($data['city']),
            ':province' => trim($data['province']),
            ':contact'  => trim($data['contact']),
            ':email'    => strtolower(trim($data['email'])),
            ':password' => password_hash($data['password'], PASSWORD_BCRYPT),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function markAsVerified(int $id): void {
        $this->db->prepare(
            'UPDATE jobseekers SET is_verified = 1 WHERE id = ?'
        )->execute([$id]);
    }

    public function resetPassword(int $id, string $newPassword): void {
        $this->db->prepare(
            'UPDATE jobseekers SET password = ? WHERE id = ?'
        )->execute([password_hash($newPassword, PASSWORD_BCRYPT), $id]);
    }

    public function changePassword(int $jobseekerId, string $currentPassword, string $newPassword): string {
        $stmt = $this->db->prepare('SELECT password FROM jobseekers WHERE id = ?');
        $stmt->execute([$jobseekerId]);
        $row = $stmt->fetch();

        if (empty($row['password'])) {
            return 'no_password';
        }

        if (!password_verify($currentPassword, $row['password'])) {
            return 'wrong_current';
        }

        if (strlen($newPassword) < 8 || !preg_match('/[A-Z]/', $newPassword) ||
            !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return 'weak';
        }

        $this->db->prepare('UPDATE jobseekers SET password = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $jobseekerId]);

        return 'success';
    }

    public function setInitialPassword(int $jobseekerId, string $newPassword): string {
        if (strlen($newPassword) < 8 || !preg_match('/[A-Z]/', $newPassword) ||
            !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            return 'weak';
        }

        $this->db->prepare('UPDATE jobseekers SET password = ? WHERE id = ?')
            ->execute([password_hash($newPassword, PASSWORD_BCRYPT), $jobseekerId]);

        return 'success';
    }

	    private function buildActiveJobsFilter(string $search, string $employmentType, array $skillIds, string $datePosted): array {
        $where  = " WHERE jp.status = 'active' AND jp.application_deadline >= CURDATE()";
        $params = [];

        if ($search !== '') {
            $where .= " AND (jp.job_title LIKE ? OR e.company_name LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($employmentType !== '') {
            $where .= " AND jp.employment_type = ?";
            $params[] = $employmentType;
        }
        if (!empty($skillIds)) {
            // OR logic: kahit isa sa napiling skills
            $ph = implode(',', array_fill(0, count($skillIds), '?'));
            $where .= " AND jp.id IN (SELECT job_id FROM job_skills WHERE skill_id IN ($ph))";
            foreach ($skillIds as $id) $params[] = $id;
        }
        $days = ['24h' => 1, '3d' => 3, '7d' => 7, '30d' => 30];
        if (isset($days[$datePosted])) {
            $where .= " AND COALESCE(jp.reviewed_at, jp.created_at) >= DATE_SUB(NOW(), INTERVAL " . (int) $days[$datePosted] . " DAY)";
        }
        return [$where, $params];
    }

    public function getActiveJobPostings(string $search = '', string $employmentType = '', array $skillIds = [], string $datePosted = '', string $sort = 'newest', int $limit = 0, int $offset = 0): array {
        [$where, $params] = $this->buildActiveJobsFilter($search, $employmentType, $skillIds, $datePosted);

        $orders = [
            'newest'   => 'posted_at DESC, jp.id DESC',
            'oldest'   => 'posted_at ASC, jp.id ASC',
            'deadline' => 'jp.application_deadline ASC, jp.id DESC',
        ];
        $orderBy = $orders[$sort] ?? $orders['newest'];

        $sql = "SELECT jp.*, e.company_name, e.industry, e.is_verified AS employer_verified, e.logo_path,
                COALESCE(jp.reviewed_at, jp.created_at) AS posted_at,
                (SELECT GROUP_CONCAT(skill_name SEPARATOR ', ') FROM job_skills WHERE job_id = jp.id) AS skills
                FROM job_postings jp
                JOIN employers e ON e.id = jp.employer_id
                $where
                ORDER BY $orderBy";
        if ($limit > 0) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . max(0, (int) $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countActiveJobPostings(string $search = '', string $employmentType = '', array $skillIds = [], string $datePosted = ''): int {
        [$where, $params] = $this->buildActiveJobsFilter($search, $employmentType, $skillIds, $datePosted);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM job_postings jp JOIN employers e ON e.id = jp.employer_id $where");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getRecommendedJobs(int $jobseekerId, int $limit = 4): array {
        $stmt = $this->db->prepare('SELECT education_level, experience_years FROM jobseekers WHERE id = ? LIMIT 1');
        $stmt->execute([$jobseekerId]);
        $js = $stmt->fetch();
        if (!$js) return [];

        $stmt = $this->db->prepare('SELECT DISTINCT skill_id FROM jobseeker_skills WHERE jobseeker_id = ? AND skill_id IS NOT NULL');
        $stmt->execute([$jobseekerId]);
        $jsSkillIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (!$jsSkillIds) return [];

        $in = implode(',', array_fill(0, count($jsSkillIds), '?'));
        $stmt = $this->db->prepare("
            SELECT jp.*, e.company_name, e.industry, e.is_verified AS employer_verified, e.logo_path,
                   COALESCE(jp.reviewed_at, jp.created_at) AS posted_at,
                   (SELECT GROUP_CONCAT(skill_name SEPARATOR ', ') FROM job_skills WHERE job_id = jp.id) AS skills
            FROM job_postings jp
            JOIN employers e ON e.id = jp.employer_id
            WHERE jp.status = 'active' AND jp.application_deadline >= CURDATE()
              AND jp.id IN (SELECT job_id FROM job_skills WHERE skill_id IN ($in))
              AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = jp.id AND a.jobseeker_id = ?)
            ORDER BY posted_at DESC
            LIMIT 200
        ");
        $stmt->execute(array_merge($jsSkillIds, [$jobseekerId]));
        $jobs = $stmt->fetchAll();
        if (!$jobs) return [];

        // Isang query para sa skills ng lahat ng candidate jobs
        $jobIds = array_column($jobs, 'id');
        $in2 = implode(',', array_fill(0, count($jobIds), '?'));
        $stmt = $this->db->prepare("SELECT job_id, skill_id, skill_name FROM job_skills WHERE job_id IN ($in2) AND skill_id IS NOT NULL");
        $stmt->execute($jobIds);
        $skillsByJob = [];
        foreach ($stmt->fetchAll() as $r) {
            $skillsByJob[(int) $r['job_id']][(int) $r['skill_id']] = $r['skill_name'];
        }

        foreach ($jobs as &$job) {
            $jobSkills  = $skillsByJob[(int) $job['id']] ?? [];
            $jobSkillIds = array_keys($jobSkills);
            $job['match_score'] = Matching::calculateScore(
                $jsSkillIds, $jobSkillIds,
                $js['education_level'], $job['education_level'],
                (int) $js['experience_years'], (int) $job['min_experience_years']
            );
            $job['matched_skills'] = array_values(array_intersect_key($jobSkills, array_flip($jsSkillIds)));
        }
        unset($job);

        usort($jobs, fn($a, $b) => [$b['match_score'], $b['posted_at']] <=> [$a['match_score'], $a['posted_at']]);
        return array_slice($jobs, 0, $limit);
    }

    public function getJobById(int $jobId): array|false {
        $stmt = $this->db->prepare(
            "SELECT jp.*, e.company_name, e.industry, e.business_address, e.is_verified, e.logo_path
             FROM job_postings jp
             JOIN employers e ON e.id = jp.employer_id
             WHERE jp.id = ?
             LIMIT 1"
        );
        $stmt->execute([$jobId]);
        return $stmt->fetch();
    }

    public function getJobSkills(int $jobId): array {
        $stmt = $this->db->prepare('SELECT skill_name FROM job_skills WHERE job_id = ?');
        $stmt->execute([$jobId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function hasApplied(int $jobseekerId, int $jobId): bool {
        $stmt = $this->db->prepare('SELECT id FROM applications WHERE jobseeker_id = ? AND job_id = ?');
        $stmt->execute([$jobseekerId, $jobId]);
        return (bool) $stmt->fetch();
    }

    private function computeMatchScore(int $jobseekerId, int $jobId): ?int {
        $stmt = $this->db->prepare('SELECT education_level, experience_years FROM jobseekers WHERE id = ? LIMIT 1');
        $stmt->execute([$jobseekerId]);
        $js = $stmt->fetch();

        $stmt = $this->db->prepare('SELECT education_level, min_experience_years FROM job_postings WHERE id = ? LIMIT 1');
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$js || !$job) return null;

        $stmt = $this->db->prepare('SELECT DISTINCT skill_id FROM jobseeker_skills WHERE jobseeker_id = ? AND skill_id IS NOT NULL');
        $stmt->execute([$jobseekerId]);
        $jsSkillIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $this->db->prepare('SELECT DISTINCT skill_id FROM job_skills WHERE job_id = ? AND skill_id IS NOT NULL');
        $stmt->execute([$jobId]);
        $jobSkillIds = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        return Matching::calculateScore(
            $jsSkillIds, $jobSkillIds,
            $js['education_level'], $job['education_level'],
            (int) $js['experience_years'], (int) $job['min_experience_years']
        );
    }

    public function applyToJob(int $jobseekerId, int $jobId, string $coverLetter = ''): bool {
        $stmt = $this->db->prepare('SELECT resume_path FROM jobseekers WHERE id = ?');
        $stmt->execute([$jobseekerId]);
        $resumePath = $stmt->fetchColumn();

        $insert = $this->db->prepare(
            'INSERT INTO applications (job_id, jobseeker_id, source, cover_letter, resume_path, match_score)
             VALUES (?, ?, "direct", ?, ?, ?)'
        );
        $ok = $insert->execute([
            $jobId, $jobseekerId, $coverLetter ?: null, $resumePath ?: null,
            $this->computeMatchScore($jobseekerId, $jobId)
        ]);

        if ($ok) {
            $this->notifyEmployerNewApplicant($jobId);
        }

        return $ok;
    }


    public function getApplicationsByJobseeker(int $jobseekerId): array {
        $stmt = $this->db->prepare(
            "SELECT a.*, jp.job_title, jp.employment_type, jp.work_location,
                    e.company_name, e.industry
             FROM applications a
             JOIN job_postings jp ON jp.id = a.job_id
             JOIN employers e ON e.id = jp.employer_id
             WHERE a.jobseeker_id = ?
             ORDER BY a.applied_at DESC"
        );
        $stmt->execute([$jobseekerId]);
        return $stmt->fetchAll();
    }

    public function cancelApplication(int $jobseekerId, int $applicationId): string {
        $stmt = $this->db->prepare(
            'SELECT status FROM applications WHERE id = ? AND jobseeker_id = ? LIMIT 1'
        );
        $stmt->execute([$applicationId, $jobseekerId]);
        $app = $stmt->fetch();

        if (!$app) {
            return 'not_found';
        }

        if (in_array($app['status'], ['shortlisted', 'interview', 'hired', 'rejected'], true)) {
            return 'locked';
        }

        $delete = $this->db->prepare(
            'DELETE FROM applications WHERE id = ? AND jobseeker_id = ?'
        );
        $delete->execute([$applicationId, $jobseekerId]);

        return 'success';
    }

    private function notifyEmployerNewApplicant(int $jobId): void {
        $stmt = $this->db->prepare(
            'SELECT jp.employer_id, jp.job_title FROM job_postings jp WHERE jp.id = ?'
        );
        $stmt->execute([$jobId]);
        $job = $stmt->fetch();
        if (!$job) return;

        $this->db->prepare(
            "INSERT INTO notifications (user_id, user_type, type, title, message, link)
             VALUES (?, 'employer', 'new_applicant', 'New Applicant',
                     ?, 'applicants.php')"
        )->execute([
            $job['employer_id'],
            "A new applicant applied for \"{$job['job_title']}\"."
        ]);
    }

    private function notifyAdminsReferralResponse(int $applicationId, string $decision): void {
        $stmt = $this->db->prepare("
            SELECT CONCAT(js.fname, ' ', js.lname) AS jobseeker_name,
                   jp.job_title, e.company_name
            FROM applications a
            JOIN jobseekers js ON js.id = a.jobseeker_id
            JOIN job_postings jp ON jp.id = a.job_id
            JOIN employers e ON e.id = jp.employer_id
            WHERE a.id = ? LIMIT 1
        ");
        $stmt->execute([$applicationId]);
        $row = $stmt->fetch();
        if (!$row) return;

        $accepted = $decision === 'accepted';
        $title    = $accepted ? 'Referral Accepted' : 'Referral Declined';
        $message  = "{$row['jobseeker_name']} " . ($accepted ? 'accepted' : 'declined')
                  . " the PESO referral to \"{$row['job_title']}\" at {$row['company_name']}.";

        $admins = $this->db->query("
            SELECT id FROM admins
            WHERE is_active = 1
              AND (role = 'super_admin' OR COALESCE(assigned_module, 'general') = 'referrals')
        ")->fetchAll(PDO::FETCH_COLUMN);

        $insert = $this->db->prepare('
            INSERT INTO notifications (user_id, user_type, type, title, message, link)
            VALUES (?, "admin", "referral_response", ?, ?, "/admin/pages/referrals.php")
        ');
        foreach ($admins as $adminId) {
            $insert->execute([$adminId, $title, $message]);
        }
    }


    public function respondToReferral(int $jobseekerId, int $applicationId, string $decision): string {
        $stmt = $this->db->prepare("
            SELECT status FROM applications WHERE id = ? AND jobseeker_id = ? AND source = 'peso_referral' LIMIT 1
        ");
        $stmt->execute([$applicationId, $jobseekerId]);
        $app = $stmt->fetch();

        if (!$app) return 'not_found';
        if ($app['status'] !== 'referral_pending') return 'already_handled';

        if ($decision === 'accept') {
            $stmt = $this->db->prepare("SELECT resume_path FROM jobseekers WHERE id = ?");
            $stmt->execute([$jobseekerId]);
            $resumePath = $stmt->fetchColumn();

            $jobIdStmt = $this->db->prepare('SELECT job_id FROM applications WHERE id = ?');
            $jobIdStmt->execute([$applicationId]);
            $refJobId = (int) $jobIdStmt->fetchColumn();

            $this->db->prepare("
                UPDATE applications SET status = 'pending', resume_path = COALESCE(resume_path, ?), match_score = ? WHERE id = ?
            ")->execute([$resumePath ?: null, $this->computeMatchScore($jobseekerId, $refJobId), $applicationId]);

            $job = $this->db->prepare("
                SELECT jp.job_title, jp.employer_id FROM applications a
                JOIN job_postings jp ON jp.id = a.job_id
                WHERE a.id = ?
            ");
            $job->execute([$applicationId]);
            $jobRow = $job->fetch();

            if ($jobRow) {
                $this->db->prepare('
                    INSERT INTO notifications (user_id, user_type, type, title, message, link)
                    VALUES (?, "employer", "new_applicant", "New Referral Accepted",
                            ?, "applicants.php")
                ')->execute([
                    $jobRow['employer_id'],
                    "A PESO-referred jobseeker accepted the referral for \"{$jobRow['job_title']}\" and is now an applicant."
                ]);
            }

            $this->notifyAdminsReferralResponse($applicationId, 'accepted');

            return 'accepted';
        }

        if ($decision === 'decline') {
            $this->db->prepare("UPDATE applications SET status = 'declined' WHERE id = ?")->execute([$applicationId]);

            $this->notifyAdminsReferralResponse($applicationId, 'declined');
            return 'declined';
        }

        return 'invalid_decision';
    }

    public function getNotifications(int $jobseekerId): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM notifications
             WHERE user_id = ? AND user_type = 'jobseeker'
             ORDER BY created_at DESC"
        );
        $stmt->execute([$jobseekerId]);
        return $stmt->fetchAll();
    }

    public function markNotificationRead(int $jobseekerId, int $notifId): bool {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE id = ? AND user_id = ? AND user_type = 'jobseeker'"
        );
        return $stmt->execute([$notifId, $jobseekerId]);
    }

    public function markAllNotificationsRead(int $jobseekerId): bool {
        $stmt = $this->db->prepare(
            "UPDATE notifications SET is_read = 1
             WHERE user_id = ? AND user_type = 'jobseeker'"
        );
        return $stmt->execute([$jobseekerId]);
    }
}