<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];

$views = [
    'payroll' => ['edit-payroll', 'payrollModal'],
    'benefits' => ['edit-benefit', 'benefitModal'],
    'training' => ['edit-training', 'trainingModal'],
    'disciplinary' => ['edit-disciplinary', 'disciplinaryModal'],
    'recruitment' => ['edit-recruitment', 'recruitmentModal'],
    'credentials' => ['edit-credential', 'credentialModal'],
];

foreach ($views as $view => [$action, $modal]) {
    $source = (string) @file_get_contents($root . '/views/' . $view . '.php');
    if ($source === '') {
        $errors[] = "Missing view source: {$view}";
        continue;
    }
    if (!str_contains($source, 'data-action="' . $action . '"')) {
        $errors[] = "{$view} is missing its edit control.";
    }
    if (!str_contains($source, 'id="' . $modal . '" data-create-action="create"')) {
        $errors[] = "{$view} modal is not configured for clean create/edit resets.";
    }
}

$employeeModel = (string) @file_get_contents($root . '/models/EmployeeModel.php');
$controller = (string) @file_get_contents($root . '/controllers/PageController.php');
$appConfig = (string) @file_get_contents($root . '/config/app.php');
$htaccess = (string) @file_get_contents($root . '/.htaccess');
$dashboard = (string) @file_get_contents($root . '/views/dashboard.php');
$js = (string) @file_get_contents($root . '/assets/js/app.js');
$schema = (string) @file_get_contents($root . '/supabase_realtime.sql');
$attendanceView = (string) @file_get_contents($root . '/views/attendance.php');

$checks = [
    'Employee role persists on update' => str_contains($employeeModel, 'role = :role'),
    'HR preserves existing role on employee update' => str_contains($controller, "\$payload['role'] = (string)(\$existing['role'] ?? 'Employee')"),
    'Dashboard initial recruitment KPI' => str_contains($controller, "'recruitment_new'") && str_contains($dashboard, 'data-live-stat'),
    'Recruitment Admin receives HR I dashboard statistics and live updates' => str_contains($dashboard, "in_array(\$role, ['HR I', RECRUITMENT_ADMIN_ROLE], true)") && str_contains($controller, 'in_array($role,HR_ROLES,true)') && !str_contains($controller, '$role === RECRUITMENT_ADMIN_ROLE'),
    'Dashboard live activity UI' => str_contains($dashboard, 'data-live-activity') && str_contains($js, 'data.recent_activity'),
    'Live feed detects employee changes' => str_contains($controller, 'employees_updated'),
    'Live feed detects performance changes' => str_contains($controller, 'performance_updated'),
    'Live feed detects training changes' => str_contains($controller, 'training_updated'),
    'Live feed detects disciplinary changes' => str_contains($controller, 'disciplinary_updated'),
    'CSP permits the pinned Supabase client consistently' => str_contains($appConfig, 'https://cdn.jsdelivr.net') && str_contains($htaccess, 'https://cdn.jsdelivr.net'),
    'CSP permits Supabase Realtime' => str_contains($appConfig, 'wss://*.supabase.co') && str_contains($htaccess, 'wss://*.supabase.co'),
    'Payroll database amount guardrail' => str_contains($schema, 'basic_salary numeric(12,2) not null check (basic_salary >= 0)'),
    'Payroll deduction components match their total' => str_contains($schema, 'payroll_deduction_components_check') && str_contains($employeeModel, 'sss_contribution=:sss_contribution') && str_contains($employeeModel, 'other_deductions=:other_deductions'),
    'Attendance table is monitoring-only with no row actions' => !str_contains($attendanceView, 'attendance_action" value="update"') && !str_contains($attendanceView, 'attendance_id') && !str_contains($attendanceView, 'Actions</th>'),
    'Benefit database uniqueness guardrail' => str_contains($schema, 'unique(employee_id,benefit_name)'),
    'Photo upload excludes GIF' => str_contains($controller, "['image/jpeg'=>'jpg','image/png'=>'png']"),
];

foreach ($checks as $label => $ok) {
    if (!$ok) $errors[] = 'UI/integration/security check failed: ' . $label;
}

if ($errors) {
    echo "UI + INTEGRATION VERIFICATION: FAIL\n";
    foreach ($errors as $error) echo "ERROR: {$error}\n";
    exit(1);
}

echo "UI + INTEGRATION VERIFICATION: PASS\n";
echo "Edit controls, modal lifecycle, role safety, live dashboard coverage, CSP consistency, upload restrictions, and database guardrails are present.\n";
