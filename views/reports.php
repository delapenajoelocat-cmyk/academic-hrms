<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php
$analytics = $attendance_analytics ?? [];
$employee = $analytics['employee'] ?? [];
$filters = $analytics['filters'] ?? [];
$employeesForView = $analytics['employees'] ?? [];
$role = $user['role'] ?? '';
$isHrManager = canPerform('analytics', 'view', (string)$role);
$isEmployee = $role === 'Employee';
$hasAttendanceRecords = !empty($analytics['hasAttendanceRecords']);
?>

<section class="page-header">
    <div>
        <p class="eyebrow eyebrow-with-icon"><?=icon('chart',14,'eyebrow-icon')?> Reporting</p>
        <h1>Reports, Analytics & Audit</h1>
        <p>Review attendance, payroll, leave, performance, and recruitment trends.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('index.php?page=reports&action=generate_report')) ?>"><?= icon('download', 18, 'btn-icon') ?> Export Report</a>
</section>

<section class="card report-filter-card">
    <div class="card-head">
        <h3>Attendance Analytics Dashboard</h3>
        <span class="pill"><?= $isHrManager ? 'Operational HR View' : 'Employee View' ?></span>
    </div>

    <?php if ($isHrManager): ?>
        <form method="get" class="report-filter-bar">
            <input type="hidden" name="page" value="reports">
            <label>
                <span>Employee</span>
                <select name="employee">
                    <option value="">All employees</option>
                    <?php foreach ($filters['employees'] ?? [] as $option): ?>
                        <option value="<?= e($option['id']) ?>" <?= ($filters['selected_employee'] ?? '') === $option['id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Department</span>
                <select name="department">
                    <option value="">All departments</option>
                    <?php foreach ($filters['departments'] ?? [] as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= ($filters['selected_department'] ?? '') === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>Date Range</span>
                <select name="date_range">
                    <option value="7" <?= ($filters['selected_range'] ?? '30') === '7' ? 'selected' : '' ?>>7 days</option>
                    <option value="14" <?= ($filters['selected_range'] ?? '30') === '14' ? 'selected' : '' ?>>14 days</option>
                    <option value="30" <?= ($filters['selected_range'] ?? '30') === '30' ? 'selected' : '' ?>>30 days</option>
                </select>
            </label>
            <label>
                <span>Week</span>
                <select name="week">
                    <option value="">All weeks</option>
                    <option value="1" <?= ($filters['selected_week'] ?? '') === '1' ? 'selected' : '' ?>>Week 1</option>
                    <option value="2" <?= ($filters['selected_week'] ?? '') === '2' ? 'selected' : '' ?>>Week 2</option>
                    <option value="3" <?= ($filters['selected_week'] ?? '') === '3' ? 'selected' : '' ?>>Week 3</option>
                    <option value="4" <?= ($filters['selected_week'] ?? '') === '4' ? 'selected' : '' ?>>Week 4</option>
                    <option value="5" <?= ($filters['selected_week'] ?? '') === '5' ? 'selected' : '' ?>>Week 5</option>
                </select>
            </label>
            <label>
                <span>Month</span>
                <input type="month" name="month" value="<?= e($filters['selected_month'] ?? '') ?>">
            </label>
            <button type="submit" class="btn btn-primary"><?= icon('filter', 17, 'btn-icon') ?> <span class="btn-label">Apply</span></button>
        </form>
    <?php endif; ?>
</section>

<?php if (!$hasAttendanceRecords): ?>
    <section class="card empty-state-card">
        <div class="card-head">
            <h3>Attendance Analytics Dashboard</h3>
            <span class="pill">No records available</span>
        </div>
        <p>No attendance records have been captured yet for this scope. Once attendance logs are recorded, weekly and monthly analytics will appear here.</p>
    </section>
<?php else: ?>
    <section class="stats-grid">
        <article class="metric-card">
            <p>Attendance Percentage</p>
            <h3><?= e($employee['attendance_percentage'] ?? 0) ?>%</h3>
        </article>
        <article class="metric-card">
            <p>Present Days</p>
            <h3><?= e($employee['present_days'] ?? 0) ?></h3>
        </article>
        <article class="metric-card">
            <p>Absent Days</p>
            <h3><?= e($employee['absent_days'] ?? 0) ?></h3>
        </article>
        <article class="metric-card">
            <p>Late Count</p>
            <h3><?= e($employee['late_count'] ?? 0) ?></h3>
        </article>
        <article class="metric-card">
            <p>Total Late Minutes</p>
            <h3><?= e($employee['total_late_minutes'] ?? 0) ?></h3>
        </article>
        <article class="metric-card">
            <p>Leave Records</p>
            <h3><?= e($employee['leave_records'] ?? 0) ?></h3>
        </article>
        <article class="metric-card">
            <p>Punctuality Rate</p>
            <h3><?= e($employee['punctuality_rate'] ?? 0) ?>%</h3>
        </article>
        <article class="metric-card">
            <p>Employee</p>
            <h3><?= e($employee['full_name'] ?? 'Current User') ?></h3>
        </article>
    </section>

    <section class="grid two-col">
        <article class="card">
            <div class="card-head">
                <h3>Attendance Performance Overview</h3>
                <span class="pill"><?= e($employee['department'] ?? 'N/A') ?></span>
            </div>
            <div class="progress-card">
                <div class="progress-header">
                    <span>Attendance Completion</span>
                    <strong><?= e($employee['attendance_percentage'] ?? 0) ?>%</strong>
                </div>
                <div class="progress-track">
                    <div class="progress-fill" style="width: <?= (int) ($employee['attendance_percentage'] ?? 0) ?>%"></div>
                </div>
            </div>
            <div class="summary-box">
                <div><p>Monthly Summary</p><h3><?= e(implode(' • ', array_map(fn($item) => $item['label'] . ': ' . $item['present_days'], $employee['monthly_summary'] ?? []))) ?></h3></div>
                <div><p>Weekly Summary</p><h3><?= e(implode(' • ', array_map(fn($item) => $item['label'] . ': ' . $item['present_days'], $employee['weekly_summary'] ?? []))) ?></h3></div>
            </div>
        </article>
        <article class="card">
            <div class="card-head"><h3>Performance Snapshot</h3><span class="pill"><?= $isHrManager ? 'Cross-Employee' : 'Personal' ?></span></div>
            <ul class="list-stack">
                <li><strong>Attendance Percentage</strong><span><?= e($employee['attendance_percentage'] ?? 0) ?>%</span></li>
                <li><strong>Punctuality Rate</strong><span><?= e($employee['punctuality_rate'] ?? 0) ?>%</span></li>
                <li><strong>Late Minutes</strong><span><?= e($employee['total_late_minutes'] ?? 0) ?></span></li>
                <li><strong>Leave Records</strong><span><?= e($employee['leave_records'] ?? 0) ?></span></li>
            </ul>
        </article>
    </section>

    <section class="grid two-col">
        <article class="card">
            <div class="card-head"><h3>Weekly Attendance Summary</h3><span class="pill">Current week grouping</span></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employee['weekly_summary'] ?? [] as $week): ?>
                            <tr>
                                <td><?= e($week['label']) ?></td>
                                <td><?= e($week['present_days']) ?></td>
                                <td><?= e($week['absent_days']) ?></td>
                                <td><?= e($week['late_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
        <article class="card">
            <div class="card-head"><h3>Monthly Attendance Summary</h3><span class="pill">Rolling 4 months</span></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Present</th>
                            <th>Absent</th>
                            <th>Late</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employee['monthly_summary'] ?? [] as $month): ?>
                            <tr>
                                <td><?= e($month['label']) ?></td>
                                <td><?= e($month['present_days']) ?></td>
                                <td><?= e($month['absent_days']) ?></td>
                                <td><?= e($month['late_count']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="grid two-col">
        <article class="card">
            <div class="card-head"><h3>Attendance Trend Charts</h3><span class="pill">Weekly & monthly</span></div>
            <div class="chart-grid">
                <div>
                    <p class="chart-title">Weekly Trend</p>
                    <div class="bar-chart">
                        <?php foreach ($employee['weekly_trend'] ?? [] as $point): ?>
                            <div class="bar-column">
                                <span class="bar-fill" style="height: <?= max(14, min(100, (int) $point['value'] * 14)) ?>px"></span>
                                <small><?= e($point['label']) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div>
                    <p class="chart-title">Monthly Trend</p>
                    <div class="bar-chart">
                        <?php foreach ($employee['monthly_trend'] ?? [] as $point): ?>
                            <div class="bar-column">
                                <span class="bar-fill" style="height: <?= max(14, min(100, (int) $point['value'] * 10)) ?>px"></span>
                                <small><?= e($point['label']) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </article>
        <article class="card">
            <div class="card-head"><h3>Attendance History</h3><span class="pill">Recent check-ins</span></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Late Minutes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($employee['history'] ?? [] as $record): ?>
                            <tr>
                                <td><?= e($record['date']) ?></td>
                                <td><?= e($record['status']) ?></td>
                                <td><?= e($record['minutes_late']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>
    </section>
<?php endif; ?>

<?php if (canPerform('audit', 'view', (string)$role)): ?><section class="grid two-col">
    <article class="card">
        <div class="card-head"><h3>Employment Summary</h3><span class="pill">Roster totals</span></div>
        <div class="summary-box">
            <div><p>Total Employees</p><h3><?= e($stats['total_employees'] ?? 0) ?></h3></div>
            <div><p>Active Staff</p><h3><?= e($stats['active_employees'] ?? 0) ?></h3></div>
            <div><p>Inactive Staff</p><h3><?= e($stats['inactive_employees'] ?? 0) ?></h3></div>
        </div>
    </article>
    <article class="card">
        <div class="card-head"><h3>Audit Trail</h3><span class="pill">Recent activity</span></div>
        <?php if (!empty($recent_activity)): ?>
            <ul class="list-stack">
                <?php foreach ($recent_activity as $item): ?>
                    <li><strong><?= e($item['timestamp']) ?></strong><span><?= e($item['message']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p>No audit activity has been recorded yet.</p>
        <?php endif; ?>
    </article>
</section><?php endif; ?>

<section class="grid two-col"><article class="card"><div class="card-head"><div><h3>Faculty workload indicators</h3><p class="muted">Transparent workload thresholds for administrative review.</p></div><span class="pill">Decision support</span></div><div class="table-wrap"><table><thead><tr><th>Employee</th><th>Department</th><th>Total Hours</th><th>Risk</th></tr></thead><tbody><?php foreach(($workload??[]) as $w):?><tr><td><?=e($w['full_name'])?></td><td><?=e($w['department'])?></td><td><?=e($w['total_hours'])?></td><td><span class="pill <?=($w['workload_risk']??'')==='High'?'danger':(($w['workload_risk']??'')==='Moderate'?'warning':'success')?>"><?=e($w['workload_risk'])?></span></td></tr><?php endforeach;?><?php if(empty($workload)):?><tr><td colspan="4" class="empty-row">No workload records available.</td></tr><?php endif;?></tbody></table></div></article><article class="card"><div class="card-head"><div><h3>AI-assisted performance insights</h3><p class="muted">Summaries generated from multi-tier feedback. Human review is required.</p></div><span class="pill">Claude AI</span></div><div class="list-stack"><?php foreach(array_slice(($performance??[]),0,5) as $review):?><div><strong><?=e($review['full_name'])?></strong><span><?=e($review['ai_sentiment']??'Not analyzed')?> · <?=e($review['burnout_risk']??'Not assessed')?></span><small><?=e($review['ai_summary']??'No AI summary yet.')?></small></div><?php endforeach;?><?php if(empty($performance)):?><p class="empty-row">No performance insights available.</p><?php endif;?></div></article></section>
