<?php
/**
 * includes/login-throttle.php
 * Temporary lockout para sa login: per email (per role) at per IP.
 * Failed attempts lang ang nire-record. Walang cron, sliding window base sa DB time.
 */
require_once __DIR__ . '/../config/Database.php';

class LoginThrottle {

    private const MAX_EMAIL_ATTEMPTS = 5;   // failed tries per email sa loob ng window
    private const MAX_IP_ATTEMPTS    = 20;  // failed tries per IP sa loob ng window
    private const WINDOW_MINUTES     = 15;  // window at lockout duration
    private const PURGE_AFTER_HOURS  = 24;  // linis ng lumang rows

    private static function ip(): string {
        // REMOTE_ADDR lang, hindi X-Forwarded-For (madaling i-spoof)
        return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
    }

    private static function normalize(string $email): string {
        return mb_substr(strtolower(trim($email)), 0, 191);
    }

    /**
     * Ilang segundo pa bago mag-unlock? 0 kung hindi locked.
     * Fail-open: kung may DB error, hindi ma-block ang lehitimong user.
     */
    public static function secondsLocked(string $email, string $userType): int {
        try {
            $db = Database::getConnection();
            $w  = self::WINDOW_MINUTES;

            $sql = "SELECT COUNT(*) AS c,
                           TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MAX(attempted_at), INTERVAL $w MINUTE)) AS remaining
                    FROM login_attempts
                    WHERE user_type = ? AND %s = ?
                      AND attempted_at > DATE_SUB(NOW(), INTERVAL $w MINUTE)";

            $byEmail = $db->prepare(sprintf($sql, 'email'));
            $byEmail->execute([$userType, self::normalize($email)]);
            $e = $byEmail->fetch(PDO::FETCH_ASSOC);

            $byIp = $db->prepare(sprintf($sql, 'ip_address'));
            $byIp->execute([$userType, self::ip()]);
            $i = $byIp->fetch(PDO::FETCH_ASSOC);

            $remaining = 0;
            if ((int) $e['c'] >= self::MAX_EMAIL_ATTEMPTS) $remaining = max($remaining, (int) $e['remaining']);
            if ((int) $i['c'] >= self::MAX_IP_ATTEMPTS)    $remaining = max($remaining, (int) $i['remaining']);

            return $remaining > 0 ? $remaining : 0;
        } catch (Throwable $e) {
            error_log('LoginThrottle::secondsLocked failed: ' . $e->getMessage());
            return 0;
        }
    }

    /** I-record ang failed attempt (kahit hindi existing ang email — para walang enumeration). */
    public static function recordFailure(string $email, string $userType): void {
        try {
            $db = Database::getConnection();
            $db->prepare('INSERT INTO login_attempts (email, user_type, ip_address) VALUES (?, ?, ?)')
               ->execute([self::normalize($email), $userType, self::ip()]);

            // Paminsan-minsang linis (1 in 20 na failures)
            if (random_int(1, 20) === 1) {
                $h = self::PURGE_AFTER_HOURS;
                $db->exec("DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL $h HOUR)");
            }
        } catch (Throwable $e) {
            error_log('LoginThrottle::recordFailure failed: ' . $e->getMessage());
        }
    }

    /** Tawagin sa successful login: reset ang counter ng email na yun. */
    public static function clearAttempts(string $email, string $userType): void {
        try {
            Database::getConnection()
                ->prepare('DELETE FROM login_attempts WHERE user_type = ? AND email = ?')
                ->execute([$userType, self::normalize($email)]);
        } catch (Throwable $e) {
            error_log('LoginThrottle::clearAttempts failed: ' . $e->getMessage());
        }
    }
    
        /** Ilang segundo pa bago mag-unlock base sa EMAIL lang (para sa admin view). 0 kung hindi locked. */
    public static function emailLockSeconds(string $email, string $userType): int {
        try {
            $w = self::WINDOW_MINUTES;
            $stmt = Database::getConnection()->prepare(
                "SELECT COUNT(*) AS c,
                        TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(MAX(attempted_at), INTERVAL $w MINUTE)) AS remaining
                 FROM login_attempts
                 WHERE user_type = ? AND email = ?
                   AND attempted_at > DATE_SUB(NOW(), INTERVAL $w MINUTE)"
            );
            $stmt->execute([$userType, self::normalize($email)]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ((int) $r['c'] >= self::MAX_EMAIL_ATTEMPTS && (int) $r['remaining'] > 0) {
                return (int) $r['remaining'];
            }
            return 0;
        } catch (Throwable $e) {
            error_log('LoginThrottle::emailLockSeconds failed: ' . $e->getMessage());
            return 0;
        }
    }

    /** Admin unlock: burahin ang failed attempts ng email na iyon. Returns bilang ng rows na binura. */
    public static function unlock(string $email, string $userType): int {
        try {
            $stmt = Database::getConnection()
                ->prepare('DELETE FROM login_attempts WHERE user_type = ? AND email = ?');
            $stmt->execute([$userType, self::normalize($email)]);
            return $stmt->rowCount();
        } catch (Throwable $e) {
            error_log('LoginThrottle::unlock failed: ' . $e->getMessage());
            return 0;
        }
    }

    /** Message na ipapakita sa user (generic, pareho kahit existing o hindi ang email). */
    public static function lockMessage(int $seconds): string {
        $mins = max(1, (int) ceil($seconds / 60));
        return 'Too many failed login attempts. Please try again in ' . $mins . ' minute' . ($mins > 1 ? 's' : '') . '.';
    }
}