<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    $db = Database::getConnection();
    $stmt = $db->prepare('SELECT is_active FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    $row = $stmt->fetch();

    if (!$row || !$row['is_active']) {
        session_unset();
        session_destroy();
        header('Location: ' . auth_login_url('admin') . '?error=suspended');
        exit;
    }
}