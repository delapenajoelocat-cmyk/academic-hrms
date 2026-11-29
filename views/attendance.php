<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php $attendance_records=$attendance_records??[]; $todayAttendance=$today_attendance??null; $role=(string)($_SESSION['user']['role']??''); $isEmployee=canPerform('attendance','clock_in',$role); ?>
<section class="page-header"><div><p class="eyebrow eyebrow-with-icon"><?=icon('clock',14,'eyebrow-icon')?> Timekeeping</p><h1>Time & Attendance</h1><p>Attendance logs are relationally linked to the employee roster.</p></div></section>
<?php if($isEmployee): ?>
<section class="card attendance-action-card"><div><p class="eyebrow">Today's attendance</p><h3><?=e($todayAttendance['status']??'Not started')?></h3><p class="muted"><?= $todayAttendance ? 'Check-in: '.e($todayAttendance['check_in']??'—').' · Check-out: '.e($todayAttendance['check_out']??'—') : 'Start your attendance record for today.' ?></p></div><div class="hero-actions">
<form method="post" action="<?=e(url('index.php?page=attendance'))?>"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="attendance_action" value="clock_in"><button class="btn btn-primary" type="submit" <?= $todayAttendance ? 'disabled' : '' ?>><?=icon('clock',17,'btn-icon')?>Time In</button></form>
<form method="post" action="<?=e(url('index.php?page=attendance'))?>"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="attendance_action" value="clock_out"><button class="btn btn-secondary" type="submit" <?= !$todayAttendance || !empty($todayAttendance['check_out']) ? 'disabled' : '' ?>><?=icon('check',17,'btn-icon')?> Time Out</button></form>
</div></section>
<?php endif; ?>
<section class="card"><div class="card-head"><h3>Recent Attendance</h3><span class="pill"><?= e(count($attendance_records)) ?> logs</span></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Employee</th><th>Department</th><th>Status</th><th>Late</th><th>Time In</th><th>Time Out</th></tr></thead><tbody>
<?php foreach(array_slice($attendance_records,0,30) as $r): ?><tr><td><?= e($r['attendance_date']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['department']) ?></td><td><span class="pill <?= $r['status']==='Present'?'success':'' ?>"><?= e($r['status']) ?></span></td><td><?= e($r['minutes_late']) ?> min</td><td><?= e($r['check_in']??'—') ?></td><td><?= e($r['check_out']??'—') ?></td></tr><?php endforeach; ?>
<?php if(!$attendance_records): ?><tr><td colspan="7" class="text-center">No attendance records.</td></tr><?php endif; ?></tbody></table></div></section>
