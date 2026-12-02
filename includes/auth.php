<?php
/**
 * includes/auth.php
 * Central role guard — isang role lang kada browser session.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const AUTH_ROLE_KEYS = [
    'jobseeker' => 'jobseeker_id',
    'employer'  => 'employer_id',
    'admin'     => 'admin_id',
];

/** Base path ng project (hal. "/ejobconnect" sa XAMPP, "" sa hosting root). */
function auth_base_url(): string {
    $root    = realpath(__DIR__ . '/..');
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if (!$root || !$docRoot) return '';
    $root    = str_replace('\\', '/', $root);
    $docRoot = str_replace('\\', '/', $docRoot);
    if (strpos($root, $docRoot) !== 0) return '';
    return rtrim(substr($root, strlen($docRoot)), '/');
}

function auth_home_url(string $role): string {
    $b = auth_base_url();
    return match ($role) {
        'jobseeker' => $b . '/jobseeker/pages/dashboard.php',
        'employer'  => $b . '/employer/pages/dashboard.php',
        'admin'     => $b . '/admin/pages/dashboard.php',
    };
}

function auth_login_url(string $role): string {
    $b = auth_base_url();
    return match ($role) {
        'jobseeker' => $b . '/jobseeker/login.php',
        'employer'  => $b . '/employer/login.php',
        'admin'     => $b . '/admin/peso-access.php',
    };
}

/** Sino ang kasalukuyang naka-login? null kung wala. */
function auth_current_role(): ?string {
    foreach (AUTH_ROLE_KEYS as $role => $key) {
        if (!empty($_SESSION[$key])) return $role;
    }
    return null;
}

function auth_redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

/** Para sa login/register/forgot-password/OTP pages: bawal pumasok kung may naka-login na. */
function guest_only(): void {
    $current = auth_current_role();
    if ($current !== null) {
        auth_redirect(auth_home_url($current));
    }
}

/** Para sa protected pages. */
function require_role(string $role): void {
    $current = auth_current_role();
    if ($current === null) {
        auth_redirect(auth_login_url($role));
    }
    if ($current !== $role) {
        auth_redirect(auth_home_url($current));
    }
}

/** Gamitin sa login success: linisin ang lumang session, bagong session ID, tapos i-set ang data. */
function auth_login_as(array $data): void {
    $_SESSION = [];
    session_regenerate_id(true);
    foreach ($data as $k => $v) {
        $_SESSION[$k] = $v;
    }
}