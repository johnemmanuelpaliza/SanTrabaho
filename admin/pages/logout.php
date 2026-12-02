<?php
session_start();
require_once __DIR__ . '/../../models/AuditLog.php';

if (!empty($_SESSION['admin_id'])) {
    AuditLog::record('general', 'auth.logout', 'admin', (int) $_SESSION['admin_id'], 'Logged out of the PESO Staff Portal');
}

session_unset();
session_destroy();
header('Location: ../peso-access.php');
exit;