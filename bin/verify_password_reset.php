<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string)file_get_contents($root.'/controllers/PageController.php');
$employeeModel = (string)file_get_contents($root.'/models/EmployeeModel.php');
$authMiddleware = (string)file_get_contents($root.'/middleware/AuthMiddleware.php');
$loginView = (string)file_get_contents($root.'/views/login.php');
$forgotView = (string)file_get_contents($root.'/views/forgot_password.php');
$resetView = (string)file_get_contents($root.'/views/reset_password.php');
$schema = (string)file_get_contents($root.'/supabase_realtime.sql');
$migration = (string)file_get_contents($root.'/migrations/20261201_forgot_password.sql');

$checks = [
    'Login links to the public forgot-password flow' =>
        str_contains($loginView, 'index.php?page=forgot_password') &&
        str_contains($controller, "if (\$page === 'forgot_password')"),
    'Request and completion handlers require CSRF and their intended routes' =>
        str_contains($controller, "if (isset(\$_POST['request_password_reset']))") &&
        str_contains($controller, "if (isset(\$_POST['complete_forgot_password']))") &&
        str_contains($controller, "if (\$page !== 'forgot_password') \$this->deny();") &&
        str_contains($controller, "if (\$page !== 'reset_password') \$this->deny();"),
    'Reset responses do not disclose whether an account exists' =>
        str_contains($controller, 'If an active account uses that email, a password reset link will be sent.') &&
        str_contains($controller, 'count($requests) >= 5') &&
        str_contains($employeeModel, "created_at>=CURRENT_TIMESTAMP-INTERVAL '15 minutes'"),
    'Reset token is random, hashed, expiring, one-time, and invalidates earlier tokens' =>
        str_contains($controller, 'bin2hex(random_bytes(32))') &&
        str_contains($employeeModel, "hash('sha256',\$token)") &&
        str_contains($employeeModel, "INTERVAL '30 minutes'") &&
        str_contains($employeeModel, 'used_at IS NULL') &&
        str_contains($employeeModel, 'email_hash') &&
        str_contains($employeeModel, "hash_equals((string)\$tokenRecord['email_hash']") &&
        str_contains($employeeModel, "SET used_at=CURRENT_TIMESTAMP WHERE employee_id=:employee_id AND used_at IS NULL"),
    'Reset page validates a strong matching password and does not auto-authenticate' =>
        str_contains($controller, "strlen(\$newPassword) < 12") &&
        str_contains($controller, "strlen(\$newPassword) > 72") &&
        str_contains($controller, 'hash_equals($newPassword, $confirmPassword)') &&
        str_contains($controller, "setFlash('Your password has been reset. Sign in with your new password.')") &&
        str_contains($resetView, 'name="confirm_password"'),
    'Password changes invalidate sessions and pending OTP challenges' =>
        str_contains($authMiddleware, 'password_changed_at') &&
        str_contains($controller, 'password_changed_at') &&
        str_contains($controller, "password_changed_at'] ?? '')"),
    'Reset tokens are protected from public Supabase access in schema and migration' =>
        str_contains($schema, 'alter table public.password_reset_tokens enable row level security') &&
        str_contains($migration, 'alter table public.password_reset_tokens enable row level security') &&
        str_contains($migration, 'add column if not exists password_changed_at'),
    'Reset pages avoid caching and referrer leakage' =>
        str_contains($controller, "header('Cache-Control: no-store')") &&
        str_contains($controller, "header('Referrer-Policy: no-referrer')") &&
        str_contains($resetView, 'name="referrer" content="no-referrer"'),
];

define('BASE_URL', '/');
define('APP_ROOT', $root);
require_once $root.'/includes/functions.php';
$originalAppUrl = getenv('APP_URL');
$originalRenderUrl = getenv('RENDER_EXTERNAL_URL');
$originalEnvironment = getenv('APP_ENV');
$originalHost = $_SERVER['HTTP_HOST'] ?? null;
$originalScript = $_SERVER['SCRIPT_NAME'] ?? null;
try {
    putenv('APP_URL=https://hrms.example.test');
    putenv('RENDER_EXTERNAL_URL');
    $_SERVER['HTTP_HOST'] = 'attacker.example';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $checks['Absolute reset links use configured HTTPS origin'] =
        absoluteAppUrl('index.php?page=reset_password&token=abc')
        === 'https://hrms.example.test/index.php?page=reset_password&token=abc';

    putenv('APP_URL=http://hrms.example.test');
    try {
        absoluteAppUrl('index.php?page=reset_password');
        $checks['External HTTP reset links are rejected'] = false;
    } catch (RuntimeException) {
        $checks['External HTTP reset links are rejected'] = true;
    }

    putenv('APP_URL');
    putenv('APP_ENV=development');
    putenv('RENDER_EXTERNAL_URL');
    $_SERVER['HTTP_HOST'] = 'localhost:8080';
    $_SERVER['SCRIPT_NAME'] = '/capstone/index.php';
    $checks['Local reset links include the application path'] =
        absoluteAppUrl('index.php?page=reset_password')
        === 'http://localhost:8080/capstone/index.php?page=reset_password';

    $_SESSION = [];
    $renderView = static function (string $file, array $variables): string {
        extract($variables, EXTR_SKIP);
        ob_start();
        include $file;
        return (string)ob_get_clean();
    };
    $forgotHtml = $renderView($root.'/views/forgot_password.php', []);
    $validResetHtml = $renderView($root.'/views/reset_password.php', [
        'resetToken'=>str_repeat('a',64),
        'validResetToken'=>true,
    ]);
    $invalidResetHtml = $renderView($root.'/views/reset_password.php', [
        'resetToken'=>'',
        'validResetToken'=>false,
    ]);
    $checks['Forgot and reset pages render their expected forms safely'] =
        str_contains($forgotHtml, 'name="request_password_reset"') &&
        str_contains($forgotHtml, 'name="csrf_token"') &&
        str_contains($validResetHtml, 'name="complete_forgot_password"') &&
        str_contains($validResetHtml, 'name="token"') &&
        str_contains($validResetHtml, 'name="confirm_password"') &&
        str_contains($invalidResetHtml, 'Link unavailable') &&
        !str_contains($invalidResetHtml, 'name="new_password"');
} finally {
    if ($originalAppUrl === false) putenv('APP_URL');
    else putenv('APP_URL='.$originalAppUrl);
    if ($originalRenderUrl === false) putenv('RENDER_EXTERNAL_URL');
    else putenv('RENDER_EXTERNAL_URL='.$originalRenderUrl);
    if ($originalEnvironment === false) putenv('APP_ENV');
    else putenv('APP_ENV='.$originalEnvironment);
    if ($originalHost === null) unset($_SERVER['HTTP_HOST']);
    else $_SERVER['HTTP_HOST'] = $originalHost;
    if ($originalScript === null) unset($_SERVER['SCRIPT_NAME']);
    else $_SERVER['SCRIPT_NAME'] = $originalScript;
}

$failed = array_filter($checks, static fn(bool $passed): bool => !$passed);
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS: ' : 'FAIL: ').$label."\n";
}
if ($failed) exit(1);
echo "PASSWORD RESET VERIFICATION: PASS\n";
