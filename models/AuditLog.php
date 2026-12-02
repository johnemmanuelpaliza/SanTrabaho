<?php
require_once __DIR__ . '/../config/Database.php';

class AuditLog {

    public const MODULES = [
        'verification' => 'Verification',
        'job_approval' => 'Job Approval',
        'referrals'    => 'Referrals',
        'general'      => 'General',
    ];

    /**
     * Records an admin action. The actor is read from the session.
     * Never throws: a logging failure must not break the actual action.
     */
    public static function record(
        string  $module,
        string  $action,
        string  $targetType,
        ?int    $targetId,
        string  $description,
        ?string $label = null
    ): void {
        try {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $adminId = (int) ($_SESSION['admin_id'] ?? 0);
            if ($adminId <= 0) return;

            $db = Database::getConnection();

            $stmt = $db->prepare("SELECT CONCAT(fname, ' ', lname) AS name, role FROM admins WHERE id = ?");
            $stmt->execute([$adminId]);
            $admin = $stmt->fetch();
            if (!$admin) return;

            if ($label === null && $targetId !== null) {
                $label = self::resolveLabel($db, $targetType, $targetId);
            }

            $db->prepare('
                INSERT INTO audit_logs
                    (admin_id, admin_name, admin_role, module, action, target_type, target_id, target_label, description, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $adminId,
                $admin['name'],
                $admin['role'],
                $module,
                $action,
                $targetType,
                $targetId,
                $label !== null ? mb_substr($label, 0, 255) : null,
                mb_substr($description, 0, 500),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('AuditLog::record failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Records an event for a specific admin when there is no session yet
     * (e.g. lockout after failed logins). Never throws.
     */
    public static function recordForAdmin(int $adminId, string $module, string $action, string $description): void {
        try {
            $db = Database::getConnection();

            $stmt = $db->prepare("SELECT CONCAT(fname, ' ', lname) AS name, role FROM admins WHERE id = ?");
            $stmt->execute([$adminId]);
            $admin = $stmt->fetch();
            if (!$admin) return;

            $db->prepare('
                INSERT INTO audit_logs
                    (admin_id, admin_name, admin_role, module, action, target_type, target_id, target_label, description, ip_address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ')->execute([
                $adminId,
                $admin['name'],
                $admin['role'],
                $module,
                $action,
                'admin',
                $adminId,
                $admin['name'],
                mb_substr($description, 0, 500),
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('AuditLog::recordForAdmin failed: ' . $e->getMessage());
        }
    }

    private static function resolveLabel(PDO $db, string $type, int $id): ?string {
        $queries = [
            'employer'     => 'SELECT company_name FROM employers WHERE id = ?',
            'job'          => 'SELECT job_title FROM job_postings WHERE id = ?',
            'jobseeker'    => "SELECT CONCAT(fname, ' ', lname) FROM jobseekers WHERE id = ?",
            'admin'        => "SELECT CONCAT(fname, ' ', lname) FROM admins WHERE id = ?",
            'announcement' => 'SELECT title FROM announcements WHERE id = ?',
            'document'     => 'SELECT document_type FROM employer_documents WHERE id = ?',
            'referral'     => "SELECT CONCAT(js.fname, ' ', js.lname, ' → ', jp.job_title)
                               FROM applications a
                               JOIN jobseekers js ON js.id = a.jobseeker_id
                               JOIN job_postings jp ON jp.id = a.job_id
                               WHERE a.id = ?",
        ];
        if (!isset($queries[$type])) return null;

        $stmt = $db->prepare($queries[$type]);
        $stmt->execute([$id]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : null;
    }

    /** Builds WHERE clause + params from the page filters. */
    private static function buildWhere(array $f): array {
        $where  = [];
        $params = [];

        if (!empty($f['admin_id'])) { $where[] = 'admin_id = ?';  $params[] = (int) $f['admin_id']; }
        if (!empty($f['module']))   { $where[] = 'module = ?';    $params[] = $f['module']; }
        if (!empty($f['action']))   { $where[] = 'action = ?';    $params[] = $f['action']; }
        if (!empty($f['date_from'])) { $where[] = 'created_at >= ?'; $params[] = $f['date_from'] . ' 00:00:00'; }
        if (!empty($f['date_to']))   { $where[] = 'created_at <= ?'; $params[] = $f['date_to'] . ' 23:59:59'; }
        if (!empty($f['search'])) {
            $where[] = '(description LIKE ? OR target_label LIKE ? OR admin_name LIKE ?)';
            $like = '%' . $f['search'] . '%';
            array_push($params, $like, $like, $like);
        }

        return [$where ? 'WHERE ' . implode(' AND ', $where) : '', $params];
    }

    public static function getLogs(array $filters = [], int $limit = 20, int $offset = 0): array {
        [$whereSql, $params] = self::buildWhere($filters);
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM audit_logs $whereSql ORDER BY created_at DESC, id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countLogs(array $filters = []): int {
        [$whereSql, $params] = self::buildWhere($filters);
        $stmt = Database::getConnection()->prepare("SELECT COUNT(*) FROM audit_logs $whereSql");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** Admins who have at least one log, for the filter dropdown. */
    public static function getActors(): array {
        return Database::getConnection()
            ->query('SELECT DISTINCT admin_id, admin_name FROM audit_logs ORDER BY admin_name')
            ->fetchAll();
    }

    /** Distinct action codes, for the filter dropdown. */
    public static function getActions(): array {
        return Database::getConnection()
            ->query('SELECT DISTINCT action FROM audit_logs ORDER BY action')
            ->fetchAll(PDO::FETCH_COLUMN);
    }
}