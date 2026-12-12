alter table public.recruitment
  add column if not exists resume_path text,
  add column if not exists resume_name text;
