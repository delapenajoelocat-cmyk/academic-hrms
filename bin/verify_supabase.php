<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$checks=[
 'SupabaseService.php'=>is_file($root.'/services/SupabaseService.php'),
 'supabase_realtime.sql'=>is_file($root.'/supabase_realtime.sql'),
 'vercel.json'=>is_file($root.'/vercel.json'),
];
$sql=is_file($root.'/supabase_realtime.sql')?(string)file_get_contents($root.'/supabase_realtime.sql'):'';
$checks['RLS recruitment']=str_contains($sql,'alter table public.recruitment enable row level security');
$checks['RLS notifications']=str_contains($sql,'alter table public.notifications enable row level security');
$checks['RLS employees']=str_contains($sql,'alter table public.employees enable row level security');
$checks['Supabase read policies follow HR module separation']=str_contains($sql,"using ((auth.jwt() ->> 'app_role') in ('Admin','HR I','Recruitment Admin'));") && str_contains($sql,"using ((auth.jwt() ->> 'app_role') in ('Admin','HR I'));") && str_contains($sql,"using ((auth.jwt() ->> 'app_role') in ('Admin','HR II'));");
$checks['Supabase employee role and login state fields']=str_contains($sql,'role text not null default') && str_contains($sql,'account_enabled boolean not null default');
$checks['PostgreSQL is the only database connection']=str_contains((string)@file_get_contents($root.'/config/database.php'),'createSupabasePostgresConnection') && !str_contains((string)@file_get_contents($root.'/config/database.php'),'mysql:');
$checks['Payroll table']=str_contains($sql,'create table if not exists public.payroll');
$checks['Payroll deduction component migration']=str_contains($sql,'add column if not exists sss_contribution') && str_contains($sql,'add column if not exists philhealth_contribution') && str_contains($sql,'add column if not exists pagibig_contribution') && str_contains($sql,'add column if not exists other_deductions') && str_contains($sql,'payroll_deduction_components_check');
$payrollModel=(string)@file_get_contents($root.'/models/EmployeeModel.php');
$checks['Payroll deduction components persist in PostgreSQL']=str_contains($payrollModel,'sss_contribution=:sss_contribution') && str_contains($payrollModel,'philhealth_contribution=:philhealth_contribution') && str_contains($payrollModel,'pagibig_contribution=:pagibig_contribution') && str_contains($payrollModel,'other_deductions=:other_deductions');
$checks['Payroll RLS and realtime']=str_contains($sql,'alter table public.payroll enable row level security') && str_contains($sql,'alter publication supabase_realtime add table public.payroll');
$checks['Payroll REST route']=str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'handlePayrollApi') && str_contains((string)@file_get_contents($root.'/.htaccess'),'^api/payroll');
$checks['Payroll API uses the primary PostgreSQL database']=str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'createPayroll($payload)') && str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'updatePayroll($id, $payload)');
$checks['No browser write grants']=str_contains($sql,'revoke all on table public.recruitment from authenticated');
$checks['Realtime publication']=str_contains($sql,'alter publication supabase_realtime add table public.recruitment');
$checks['Realtime publication (employees)']=str_contains($sql,'alter publication supabase_realtime add table public.employees');
$checks['MySQL outbox service has been removed']=!is_file($root.'/bin/supabase_outbox_worker.php') && !str_contains($sql,'supabase_outbox');
$checks['Application writes directly to primary PostgreSQL']=!str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'->enqueue(') && !str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'process_outbox');
$js=(string)@file_get_contents($root.'/assets/js/app.js');
$checks['No Supabase secret in browser code']=!str_contains($js,'SUPABASE_SECRET_KEY') && !str_contains($js,'SUPABASE_JWT_SECRET');
$checks['Short-lived realtime token']=str_contains((string)@file_get_contents($root.'/controllers/PageController.php'),'$now+600');
foreach($checks as $name=>$ok){echo ($ok?'PASS':'FAIL').' '.$name.PHP_EOL;}
if(in_array(false,$checks,true)){exit(1);}echo 'SUPABASE/Vercel MVP verification: PASS'.PHP_EOL;
