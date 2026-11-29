<?php
declare(strict_types=1);
require __DIR__.'/../config/app.php';

$db=getDatabaseConnection();
if(!$db){fwrite(STDERR,"FAIL: database connection unavailable\n");exit(1);}

$tables=['hrms_schema_version','employees','recruitment','attendance','leave_requests','overtime_requests','payroll','benefits','performance_reviews','performance_feedback','credentials','workload_assignments','training_records','disciplinary_actions','notifications','sms_logs','audit_logs'];
$stmt=$db->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='public' AND table_name IN (".implode(',',array_fill(0,count($tables),'?')).")");
$stmt->execute($tables);
if((int)$stmt->fetchColumn()!==count($tables)){fwrite(STDERR,"FAIL: required HRMS tables are missing\n");exit(1);}

$version=$db->query('SELECT MAX(version) FROM public.hrms_schema_version')->fetchColumn();
if((int)$version!==1){fwrite(STDERR,"FAIL: expected Supabase HRMS schema version 1, found ".$version.PHP_EOL);exit(1);}
$accountEnabled=$db->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='public' AND table_name='employees' AND column_name='account_enabled'")->fetchColumn();
if((int)$accountEnabled!==1){fwrite(STDERR,"FAIL: employee account enablement field is missing\n");exit(1);}

$checks=[
 'postgresql_version'=>'SELECT current_setting(\'server_version\')',
 'recruitment_count'=>'SELECT COUNT(*) FROM recruitment',
 'credential_count'=>'SELECT COUNT(*) FROM credentials',
 'feedback_count'=>'SELECT COUNT(*) FROM performance_feedback',
 'overtime_count'=>'SELECT COUNT(*) FROM overtime_requests',
 'workload_count'=>'SELECT COUNT(*) FROM workload_assignments',
];
foreach($checks as $name=>$sql){$q=$db->prepare($sql);$q->execute();$value=$q->fetchColumn();echo $name.': '.$value.PHP_EOL;}
echo "PASS: St. Agnes Academy HRMS MVP database checks completed.".PHP_EOL;
