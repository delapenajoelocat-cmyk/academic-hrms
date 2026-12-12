<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/app.php';

$db = getDatabaseConnection();
if (!$db) { fwrite(STDERR, "Supabase PostgreSQL database unavailable.\n"); exit(1); }

$required = ['employees','recruitment','notifications','audit_logs'];
foreach ($required as $table) {
    $stmt = $db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name=:table");
    $stmt->execute(['table'=>$table]);
    if ((int)$stmt->fetchColumn() !== 1) { fwrite(STDERR, "Missing required table: {$table}\n"); exit(1); }
}

$roles = $db->query("SELECT role, COUNT(*) AS total FROM employees WHERE account_enabled=true AND status<>'Resigned' AND role IN ('Admin','Recruitment Admin','HR I') GROUP BY role")->fetchAll();
$roleCounts = ['Admin'=>0,'Recruitment Admin'=>0,'HR I'=>0];
foreach ($roles as $row) $roleCounts[(string)$row['role']] = (int)$row['total'];
if (array_sum($roleCounts) < 1) {
    fwrite(STDERR, "A sign-in-capable recruitment manager account is required for this integration test.\n"); exit(1);
}

$beforeRecruitment = (int)$db->query('SELECT COUNT(*) FROM recruitment')->fetchColumn();
$beforeNotifications = (int)$db->query('SELECT COUNT(*) FROM notifications')->fetchColumn();

$db->beginTransaction();
try {
    $id = generateUuid();
    $recruitment = new RecruitmentModel();
    $recruitment->create([
        'id'=>$id,
        'candidate_name'=>'MVP Integration Test',
        'department'=>'Human Resources',
        'status'=>'New',
        'email'=>'mvp-integration-test@example.invalid',
        'phone'=>'',
        'position'=>'Teacher',
        'cover_message'=>'Transactional verification only.',
        'resume_path'=>null,
        'resume_name'=>null,
    ]);
    $savedApplicants = $recruitment->all();
    if (!array_filter($savedApplicants, static fn(array $applicant): bool => ($applicant['id'] ?? '') === $id)) {
        throw new RuntimeException('The newly created applicant was not returned by the recruitment list query.');
    }

    $recipientRoles = ['Admin','HR I',RECRUITMENT_ADMIN_ROLE];
    $placeholders = implode(',', array_fill(0, count($recipientRoles), '?'));
    $recipientQuery = $db->prepare("SELECT id FROM employees WHERE role IN ($placeholders) AND account_enabled=true AND status<>'Resigned'");
    $recipientQuery->execute($recipientRoles);
    $recipients = $recipientQuery->fetchAll(PDO::FETCH_COLUMN);
    if (!$recipients) throw new RuntimeException('An active recruitment notification recipient is required for this integration test.');

    $testMessage = 'Recruitment verification '.$id;
    $notificationCount = (new NotificationModel())->createForRoles(
        $recipientRoles,
        $testMessage,
        'recruitment'
    );
    if ($notificationCount !== count($recipients)) {
        throw new RuntimeException('Recruitment notification count did not match the eligible recipients.');
    }
    $verifyNotifications = $db->prepare("SELECT COUNT(*) FROM notifications WHERE message=:message AND type='recruitment' AND is_read=false");
    $verifyNotifications->execute(['message'=>$testMessage]);
    if ((int)$verifyNotifications->fetchColumn() !== count($recipients)) {
        throw new RuntimeException('Expected recruitment notifications were not inserted.');
    }
    $db->rollBack();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Recruitment transaction test failed: '.$e->getMessage()."\n"); exit(1);
}

$afterRecruitment = (int)$db->query('SELECT COUNT(*) FROM recruitment')->fetchColumn();
$afterNotifications = (int)$db->query('SELECT COUNT(*) FROM notifications')->fetchColumn();
if ($beforeRecruitment !== $afterRecruitment || $beforeNotifications !== $afterNotifications) {
    fwrite(STDERR, "Rollback verification failed.\n"); exit(1);
}

echo "RECRUITMENT INTEGRATION VERIFICATION: PASS\n";
echo "Sign-in-capable Admin recipients: {$roleCounts['Admin']}\n";
echo "Sign-in-capable Recruitment Admin recipients: {$roleCounts['Recruitment Admin']}\n";
echo "Sign-in-capable HR I recipients: {$roleCounts['HR I']}\n";
echo "Transactional insert + notification + rollback: PASS\n";
