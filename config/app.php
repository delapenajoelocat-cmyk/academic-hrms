<?php
declare(strict_types=1);
define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/includes/functions.php';
loadEnvFile(APP_ROOT . '/.env');
define('BASE_URL', rtrim((string)(getenv('BASE_URL') ?: '/'), '/'));
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $exception): void {
    error_log('Unhandled application exception: '.$exception->getMessage().' in '.$exception->getFile().':'.$exception->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>HRMS Error</title><style>body{margin:0;padding:48px;font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a}main{max-width:620px;margin:8vh auto;padding:32px;background:#fff;border:1px solid #e2e8f0;border-radius:18px}h1{margin-top:0}p{color:#64748b;line-height:1.6}a{color:#176b87;font-weight:700}</style></head><body><main><h1>We could not complete that request.</h1><p>The St. Agnes Academy HRMS encountered an unexpected application error. Please try again. The incident has been recorded for review.</p><p><a href="index.php">Return to the HRMS</a></p></main></body></html>';
    exit;
});
// Defense-in-depth headers are emitted by PHP as well as Apache .htaccess.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self' https://*.supabase.co wss://*.supabase.co; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'");
}
date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Manila');
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || getenv('APP_ENV') === 'production';
ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.use_trans_sid','0');
session_name(getenv('SESSION_NAME') ?: 'agnes_hrms_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','domain'=>'','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
if(session_status()!==PHP_SESSION_ACTIVE) session_start();
if(empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/config/permissions.php';
require_once APP_ROOT . '/middleware/AuthMiddleware.php';
require_once APP_ROOT . '/middleware/SessionTimeout.php';
require_once APP_ROOT . '/middleware/PermissionMiddleware.php';
(new SessionTimeout(1800))->handle();
require_once APP_ROOT . '/models/EmployeeModel.php';
require_once APP_ROOT . '/models/RecruitmentModel.php';
require_once APP_ROOT . '/models/NotificationModel.php';
require_once APP_ROOT . '/includes/fpdf.php';
require_once APP_ROOT . '/includes/sms_helper.php';
require_once APP_ROOT . '/services/AuditLogService.php';
require_once APP_ROOT . '/services/EmailValidationService.php';
require_once APP_ROOT . '/services/ClaudeAnalyticsService.php';
require_once APP_ROOT . '/services/GeminiChatService.php';
require_once APP_ROOT . '/services/SmsService.php';
require_once APP_ROOT . '/services/SmtpMailer.php';
// Supplies the public Supabase URL and publishable key for Realtime clients.
require_once APP_ROOT . '/services/SupabaseService.php';
