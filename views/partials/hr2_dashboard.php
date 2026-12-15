<?php
require_once APP_ROOT.'/views/partials/icons.php';

$hr2 = $hr2_dashboard ?? [];
$hr2Filters = $hr2['filters'] ?? ['date'=>date('Y-m-d'),'department'=>'','is_filtered'=>false];
$hr2Departments = $hr2['departments'] ?? [];
$attendance = $hr2['attendance'] ?? [];
$attTotals = $attendance['totals'] ?? ['present'=>0,'late'=>0,'absent'=>0,'total'=>0,'rate'=>0.0];
$attRecords = $attendance['records'] ?? [];
$weekly = $attendance['weekly'] ?? [];
$weeklyMax = (int)($attendance['weekly_max'] ?? 0);
$leaveOvertime = $hr2['leave_overtime'] ?? [];
$leaveCounts = $leaveOvertime['leave_counts'] ?? ['Pending'=>0,'Approved'=>0,'Rejected'=>0];
$leaveRequests = $leaveOvertime['leave_requests'] ?? [];
$overtimeCounts = $leaveOvertime['overtime_counts'] ?? ['Pending'=>0,'Approved'=>0,'Rejected'=>0];
$overtimeRequests = $leaveOvertime['overtime_requests'] ?? [];
$approvedOvertimeHours = (float)($leaveOvertime['approved_overtime_hours'] ?? 0);
$payroll = $hr2['payroll'] ?? [];
$payrollSummary = $payroll['summary'] ?? [
    'basic_salary'=>0.0,
    'overtime_pay'=>0.0,
    'holiday_pay'=>0.0,
    'allowances'=>0.0,
    'deductions'=>0.0,
    'gross_salary'=>0.0,
    'net_salary'=>0.0,
];
$currentPayrollRecords = $payroll['current_records'] ?? [];
$payrollHistory = $payroll['history'] ?? [];
$payrollStatusCounts = $payroll['status_counts'] ?? [];
$payrollPeriodLabel = (string)($payroll['current_period_label'] ?? 'No payroll records');
$activities = $hr2['activities'] ?? [];

$role = (string)($role ?? ($_SESSION['user']['role'] ?? ''));
$firstName = trim(explode(' ', (string)($user['name'] ?? 'User'))[0]);
$selectedDateLabel = date('F j, Y', strtotime((string)($hr2Filters['date'] ?? date('Y-m-d'))));
$attendanceLive = empty($hr2Filters['is_filtered']);
$canApproveLeave = canPerform('leave', 'approve', $role);
$canRejectLeave = canPerform('leave', 'reject', $role);
$canApproveOvertime = canPerform('leave', 'overtime_approve', $role);
$canRejectOvertime = canPerform('leave', 'overtime_reject', $role);

$badgeClass = static function (string $status): string {
    return match (strtolower(trim($status))) {
        'present', 'approved', 'paid', 'active' => 'is-success',
        'late', 'pending', 'processing', 'on hold' => 'is-warning',
        'absent', 'rejected' => 'is-danger',
        'ready' => 'is-info',
        'archived' => 'is-neutral',
        default => 'is-neutral',
    };
};
$formatDate = static function (string $value, string $format = 'M j, Y'): string {
    $timestamp = strtotime($value);
    return $timestamp ? date($format, $timestamp) : $value;
};
?>

<section class="dashboard-hero hr2-hero">
    <div>
        <p class="eyebrow eyebrow-with-icon"><?= icon('dashboard', 14, 'eyebrow-icon') ?> HR II Operations Dashboard</p>
        <h1>Good day, <?= e($firstName) ?>.</h1>
        <p class="hero-copy">Monitor attendance, leave and overtime requests, and payroll operations for St. Agnes Academy.</p>
    </div>
    <div class="hero-actions">
        <?php if (hasAccess('attendance', $role)): ?>
            <a href="<?= e(url('index.php?page=attendance')) ?>" class="btn btn-secondary"><?= icon('clock', 17, 'btn-icon') ?> Attendance</a>
        <?php endif; ?>
        <?php if (hasAccess('leave', $role)): ?>
            <a href="<?= e(url('index.php?page=leave')) ?>" class="btn btn-secondary"><?= icon('calendar', 17, 'btn-icon') ?> Leave</a>
        <?php endif; ?>
        <?php if (hasAccess('payroll', $role)): ?>
            <a href="<?= e(url('index.php?page=payroll')) ?>" class="btn btn-primary"><?= icon('wallet', 17, 'btn-icon') ?> Payroll</a>
        <?php endif; ?>
    </div>
</section>

<section class="hr2-summary-grid" aria-label="HR II summary cards">
    <article class="card hr2-summary-card">
        <div class="stat-icon" aria-hidden="true"><?= icon('users', 21, 'stat-svg') ?></div>
        <div class="stat-copy">
            <p>Total Employees</p>
            <strong data-live-stat="total_employees"><?= e((int)($stats['total_employees'] ?? 0)) ?></strong>
            <small><?= e((int)($stats['active_employees'] ?? 0)) ?> active &middot; <?= e((int)($stats['inactive_employees'] ?? 0)) ?> inactive</small>
        </div>
    </article>
    <article class="card hr2-summary-card">
        <div class="stat-icon" aria-hidden="true"><?= icon('check', 21, 'stat-svg') ?></div>
        <div class="stat-copy">
            <p>Attendance Rate</p>
            <strong<?= $attendanceLive ? ' data-live-stat="attendance_rate_label"' : '' ?>><?= e(number_format((float)($attTotals['rate'] ?? 0), 1)) ?>%</strong>
            <small><?= e((int)($attTotals['present'] ?? 0) + (int)($attTotals['late'] ?? 0)) ?> of <?= e((int)($attTotals['total'] ?? 0)) ?> on <?= e($selectedDateLabel) ?></small>
        </div>
    </article>
    <article class="card hr2-summary-card">
        <div class="stat-icon" aria-hidden="true"><?= icon('calendar', 21, 'stat-svg') ?></div>
        <div class="stat-copy">
            <p>Pending Leave Requests</p>
            <strong data-live-stat="pending_leave"><?= e((int)($leaveCounts['Pending'] ?? 0)) ?></strong>
            <small><?= e((int)($overtimeCounts['Pending'] ?? 0)) ?> overtime request<?= (int)($overtimeCounts['Pending'] ?? 0) === 1 ? '' : 's' ?> awaiting review</small>
        </div>
    </article>
    <article class="card hr2-summary-card">
        <div class="stat-icon" aria-hidden="true"><?= icon('wallet', 21, 'stat-svg') ?></div>
        <div class="stat-copy">
            <p>Payroll Overview</p>
            <strong data-live-stat="payroll_gross_label"><?= e(formatMoney($payrollSummary['gross_salary'] ?? 0)) ?></strong>
            <small>Gross payroll &middot; <span data-live-stat="payroll_period_label"><?= e($payrollPeriodLabel) ?></span></small>
        </div>
    </article>
</section>

<section class="card hr2-section" id="hr2-attendance">
    <div class="card-head hr2-section-head">
        <div>
            <p class="eyebrow">Attendance Monitoring</p>
            <h3>Daily attendance &amp; weekly trend</h3>
            <p class="hr2-section-sub">Daily records and attendance trend for <?= e($selectedDateLabel) ?><?= $hr2Filters['department'] !== '' ? ' &middot; '.e($hr2Filters['department']) : '' ?>.</p>
        </div>
        <?php if (hasAccess('attendance', $role)): ?>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('index.php?page=attendance')) ?>"><?= icon('clock', 16, 'btn-icon') ?> Attendance logs</a>
        <?php endif; ?>
    </div>

    <form method="get" action="<?= e(url('index.php')) ?>#hr2-attendance" class="hr2-filter-bar">
        <input type="hidden" name="page" value="dashboard">
        <label class="hr2-filter-field">
            <span>Date</span>
            <input type="date" name="hr_date" value="<?= e($hr2Filters['date']) ?>">
        </label>
        <label class="hr2-filter-field">
            <span>Department</span>
            <select name="hr_department">
                <option value="">All departments</option>
                <?php foreach ($hr2Departments as $department): ?>
                    <option value="<?= e($department) ?>" <?= $hr2Filters['department'] === $department ? 'selected' : '' ?>><?= e($department) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="hr2-filter-actions">
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('filter', 16, 'btn-icon') ?> Apply</button>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('index.php?page=dashboard')) ?>#hr2-attendance">Reset</a>
        </div>
    </form>

    <div class="hr2-mini-grid">
        <div class="hr2-mini-card">
            <span>Present</span>
            <strong><?= e((int)($attTotals['present'] ?? 0)) ?></strong>
            <small>On time today</small>
        </div>
        <div class="hr2-mini-card">
            <span>Late</span>
            <strong><?= e((int)($attTotals['late'] ?? 0)) ?></strong>
            <small>Arrived late</small>
        </div>
        <div class="hr2-mini-card">
            <span>Absent</span>
            <strong><?= e((int)($attTotals['absent'] ?? 0)) ?></strong>
            <small>Recorded absent</small>
        </div>
        <div class="hr2-mini-card">
            <span>Attendance Rate</span>
            <strong><?= e(number_format((float)($attTotals['rate'] ?? 0), 1)) ?>%</strong>
            <small>Present + late</small>
        </div>
    </div>

    <div class="hr2-attendance-layout">
        <div class="hr2-panel hr2-chart-panel">
            <div class="hr2-panel-head">
                <div>
                    <h4>Weekly attendance chart</h4>
                    <p>Last 7 days ending <?= e($selectedDateLabel) ?></p>
                </div>
                <div class="hr2-chart-legend" aria-hidden="true">
                    <span><i class="present"></i> Present</span>
                    <span><i class="late"></i> Late</span>
                    <span><i class="absent"></i> Absent</span>
                </div>
            </div>
            <?php if ($weeklyMax > 0): ?>
                <div class="hr2-chart" role="img" aria-label="Weekly attendance trend for the last 7 days ending <?= e($selectedDateLabel) ?>">
                    <?php foreach ($weekly as $day): ?>
                        <div class="hr2-chart-day">
                            <div class="hr2-chart-bars">
                                <?php foreach ([['present', 'Present'], ['late', 'Late'], ['absent', 'Absent']] as [$key, $label]): ?>
                                    <?php $value = (int)($day[$key] ?? 0); $height = $weeklyMax > 0 ? (int)round($value / $weeklyMax * 100) : 0; ?>
                                    <span class="hr2-chart-bar" title="<?= e(($day['label_full'] ?? '').' · '.$label.': '.$value) ?>">
                                        <span class="hr2-chart-fill <?= e($key) ?>" style="height:<?= $value > 0 ? max(6, $height) : 0 ?>%"></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                            <div class="hr2-chart-label<?= !empty($day['is_selected']) ? ' is-selected' : '' ?>">
                                <strong><?= e($day['label'] ?? '') ?></strong>
                                <span><?= e($day['label_full'] ?? '') ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="hr2-empty">No attendance records for the selected week.</div>
            <?php endif; ?>
        </div>

        <div class="hr2-panel hr2-table-panel">
            <div class="hr2-panel-head">
                <div>
                    <h4>Daily attendance records</h4>
                    <p><?= e((int)($attTotals['total'] ?? 0)) ?> record<?= (int)($attTotals['total'] ?? 0) === 1 ? '' : 's' ?> on <?= e($selectedDateLabel) ?></p>
                </div>
            </div>
            <div class="table-wrap hr2-table-wrap">
                <table class="hr2-table">
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Department</th>
                            <th scope="col">Status</th>
                            <th scope="col">Time In</th>
                            <th scope="col">Time Out</th>
                            <th scope="col">Late</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attRecords as $record): ?>
                            <?php $recordStatus = (string)($record['status'] ?? 'Present'); ?>
                            <tr>
                                <td>
                                    <strong class="hr2-cell-strong"><?= e($record['full_name'] ?? 'Unknown employee') ?></strong>
                                    <small class="hr2-cell-sub"><?= e($record['employee_code'] ?? '') ?></small>
                                </td>
                                <td><?= e($record['department'] ?? '—') ?></td>
                                <td><span class="hr2-badge <?= e($badgeClass($recordStatus)) ?>"><?= e($recordStatus) ?></span></td>
                                <td><?= e(($record['check_in'] ?? '') !== '' && $record['check_in'] !== null ? $record['check_in'] : '—') ?></td>
                                <td><?= e(($record['check_out'] ?? '') !== '' && $record['check_out'] !== null ? $record['check_out'] : '—') ?></td>
                                <td><?= e((int)($record['minutes_late'] ?? 0)) ?> min</td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$attRecords): ?>
                            <tr><td colspan="6" class="empty-row">No attendance records for the selected date and department.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<section class="hr2-two-col">
    <article class="card hr2-section" id="hr2-leave">
        <div class="card-head hr2-section-head">
            <div>
                <p class="eyebrow">Leave Management</p>
                <h3>Leave applications</h3>
                <p class="hr2-section-sub">Review pending applications and track leave decisions.</p>
            </div>
            <?php if (hasAccess('leave', $role)): ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('index.php?page=leave')) ?>"><?= icon('calendar', 16, 'btn-icon') ?> Open leave</a>
            <?php endif; ?>
        </div>
        <div class="hr2-mini-grid hr2-mini-grid-3">
            <div class="hr2-mini-card">
                <span>Pending</span>
                <strong><?= e((int)($leaveCounts['Pending'] ?? 0)) ?></strong>
                <small>Awaiting review</small>
            </div>
            <div class="hr2-mini-card">
                <span>Approved</span>
                <strong><?= e((int)($leaveCounts['Approved'] ?? 0)) ?></strong>
                <small>Approved requests</small>
            </div>
            <div class="hr2-mini-card">
                <span>Rejected</span>
                <strong><?= e((int)($leaveCounts['Rejected'] ?? 0)) ?></strong>
                <small>Rejected requests</small>
            </div>
        </div>
        <div class="table-wrap hr2-table-wrap hr2-table-scroll">
            <table class="hr2-table">
                <thead>
                    <tr>
                        <th scope="col">Employee</th>
                        <th scope="col">Leave Type</th>
                        <th scope="col">Duration</th>
                        <th scope="col">Application Date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($leaveRequests, 0, 12) as $leave): ?>
                        <?php
                        $leaveStatus = (string)($leave['status'] ?? 'Pending');
                        $startTimestamp = strtotime((string)($leave['start_date'] ?? ''));
                        $endTimestamp = strtotime((string)($leave['end_date'] ?? ''));
                        $durationDays = ($startTimestamp && $endTimestamp) ? max(1, (int)round(($endTimestamp - $startTimestamp) / 86400) + 1) : 1;
                        ?>
                        <tr>
                            <td>
                                <strong class="hr2-cell-strong"><?= e($leave['full_name'] ?? 'Unknown employee') ?></strong>
                                <small class="hr2-cell-sub"><?= e($leave['department'] ?? '') ?></small>
                            </td>
                            <td><?= e($leave['leave_type'] ?? '—') ?></td>
                            <td>
                                <strong class="hr2-cell-strong"><?= e($durationDays) ?> day<?= $durationDays === 1 ? '' : 's' ?></strong>
                                <small class="hr2-cell-sub"><?= e($formatDate((string)($leave['start_date'] ?? ''), 'M j')) ?> &ndash; <?= e($formatDate((string)($leave['end_date'] ?? ''), 'M j')) ?></small>
                            </td>
                            <td><?= e($formatDate((string)($leave['created_at'] ?? ''))) ?></td>
                            <td><span class="hr2-badge <?= e($badgeClass($leaveStatus)) ?>"><?= e($leaveStatus) ?></span></td>
                            <td>
                                <?php if ($leaveStatus === 'Pending' && ($canApproveLeave || $canRejectLeave)): ?>
                                    <div class="hr2-review-actions">
                                        <?php if ($canApproveLeave): ?>
                                            <form method="post" action="<?= e(url('index.php?page=dashboard')) ?>" class="hr2-action-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="leave_action" value="approve">
                                                <input type="hidden" name="leave_id" value="<?= e($leave['id'] ?? '') ?>">
                                                <button class="icon-btn hr2-approve-btn" type="submit" title="Approve leave" aria-label="Approve leave for <?= e($leave['full_name'] ?? 'employee') ?>"><?= icon('check', 16, 'btn-icon') ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($canRejectLeave): ?>
                                            <form method="post" action="<?= e(url('index.php?page=dashboard')) ?>" class="hr2-action-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="leave_action" value="reject">
                                                <input type="hidden" name="leave_id" value="<?= e($leave['id'] ?? '') ?>">
                                                <button class="icon-btn danger" type="submit" title="Reject leave" aria-label="Reject leave for <?= e($leave['full_name'] ?? 'employee') ?>"><?= icon('x', 16, 'btn-icon') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="muted hr2-completed"><?= $leaveStatus === 'Pending' ? 'Pending' : 'Completed' ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$leaveRequests): ?>
                        <tr><td colspan="6" class="empty-row">No leave requests have been submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card hr2-section" id="hr2-overtime">
        <div class="card-head hr2-section-head">
            <div>
                <p class="eyebrow">Overtime Monitoring</p>
                <h3>Overtime requests</h3>
                <p class="hr2-section-sub">Approve or reject overtime filed by employees.</p>
            </div>
            <span class="hr2-badge is-info"><?= e(number_format($approvedOvertimeHours, 2)) ?> approved hrs</span>
        </div>
        <div class="hr2-mini-grid hr2-mini-grid-3">
            <div class="hr2-mini-card">
                <span>Pending</span>
                <strong><?= e((int)($overtimeCounts['Pending'] ?? 0)) ?></strong>
                <small>Awaiting review</small>
            </div>
            <div class="hr2-mini-card">
                <span>Approved</span>
                <strong><?= e((int)($overtimeCounts['Approved'] ?? 0)) ?></strong>
                <small>Approved overtime</small>
            </div>
            <div class="hr2-mini-card">
                <span>Rejected</span>
                <strong><?= e((int)($overtimeCounts['Rejected'] ?? 0)) ?></strong>
                <small>Rejected overtime</small>
            </div>
        </div>
        <div class="table-wrap hr2-table-wrap hr2-table-scroll">
            <table class="hr2-table">
                <thead>
                    <tr>
                        <th scope="col">Employee</th>
                        <th scope="col">Overtime Date</th>
                        <th scope="col">Total Hours</th>
                        <th scope="col">Overtime Status</th>
                        <th scope="col">Approval Status</th>
                        <th scope="col">Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($overtimeRequests, 0, 12) as $overtime): ?>
                        <?php
                        $overtimeStatus = (string)($overtime['status'] ?? 'Pending');
                        $approvalLabel = match ($overtimeStatus) {
                            'Pending' => 'Awaiting review',
                            'Approved' => 'Approved by HR',
                            'Rejected' => 'Rejected by HR',
                            default => $overtimeStatus,
                        };
                        ?>
                        <tr>
                            <td>
                                <strong class="hr2-cell-strong"><?= e($overtime['full_name'] ?? 'Unknown employee') ?></strong>
                                <small class="hr2-cell-sub"><?= e($overtime['department'] ?? '') ?></small>
                            </td>
                            <td><?= e($formatDate((string)($overtime['overtime_date'] ?? ''))) ?></td>
                            <td><?= e(number_format((float)($overtime['hours'] ?? 0), 2)) ?> hrs</td>
                            <td><span class="hr2-badge <?= e($badgeClass($overtimeStatus)) ?>"><?= e($overtimeStatus) ?></span></td>
                            <td><span class="hr2-approval-text"><?= e($approvalLabel) ?></span></td>
                            <td>
                                <?php if ($overtimeStatus === 'Pending' && ($canApproveOvertime || $canRejectOvertime)): ?>
                                    <div class="hr2-review-actions">
                                        <?php if ($canApproveOvertime): ?>
                                            <form method="post" action="<?= e(url('index.php?page=dashboard')) ?>" class="hr2-action-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="leave_action" value="overtime_approve">
                                                <input type="hidden" name="overtime_id" value="<?= e($overtime['id'] ?? '') ?>">
                                                <button class="icon-btn hr2-approve-btn" type="submit" title="Approve overtime" aria-label="Approve overtime for <?= e($overtime['full_name'] ?? 'employee') ?>"><?= icon('check', 16, 'btn-icon') ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($canRejectOvertime): ?>
                                            <form method="post" action="<?= e(url('index.php?page=dashboard')) ?>" class="hr2-action-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="leave_action" value="overtime_reject">
                                                <input type="hidden" name="overtime_id" value="<?= e($overtime['id'] ?? '') ?>">
                                                <button class="icon-btn danger" type="submit" title="Reject overtime" aria-label="Reject overtime for <?= e($overtime['full_name'] ?? 'employee') ?>"><?= icon('x', 16, 'btn-icon') ?></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="muted hr2-completed"><?= $overtimeStatus === 'Pending' ? 'Pending' : 'Completed' ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$overtimeRequests): ?>
                        <tr><td colspan="6" class="empty-row">No overtime requests have been submitted yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<section class="card hr2-section" id="hr2-payroll">
    <div class="card-head hr2-section-head">
        <div>
            <p class="eyebrow">Payroll &amp; Compensation</p>
            <h3>Payroll monitoring</h3>
            <p class="hr2-section-sub">Current payroll period: <strong><?= e($payrollPeriodLabel) ?></strong>. Summary values are calculated from existing payroll records.</p>
        </div>
        <div class="hr2-head-actions">
            <span class="hr2-badge is-info"><?= e(count($currentPayrollRecords)) ?> payroll record<?= count($currentPayrollRecords) === 1 ? '' : 's' ?></span>
            <?php if (hasAccess('payroll', $role)): ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(url('index.php?page=payroll')) ?>"><?= icon('wallet', 16, 'btn-icon') ?> Open payroll</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hr2-payroll-metrics">
        <div class="hr2-payroll-metric">
            <span>Basic Salary</span>
            <strong><?= e(formatMoney($payrollSummary['basic_salary'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric">
            <span>Overtime Pay</span>
            <strong><?= e(formatMoney($payrollSummary['overtime_pay'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric">
            <span>Holiday Pay</span>
            <strong><?= e(formatMoney($payrollSummary['holiday_pay'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric">
            <span>Allowances</span>
            <strong><?= e(formatMoney($payrollSummary['allowances'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric">
            <span>Total Deductions</span>
            <strong><?= e(formatMoney($payrollSummary['deductions'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric hr2-metric-highlight">
            <span>Gross Salary</span>
            <strong><?= e(formatMoney($payrollSummary['gross_salary'] ?? 0)) ?></strong>
        </div>
        <div class="hr2-payroll-metric hr2-metric-highlight">
            <span>Estimated Net Salary</span>
            <strong><?= e(formatMoney($payrollSummary['net_salary'] ?? 0)) ?></strong>
        </div>
    </div>

    <?php if ($payrollStatusCounts): ?>
        <div class="hr2-payroll-statuses">
            <span class="hr2-payroll-statuses-label">Payroll status</span>
            <?php foreach ($payrollStatusCounts as $status => $count): ?>
                <span class="hr2-badge <?= e($badgeClass((string)$status)) ?>"><?= e($status) ?> &middot; <?= e((int)$count) ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="hr2-payroll-layout">
        <div class="hr2-panel hr2-table-panel">
            <div class="hr2-panel-head">
                <div>
                    <h4>Current period payroll</h4>
                    <p><?= e($payrollPeriodLabel) ?> employee breakdown</p>
                </div>
            </div>
            <div class="table-wrap hr2-table-wrap hr2-table-scroll">
                <table class="hr2-table">
                    <thead>
                        <tr>
                            <th scope="col">Employee</th>
                            <th scope="col">Basic Salary</th>
                            <th scope="col">Overtime Pay</th>
                            <th scope="col">Deductions</th>
                            <th scope="col">Gross Salary</th>
                            <th scope="col">Est. Net Salary</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($currentPayrollRecords as $record): ?>
                            <tr>
                                <td>
                                    <strong class="hr2-cell-strong"><?= e($record['full_name'] ?? 'Unknown employee') ?></strong>
                                    <small class="hr2-cell-sub"><?= e($record['position'] ?? '') ?></small>
                                </td>
                                <td><?= e(formatMoney($record['basic_salary'] ?? 0)) ?></td>
                                <td>
                                    <?= e(formatMoney($record['overtime_pay'] ?? 0)) ?>
                                    <?php if ((float)($record['overtime_hours'] ?? 0) > 0): ?>
                                        <small class="hr2-cell-sub"><?= e(number_format((float)$record['overtime_hours'], 2)) ?> hrs</small>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(formatMoney($record['deductions'] ?? 0)) ?></td>
                                <td><?= e(formatMoney($record['gross_salary'] ?? 0)) ?></td>
                                <td><strong class="hr2-cell-strong"><?= e(formatMoney($record['estimated_net_salary'] ?? 0)) ?></strong></td>
                                <td><span class="hr2-badge <?= e($badgeClass((string)($record['status'] ?? 'Ready'))) ?>"><?= e($record['status'] ?? 'Ready') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$currentPayrollRecords): ?>
                            <tr><td colspan="7" class="empty-row">No payroll records for the current period.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="hr2-panel hr2-table-panel">
            <div class="hr2-panel-head">
                <div>
                    <h4>Payroll history</h4>
                    <p>Recent payroll periods</p>
                </div>
            </div>
            <div class="table-wrap hr2-table-wrap hr2-table-scroll">
                <table class="hr2-table">
                    <thead>
                        <tr>
                            <th scope="col">Period</th>
                            <th scope="col">Employees</th>
                            <th scope="col">Gross Salary</th>
                            <th scope="col">Net Salary</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payrollHistory as $history): ?>
                            <tr>
                                <td><strong class="hr2-cell-strong"><?= e($history['label'] ?? '') ?></strong></td>
                                <td><?= e((int)($history['employee_count'] ?? 0)) ?></td>
                                <td><?= e(formatMoney($history['gross_salary'] ?? 0)) ?></td>
                                <td><?= e(formatMoney($history['net_salary'] ?? 0)) ?></td>
                                <td><span class="hr2-badge <?= e($badgeClass((string)($history['status_label'] ?? 'Ready'))) ?>"><?= e($history['status_label'] ?? 'Ready') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$payrollHistory): ?>
                            <tr><td colspan="5" class="empty-row">No payroll history available yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <p class="hr2-note">Overtime pay is estimated from approved overtime requests for the payroll period (hourly rate = basic salary &divide; <?= e((int)($payroll['standard_monthly_hours'] ?? 176)) ?> &times; <?= e($payroll['overtime_multiplier'] ?? 1.25) ?>). Holiday pay and allowances are shown as <?= e(formatMoney(0)) ?> because they are not stored in existing payroll records.</p>
</section>

<section class="card hr2-section" id="hr2-activities">
    <div class="card-head hr2-section-head">
        <div>
            <p class="eyebrow">Recent Activities</p>
            <h3>HR II transactions</h3>
            <p class="hr2-section-sub">Attendance updates, leave submissions and decisions, overtime approvals, and payroll processing activities.</p>
        </div>
    </div>
    <?php if ($activities): ?>
        <ul class="hr2-activity-list">
            <?php foreach ($activities as $activity): ?>
                <?php
                $entity = (string)($activity['entity_type'] ?? '');
                $action = strtolower((string)($activity['action'] ?? ''));
                $metaStatus = strtolower((string)($activity['metadata']['status'] ?? ''));
                $activityIcon = match ($entity) {
                    'attendance', 'overtime_request' => 'clock',
                    'leave_request' => 'calendar',
                    'payroll' => 'wallet',
                    default => 'dashboard',
                };
                $activityLabel = match (true) {
                    $entity === 'attendance' && $action === 'clock_in' => 'Attendance clock-in recorded',
                    $entity === 'attendance' && $action === 'clock_out' => 'Attendance clock-out recorded',
                    $entity === 'attendance' => 'Attendance updated',
                    $entity === 'leave_request' && $action === 'create' => 'Leave request submitted',
                    $entity === 'leave_request' && ($metaStatus === 'approved' || $action === 'approve') => 'Leave request approved',
                    $entity === 'leave_request' && ($metaStatus === 'rejected' || $action === 'reject') => 'Leave request rejected',
                    $entity === 'leave_request' => 'Leave request '.str_replace('_', ' ', $action),
                    $entity === 'overtime_request' && $action === 'create' => 'Overtime request submitted',
                    $entity === 'overtime_request' && ($metaStatus === 'approved' || in_array($action, ['approved', 'approve'], true)) => 'Overtime request approved',
                    $entity === 'overtime_request' && ($metaStatus === 'rejected' || in_array($action, ['rejected', 'reject'], true)) => 'Overtime request rejected',
                    $entity === 'overtime_request' => 'Overtime request '.str_replace('_', ' ', $action),
                    $entity === 'payroll' && $action === 'create' => 'Payroll record processed',
                    $entity === 'payroll' && $action === 'update' => 'Payroll record updated',
                    $entity === 'payroll' && $action === 'delete' => 'Payroll record removed',
                    $entity === 'payroll' && $action === 'archive' => 'Payroll record archived',
                    $entity === 'payroll' && $action === 'unarchive' => 'Payroll record restored',
                    default => ucwords(str_replace('_', ' ', $action !== '' ? $action : 'activity')),
                };
                ?>
                <li class="hr2-activity-item">
                    <span class="hr2-activity-icon" aria-hidden="true"><?= icon($activityIcon, 18, 'btn-icon') ?></span>
                    <div class="hr2-activity-copy">
                        <strong><?= e($activityLabel) ?></strong>
                        <span><?= e($activity['actor'] ?? 'System') ?><?php if (!empty($activity['actor_role'])): ?> &middot; <?= e($activity['actor_role']) ?><?php endif; ?></span>
                    </div>
                    <time class="hr2-activity-time"><?= e($activity['timestamp'] ?? '') ?></time>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <div class="hr2-empty">No HR II activities have been recorded yet.</div>
    <?php endif; ?>
</section>
