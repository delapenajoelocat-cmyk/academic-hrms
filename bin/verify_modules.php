<?php
declare(strict_types=1);
$root=dirname(__DIR__);$errors=[];
$modules=[
 'employees'=>['Employee Information & Records Management','employees'],
 'recruitment'=>['Recruitment & Hiring','recruitment'],
 'attendance'=>['Time & Attendance Monitoring','attendance'],
 'leave'=>['Leave & Overtime Management','leave'],
 'payroll'=>['Payroll & Compensation','payroll'],
 'performance'=>['Performance Evaluation System','performance'],
 'training'=>['Training & Development','training'],
 'benefits'=>['Employee Benefits & Welfare','benefits'],
 'disciplinary'=>['Disciplinary Actions & Grievance Handling','disciplinary'],
 'reports'=>['Reports, Analytics, and Audit','reports'],
];
$sidebar=file_get_contents($root.'/views/partials/sidebar.php')?:'';$controller=file_get_contents($root.'/controllers/PageController.php')?:'';$model=file_get_contents($root.'/models/EmployeeModel.php')?:'';$schema=file_get_contents($root.'/supabase_realtime.sql')?:'';$permissions=file_get_contents($root.'/config/permissions.php')?:'';
foreach($modules as $key=>[$label,$route]){
 if(!is_file($root.'/views/'.$key.'.php'))$errors[]="Missing module view: $key";
 if(!str_contains($sidebar,"'{$key}'=>"))$errors[]="Missing Admin/HR sidebar route: $key";
 if(!str_contains($permissions,"'{$key}'") && $key!=='reports')$errors[]="Permission map missing module: $key";
}
foreach(['payroll_action','benefit_action','training_action','disciplinary_action','employee_action','recruitment_action','attendance_action','leave_action','performance_action','credential_action'] as $action) if(!str_contains($controller,"\$_POST['$action']"))$errors[]="Missing POST handler: $action";
foreach(['createPayroll','createBenefit','createTraining','createDisciplinary','createOvertimeRequest'] as $method) if(!str_contains($model,"function $method"))$errors[]="Missing model method: $method";
foreach(['employees','recruitment','attendance','leave_requests','overtime_requests','payroll','benefits','performance_reviews','performance_feedback','training_records','credentials','disciplinary_actions','notifications','audit_logs','sms_logs','workload_assignments'] as $table) if(!preg_match('/CREATE TABLE IF NOT EXISTS public\.'.preg_quote($table,'/').'\s*\(/i',$schema))$errors[]="Missing Supabase table: $table";
if(!str_contains(strtolower($schema),'insert into public.hrms_schema_version(version) values (1)'))$errors[]='Supabase schema version marker is missing.';
if(!str_contains($schema,"'HR IV'")||!str_contains($schema,"'Employee'"))$errors[]='The supported account roles are missing from Supabase policies.';
if(!str_contains($controller,'createForRoles')||!str_contains($controller,"['Admin','HR I',RECRUITMENT_ADMIN_ROLE]"))$errors[]='Public recruitment notification integration missing.';
if(!str_contains($controller,'$db->beginTransaction();')||!str_contains($controller,'$db->commit();'))$errors[]='Public recruitment transaction missing.';
$recruitmentHandlerStart=strpos($controller,'private function handleRecruitmentAction(): void');
$recruitmentHandlerEnd=strpos($controller,'private function assertUuid(', (int)$recruitmentHandlerStart);
$recruitmentHandler=$recruitmentHandlerStart!==false&&$recruitmentHandlerEnd!==false?substr($controller,$recruitmentHandlerStart,$recruitmentHandlerEnd-$recruitmentHandlerStart):'';
$deleteBranchPosition=strpos($recruitmentHandler,"if (\$action === 'delete')");
$deleteRecordPosition=strpos($recruitmentHandler,"\$this->recruitmentModel->delete(\$applicantId)");
$candidateValidationPosition=strpos($recruitmentHandler,"\$payload['candidate_name'] === ''");
if($deleteBranchPosition===false||$deleteRecordPosition===false||$candidateValidationPosition===false||$deleteBranchPosition>$candidateValidationPosition||$deleteRecordPosition>$candidateValidationPosition)$errors[]='Recruitment delete must run before create/update field validation.';
if(!str_contains($recruitmentHandler,"\$this->recruitmentModel->create(\$payload)")||!str_contains($recruitmentHandler,"\$this->recruitmentModel->update(\$applicantId,\$payload)"))$errors[]='Recruitment create/update actions are missing.';
$js=file_get_contents($root.'/assets/js/app.js')?:'';$liveUpdates=file_get_contents($root.'/views/partials/live_updates.php')?:'';$site=file_get_contents($root.'/assets/js/site.js')?:'';
foreach(['setInterval(fallbackRefresh, 10000)','showRecruitmentAlert'] as $x)if(!str_contains($js,$x))$errors[]="Realtime dashboard integration missing: $x";
if(!str_contains($liveUpdates,'dashboard_feed'))$errors[]='Dashboard feed endpoint integration missing.'; foreach(["Accept: 'application/json'",'applicationResultModal','fetch(form.action'] as $x)if(!str_contains($site,$x))$errors[]="Landing application AJAX integration missing: $x";
if($errors){echo "REQUESTED MODULE STRUCTURE VERIFICATION: FAIL\n";foreach($errors as $e)echo "ERROR: $e\n";exit(1);}echo "REQUESTED MODULE STRUCTURE VERIFICATION: PASS\n";echo "Found 10 module views, secured route/action hooks, model methods, and Supabase schema declarations. This check does not exercise live CRUD operations.\n";
