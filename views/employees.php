<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php $employees = $employees ?? []; ?>
<?php
$currentRole = trim((string)($_SESSION['user']['role'] ?? ''));
$canDeleteEmployees = canPerform('employees', 'delete', $currentRole);
?>
<section class="page-header">
    <div>
        <p class="eyebrow eyebrow-with-icon"><?=icon('users',14,'eyebrow-icon')?> Employee Records</p>
        <h1>Employee Information & Records</h1>
        <p>Maintain complete employee profiles, employment details, and documents.</p>
    </div>
    <div class="hero-actions">
        <a class="btn btn-secondary" href="<?= e(url('index.php?page=employees&action=generate_report')) ?>">
            <?= icon('download', 18, 'btn-icon') ?> Export Employee Report
        </a>
        <button type="button" class="btn btn-primary" data-action="open-employee">
            <?= icon('plus', 17, 'btn-icon') ?> Add Employee
        </button>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h3>Employee Information</h3>
        <form method="get" class="inline-form">
            <input type="hidden" name="page" value="employees">
            <input type="text" name="q" value="<?= e($search ?? '') ?>" placeholder="Search name, ID, email, department…">
            <button class="icon-btn search-submit" type="submit" aria-label="Search" title="Search"><?= icon('search', 17, 'btn-icon') ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Department</th>
                    <th>Position</th>
                    <th>System Role</th>
                    <th>Status</th>
                    <?php if (canPerform('employees', 'assign_role', $currentRole)): ?>
                        <th>Login Access</th>
                    <?php endif; ?>
                    <?php if (hasAccess('employees', $currentRole)): ?>
                        <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $employee): ?>
                    <?php
                    $employeeRole = trim((string)($employee['role'] ?? 'Employee'));
                    $canDeleteEmployee = $canDeleteEmployees
                        && ($currentRole === 'Admin' || strcasecmp($employeeRole, 'Employee') === 0);
                    ?>
                    <tr>
                        <td><?= e($employee['employee_id']) ?></td>
                        <td><?= e($employee['full_name']) ?></td>
                        <td><?= e($employee['department']) ?></td>
                        <td><?= e($employee['position']) ?></td>
                        <td><?= e($employee['role']) ?></td>
                        <td><span class="pill <?= $employee['status'] === 'Active' ? 'success' : ($employee['status'] === 'On Leave' ? 'warning' : 'danger') ?>"><?= e($employee['status']) ?></span></td>
                        <?php if (canPerform('employees', 'assign_role', $currentRole)): ?>
                            <td><span class="pill <?= !empty($employee['account_enabled']) ? 'success' : 'danger' ?>"><?= !empty($employee['account_enabled']) ? 'Enabled' : 'Disabled' ?></span></td>
                        <?php endif; ?>
                        <?php if (hasAccess('employees', $currentRole)): ?>
                            <td>
                                <div class="action-links">
                                    <button type="button" class="icon-btn" aria-label="Edit employee" title="Edit employee" data-action="edit-employee" data-record="<?= e(json_encode($employee, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"><?= icon('edit', 18, 'btn-icon') ?></button>
                                    <?php if ($canDeleteEmployee): ?>
                                    <form method="post" action="<?= e(url('index.php?page=employees')) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <input type="hidden" name="employee_action" value="delete">
                                        <input type="hidden" name="employee_id_field" value="<?= e($employee['id']) ?>">
                                        <button class="btn btn-danger employee-delete-button" type="submit" aria-label="Delete employee" title="Delete employee" data-confirm="Are you sure you want to permanently delete this employee?"><?= icon('trash', 16, 'btn-icon') ?> Delete</button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
