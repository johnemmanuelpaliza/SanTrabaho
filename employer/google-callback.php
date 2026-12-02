<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Employer.php';
require_once __DIR__ . '/../includes/auth.php';
guest_only();

if (!isset($_GET['code'])) {
    // Initiate OAuth flow
    $params = http_build_query([
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => GOOGLE_REDIRECT_URI_EMPLOYER,
        'response_type' => 'code',
        'scope'         => 'openid email profile',
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ]);
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    exit;
}

// ─── Step 1: Exchange code for access token ───
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $_GET['code'],
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI_EMPLOYER,
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
]);
$tokenResponse = curl_exec($ch);
curl_close($ch);

if (!$tokenResponse) {
    header('Location: register.php?error=google_failed');
    exit;
}

$token = json_decode($tokenResponse, true);
if (empty($token['access_token'])) {
    header('Location: register.php?error=google_failed');
    exit;
}

// ─── Step 2: Kuhanin ang user info ───
$ch = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $token['access_token']],
]);
$userInfoResponse = curl_exec($ch);
curl_close($ch);

if (!$userInfoResponse) {
    header('Location: register.php?error=google_failed');
    exit;
}

$googleUser = json_decode($userInfoResponse, true);
$googleId   = $googleUser['sub'];
$email      = strtolower(trim($googleUser['email']));

// ─── Step 3: Check sa DB ───
$employer = new Employer();
$existing = $employer->findByGoogleId($googleId);

if (!$existing) {
    $manualAccount = $employer->findByEmail($email);

    if ($manualAccount && empty($manualAccount['google_id'])) {
        header('Location: login.php?error=email_exists');
        exit;
    }

    $existing = $manualAccount;
}

$state = $_GET['state'] ?? 'signin';

if ($existing) {
    $userId            = $existing['id'];
    $isProfileComplete = (bool) $existing['is_profile_complete'];
} elseif ($state === 'signup') {
    // Brand new employer via Google — pero galing lang dapat sa Sign Up button
    $userId            = $employer->createFromGoogle($googleUser);
    $isProfileComplete = false;
} else {
    // Galing sa Sign In pero walang existing account — huwag gawan ng bago
    header('Location: login.php?error=no_account');
    exit;
}
if ($existing && $existing['account_status'] === 'suspended') {
    header('Location: login.php?error=suspended');
    exit;
}

// ─── Step 4: Set session ───
auth_login_as([
    'employer_id'          => $userId,
    'employer_email'       => $email,
    'employer_auth_method' => 'google',
]);

// ─── Step 5: Redirect ───
header($isProfileComplete
    ? 'Location: pages/dashboard.php'
    : 'Location: pages/my-profile.php'
);
exit;