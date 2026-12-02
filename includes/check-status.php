<?php
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/auth.php';

$db = Database::getConnection();

if (!empty($_SESSION['jobseeker_id'])) {
    $stmt = $db->prepare('SELECT account_status FROM jobseekers WHERE id = ?');
    $stmt->execute([$_SESSION['jobseeker_id']]);
    $row = $stmt->fetch();
    if (!$row || $row['account_status'] === 'suspended') {
        session_unset();
        session_destroy();
        header('Location: ' . auth_login_url('jobseeker') . '?error=suspended');
        exit;
    }
} elseif (!empty($_SESSION['employer_id'])) {
    $stmt = $db->prepare('SELECT account_status FROM employers WHERE id = ?');
    $stmt->execute([$_SESSION['employer_id']]);
    $row = $stmt->fetch();
    if (!$row || $row['account_status'] === 'suspended') {
        session_unset();
        session_destroy();
        header('Location: ' . auth_login_url('employer') . '?error=suspended');
        exit;
    }
}