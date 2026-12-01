alter table public.employees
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
