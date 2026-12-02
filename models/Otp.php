<?php
require_once __DIR__ . '/../config/Database.php';

class Otp {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function generate(): string {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function save(int $userId, string $userType, string $code): bool {
        // Invalidate existing unused OTPs for this user
        $this->db->prepare('
            UPDATE otp_codes SET is_used = 1
            WHERE user_id = ? AND user_type = ? AND is_used = 0
        ')->execute([$userId, $userType]);

        // Insert new OTP — expires in 10 minutes
        return $this->db->prepare('
            INSERT INTO otp_codes (user_id, user_type, code, expires_at)
            VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))
        ')->execute([$userId, $userType, $code]);
    }

    public function verify(?int $userId, string $userType, string $inputCode): bool {
        if ($userId === null) {
            return false;
        }

        $stmt = $this->db->prepare('
            SELECT id FROM otp_codes
            WHERE user_id = ? AND user_type = ? AND code = ?
              AND is_used = 0 AND expires_at > NOW()
            LIMIT 1
        ');
        $stmt->execute([$userId, $userType, $inputCode]);
        $row = $stmt->fetch();
        if ($row) {
            $this->db->prepare(
                'UPDATE otp_codes SET is_used = 1 WHERE id = ?'
            )->execute([$row['id']]);
            return true;
        }
        return false;
    }
}