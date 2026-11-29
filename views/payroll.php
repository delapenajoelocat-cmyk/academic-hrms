<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php
$payroll_records = $payroll_records ?? [];
$role = (string)($_SESSION['user']['role'] ?? '');
$canManage = canPerform('payroll', 'create', $role);
$isEmployee = $role === 'Employee';
$activePayroll = array_values(array_filter($payroll_records, static fn(array $record): bool => ($record['status'] ?? '') !== 'Archived'));
$archivedPayroll = array_values(array_filter($payroll_records, static fn(array $record): bool => ($record['status'] ?? '') === 'Archived'));
$grossPayroll = array_sum(array_map(static fn(array $record): float => ($record['status'] ?? '') !== 'Archived' ? (float)$record['basic_salary'] : 0.0, $payroll_records));
$totalDeductions = array_sum(array_map(static fn(array $record): float => ($record['status'] ?? '') !== 'Archived' ? (float)$record['deductions'] : 0.0, $payroll_records));
$netPayroll = $grossPayroll - $totalDeductions;
$archivedGross = array_sum(array_map(static fn(array $record): float => (float)$record['basic_salary'], $archivedPayroll));
$archivedDeductions = array_sum(array_map(static fn(array $record): float => (float)$record['deductions'], $archivedPayroll));
$archivedNet = $archivedGross - $archivedDeductions;
?>
<section class="payroll-page" data-api-url="<?= e(url('api/payroll')) ?>" data-csrf-token="<?= e(csrfToken()) ?>">
    <header class="payroll-heading">
        <div>
            <p class="eyebrow">Compensation</p>
            <h1>Payroll &amp; Compensation</h1>
            <p><?= $isEmployee ? 'View your payroll history and deductions.' : 'Create and maintain employee payroll records with server-side validation and audit logging.' ?></p>
        </div>
        <?php if ($canManage): ?>
        <div class="payroll-heading-actions">
            <button type="button" class="btn btn-primary payroll-add" data-action="open-modal" data-modal="payrollModal">
                <?= icon('plus', 16, 'btn-icon') ?> Add Payroll
            </button>
            <button type="button" class="btn btn-secondary" id="payrollArchiveToggle" aria-pressed="false">
                <?= icon('calendar', 16, 'btn-icon') ?> View Archived
            </button>
        </div>
        <?php endif; ?>
    </header>

    <div class="payroll-summary" aria-label="<?= $isEmployee ? 'My payroll summary' : 'Payroll summary' ?>">
        <article class="payroll-metric">
            <span data-active-label="<?= $isEmployee ? 'My payroll records' : 'Active payroll records' ?>" data-archived-label="Archived payroll records"><?= $isEmployee ? 'My payroll records' : 'Active payroll records' ?></span>
            <strong data-active-value="<?= count($activePayroll) ?>" data-archived-value="<?= count($archivedPayroll) ?>"><?= count($activePayroll) ?></strong>
        </article>
        <article class="payroll-metric">
            <span data-active-label="Gross payroll" data-archived-label="Archived gross payroll">Gross payroll</span>
            <strong data-active-value="₱<?= number_format($grossPayroll, 2) ?>" data-archived-value="₱<?= number_format($archivedGross, 2) ?>">₱<?= number_format($grossPayroll, 2) ?></strong>
        </article>
        <article class="payroll-metric">
            <span data-active-label="Total deductions" data-archived-label="Archived deductions">Total deductions</span>
            <strong data-active-value="₱<?= number_format($totalDeductions, 2) ?>" data-archived-value="₱<?= number_format($archivedDeductions, 2) ?>">₱<?= number_format($totalDeductions, 2) ?></strong>
        </article>
        <article class="payroll-metric">
            <span data-active-label="Net payroll" data-archived-label="Archived net payroll">Net payroll</span>
            <strong data-active-value="₱<?= number_format($netPayroll, 2) ?>" data-archived-value="₱<?= number_format($archivedNet, 2) ?>">₱<?= number_format($netPayroll, 2) ?></strong>
        </article>
    </div>

    <section class="payroll-records">
        <div class="payroll-records-head">
            <h2 id="payrollRecordsTitle"><?= $isEmployee ? 'My Payroll' : 'Payroll Records' ?></h2>
            <div class="payroll-record-tools">
                <?php if ($canManage): ?>
                <label class="payroll-search-label" for="payrollSearch">Search payroll records</label>
                <input id="payrollSearch" type="search" placeholder="Search employee or role">
                <span class="payroll-count" id="payrollCount"><?= count($activePayroll) ?> records</span>
                <?php endif; ?>
            </div>
        </div>
        <p class="payroll-message" id="payrollMessage" role="status" aria-live="polite" hidden></p>
        <div class="table-wrap payroll-table-wrap">
            <table class="payroll-table">
                <thead>
                    <tr>
                        <th scope="col">Employee</th>
                        <th scope="col">Role</th>
                        <th scope="col">Monthly</th>
                        <th scope="col">Basic</th>
                        <th scope="col">Deductions</th>
                        <th scope="col">Net Pay</th>
                        <th scope="col">Status</th>
                        <?php if ($canManage): ?><th scope="col">Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="payrollRows">
                    <?php foreach ($payroll_records as $record): ?>
                        <?php $archived = ($record['status'] ?? '') === 'Archived'; ?>
                        <tr data-payroll-row data-status="<?= $archived ? 'archived' : 'active' ?>" data-search="<?= e(mb_strtolower((string)($record['full_name'] ?? '').' '.(string)($record['position'] ?? ''))) ?>">
                            <td class="payroll-employee"><?= e($record['full_name'] ?? 'Unknown employee') ?></td>
                            <td><span class="payroll-role"><?= e($record['position'] ?? 'Unassigned') ?></span></td>
                            <td><?= e(date('F Y', strtotime((string)$record['pay_period']))) ?></td>
                            <td>₱<?= number_format((float)$record['basic_salary'], 2) ?></td>
                            <td>₱<?= number_format((float)$record['deductions'], 2) ?></td>
                            <td class="payroll-net">₱<?= number_format((float)$record['basic_salary'] - (float)$record['deductions'], 2) ?></td>
                            <td><span class="payroll-status status-<?= e(strtolower(str_replace(' ', '-', (string)$record['status']))) ?>"><?= e($record['status']) ?></span></td>
                            <?php if ($canManage): ?><td>
                                <div class="payroll-row-actions">
                                    <button type="button" class="payroll-icon-button" aria-label="Edit payroll for <?= e($record['full_name'] ?? 'employee') ?>" title="Edit payroll" data-action="edit-payroll" data-record="<?= e(json_encode($record, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>">
                                        <?= icon('edit', 16, 'btn-icon') ?>
                                    </button>
                                    <?php if ($archived && canPerform('payroll','unarchive',(string)($_SESSION['user']['role']??''))): ?>
                                        <button type="button" class="payroll-icon-button" aria-label="Restore payroll for <?= e($record['full_name'] ?? 'employee') ?>" title="Restore payroll" data-action="restore-payroll" data-id="<?= e($record['id']) ?>">
                                            <?= icon('refresh', 16, 'btn-icon') ?>
                                        </button>
                                    <?php elseif (!$archived && canPerform('payroll','archive',(string)($_SESSION['user']['role']??''))): ?>
                                        <button type="button" class="payroll-icon-button" aria-label="Archive payroll for <?= e($record['full_name'] ?? 'employee') ?>" title="Archive payroll" data-action="archive-payroll" data-id="<?= e($record['id']) ?>" data-confirm="Archive this payroll record?">
                                            <?= icon('archive', 16, 'btn-icon') ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="payrollEmptyRow" <?= $payroll_records ? 'hidden' : '' ?>>
                        <td colspan="<?= $canManage ? 8 : 7 ?>" class="payroll-empty">No payroll records to show.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</section>

<?php if ($canManage): ?><div class="modal payroll-modal" id="payrollModal" data-create-action="create" data-create-title="Add Payroll Record" aria-hidden="true">
    <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="payrollModalTitle">
        <div class="payroll-modal-heading">
            <div>
                <p class="eyebrow">Compensation</p>
                <h2 id="payrollModalTitle" data-modal-title>Add Payroll Record</h2>
            </div>
            <button type="button" class="payroll-icon-button" aria-label="Close dialog" title="Close" data-action="close-modal" data-modal="payrollModal">&times;</button>
        </div>
        <p class="payroll-form-error" id="payrollFormError" role="alert" hidden></p>
        <form id="payrollApiForm" data-payroll-api novalidate>
            <input type="hidden" name="payroll_id" value="">
            <input type="hidden" name="payroll_action" value="create">
            <div class="payroll-form-grid">
                <label class="payroll-form-wide">Employee
                    <select name="employee_id" required>
                        <option value="">Select employee</option>
                        <?php foreach ($employees as $employee): ?>
                            <option value="<?= e($employee['id']) ?>"><?= e($employee['full_name'].' · '.$employee['position']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Pay period
                    <input name="pay_period" type="month" value="<?= e(date('Y-m')) ?>" required>
                </label>
                <label>Status
                    <select name="status" required>
                        <option>Ready</option>
                        <option>Processing</option>
                        <option <?= canPerform('payroll','finalize',(string)($_SESSION['user']['role']??'')) ? '' : 'disabled' ?>>Paid</option>
                        <option>On Hold</option>
                        <option <?= canPerform('payroll','finalize',(string)($_SESSION['user']['role']??'')) ? '' : 'disabled' ?>>Archived</option>
                    </select>
                </label>
                <label>Pay frequency
                    <select name="pay_frequency" required>
                        <option>Monthly</option>
                        <option>Semi-monthly</option>
                        <option>Bi-weekly</option>
                        <option>Weekly</option>
                    </select>
                </label>
                <label>Salary per pay period
                    <input name="basic_salary" type="number" min="0" step="0.01" inputmode="decimal" placeholder="0.00" required>
                </label>
                <label>SSS contribution
                    <input name="sss_contribution" type="number" min="0" step="0.01" inputmode="decimal" value="0.00" data-payroll-deduction required>
                </label>
                <label>PhilHealth contribution
                    <input name="philhealth_contribution" type="number" min="0" step="0.01" inputmode="decimal" value="0.00" data-payroll-deduction required>
                </label>
                <label>Pag-IBIG contribution
                    <input name="pagibig_contribution" type="number" min="0" step="0.01" inputmode="decimal" value="0.00" data-payroll-deduction required>
                </label>
                <label>Other deductions
                    <input name="other_deductions" type="number" min="0" step="0.01" inputmode="decimal" value="0.00" data-payroll-deduction required>
                </label>
            </div>
            <input name="deductions" type="hidden" value="0.00">
            <div class="modal-actions payroll-modal-actions">
                <button type="button" class="btn btn-secondary" data-action="close-modal" data-modal="payrollModal">Cancel</button>
                <button type="submit" class="btn btn-primary"><span class="btn-label">Save Payroll</span></button>
            </div>
        </form>
    </section>
</div>
<?php endif; ?>