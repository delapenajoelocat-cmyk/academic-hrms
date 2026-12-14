<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];
$warnings = [];
require_once $root.'/config/permissions.php';
require_once $root.'/controllers/AnalyticsController.php';

$requiredFiles = [
    'index.php','login.php','config/app.php','config/database.php','config/permissions.php',
    'controllers/PageController.php','controllers/AnalyticsController.php',
    'models/EmployeeModel.php','models/RecruitmentModel.php','models/NotificationModel.php',
    'services/AuditLogService.php','services/ClaudeAnalyticsService.php','services/GeminiChatService.php','services/SmsService.php',
    'assets/js/site.js','assets/js/app.js','assets/js/ai-assistant.js','assets/css/ai-assistant.css','bin/set_gemini_api_key.ps1',
    'views/ai_assistant.php','supabase_realtime.sql','docker-compose.yml','docker-entrypoint.sh',
];
foreach ($requiredFiles as $file) if (!is_file($root.'/'.$file)) $errors[] = 'Missing required file: '.$file;

$pages = ['dashboard','employees','recruitment','attendance','leave','payroll','benefits','performance','credentials','training','disciplinary','reports','profile','settings'];
$controller = file_get_contents($root.'/controllers/PageController.php') ?: '';
$permissions = file_get_contents($root.'/config/permissions.php') ?: '';
$bootstrap = file_get_contents($root.'/bin/bootstrap_admin.php') ?: '';
$employeeModal = file_get_contents($root.'/views/partials/employee_modal.php') ?: '';
$appJs = file_get_contents($root.'/assets/js/app.js') ?: '';
$smtpMailer = is_file($root.'/services/SmtpMailer.php') ? (string)file_get_contents($root.'/services/SmtpMailer.php') : '';
foreach ($pages as $page) {
    if (!is_file($root.'/views/'.$page.'.php')) $errors[] = 'Missing view: '.$page;
    if ($page !== 'settings' && !str_contains($permissions, "'{$page}'")) $warnings[] = 'Permission map does not explicitly list: '.$page;
}

$analyticsController = (new ReflectionClass(AnalyticsController::class))->newInstanceWithoutConstructor();
$originalSessionUser = $_SESSION['user'] ?? null;
$directAnalyticsDenied = true;
foreach (['Employee','HR Staff','HR Head','Department Head'] as $role) {
    $_SESSION['user']['role'] = $role;
    http_response_code(200);
    ob_start();
    $analyticsController->dashboard();
    $response = json_decode((string)ob_get_clean(), true);
    if (http_response_code() !== 403 || ($response['error'] ?? '') !== 'Forbidden') {
        $directAnalyticsDenied = false;
        break;
    }
}
if ($originalSessionUser === null) unset($_SESSION['user']);
else $_SESSION['user'] = $originalSessionUser;

$checks = [
    'Four HR responsibility levels are defined' => count(HR_LEVEL_MODULES) === 4 && HR_LEVEL_MODULES['HR IV'] === ['reports','analytics','audit'],
    'Recruitment Admin receives HR I module access without system-admin privileges' => hasAccess('dashboard',RECRUITMENT_ADMIN_ROLE) && hasAccess('profile',RECRUITMENT_ADMIN_ROLE) && hasAccess('employees',RECRUITMENT_ADMIN_ROLE) && hasAccess('recruitment',RECRUITMENT_ADMIN_ROLE) && hasAccess('credentials',RECRUITMENT_ADMIN_ROLE) && hasAccess('ai_assistant',RECRUITMENT_ADMIN_ROLE) && !hasAccess('attendance',RECRUITMENT_ADMIN_ROLE) && !hasAccess('payroll',RECRUITMENT_ADMIN_ROLE) && !hasAccess('performance',RECRUITMENT_ADMIN_ROLE) && !hasAccess('reports',RECRUITMENT_ADMIN_ROLE) && !hasAccess('settings',RECRUITMENT_ADMIN_ROLE) && canPerform('employees','create',RECRUITMENT_ADMIN_ROLE) && canPerform('employees','update',RECRUITMENT_ADMIN_ROLE) && canPerform('employees','delete',RECRUITMENT_ADMIN_ROLE) && !canPerform('employees','assign_role',RECRUITMENT_ADMIN_ROLE) && canPerform('recruitment','create',RECRUITMENT_ADMIN_ROLE) && canPerform('recruitment','update',RECRUITMENT_ADMIN_ROLE) && canPerform('recruitment','delete',RECRUITMENT_ADMIN_ROLE) && canPerform('recruitment','accept',RECRUITMENT_ADMIN_ROLE) && canPerform('credentials','create',RECRUITMENT_ADMIN_ROLE) && canPerform('credentials','update',RECRUITMENT_ADMIN_ROLE) && canPerform('credentials','delete',RECRUITMENT_ADMIN_ROLE) && !canPerform('payroll','finalize',RECRUITMENT_ADMIN_ROLE),
    'Secure bootstrap can create either Admin role without accepting arbitrary roles' => str_contains($bootstrap, "['Admin', RECRUITMENT_ADMIN_ROLE]") && str_contains($bootstrap, "'role' => \$role") && str_contains($bootstrap, 'password_hash($fields[\'password\'], PASSWORD_DEFAULT)'),
    'Employee directory excludes administrative account records' => str_contains((string)file_get_contents($root.'/controllers/PageController.php'), "['Admin', RECRUITMENT_ADMIN_ROLE]"),
    'Authenticated requests refresh role and account status from PostgreSQL' => str_contains((string)file_get_contents($root.'/middleware/AuthMiddleware.php'), 'account_enabled') && str_contains($controller, 'AuthMiddleware::refreshSession()'),
    'Employee page permissions remain unchanged' => ROLE_PAGE_ACCESS['Employee'] === ['dashboard','attendance','leave','payroll','performance','training','benefits','disciplinary','reports','profile'],
    'AI Assistant is available to HR I through HR IV and Admin only' => hasAccess('ai_assistant','HR I') && hasAccess('ai_assistant','HR II') && hasAccess('ai_assistant','HR III') && hasAccess('ai_assistant','HR IV') && hasAccess('ai_assistant','Admin') && !hasAccess('ai_assistant','Employee'),
    'AI Assistant uses Gemini chat with a server-only API key' => str_contains((string)file_get_contents($root.'/views/ai_assistant.php'), 'GEMINI_API_KEY') && str_contains((string)file_get_contents($root.'/assets/js/ai-assistant.js'), "X-CSRF-Token") && str_contains((string)file_get_contents($root.'/services/GeminiChatService.php'), 'x-goog-api-key: ') && str_contains((string)file_get_contents($root.'/docker-compose.yml'), 'GEMINI_API_KEY: ${GEMINI_API_KEY:-}') && !str_contains((string)file_get_contents($root.'/assets/js/ai-assistant.js'), 'GEMINI_API_KEY'),
    'Gemini chat is authorized, rate-limited, and has no HR database access' => str_contains($controller, "hasAccess('ai_assistant'") && str_contains($controller, 'gemini_chat_requests') && !str_contains((string)file_get_contents($root.'/services/GeminiChatService.php'), 'getDatabaseConnection'),
    'AI page warns against submitting sensitive HR records' => str_contains((string)file_get_contents($root.'/views/ai_assistant.php'), 'Do not enter personal or confidential HR information') && str_contains((string)file_get_contents($root.'/views/ai_assistant.php'), "Google's free-tier terms"),
    'HR I-IV operational modules remain separated by role' => hasAccess('employees','HR I') && hasAccess('recruitment','HR I') && hasAccess('credentials','HR I') && hasAccess('attendance','HR II') && hasAccess('leave','HR II') && hasAccess('payroll','HR II') && hasAccess('performance','HR III') && hasAccess('training','HR III') && hasAccess('benefits','HR III') && hasAccess('disciplinary','HR III') && hasAccess('reports','HR IV') && hasAccess('analytics','HR IV') && hasAccess('audit','HR IV') && !hasAccess('employees','HR II') && !hasAccess('payroll','HR I') && !hasAccess('performance','HR IV') && !hasAccess('reports','HR I'),
    'Admin retains system and HR access' => hasAccess('settings','Admin') && hasAccess('credentials','Admin') && canPerform('employees','assign_role','Admin'),
    'HR roles are excluded from settings and role assignment' => !hasAccess('settings','HR I') && !hasAccess('settings','HR II') && !hasAccess('settings','HR III') && !hasAccess('settings','HR IV') && !canPerform('employees','assign_role','HR I'),
    'HR I and Recruitment Admin can assign only Employee and HR roles on create and existing records' => str_contains($employeeModal, "['HR I', RECRUITMENT_ADMIN_ROLE]") && str_contains($employeeModal, 'data-role-edit-only="true"') && str_contains($appJs, 'dataset.roleEditOnly') && str_contains($appJs, 'roleControl.disabled = false') && str_contains($controller, "in_array(\$role, ['HR I', RECRUITMENT_ADMIN_ROLE], true) && array_key_exists('role', \$_POST)") && !str_contains($controller, "elseif (\$role === 'HR I' && array_key_exists('role', \$_POST))") && str_contains($controller, "\$hrOneAssignableRoles = ['Employee', 'HR I', 'HR II', 'HR III', 'HR IV']"),
    'Employee creation reports duplicate email and employee ID accurately' => str_contains($controller, 'employees_email_unique') && str_contains($controller, 'employees_employee_id_unique') && str_contains($controller, 'An account already uses that email address.'),
    'Final payroll approval is Admin-only' => !canFinalizeHrActions('HR II') && canFinalizeHrActions('Admin'),
    'CRUD stays within the assigned HR modules' => canPerform('employees','create','HR I') && canPerform('employees','update','HR I') && canPerform('employees','delete','HR I') && canPerform('recruitment','create','HR I') && canPerform('credentials','delete','HR I') && canPerform('payroll','create','HR II') && canPerform('payroll','update','HR II') && canPerform('payroll','delete','HR II') && canPerform('training','create','HR III') && canPerform('benefits','update','HR III') && canPerform('disciplinary','delete','HR III') && !canPerform('employees','create','HR II') && !canPerform('payroll','create','HR I') && !canPerform('training','delete','HR IV') && canPerform('leave','approve','HR II') && !canPerform('leave','approve','HR I') && canPerform('performance','create','HR III') && !canPerform('performance','create','HR I') && !canPerform('payroll','finalize','HR II') && !canPerform('attendance','update','HR II'),
    'Employee payroll writes remain blocked' => !canPerform('payroll','create','Employee') && !canPerform('payroll','update','Employee') && !canPerform('payroll','archive','Employee'),
    'Supabase employee accounts include sign-in control' => str_contains((string)file_get_contents($root.'/supabase_realtime.sql'), 'account_enabled boolean not null default true'),
    'Retired HR roles are denied' => !hasAccess('dashboard','Department Head') && !hasAccess('dashboard','HR Staff') && !hasAccess('dashboard','HR Head'),
    'Direct analytics endpoint denies non-HR roles' => $directAnalyticsDenied,
    'Employee self-service modules are enabled' => count(array_filter(['attendance','leave','payroll','performance','training','benefits','disciplinary','reports','profile'], static fn(string $page): bool => hasAccess($page,'Employee'))) === 9,
    'Employee HR administration modules are denied' => !hasAccess('employees','Employee') && !hasAccess('recruitment','Employee') && !hasAccess('credentials','Employee') && !hasAccess('settings','Employee'),
    'Employee payroll API is own-record read-only' => str_contains($controller, 'payrollRecordsForEmployee') && str_contains($controller, "\$isEmployee && (\$record['employee_id'] ?? '') !== (string)\$_SESSION['user']['id']") && str_contains($controller, "if (!\$canManage)"),
    'Payroll API requires centralized per-method capability' => str_contains($controller, "canPerform('payroll', \$requiredAction, \$role)") && str_contains($controller, "\$requiredAction = ['GET'=>'view','POST'=>'create','PATCH'=>'update','DELETE'=>'archive']"),
    'Employee grievance is self-submission only' => str_contains($controller, "canPerform('disciplinary',\$action,\$role)") && str_contains($controller, "\$employeeId=\$isEmployee?(string)\$_SESSION['user']['id']"),
    'Employee audit feed and own report export are scoped' => str_contains($controller, "canPerform('audit','view',\$role)") && str_contains($controller, 'array_filter([$this->employeeModel->findById') && str_contains(file_get_contents($root.'/views/reports.php') ?: '', "canPerform('audit', 'view', (string)\$role)"),
    'Attendance is monitoring-only with no update permission or handler' => !canPerform('attendance','update','HR II') && !canPerform('attendance','update','Admin') && !str_contains($controller, 'updateAttendanceRecord') && !str_contains((string)file_get_contents($root.'/models/EmployeeModel.php'), 'updateAttendanceRecord'),
    'HR II and HR III final status and recruitment acceptance guards exist' => str_contains($controller, "['Paid','Archived']") && str_contains($controller, "['Resolved','Closed']") && str_contains($controller, "canPerform('recruitment', 'accept', \$role)"),
    'HR can delete employee records but not alter privileged accounts' => canPerform('employees','delete','HR I') && str_contains($controller, "canPerform('employees',\$action,\$role)") && str_contains($controller, "strcasecmp(trim((string)(\$target['role'] ?? 'Employee')), 'Employee') !== 0"),
    'Employee directory exposes CSRF-protected permanent deletion' => str_contains((string)file_get_contents($root.'/views/employees.php'), 'class="btn btn-danger employee-delete-button"') && str_contains((string)file_get_contents($root.'/views/employees.php'), 'name="csrf_token"') && str_contains((string)file_get_contents($root.'/views/employees.php'), 'name="employee_action" value="delete"') && str_contains((string)file_get_contents($root.'/models/EmployeeModel.php'), "DELETE FROM employees WHERE id=:id"),
    'HR self-profile edits preserve role and refresh session identity' => !str_contains($controller, "\$payload['role'] = 'Admin';") && str_contains($controller, "\$_SESSION['user']['email'] = \$payload['email'];") && str_contains($controller, "\$_SESSION['user']['name'] = trim(\$payload['first_name'].' '.\$payload['last_name']);"),
    'PostgreSQL duplicate employee ID errors are reported clearly' => str_contains($controller, "['23000', '23505']") && str_contains($controller, 'An account already uses that employee ID.'),
    'CSRF enforcement' => str_contains($controller, 'requireCsrf();'),
    'Email OTP is required before authenticated session creation' => str_contains($controller, 'verifyLoginOtp') && str_contains($controller, 'password_verify($code') && str_contains($controller, "'expires_at' => time() + 300"),
    'OTP email uses authenticated TLS SMTP' => str_contains($smtpMailer, 'STARTTLS') && str_contains($smtpMailer, 'AUTH LOGIN'),
    'Public application JSON response' => str_contains($controller, "Content-Type: application/json"),
    'Public application DB transaction' => str_contains($controller, '$db->beginTransaction();') && str_contains($controller, '$db->commit();'),
    'Recruitment notifications go to Admin, HR I, and Recruitment Admin' => str_contains($controller, "['Admin','HR I',RECRUITMENT_ADMIN_ROLE]") && str_contains($controller, 'createForRoles'),
    'Admin can reset hashed passwords and disable accounts' => canPerform('employees','reset_password','Admin') && str_contains($controller, "empty(\$user['account_enabled'])") && str_contains(file_get_contents($root.'/models/EmployeeModel.php') ?: '', 'password_hash'),
    'Bootstrap never creates sample credentials' => is_file($root.'/bin/bootstrap_admin_interactive.sh') && !str_contains($bootstrap, 'DemoPass'),
    'Dashboard JSON feed' => str_contains($controller, "dashboard_feed") && str_contains($controller, 'renderJsonFeed'),
    'SSE real-time feed' => str_contains($controller, 'text/event-stream') && str_contains($controller, 'renderRealtimeStream') && str_contains($controller, 'overtime_updated'),
    'Recruitment live dashboard polling' => str_contains(file_get_contents($root.'/assets/js/app.js') ?: '', 'setInterval(fallbackRefresh, 10000)'),
    'Recruitment live alert' => str_contains(file_get_contents($root.'/assets/js/app.js') ?: '', 'showRecruitmentAlert'),
    'Public form AJAX' => str_contains(file_get_contents($root.'/assets/js/site.js') ?: '', "Accept: 'application/json'") || str_contains(file_get_contents($root.'/assets/js/site.js') ?: '', 'Accept'),
    'Prepared statements' => str_contains(file_get_contents($root.'/config/database.php') ?: '', 'ATTR_EMULATE_PREPARES'),
    'Secure session cookies' => str_contains(file_get_contents($root.'/config/app.php') ?: '', "'httponly'=>true") && str_contains(file_get_contents($root.'/config/app.php') ?: '', "'samesite'=>'Strict'"),
    'Audit logging' => str_contains($controller, '$this->auditLog->record'),
    'Claude integration' => is_file($root.'/services/ClaudeAnalyticsService.php'),
    'SMS integration' => is_file($root.'/services/SmsService.php'),
    'St Agnes branding' => str_contains(file_get_contents($root.'/index.php') ?: '', 'St. Agnes Academy'),
];
foreach ($checks as $label=>$ok) if (!$ok) $errors[] = 'Integration/security check failed: '.$label;

$sql = file_get_contents($root.'/supabase_realtime.sql') ?: '';
foreach (['employees','recruitment','attendance','leave_requests','overtime_requests','payroll','benefits','performance_reviews','performance_feedback','credentials','workload_assignments','sms_logs','audit_logs','training_records','disciplinary_actions','notifications'] as $table) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS public\.'.$table.'\s*\(/i', $sql)) $errors[] = 'Supabase schema missing table: '.$table;
}
if (!str_contains($sql, "'HR I'") || !str_contains($sql, "'HR IV'") || !str_contains($sql, "'Employee'")) $errors[] = 'RBAC roles are incomplete in Supabase policies.';
if (!str_contains($sql, 'insert into public.hrms_schema_version(version) values (1)') || !str_contains($sql, 'account_enabled boolean not null default true')) $errors[] = 'Supabase schema version or account enablement is missing.';
if (!str_contains($sql, 'ai_summary') || !str_contains($sql, 'burnout_risk')) $errors[] = 'AI/workload fields missing from performance schema.';
if (preg_match('/^\s*DROP\s+TABLE\b/im', $sql)) $errors[] = 'Supabase schema must not drop application tables.';

$phpFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $f) if ($f->isFile() && $f->getExtension()==='php') $phpFiles[]=$f->getPathname();
foreach ($phpFiles as $file) {
    $output=[]; $code=0; exec('php -l '.escapeshellarg($file).' 2>&1', $output, $code);
    if ($code!==0) $errors[]='PHP syntax error: '.str_replace($root.'/','',$file).' :: '.implode(' ',$output);
}

if ($errors) {
    echo "SECURE MVP STATIC VERIFICATION: FAIL\n";
    foreach ($errors as $e) echo "ERROR: {$e}\n";
    foreach ($warnings as $w) echo "WARNING: {$w}\n";
    exit(1);
}

echo "SECURE MVP STATIC VERIFICATION: PASS\n";
echo "Modules checked: ".count($pages)." views + authentication, recruitment, real-time dashboard, notifications, attendance, leave, payroll, benefits, performance, credentials, training, disciplinary, reports, profile, settings.\n";
if ($warnings) foreach ($warnings as $w) echo "WARNING: {$w}\n";
echo "Note: this script checks static contracts; bin/verify_mvp.php and bin/verify_dashboard.php exercise the live Supabase schema.\n";
