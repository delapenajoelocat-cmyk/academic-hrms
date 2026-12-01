<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string)file_get_contents($root.'/controllers/PageController.php');
$loginView = (string)file_get_contents($root.'/views/login.php');
$smtpMailer = (string)file_get_contents($root.'/services/SmtpMailer.php');
$dockerCompose = (string)file_get_contents($root.'/docker-compose.yml');
$setupGuide = (string)file_get_contents($root.'/EMAIL_OTP_SETUP.md');
require_once $root.'/services/SmtpMailer.php';

$loginStart = strpos($controller, 'private function login(): void');
$loginEnd = strpos($controller, 'private function requestPasswordReset(): void', (int)$loginStart);
$loginHandler = $loginStart !== false && $loginEnd !== false
    ? substr($controller, $loginStart, $loginEnd - $loginStart)
    : '';
$otpStart = strpos($controller, 'private function verifyLoginOtp(): void');
$otpEnd = strpos($controller, 'private function resendLoginOtp(): void', (int)$otpStart);
$otpHandler = $otpStart !== false && $otpEnd !== false
    ? substr($controller, $otpStart, $otpEnd - $otpStart)
    : '';

$checks = [
    'Password success starts OTP and does not authenticate early' =>
        str_contains($loginHandler, '$this->sendLoginOtp($user, 0, 0)') &&
        !str_contains($loginHandler, "\$_SESSION['user']"),
    'OTP uses a six-digit code with a five-minute expiry' =>
        str_contains($controller, 'random_int(0, 999999)') &&
        str_contains($controller, "'expires_at' => time() + 300") &&
        str_contains($controller, 'This code expires in 5 minutes.'),
    'OTP attempts are limited and hashed' =>
        str_contains($controller, 'password_hash($code, PASSWORD_DEFAULT)') &&
        str_contains($otpHandler, 'password_verify($code') &&
        str_contains($otpHandler, '$challenge[\'attempts\'] >= 5'),
    'OTP challenge rechecks account state before authenticating' =>
        str_contains($otpHandler, '$this->employeeModel->findById') &&
        str_contains($otpHandler, 'empty($user[\'account_enabled\'])') &&
        str_contains($otpHandler, '$user[\'status\'] ?? \'Resigned\''),
    'Login view supports verify, resend, and cancel with CSRF' =>
        str_contains($loginView, 'verify_login_otp') &&
        str_contains($loginView, 'resend_login_otp') &&
        str_contains($loginView, 'cancel_login_otp') &&
        str_contains($loginView, 'data-otp-countdown') &&
        str_contains($loginView, "asset('js/login-otp.js')") &&
        str_contains((string)file_get_contents($root.'/assets/js/login-otp.js'), 'window.setInterval(updateCountdown, 1000)') &&
        substr_count($loginView, 'csrf_token') >= 3,
    'SMTP requires authenticated TLS and Docker passes its settings' =>
        str_contains($smtpMailer, "['tls','ssl']") &&
        str_contains($smtpMailer, 'AUTH LOGIN') &&
        str_contains($smtpMailer, 'STARTTLS') &&
        str_contains($dockerCompose, 'SMTP_PASSWORD: ${SMTP_PASSWORD:-}'),
    'Existing-account rollout instructions are present' =>
        str_contains($setupGuide, 'Existing accounts') &&
        str_contains($setupGuide, 'No account migration, password reset, or OTP enrollment is required'),
];

$smtpVariables = ['SMTP_HOST','SMTP_USERNAME','SMTP_PASSWORD','SMTP_FROM_EMAIL'];
$originalSmtpValues = [];
foreach ($smtpVariables as $name) {
    $originalSmtpValues[$name] = getenv($name);
    putenv($name);
}
try {
    (new SmtpMailer())->send('user@example.test', 'Test', 'Test');
    $checks['Missing SMTP configuration fails closed'] = false;
} catch (RuntimeException $e) {
    $checks['Missing SMTP configuration fails closed'] = $e->getMessage() === 'SMTP email delivery is not configured.';
} finally {
    foreach ($originalSmtpValues as $name => $value) {
        if ($value === false) putenv($name);
        else putenv($name.'='.$value);
    }
}

$gmailEnvironment = [
    'SMTP_HOST' => 'smtp.gmail.com',
    'SMTP_PORT' => '587',
    'SMTP_ENCRYPTION' => 'tls',
    'SMTP_USERNAME' => 'sender@gmail.com',
    'SMTP_PASSWORD' => 'not-a-valid-app-password',
    'SMTP_FROM_EMAIL' => 'sender@gmail.com',
];
$originalGmailValues = [];
foreach ($gmailEnvironment as $name => $value) {
    $originalGmailValues[$name] = getenv($name);
    putenv($name.'='.$value);
}
try {
    (new SmtpMailer())->send('user@example.test', 'Test', 'Test');
    $checks['Invalid Gmail App Password length is rejected before connecting'] = false;
} catch (RuntimeException $e) {
    $checks['Invalid Gmail App Password length is rejected before connecting'] =
        $e->getMessage() === 'Gmail SMTP requires a 16-character Google App Password in SMTP_PASSWORD.';
} finally {
    foreach ($originalGmailValues as $name => $value) {
        if ($value === false) putenv($name);
        else putenv($name.'='.$value);
    }
}

$failed = array_filter($checks, static fn(bool $passed): bool => !$passed);
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ').$label."\n";
}
if ($failed) exit(1);
echo "EMAIL OTP VERIFICATION: PASS\n";
