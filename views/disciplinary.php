<?php
require_once APP_ROOT.'/views/partials/icons.php';
$disciplinary = $disciplinary ?? [];
$role = (string)($_SESSION['user']['role'] ?? '');
$canManage = canPerform('disciplinary', 'update', $role);
$canFinalizeCase = canPerform('disciplinary', 'resolve', $role);
$isEmployee = $role === 'Employee';
$canSubmit = canPerform('disciplinary', 'create', $role);
$employees = $employees ?? [];
?>
<section class="page-header">
	<div>
		<p class="eyebrow eyebrow-with-icon"><?= icon('shield', 14, 'eyebrow-icon') ?> Employee Relations</p>
		<h1>Disciplinary Actions &amp; Grievance Handling</h1>
		<p><?= $isEmployee ? 'Submit and track your own grievance.' : 'Securely record cases, grievances, status, and administrative notes.' ?></p>
	</div>
	<?php if ($canSubmit): ?>
		<button type="button" class="btn btn-primary" data-action="open-modal" data-modal="disciplinaryModal" aria-label="Open grievance or case form">
			<?= icon('plus', 17, 'btn-icon') ?> <?= $isEmployee ? 'Submit Grievance' : 'Add Case' ?>
		</button>
	<?php endif; ?>
</section>

<section class="card">
	<div class="card-head">
		<h3><?= $isEmployee ? 'My Cases & Grievances' : 'Case History' ?></h3>
		<span class="pill"><?= e(count($disciplinary)) ?> cases</span>
	</div>
	<div class="table-wrap">
		<table>
			<thead>
				<tr>
					<?php if (!$isEmployee): ?><th>Employee</th><th>Department</th><?php endif; ?>
					<th>Date</th><th>Case</th><th>Status</th>
					<?php if ($canManage): ?><th>Actions</th><?php endif; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($disciplinary as $record): ?>
					<tr>
						<?php if (!$isEmployee): ?><td><?= e($record['full_name']) ?></td><td><?= e($record['department']) ?></td><?php endif; ?>
						<td><?= e($record['case_date']) ?></td>
						<td><?= e($record['case_type']) ?></td>
						<td><span class="pill"><?= e($record['status']) ?></span></td>
						<?php if ($canManage): ?>
							<td>
								<div class="action-links">
									<button type="button" class="icon-btn" data-action="edit-disciplinary" data-record="<?= e(json_encode($record, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>" title="Edit case" aria-label="Edit case"><?= icon('edit', 17, 'btn-icon') ?></button>
									<?php if (canPerform('disciplinary', 'delete', $role)): ?>
										<form method="post" action="<?= e(url('index.php?page=disciplinary')) ?>">
											<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
											<input type="hidden" name="disciplinary_action" value="delete">
											<input type="hidden" name="disciplinary_id" value="<?= e($record['id']) ?>">
											<button class="icon-btn danger" type="submit" title="Delete case" aria-label="Delete case" data-confirm="Delete this case record?"><?= icon('trash', 17, 'btn-icon') ?></button>
										</form>
									<?php endif; ?>
								</div>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
				<?php if (!$disciplinary): ?>
					<tr><td colspan="<?= ($isEmployee ? 3 : 5) + ($canManage ? 1 : 0) ?>" class="empty-row">No cases or grievances available.</td></tr>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<?php if ($canSubmit): ?>
<div class="modal" id="disciplinaryModal" data-create-action="create">
	<div class="modal-card">
		<div class="card-head">
			<h3><?= $isEmployee ? 'Submit Grievance' : 'Add Case / Grievance' ?></h3>
			<button type="button" class="icon-btn" data-action="close-modal" data-modal="disciplinaryModal" title="Close case form" aria-label="Close case form"><?= icon('x', 18, 'btn-icon') ?></button>
		</div>
		<form method="post" class="form-grid">
			<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
			<input type="hidden" name="disciplinary_action" value="create">
			<input type="hidden" name="disciplinary_id" value="">
			<?php if ($canManage): ?>
				<label>Employee
					<select name="employee_id" required>
						<?php foreach ($employees as $employee): ?>
							<option value="<?= e($employee['id']) ?>"><?= e($employee['employee_id'].' - '.$employee['full_name']) ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<label>Case Date<input type="date" name="case_date" value="<?= e(date('Y-m-d')) ?>" required></label>
			<label>Case Type<input type="text" name="case_type" maxlength="100" placeholder="Grievance or concern" required></label>
			<?php if ($canManage): ?>
				<label>Status<select name="status"><option>Open</option><option>Under Review</option><option <?= $canFinalizeCase ? '' : 'disabled' ?>>Resolved</option><option <?= canPerform('disciplinary', 'close', $role) ? '' : 'disabled' ?>>Closed</option></select></label>
			<?php endif; ?>
			<label class="full">Details<textarea name="notes" maxlength="1000" required></textarea></label>
			<div class="modal-actions full">
				<button type="button" class="btn btn-secondary" data-action="close-modal" data-modal="disciplinaryModal">Cancel</button>
				<button class="btn btn-primary" type="submit" aria-label="Submit grievance or save case"><?= icon('save', 17, 'btn-icon') ?> <?= $isEmployee ? 'Submit Grievance' : 'Save Case' ?></button>
			</div>
		</form>
	</div>
</div>
<?php endif; ?>