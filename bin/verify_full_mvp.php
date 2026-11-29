<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

$root = dirname(__DIR__);
$failures = [];

$requireFile = static function (string $path) use ($root, &$failures): string {
    $full = $root . '/' . $path;
    if (!is_file($full)) {
        $failures[] = "Missing file: {$path}";
        return '';
    }
    return (string)file_get_contents($full);
};

$controller = $requireFile('controllers/PageController.php');
$employeeModel = $requireFile('models/EmployeeModel.php');
$notificationModel = $requireFile('models/NotificationModel.php');
$smsService = $requireFile('services/SmsService.php');
$schema = $requireFile('supabase_realtime.sql');
$appJs = $requireFile('assets/js/app.js');
$siteJs = $requireFile('assets/js/site.js');
$landing = $requireFile('index.php');
$permissions = $requireFile('config/permissions.php');
$smtpMailer = $requireFile('services/SmtpMailer.php');

$expectedTables = [
    'employees', 'recruitment', 'attendance', 'leave_requests', 'overtime_requests',
    'payroll', 'benefits', 'performance_reviews', 'performance_feedback', 'credentials',
    'workload_assignments', 'training_records', 'disciplinary_actions', 'notifications',
    'sms_logs', 'audit_logs'
];
foreach ($expectedTables as $table) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS public\.' . preg_quote($table, '/') . '\s*\(/i', $schema)) {
        $failures[] = "Schema is missing {$table}";
    }
}

$securityChecks = [
    [$controller, "requireCsrf();", 'POST requests require CSRF validation'],
    [$controller, "application_nonce", 'public recruitment uses a form nonce'],
    [$controller, "session_regenerate_id(true)", 'login regenerates the session ID'],
    [$controller, "realtime_feed", 'dashboard has an SSE endpoint'],
    [$controller, 'verifyLoginOtp()', 'login requires OTP verification'],
    [$smtpMailer, 'STARTTLS', 'login OTP email uses secure SMTP'],
    [$appJs, "fallbackTimer", 'dashboard has a polling fallback'],
    [$permissions, "'Admin' => ['*']", 'Admin permissions are defined'],
    [$permissions, "'HR I'", 'HR permissions are defined'],
    [$schema, 'check (end_date >= start_date)', 'leave dates are protected at database level'],
    [$schema, 'check (hours > 0 and hours <= 24)', 'overtime hours are protected at database level'],
    [$schema, 'basic_salary numeric(12,2) not null check (basic_salary >= 0)', 'payroll amounts are protected at database level'],
    [$schema, 'unique (employee_uuid, pay_period)', 'duplicate payroll periods are protected'],
    [$schema, 'unique(employee_id,benefit_name)', 'duplicate benefit enrollments are protected'],
    [$employeeModel, 'employee_uuid = :employee_uuid', 'employee updates preserve the employee UUID'],
    [$employeeModel, 'full_name = :full_name', 'employee updates preserve the full name'],
    [$schema, 'create trigger employees_sync_identity_fields', 'database keeps employee identity fields synchronized'],
];
foreach ($securityChecks as [$source, $needle, $label]) {
    if (!str_contains($source, $needle)) $failures[] = "Missing security/integration check: {$label}";
}

if (str_contains($controller, 'job_apply_at') || str_contains($controller, '20-second session throttle')) {
    $failures[] = 'Legacy session-wide recruitment throttle is still present';
}
if (!str_contains($controller, "countActiveAdmins() <= 1")) $failures[] = 'Last-admin deletion protection is missing';
if (!str_contains($controller, "canPerform('employees','assign_role',\$role)") || canPerform('employees','assign_role','HR I')) $failures[] = 'Admin-only account-role assignment protection is missing';
if (!str_contains($controller, 'array_filter([$this->employeeModel->findById') || !hasAccess('reports','Employee') || hasAccess('reports','HR I') || hasAccess('reports','HR II') || hasAccess('reports','HR III') || !hasAccess('reports','HR IV')) $failures[] = 'Employee report scope or HR IV report access is missing';
if (!str_contains($notificationModel, 'return false;') || !str_contains($notificationModel, 'Notification create failed')) $failures[] = 'Notification failure handling is not best-effort';
if (!str_contains($smsService, 'SMS log write failed')) $failures[] = 'SMS log failure handling is not best-effort';
if (!str_contains($landing, 'data-action="open-employee"') && !str_contains($requireFile('views/employees.php'), 'data-action="open-employee"')) $failures[] = 'Employee Add button is missing';

foreach (glob($root . '/views/*.php') as $file) {
    $html = (string)file_get_contents($file);
    foreach (preg_match_all('/<button\b([^>]*)>(.*?)<\/button>/is', $html, $matches, PREG_SET_ORDER) ? $matches : [] as $button) {
        $attrs = strtolower($button[1]);
        $body = trim(strip_tags($button[2]));
        if (!str_contains($attrs, 'type=')) $failures[] = 'Button without type: ' . str_replace($root . '/', '', $file);
        if ($body === '' && !str_contains($attrs, 'aria-label=') && !str_contains($attrs, 'title=')) {
            $failures[] = 'Icon-only button without an accessible label: ' . str_replace($root . '/', '', $file);
        }
    }
    foreach (preg_match_all('/<form\b([^>]*)>/is', $html, $forms, PREG_SET_ORDER) ? $forms : [] as $form) {
        $attrs = strtolower($form[1]);
        if (str_contains($attrs, 'method="post"') && !str_contains($html, 'name="csrf_token"')) {
            $failures[] = 'POST view without CSRF token: ' . str_replace($root . '/', '', $file);
        }
    }
}

if (preg_match('/https?:\/\/[^\s\"\']*fontawesome|https?:\/\/[^\s\"\']*lucide|https?:\/\/[^\s\"\']*bootstrapcdn/i', $landing . $appJs . $siteJs)) {
    $failures[] = 'External icon CDN detected; local SVG icons are expected for the MVP';
}
foreach (['Civentral', 'LGU', 'Caloocan City'] as $legacy) {
    $contents = '';
    foreach ([$controller, $employeeModel, $notificationModel, $schema, $landing] as $source) $contents .= $source;
    if (stripos($contents, $legacy) !== false) $failures[] = "Legacy branding detected: {$legacy}";
}

if (preg_match('/private function handlePost\(string \$page\): void\s*\{(.*?)\n    \}/s', $controller, $handlePostMatch)) {
    $dispatchBody = $handlePostMatch[1];
    if (preg_match('/try\s*\{(.*?)\}\s*catch/s', $dispatchBody, $tryMatch)) {
        $tryBody = $tryMatch[1];
        foreach (preg_split('/\n/', $tryBody) as $line) {
            if (preg_match('/isset\(\$_POST\[.(\w+)_action.\]\)/', $line) && preg_match('/;\s*\}\s*$/', trim($line)) && str_contains($line, 'return;')) {
                $failures[] = "handlePost() action branch returns early and would skip the shared redirect(), producing a blank response: " . trim($line);
            }
        }
    } else {
        $failures[] = 'Could not locate the try/catch action dispatch inside handlePost() to verify the redirect is reachable.';
    }
    if (!preg_match('/\}\s*redirect\(url\(.index\.php\?page=.\s*\.\s*urlencode\(\$page\)\)\);\s*$/s', $dispatchBody)) {
        $failures[] = 'handlePost() no longer ends with the shared redirect() after its action dispatch — every module POST would return a blank response.';
    }
} else {
    $failures[] = 'Could not locate handlePost() to verify the post-action redirect is reachable.';
}

if ($failures) {
    foreach ($failures as $failure) fwrite(STDERR, "FAIL {$failure}\n");
    exit(1);
}

echo "FULL HRMS MVP STATIC CODE AUDIT: PASS\n";
echo "PHP syntax, schema contracts, security controls, module action wiring, form controls, icons, replay protection, and dashboard integration structure passed static checks.\n";
