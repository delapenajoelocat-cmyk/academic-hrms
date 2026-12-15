<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php
$stats = $stats ?? [];
$departmentData = $stats['department_distribution'] ?? [];
$monthlyActivity = $stats['monthly_activity'] ?? ['month'=>date('Y-m'),'recruits'=>0,'hires'=>0,'leaves'=>0];
$monthlyActivityByMonth = $stats['monthly_activity_by_month'] ?? [];
$activityYear = (int)date('Y');
$selectedActivityMonth = date('Y-m');
$recruitCount = (int)($monthlyActivity['recruits'] ?? 0);
$hireCount = (int)($monthlyActivity['hires'] ?? 0);
$leaveCount = (int)($monthlyActivity['leaves'] ?? 0);
$activityTotal = $recruitCount + $hireCount + $leaveCount;
$recruitPercent = $activityTotal ? $recruitCount / $activityTotal * 100 : 0;
$hirePercent = $activityTotal ? $hireCount / $activityTotal * 100 : 0;
$leavePercent = $activityTotal ? $leaveCount / $activityTotal * 100 : 0;
$pieBackground = $activityTotal
    ? 'conic-gradient(var(--activity-recruit) 0 '.$recruitPercent.'%,var(--activity-hire) '.$recruitPercent.'% '.($recruitPercent + $hirePercent).'%,var(--activity-leave) '.($recruitPercent + $hirePercent).'% 100%)'
    : 'conic-gradient(var(--line) 0 100%)';
$privileged = hasAccess('employees', (string)($_SESSION['user']['role'] ?? ''));
$recruitmentManager = hasAccess('recruitment', (string)($_SESSION['user']['role'] ?? ''));
$canViewAnalytics = canPerform('analytics', 'view', (string)($_SESSION['user']['role'] ?? ''));
$canViewAudit = canPerform('audit', 'view', (string)($_SESSION['user']['role'] ?? ''));
$canViewMonthlyActivity = $canViewAnalytics || $recruitmentManager;
$role = (string)($_SESSION['user']['role'] ?? '');
$isRecruitmentOnly = in_array($role, ['HR I', RECRUITMENT_ADMIN_ROLE], true);
$isHr2Dashboard = $role === 'HR II' && is_array($hr2_dashboard ?? null);
$firstName = trim(explode(' ', (string)($user['name'] ?? 'User'))[0]);
$maxDept = max(1, ...array_values($departmentData ?: [1]));
$hiringStages = [
    ['New', 'recruitment_new', 'Review the submitted application.', 'file'],
    ['Shortlisted', 'recruitment_shortlisted', 'Select candidates for an interview.', 'users'],
    ['Interview', 'recruitment_interview', 'Meet candidates and assess fit.', 'calendar'],
    ['Hired', 'recruitment_accepted', 'Make the hiring decision.', 'check'],
];
if ($isHr2Dashboard) {
    require __DIR__.'/partials/hr2_dashboard.php';
    return;
}
?>
<section class="dashboard-hero">
    <div>
        <p class="eyebrow"><?= $isRecruitmentOnly ? 'Recruitment overview' : 'HR operations overview' ?></p>
        <h1>Good day, <?= e($firstName) ?>.</h1>
        <p class="hero-copy"><?= $isRecruitmentOnly ? 'A focused view of applications and the recruitment pipeline.' : 'A clear view of workforce health, attendance, hiring, and payroll readiness.' ?></p>
    </div>
    <div class="hero-actions">
        <?php if (hasAccess('reports', $_SESSION['user']['role'] ?? '')): ?>
        <a href="<?= e(url('index.php?page=reports')) ?>" class="btn btn-secondary">
            <?= icon('file', 18, 'btn-icon') ?> View reports
        </a>
        <?php endif; ?>
        <?php if (!hasAccess('reports', $_SESSION['user']['role'] ?? '') && hasAccess('attendance', $_SESSION['user']['role'] ?? '')): ?>
            <a href="<?= e(url('index.php?page=attendance')) ?>" class="btn btn-secondary">
                <?= icon('clock', 18, 'btn-icon') ?> View attendance
            </a>
        <?php endif; ?>
        <?php if ($isRecruitmentOnly): ?>
            <a href="<?= e(url('index.php?page=recruitment')) ?>" class="btn btn-primary">
                <?= icon('briefcase', 18, 'btn-icon') ?> Open recruitment
            </a>
        <?php endif; ?>
        <?php if (hasAccess('employees', $_SESSION['user']['role'] ?? '')): ?>
            <button type="button" data-action="open-employee" class="btn btn-primary">
                <?= icon('users', 18, 'btn-icon') ?> Add employee
            </button>
        <?php endif; ?>
    </div>
</section>

<section class="stats-grid dashboard-stats<?= $isRecruitmentOnly ? ' recruitment-dashboard-stats' : '' ?>">
    <?php
    $cards = $isRecruitmentOnly ? [
        ['Total Applications', 'recruitment_total', $stats['recruitment_total'] ?? 0, 'Applicants in the pipeline', 'briefcase', true],
        ['New Applications', 'recruitment_new', $stats['recruitment_new'] ?? 0, 'Awaiting initial review', 'file', true],
        ['In Review', 'recruitment_in_review', $stats['recruitment_in_review'] ?? 0, 'Shortlisted or interviewing', 'users', true],
        ['Hired', 'recruitment_accepted', $stats['recruitment_accepted'] ?? 0, 'Accepted applicants', 'check', true],
    ] : [
        ['Total Employees', 'total_employees', $stats['total_employees'] ?? 0, 'People in the workforce', 'users', true],
        ['Pending Leave', 'pending_leave', $stats['pending_leave'] ?? 0, 'Requests awaiting action', 'calendar', true],
        ["Today's Attendance", 'attendance', ($stats['attendance'] ?? 0).'%', 'Attendance rate today', 'check', true],
        ['Late Employees', 'late_employees', $stats['late_employees'] ?? 0, 'Requires follow-up', 'clock', true],
        ['Payroll Ready', 'payroll_ready', $stats['payroll_ready'] ?? 0, 'Ready for processing', 'wallet', true],
        ['New Applications', 'recruitment_new', $stats['recruitment_new'] ?? 0, 'Applicants awaiting review', 'briefcase', $recruitmentManager],
    ];
    foreach ($cards as $c):
        if (!$c[5]) continue;
    ?>
    <article class="card stat-card modern-stat">
        <div class="stat-icon" aria-hidden="true">
            <?= icon($c[4], 21, 'stat-svg') ?>
        </div>
        <div class="stat-copy"><p><?= e($c[0]) ?></p><strong data-live-stat="<?= e($c[1]) ?>"><?= e($c[2]) ?></strong><small><?= e($c[3]) ?></small></div>
    </article>
    <?php endforeach; ?>
</section>

<?php if ($isRecruitmentOnly): ?>
<section class="analytics-grid">
    <article class="card">
        <div class="card-head">
            <div><p class="eyebrow">Hiring process</p><h3>Candidate pipeline</h3></div>
            <a class="btn btn-secondary" href="<?= e(url('index.php?page=recruitment')) ?>">Manage applicants</a>
        </div>
        <ol class="hiring-process" aria-label="Hiring stages">
            <?php foreach ($hiringStages as $index => [$stage, $key, $description, $stageIcon]): ?>
            <li class="hiring-stage">
                <span class="hiring-stage-icon" aria-hidden="true"><?= icon($stageIcon, 19, 'hiring-stage-svg') ?></span>
                <span class="hiring-stage-step">Stage <?= $index + 1 ?></span>
                <strong class="hiring-stage-title"><?= e($stage) ?></strong>
                <span class="hiring-stage-description"><?= e($description) ?></span>
                <span class="hiring-stage-count" aria-label="<?= e($stats[$key] ?? 0) ?> applicants">
                    <strong data-live-stat="<?= e($key) ?>"><?= e($stats[$key] ?? 0) ?></strong>
                    <span>in this stage</span>
                </span>
            </li>
            <?php endforeach; ?>
        </ol>
        <p class="hiring-rejected"><span>Not moving forward</span><strong><span data-live-stat="recruitment_rejected"><?= e($stats['recruitment_rejected'] ?? 0) ?></span> rejected</strong></p>
    </article>
    <article class="card">
        <div class="card-head"><div><p class="eyebrow">Latest updates</p><h3>Recent applicants</h3></div><a class="btn btn-secondary" href="<?= e(url('index.php?page=recruitment')) ?>">View all</a></div>
        <ul class="list-stack" data-live-recruitment>
            <?php foreach (array_slice(($applicants ?? []), 0, 5) as $applicant): ?><li><strong><?= e($applicant['candidate_name']) ?></strong><span class="status-pill"><?= e($applicant['status']) ?></span></li><?php endforeach; ?>
            <?php if (empty($applicants)): ?><li class="empty-row">No recent recruitment records.</li><?php endif; ?>
        </ul>
    </article>
</section>
<?php endif; ?>

<?php if ($canViewAnalytics): ?>
<section class="analytics-grid">
    <article class="card analytics-card">
        <div class="card-head analytics-head"><div><p class="eyebrow">Workforce mix</p><h3>Employees by department</h3></div><span class="analytics-badge">Live data</span></div>
        <?php if ($departmentData): ?>
            <div class="department-chart" role="img" aria-label="Employee count by department">
                <?php foreach($departmentData as $department=>$count): $pct=max(5, round(($count/$maxDept)*100)); ?>
                    <div class="dept-row"><div class="dept-label"><span><?= e($department) ?></span><strong><?= e($count) ?></strong></div><div class="dept-track"><span style="width:<?= $pct ?>%"></span></div></div>
                <?php endforeach; ?>
            </div>
        <?php else: ?><div class="empty-state-card"><p>No department data available yet.</p></div><?php endif; ?>
    </article>

    <?php if ($recruitmentManager): ?>
    <article class="card">
        <div class="card-head"><div><p class="eyebrow">Hiring</p><h3>Recent recruitment</h3></div></div>
        <ul class="list-stack" data-live-recruitment>
            <?php foreach (($applicants ?? []) as $applicant): ?><li><strong><?= e($applicant['candidate_name']) ?></strong><span class="status-pill"><?= e($applicant['status']) ?></span></li><?php endforeach; ?>
            <?php if (empty($applicants)): ?><li class="empty-row">No recent recruitment records.</li><?php endif; ?>
        </ul>
    </article>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($canViewMonthlyActivity): ?>
<div id="dashboard-analytics" data-monthly-activity="<?= e(json_encode($monthlyActivity, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)) ?>" data-monthly-activity-by-month="<?= e(json_encode($monthlyActivityByMonth, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)) ?>" data-activity-year="<?= $activityYear ?>" data-selected-month="<?= e($selectedActivityMonth) ?>" hidden></div>
<?php endif; ?>

<section class="grid two-col dashboard-bottom">
    <?php if ($canViewMonthlyActivity): ?>
    <article class="card analytics-card monthly-activity-card">
        <div class="card-head analytics-head"><div><p class="eyebrow">Hiring pipeline</p><h3>Recruitment, hires &amp; leave</h3></div><span class="analytics-badge" id="monthlyActivityMonth"><?= e(date('F Y')) ?></span></div>
        <div class="monthly-activity-layout">
            <div class="monthly-pie" id="monthlyActivityPie" role="img" aria-label="<?= e(date('F Y').': '.$recruitCount.' recent recruitment, '.$hireCount.' hires, '.$leaveCount.' leave requests') ?>" style="background:<?= e($pieBackground) ?>"></div>
            <div class="monthly-activity-details">
                <ul class="monthly-pie-legend" id="monthlyActivityLegend">
                    <li><span class="monthly-legend-marker recruits" aria-hidden="true"></span><span>Recent recruitment</span><strong><?= round($recruitPercent) ?>%</strong></li>
                    <li><span class="monthly-legend-marker hires" aria-hidden="true"></span><span>Hired</span><strong><?= round($hirePercent) ?>%</strong></li>
                    <li><span class="monthly-legend-marker leaves" aria-hidden="true"></span><span>Leave</span><strong><?= round($leavePercent) ?>%</strong></li>
                </ul>
            </div>
        </div>
        <div class="monthly-calendar-wrap">
            <div class="monthly-calendar-heading"><h4><?= $activityYear ?> by month</h4><span>Select a month to update the pie</span></div>
            <div class="monthly-calendar" id="monthlyActivityCalendar" role="group" aria-label="Monthly activity for <?= $activityYear ?>">
                <?php foreach ($monthlyActivityByMonth as $monthData): ?>
                    <?php
                    $monthKey = (string)($monthData['month'] ?? '');
                    $monthTotal = (int)($monthData['recruits'] ?? 0) + (int)($monthData['hires'] ?? 0) + (int)($monthData['leaves'] ?? 0);
                    $monthDate = DateTimeImmutable::createFromFormat('!Y-m-d', $monthKey.'-01');
                    if (!$monthDate) continue;
                    ?>
                    <button type="button" class="monthly-calendar-cell" data-month="<?= e($monthKey) ?>" aria-pressed="<?= $monthKey === $selectedActivityMonth ? 'true' : 'false' ?>" aria-label="<?= e($monthDate->format('F Y').', '.$monthTotal.' records') ?>">
                        <span class="monthly-calendar-month"><?= e($monthDate->format('M')) ?></span>
                        <span class="monthly-calendar-total"><?= $monthTotal ?> <?= $monthTotal === 1 ? 'record' : 'records' ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </article>
    <?php elseif (!$isRecruitmentOnly): ?>
    <article class="card">
        <div class="card-head"><div><p class="eyebrow">Employee services</p><h3>Quick access</h3></div><span class="pill">Self-service</span></div>
        <div class="hero-actions"><a class="btn btn-secondary" href="<?=e(url('index.php?page=attendance'))?>"><?=icon('clock',17,'btn-icon')?> Attendance</a><a class="btn btn-secondary" href="<?=e(url('index.php?page=leave'))?>"><?=icon('calendar',17,'btn-icon')?> Leave</a><a class="btn btn-secondary" href="<?=e(url('index.php?page=profile'))?>"><?=icon('users',17,'btn-icon')?> Profile</a></div>
    </article>
    <?php endif; ?>
</section>

<?php if ($canViewAnalytics): ?>
<?php require __DIR__ . '/partials/analytics.php'; ?>
<?php endif; ?>

<?php if ($canViewAudit): ?>
<section class="card dashboard-activity-card">
    <div class="card-head">
        <div><p class="eyebrow">Live activity</p><h3>Recent HRMS activity</h3></div>
        <span class="pill">Updates automatically</span>
    </div>
    <div class="table-wrap activity-table-wrap">
        <table class="activity-table">
            <thead>
                <tr>
                    <th scope="col">Employee</th>
                    <th scope="col">User Role</th>
                    <th scope="col">Activity</th>
                    <th scope="col">Date &amp; Time</th>
                </tr>
            </thead>
            <tbody data-live-activity>
                <?php foreach (array_slice(($recent_activity ?? []), 0, 10) as $activity): ?>
                    <tr>
                        <td><?= e($activity['actor'] ?? 'System') ?></td>
                        <td><?= e($activity['actor_role'] ?? 'System') ?></td>
                        <td><?= e(ucwords(str_replace('_', ' ', (string)($activity['action'] ?? 'Activity')))) ?><?php if (!empty($activity['entity_type'])): ?> · <?= e(ucwords(str_replace('_', ' ', (string)$activity['entity_type']))) ?><?php endif; ?></td>
                        <td><?= e($activity['timestamp'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recent_activity)): ?><tr><td colspan="4" class="empty-row">No activity has been recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
