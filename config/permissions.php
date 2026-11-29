<?php
declare(strict_types=1);

const HR_LEVEL_MODULES = [
	'HR I' => ['employees', 'recruitment', 'credentials'],
	'HR II' => ['attendance', 'leave', 'payroll'],
	'HR III' => ['performance', 'training', 'benefits', 'disciplinary'],
	'HR IV' => ['reports', 'analytics', 'audit'],
];

const RECRUITMENT_ADMIN_ROLE = 'Recruitment Admin';

const HR_ROLE_LEVELS = [
	'HR I' => ['HR I'],
	'HR II' => ['HR II'],
	'HR III' => ['HR III'],
	'HR IV' => ['HR IV'],
	RECRUITMENT_ADMIN_ROLE => ['HR I'],
];

const HR_ROLES = ['HR I', 'HR II', 'HR III', 'HR IV', RECRUITMENT_ADMIN_ROLE];

const HR_SHARED_MODULES = [
	'ai_assistant',
];

const HR_CRUD_MODULES = [
	'employees', 'recruitment', 'payroll', 'credentials', 'training',
	'benefits', 'disciplinary',
];

const ROLE_PAGE_ACCESS = [
	'Admin' => ['*'],
	RECRUITMENT_ADMIN_ROLE => ['dashboard', 'profile'],
	'HR I' => ['dashboard', 'profile'],
	'HR II' => ['dashboard', 'profile'],
	'HR III' => ['dashboard', 'profile'],
	'HR IV' => ['dashboard', 'profile'],
	'Employee' => ['dashboard', 'attendance', 'leave', 'payroll', 'performance', 'training', 'benefits', 'disciplinary', 'reports', 'profile'],
];

const HR_ACTION_PERMISSIONS = [
	'employees' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'assign_role' => ['Admin'],
		'reset_password' => ['Admin'],
		'resign' => ['Admin'],
	],
	'recruitment' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin', RECRUITMENT_ADMIN_ROLE],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin', RECRUITMENT_ADMIN_ROLE],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin', RECRUITMENT_ADMIN_ROLE],
		'accept' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin', RECRUITMENT_ADMIN_ROLE],
	],
	'attendance' => [
		'clock_in' => ['Employee'],
		'clock_out' => ['Employee'],
	],
	'leave' => [
		'request' => ['Employee'],
		'approve' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'reject' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'overtime_request' => ['Employee'],
		'overtime_approve' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'overtime_reject' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'payroll' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'archive' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'unarchive' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'finalize' => ['Admin'],
	],
	'performance' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'analyze' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'training' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'benefits' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'disciplinary' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin', 'Employee'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'resolve' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'close' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'credentials' => [
		'create' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'update' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
		'delete' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin'],
	],
	'analytics' => ['view' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin']],
	'audit' => ['view' => ['HR I', 'HR II', 'HR III', 'HR IV', 'Admin']],
];

function hrLevelsForRole(string $role): array
{
	return HR_ROLE_LEVELS[$role] ?? [];
}

function hasAccess(string $page, string $role): bool
{
	if ($role === 'Admin') return true;
	if (in_array($role, HR_ROLES, true) && in_array($page, HR_SHARED_MODULES, true)) return true;
	if (!array_key_exists($role, ROLE_PAGE_ACCESS)) return false;
	if (in_array('*', ROLE_PAGE_ACCESS[$role], true) || in_array($page, ROLE_PAGE_ACCESS[$role], true)) return true;

	foreach (hrLevelsForRole($role) as $level) {
		if (in_array($page, HR_LEVEL_MODULES[$level] ?? [], true)) return true;
	}
	return false;
}

function canPerform(string $module, string $action, string $role): bool
{
	if ($action === 'view') {
		return hasAccess($module, $role);
	}
	if (in_array($role, HR_ROLES, true) && !hasAccess($module, $role)) return false;
	if (in_array($role, HR_ROLES, true) && $module === 'attendance') return false;
	if (in_array($role, HR_ROLES, true) && in_array($module, HR_CRUD_MODULES, true)
		&& in_array($action, ['create', 'update', 'delete'], true)) return true;
	return in_array($role, HR_ACTION_PERMISSIONS[$module][$action] ?? [], true);
}

function canFinalizeHrActions(string $role): bool
{
	return canPerform('payroll', 'finalize', $role);
}

function requireRole(array $roles): void
{
	$role = (string)($_SESSION['user']['role'] ?? '');
	if (!in_array($role, $roles, true)) {
		http_response_code(403);
		echo 'Forbidden';
		exit;
	}
}
