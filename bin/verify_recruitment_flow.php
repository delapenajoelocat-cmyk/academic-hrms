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
    $insert = $db->prepare('INSERT INTO recruitment (id,candidate_name,department,status,email,phone,position,cover_message) VALUES (:id,:name,:department,:status,:email,:phone,:position,:message)');
    $insert->execute([
        'id'=>$id,'name'=>'MVP Integration Test','department'=>'Human Resources','status'=>'New',
        'email'=>'mvp-integration-test@example.invalid','phone'=>'','position'=>'Teacher','message'=>'Transactional verification only.'
    ]);
    $recipients = $db->query("SELECT id FROM employees WHERE role IN ('Admin','Recruitment Admin','HR I') AND account_enabled=true AND status<>'Resigned'")->fetchAll(PDO::FETCH_COLUMN);
    $notify = $db->prepare('INSERT INTO notifications (id,user_id,message,type,is_read) VALUES (:id,:user_id,:message,:type,false)');
    foreach ($recipients as $userId) {
        $notify->execute(['id'=>generateUuid(),'user_id'=>$userId,'message'=>'MVP integration test notification.','type'=>'recruitment']);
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
