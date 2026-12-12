-- St. Agnes Academy HRMS - Supabase PostgreSQL schema.
-- This file maintains the Supabase schema used by the PHP HRMS and Realtime.
-- It does not drop existing data.

create extension if not exists pgcrypto;

create table if not exists public.recruitment (
  id uuid primary key,
  candidate_name text not null,
  department text not null default 'Administration',
  status text not null default 'New' check (status in ('New','Shortlisted','Interview','Accepted','Rejected')),
  email text not null,
  phone text not null default '',
  position text not null default 'Teacher',
  cover_message text not null default '',
  resume_path text,
  resume_name text,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.notifications (
  id uuid primary key,
  user_id uuid not null,
  message text not null,
  type text not null default 'system',
  is_read boolean not null default false,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.employees (
  id uuid primary key default gen_random_uuid(),
  employee_uuid uuid not null,
  employee_id text not null default '',
  email text not null default '',
  full_name text not null default '',
  department text not null default '',
  position text not null default '',
  role text not null default 'Employee',
  status text not null default 'Active',
  account_enabled boolean not null default true,
  event text not null default 'created' check (event in ('created','updated')),
  created_at timestamptz not null default now()
);

alter table public.employees
  add column if not exists email text not null default '',
  add column if not exists role text not null default 'Employee',
  add column if not exists account_enabled boolean not null default true,
  add column if not exists password_changed_at timestamptz not null default now();

create table if not exists public.password_reset_tokens (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  token_hash char(64) not null unique check (token_hash ~ '^[0-9a-f]{64}$'),
  email_hash char(64) not null check (email_hash ~ '^[0-9a-f]{64}$'),
  created_at timestamptz not null default now(),
  expires_at timestamptz not null,
  used_at timestamptz,
  constraint password_reset_token_expiry_check check (expires_at > created_at)
);

create index if not exists password_reset_tokens_employee_created_idx
  on public.password_reset_tokens (employee_id, created_at desc);

alter table public.password_reset_tokens enable row level security;
revoke all on public.password_reset_tokens from public, anon, authenticated;

create table if not exists public.payroll (
  id uuid primary key,
  employee_uuid uuid not null,
  pay_period date not null,
  basic_salary numeric(12,2) not null check (basic_salary >= 0),
  deductions numeric(12,2) not null check (deductions >= 0 and deductions <= basic_salary),
  sss_contribution numeric(12,2) not null default 0,
  philhealth_contribution numeric(12,2) not null default 0,
  pagibig_contribution numeric(12,2) not null default 0,
  other_deductions numeric(12,2) not null default 0,
  net_pay numeric(12,2) generated always as (basic_salary - deductions) stored,
  status text not null default 'Ready' check (status in ('Ready','Processing','Paid','On Hold','Archived')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique (employee_uuid, pay_period),
  constraint payroll_deduction_components_check check (
    deductions = sss_contribution + philhealth_contribution + pagibig_contribution + other_deductions
    and sss_contribution >= 0
    and philhealth_contribution >= 0
    and pagibig_contribution >= 0
    and other_deductions >= 0
  )
);

alter table public.payroll
  add column if not exists sss_contribution numeric(12,2) not null default 0,
  add column if not exists philhealth_contribution numeric(12,2) not null default 0,
  add column if not exists pagibig_contribution numeric(12,2) not null default 0,
  add column if not exists other_deductions numeric(12,2) not null default 0;

update public.payroll
set other_deductions = deductions - sss_contribution - philhealth_contribution - pagibig_contribution
where deductions >= sss_contribution + philhealth_contribution + pagibig_contribution
  and other_deductions <> deductions - sss_contribution - philhealth_contribution - pagibig_contribution;

do $$
begin
  if not exists (
    select 1 from pg_constraint
    where conrelid = 'public.payroll'::regclass
      and conname = 'payroll_deduction_components_check'
  ) then
    alter table public.payroll
      add constraint payroll_deduction_components_check check (
        deductions = sss_contribution + philhealth_contribution + pagibig_contribution + other_deductions
        and sss_contribution >= 0
        and philhealth_contribution >= 0
        and pagibig_contribution >= 0
        and other_deductions >= 0
      );
  end if;
end $$;

create index if not exists recruitment_created_idx on public.recruitment(created_at desc);
create index if not exists recruitment_status_idx on public.recruitment(status);
create index if not exists notifications_user_created_idx on public.notifications(user_id, created_at desc);
create index if not exists employees_uuid_created_idx on public.employees(employee_uuid, created_at desc);
create index if not exists payroll_employee_period_idx on public.payroll(employee_uuid, pay_period desc);

create or replace function public.set_updated_at()
returns trigger
language plpgsql
security invoker
as $$
begin
  new.updated_at = now();
  return new;
end;
$$;

drop trigger if exists recruitment_set_updated_at on public.recruitment;
create trigger recruitment_set_updated_at
before update on public.recruitment
for each row execute function public.set_updated_at();

drop trigger if exists notifications_set_updated_at on public.notifications;
create trigger notifications_set_updated_at
before update on public.notifications
for each row execute function public.set_updated_at();

drop trigger if exists payroll_set_updated_at on public.payroll;
create trigger payroll_set_updated_at
before update on public.payroll
for each row execute function public.set_updated_at();

alter table public.recruitment enable row level security;
alter table public.notifications enable row level security;
alter table public.employees enable row level security;
alter table public.payroll enable row level security;

revoke all on table public.recruitment from anon;
revoke all on table public.notifications from anon;
revoke all on table public.employees from anon;
revoke all on table public.payroll from anon;
revoke all on table public.recruitment from authenticated;
revoke all on table public.notifications from authenticated;
revoke all on table public.employees from authenticated;
revoke all on table public.payroll from authenticated;
grant select on table public.recruitment to authenticated;
grant select on table public.notifications to authenticated;
grant select on table public.employees to authenticated;
grant select on table public.payroll to authenticated;


drop policy if exists recruitment_admin_hr_select on public.recruitment;
create policy recruitment_admin_hr_select
on public.recruitment
for select
to authenticated
using ((auth.jwt() ->> 'app_role') in ('Admin','HR I','Recruitment Admin'));

drop policy if exists notifications_owner_select on public.notifications;
create policy notifications_owner_select
on public.notifications
for select
to authenticated
using ((auth.uid()) = user_id and (auth.jwt() ->> 'app_role') in ('Admin','Recruitment Admin','HR I','HR II','HR III','HR IV','Employee'));

drop policy if exists employees_admin_hr_select on public.employees;
create policy employees_admin_hr_select
on public.employees
for select
to authenticated
using ((auth.jwt() ->> 'app_role') in ('Admin','HR I'));

drop policy if exists payroll_admin_hr_select on public.payroll;
create policy payroll_admin_hr_select
on public.payroll
for select
to authenticated
using ((auth.jwt() ->> 'app_role') in ('Admin','HR II'));

drop policy if exists payroll_employee_self_select on public.payroll;
create policy payroll_employee_self_select
on public.payroll
for select
to authenticated
using ((employee_uuid = auth.uid()) and (auth.jwt() ->> 'app_role') = 'Employee');

-- Enable Postgres Changes for dashboard subscriptions.
do $$
begin
  if not exists (
    select 1
    from pg_publication_tables
    where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'recruitment'
  ) then
    alter publication supabase_realtime add table public.recruitment;
  end if;
  if not exists (
    select 1
    from pg_publication_tables
    where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'notifications'
  ) then
    alter publication supabase_realtime add table public.notifications;
  end if;
  if not exists (
    select 1
    from pg_publication_tables
    where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'employees'
  ) then
    alter publication supabase_realtime add table public.employees;
  end if;
  if not exists (
    select 1
    from pg_publication_tables
    where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'payroll'
  ) then
    alter publication supabase_realtime add table public.payroll;
  end if;
end $$;

-- Never grant INSERT/UPDATE/DELETE to browser roles. The PHP application uses
-- its PostgreSQL connection for controlled writes.

-- Keep the employee table private to the application and publish only approved
-- Realtime changes to authorized clients.
alter table public.employees
  alter column employee_uuid drop not null,
  add column if not exists full_name text not null default '',
  add column if not exists first_name text not null default '',
  add column if not exists last_name text not null default '',
  add column if not exists password text not null default '',
  add column if not exists date_hired date not null default current_date,
  add column if not exists gender text not null default 'Other',
  add column if not exists birthday date,
  add column if not exists employment_status text not null default 'Regular',
  add column if not exists phone text not null default '',
  add column if not exists address text not null default '',
  add column if not exists emergency_contact text not null default '',
  add column if not exists salary_grade text not null default 'SG-10',
  add column if not exists photo text,
  add column if not exists updated_at timestamptz not null default now();

-- Backfill legacy rows and keep the Realtime identity/display-name fields
-- aligned with the canonical employee id and name columns.
update public.employees
set employee_uuid = coalesce(employee_uuid, id),
    full_name = coalesce(
      nullif(btrim(concat_ws(' ', nullif(btrim(first_name), ''), nullif(btrim(last_name), ''))), ''),
      nullif(btrim(full_name), ''),
      ''
    );

alter table public.employees alter column employee_uuid set not null;

create or replace function public.sync_employee_identity_fields()
returns trigger
language plpgsql
as $$
declare
  employee_name text;
begin
  new.employee_uuid := coalesce(new.employee_uuid, new.id);
  employee_name := nullif(btrim(concat_ws(' ', nullif(btrim(new.first_name), ''), nullif(btrim(new.last_name), ''))), '');
  if employee_name is not null then
    new.full_name := employee_name;
  elsif tg_op = 'UPDATE' and nullif(btrim(new.full_name), '') is null then
    new.full_name := coalesce(nullif(btrim(old.full_name), ''), '');
  else
    new.full_name := coalesce(nullif(btrim(new.full_name), ''), '');
  end if;
  return new;
end;
$$;

drop trigger if exists employees_sync_identity_fields on public.employees;
create trigger employees_sync_identity_fields
before insert or update on public.employees
for each row execute function public.sync_employee_identity_fields();

create unique index if not exists employees_employee_id_unique
  on public.employees(employee_id) where employee_id <> '';
create index if not exists employees_email_idx
  on public.employees(lower(email)) where email <> '';
create index if not exists employees_department_idx on public.employees(department);
create index if not exists employees_status_idx on public.employees(status);
create index if not exists employees_role_status_idx on public.employees(role,status);

create table if not exists public.attendance (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  attendance_date date not null,
  status text not null check (status in ('Present','Late','Absent')),
  minutes_late integer not null default 0 check (minutes_late >= 0),
  check_in time,
  check_out time,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique(employee_id,attendance_date)
);

create table if not exists public.leave_requests (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  leave_type text not null default 'Vacation',
  start_date date not null,
  end_date date not null,
  reason text not null default '',
  status text not null default 'Pending' check (status in ('Pending','Approved','Rejected')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  check (end_date >= start_date)
);

create table if not exists public.overtime_requests (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  overtime_date date not null,
  hours numeric(5,2) not null check (hours > 0 and hours <= 24),
  reason text not null default '',
  status text not null default 'Pending' check (status in ('Pending','Approved','Rejected')),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.benefits (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  benefit_name text not null,
  status text not null default 'Active',
  enrolled_on date not null,
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique(employee_id,benefit_name)
);

create table if not exists public.performance_reviews (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  review_date date not null,
  rating numeric(3,1) not null default 4.0 check (rating between 0 and 5),
  status text not null default 'Draft',
  comments text not null default '',
  ai_summary text not null default '',
  ai_sentiment text not null default 'Not analyzed',
  burnout_risk text not null default 'Not assessed',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.performance_feedback (
  id uuid primary key default gen_random_uuid(),
  review_id uuid not null references public.performance_reviews(id) on delete cascade,
  evaluator_type text not null check (evaluator_type in ('Student','Peer','Supervisor')),
  rating numeric(3,1) not null default 4.0 check (rating between 0 and 5),
  comments text not null default '',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.credentials (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  credential_type text not null,
  credential_name text not null,
  issued_date date,
  expiry_date date,
  verification_status text not null default 'Pending' check (verification_status in ('Pending','Verified','Expired')),
  reference_no text not null default '',
  notes text not null default '',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.workload_assignments (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  school_year text not null,
  teaching_hours numeric(5,2) not null default 0 check (teaching_hours >= 0),
  administrative_hours numeric(5,2) not null default 0 check (administrative_hours >= 0),
  other_hours numeric(5,2) not null default 0 check (other_hours >= 0),
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now(),
  unique(employee_id,school_year)
);

create table if not exists public.training_records (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid references public.employees(id) on delete set null,
  program_name text not null,
  training_date date not null,
  facilitator text not null default 'HR Department',
  status text not null default 'Scheduled',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.disciplinary_actions (
  id uuid primary key default gen_random_uuid(),
  employee_id uuid not null references public.employees(id) on delete cascade,
  case_date date not null,
  case_type text not null,
  status text not null default 'Open',
  notes text not null default '',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.audit_logs (
  id bigint generated by default as identity primary key,
  user_id uuid references public.employees(id) on delete set null,
  action text not null,
  entity_type text not null,
  entity_id text not null default '',
  metadata_json jsonb,
  ip_address text not null default '',
  user_agent text not null default '',
  created_at timestamptz not null default now()
);

create table if not exists public.sms_logs (
  id uuid primary key default gen_random_uuid(),
  recipient_phone text not null,
  message text not null,
  event_type text not null,
  provider text not null default 'disabled',
  status text not null default 'Queued' check (status in ('Queued','Sent','Failed','Skipped')),
  provider_message_id text not null default '',
  error_message text not null default '',
  created_at timestamptz not null default now(),
  updated_at timestamptz not null default now()
);

create table if not exists public.hrms_schema_version (
  version integer primary key,
  applied_at timestamptz not null default now()
);
insert into public.hrms_schema_version(version) values (1)
on conflict (version) do nothing;

create index if not exists attendance_employee_date_idx on public.attendance(employee_id,attendance_date);
create index if not exists leave_employee_idx on public.leave_requests(employee_id);
create index if not exists overtime_employee_date_idx on public.overtime_requests(employee_id,overtime_date);
create index if not exists overtime_status_created_idx on public.overtime_requests(status,created_at);
create index if not exists payroll_employee_period_idx on public.payroll(employee_uuid,pay_period desc);
create index if not exists credentials_employee_idx on public.credentials(employee_id);
create index if not exists credentials_expiry_idx on public.credentials(expiry_date);
create index if not exists feedback_review_idx on public.performance_feedback(review_id);
create index if not exists feedback_type_idx on public.performance_feedback(evaluator_type);
create index if not exists training_date_idx on public.training_records(training_date desc);
create index if not exists audit_user_created_idx on public.audit_logs(user_id,created_at desc);
create index if not exists audit_entity_idx on public.audit_logs(entity_type,entity_id);
create index if not exists sms_status_created_idx on public.sms_logs(status,created_at desc);

alter table public.payroll add column if not exists employee_id uuid;
alter table public.payroll alter column employee_uuid drop not null;
update public.payroll set employee_id=employee_uuid where employee_id is null;
create unique index if not exists payroll_employee_id_period_unique on public.payroll(employee_id,pay_period);

-- Triggers keep application-managed updated_at timestamps consistent.
do $$
declare
  table_name text;
begin
  foreach table_name in array array[
    'attendance','leave_requests','overtime_requests','benefits',
    'performance_reviews','performance_feedback','credentials',
    'workload_assignments','training_records','disciplinary_actions',
    'sms_logs'
  ]
  loop
    execute format('drop trigger if exists %I on public.%I', table_name || '_set_updated_at', table_name);
    execute format(
      'create trigger %I before update on public.%I for each row execute function public.set_updated_at()',
      table_name || '_set_updated_at', table_name
    );
  end loop;
end $$;

alter table public.attendance enable row level security;
alter table public.leave_requests enable row level security;
alter table public.overtime_requests enable row level security;
alter table public.benefits enable row level security;
alter table public.performance_reviews enable row level security;
alter table public.performance_feedback enable row level security;
alter table public.credentials enable row level security;
alter table public.workload_assignments enable row level security;
alter table public.training_records enable row level security;
alter table public.disciplinary_actions enable row level security;
alter table public.audit_logs enable row level security;
alter table public.sms_logs enable row level security;

revoke all on table public.attendance, public.leave_requests, public.overtime_requests,
  public.benefits, public.performance_reviews, public.performance_feedback,
  public.credentials, public.workload_assignments, public.training_records,
  public.disciplinary_actions, public.audit_logs, public.sms_logs
from anon, authenticated;

-- Never expose password hashes or private personnel fields through browser
-- queries. Only the server-side PostgreSQL connection can read full records.
revoke all on table public.employees from anon, authenticated;
grant select (id,employee_uuid,employee_id,email,full_name,department,
  position,role,status,account_enabled,event,created_at)
on table public.employees to authenticated;

revoke all on table public.recruitment, public.notifications, public.payroll from anon, authenticated;
grant select on table public.recruitment, public.notifications to authenticated;
grant select (id,employee_uuid,pay_period,basic_salary,deductions,sss_contribution,
  philhealth_contribution,pagibig_contribution,other_deductions,net_pay,status,created_at,updated_at)
on table public.payroll to authenticated;

-- Do not allow direct browser writes; the PHP server uses the private
-- SUPABASE_DB_URL connection and applies application permission checks.
