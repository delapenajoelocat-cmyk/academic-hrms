<?php if (hasAccess('employees', $_SESSION['user']['role'] ?? '')): ?>
<div class="modal" id="employeeModal" data-create-action="create" aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="employeeModalTitle">
    <div class="card-head">
      <h3 id="employeeModalTitle">Add New Employee</h3>
      <button type="button" class="icon-btn" data-action="close-modal" data-modal="employeeModal" aria-label="Close employee form"><?= icon('x',18,'btn-icon') ?></button>
    </div>
    <form method="post" action="<?= e(url('index.php?page=employees')) ?>" class="form-grid" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="employee_action" value="create" id="employeeAction">
      <input type="hidden" name="employee_id_field" value="" id="employeeIdField">
      <label>Employee ID<input type="text" name="employee_id" id="employeeId" maxlength="20" required></label>
      <label>Full Name<input type="text" name="full_name" id="fullName" maxlength="200" required></label>
      <label>Gender<select name="gender" id="gender"><option>Female</option><option>Male</option><option selected>Other</option></select></label>
      <label>Birthday<input type="date" name="birthday" id="birthday"></label>
      <label>Department<input type="text" name="department" id="department" maxlength="100" required></label>
      <label>Position<input type="text" name="position" id="position" maxlength="100" required></label>
      <?php if (canPerform('employees', 'assign_role', (string)($_SESSION['user']['role'] ?? ''))): ?>
      <label>System Role<select name="role" id="employeeRole"><option>Employee</option><option>HR I</option><option>HR II</option><option>HR III</option><option>HR IV</option><option>Recruitment Admin</option><option>Admin</option></select></label>
      <?php elseif (in_array((string)($_SESSION['user']['role'] ?? ''), ['HR I', RECRUITMENT_ADMIN_ROLE], true)): ?>
      <label>System Role<select name="role" id="employeeRole" data-role-edit-only="true"><option>Employee</option><option>HR I</option><option>HR II</option><option>HR III</option><option>HR IV</option></select></label>
      <?php elseif (in_array((string)($_SESSION['user']['role'] ?? ''), HR_ROLES, true)): ?>
      <label>System Role<select id="employeeRole" disabled aria-label="System Role (Admin only)"><option selected>Employee</option></select></label>
      <?php endif; ?>
      <label>Employment Status<input type="text" name="employment_status" id="employmentStatus" maxlength="50" value="Regular"></label>
      <label>Email<input type="email" name="email" id="employeeEmail" maxlength="255" required></label>
      <label>Phone<input type="text" name="phone" id="employeePhone" maxlength="50"></label>
      <label>Date Hired<input type="date" name="date_hired" id="dateHired"></label>
      <label>Salary Grade<input type="text" name="salary_grade" id="salaryGrade" maxlength="20" value="SG-10"></label>
      <label>Status<select name="status" id="employeeStatus"><option selected>Active</option><option>On Leave</option><option <?= canPerform('employees', 'resign', (string)($_SESSION['user']['role'] ?? '')) ? '' : 'disabled' ?>>Resigned</option></select></label>
      <?php if (canPerform('employees', 'assign_role', (string)($_SESSION['user']['role'] ?? ''))): ?>
      <label>Login Access<select name="account_enabled" id="accountEnabled"><option value="1">Enabled</option><option value="0">Disabled</option></select></label>
      <?php elseif (in_array((string)($_SESSION['user']['role'] ?? ''), HR_ROLES, true)): ?>
      <label>Login Access<select id="accountEnabled" disabled aria-label="Login Access (Admin only)"><option value="1" selected>Enabled</option></select></label>
      <?php endif; ?>
      <label id="temporaryPasswordField">Initial Password<input type="password" name="temporary_password" id="temporaryPassword" minlength="12" required autocomplete="new-password" placeholder="12+ chars, upper/lowercase, and a number"></label>
      <?php if (canPerform('employees', 'reset_password', (string)($_SESSION['user']['role'] ?? ''))): ?>
      <label id="resetPasswordField" hidden>Reset Password (optional)<input type="password" name="reset_password" id="resetPassword" minlength="12" autocomplete="new-password" placeholder="Leave blank to keep current password"></label>
      <?php endif; ?>
      <label class="full">Address<textarea name="address" id="address" maxlength="500"></textarea></label>
      <label>Emergency Contact<input type="text" name="emergency_contact" id="emergencyContact" maxlength="100"></label>
      <label>Profile Photo<input type="file" name="photo" accept="image/jpeg,image/png"></label>
      <div class="modal-actions full">
        <button type="button" class="btn btn-secondary" data-action="close-modal" data-modal="employeeModal"><?= icon('x',17,'btn-icon') ?> <span class="btn-label">Cancel</span></button>
        <button type="submit" class="btn btn-primary"><?= icon('check',17,'btn-icon') ?> <span class="btn-label">Save Employee</span></button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
