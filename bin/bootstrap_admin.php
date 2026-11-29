<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__.'/../config/app.php';

$role = trim((string)(getenv('BOOTSTRAP_ADMIN_ROLE') ?: 'Admin'));
if (!in_array($role, ['Admin', RECRUITMENT_ADMIN_ROLE], true)) {
    fwrite(STDERR, "Initial account role must be Admin or Recruitment Admin.\n");
    exit(2);
}

$fields = [
    'email' => trim((string)getenv('BOOTSTRAP_ADMIN_EMAIL')),
    'password' => (string)getenv('BOOTSTRAP_ADMIN_PASSWORD'),
    'employee_id' => trim((string)getenv('BOOTSTRAP_ADMIN_EMPLOYEE_ID')),
    'first_name' => trim((string)getenv('BOOTSTRAP_ADMIN_FIRST_NAME')),
    'last_name' => trim((string)getenv('BOOTSTRAP_ADMIN_LAST_NAME')),
    'department' => trim((string)getenv('BOOTSTRAP_ADMIN_DEPARTMENT')),
    'position' => trim((string)getenv('BOOTSTRAP_ADMIN_POSITION')),
];

if (in_array('', $fields, true)) {
    fwrite(STDERR, "Initial account setup requires email, password, employee ID, first name, last name, department, and position. Use bin/bootstrap_admin_interactive.sh.\n");
    exit(2);
}
if (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 255) {
    fwrite(STDERR, "Initial account email is invalid.\n");
    exit(2);
}
foreach (['employee_id' => 20, 'first_name' => 100, 'last_name' => 100, 'department' => 100, 'position' => 100] as $field => $maxLength) {
    if (strlen($fields[$field]) > $maxLength) {
        fwrite(STDERR, "Initial account {$field} exceeds its maximum length.\n");
        exit(2);
    }
}
if (
    strlen($fields['password']) < 12
    || !preg_match('/[A-Z]/', $fields['password'])
    || !preg_match('/[a-z]/', $fields['password'])
    || !preg_match('/\d/', $fields['password'])
) {
    fwrite(STDERR, "Initial account password must be at least 12 characters with upper/lowercase letters and a number.\n");
    exit(2);
}

$db = getDatabaseConnection();
if (!$db) {
    fwrite(STDERR, "Initial account setup failed: database connection unavailable.\n");
    exit(1);
}

$lockAcquired = false;
$exitStatus = 0;
$lockName = 'hrms_initial_admin_bootstrap';
try {
    $lock = $db->prepare('SELECT pg_try_advisory_lock(hashtext(:lock_name))');
    $lock->execute(['lock_name' => $lockName]);
    $lockAcquired = in_array(strtolower((string)$lock->fetchColumn()), ['1', 't', 'true'], true);
    if (!$lockAcquired) {
        throw new RuntimeException('Could not acquire the initial Admin setup lock.');
    }

    $activeAdminCount = (int)$db->query("SELECT COUNT(*) FROM employees WHERE role IN ('Admin','Recruitment Admin') AND account_enabled=true AND status<>'Resigned'")->fetchColumn();
    if ($activeAdminCount > 0) {
        fwrite(STDOUT, "An active Admin or Recruitment Admin already exists; no account was changed.\n");
    } else {
        $duplicate = $db->prepare('SELECT 1 FROM employees WHERE LOWER(email)=LOWER(:email) OR LOWER(employee_id)=LOWER(:employee_id) LIMIT 1');
        $duplicate->execute(['email' => $fields['email'], 'employee_id' => $fields['employee_id']]);
        if ($duplicate->fetchColumn()) {
            throw new RuntimeException('The email address or employee ID already belongs to an existing account.');
        }

        $db->beginTransaction();
        $id = generateUuid();
        $insert = $db->prepare(
            'INSERT INTO employees (id, employee_uuid, employee_id, first_name, last_name, full_name, email, password, position, role, department, status, account_enabled, date_hired) '
            . 'VALUES (:id, :employee_uuid, :employee_id, :first_name, :last_name, :full_name, :email, :password, :position, :role, :department, :status, true, CURRENT_DATE)'
        );
        $insert->execute([
            'id' => $id,
            'employee_uuid' => $id,
            'employee_id' => $fields['employee_id'],
            'first_name' => $fields['first_name'],
            'last_name' => $fields['last_name'],
            'full_name' => trim($fields['first_name'].' '.$fields['last_name']),
            'email' => $fields['email'],
            'password' => password_hash($fields['password'], PASSWORD_DEFAULT),
            'position' => $fields['position'],
            'role' => $role,
            'department' => $fields['department'],
            'status' => 'Active',
        ]);
        $db->commit();
        fwrite(STDOUT, "{$role} account created successfully for {$fields['email']}.\n");
    }
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('Initial account setup failed: '.$e->getMessage());
    fwrite(STDERR, 'Initial account setup failed: '.$e->getMessage()."\n");
    $exitStatus = 1;
} finally {
    if ($lockAcquired) {
        $unlock = $db->prepare('SELECT pg_advisory_unlock(hashtext(:lock_name))');
        $unlock->execute(['lock_name' => $lockName]);
    }
}

if ($exitStatus !== 0) exit($exitStatus);
