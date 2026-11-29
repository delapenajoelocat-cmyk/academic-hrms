<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/app.php';

if (!isset($argv[1]) || !in_array($argv[1], ['dashboard','all'], true)) {
    fwrite(STDERR, "Usage: php bin/verify_dashboard.php dashboard|all\n");
    exit(2);
}

$db = getDatabaseConnection();
if (!$db) { fwrite(STDERR, "Database unavailable.\n"); exit(1); }

$required = ['employees','attendance','leave_requests','overtime_requests','payroll','recruitment','notifications'];
foreach ($required as $table) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name=:table");
    $stmt->execute(['table'=>$table]);
    if (!(int)$stmt->fetchColumn()) { fwrite(STDERR, "Missing table: {$table}\n"); exit(1); }
}

$model = new EmployeeModel();
$stats = $model->dashboardStats('', true);
foreach (['total_employees','active_employees','attendance','pending_leave','payroll_ready','open_recruitment'] as $key) {
    if (!array_key_exists($key, $stats)) { fwrite(STDERR, "Missing dashboard metric: {$key}\n"); exit(1); }
}

echo "Dashboard database checks passed.\n";
