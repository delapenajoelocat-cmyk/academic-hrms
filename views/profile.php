<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php $user = $user ?? ['name' => 'Guest', 'email' => '', 'role' => '']; ?>
<section class="page-header">
    <div>
        <p class="eyebrow">Account</p>
        <h1>Profile</h1>
        <p>Update personal details, contact information, and security preferences.</p>
    </div>
</section>

<section class="card">
    <div class="card-head"><h3>Profile Overview</h3><span class="pill"><?= e($user['role']) ?> account</span></div>
    <form method="post" action="<?= e(url('index.php?page=profile')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="profile_action" value="update">
        <div class="form-grid">
            <label>Full Name<input type="text" name="full_name" value="<?= e($user['name']) ?>"></label>
            <label>Email<input type="email" name="email" value="<?= e($user['email']) ?>" readonly></label>
            <label>Phone<input type="text" name="phone" value="<?= e($user['phone'] ?? '') ?>"></label>
            <label>Role<input type="text" name="role" value="<?= e($user['role']) ?>" readonly></label>
            <button type="submit" class="btn btn-primary"><?= icon('refresh', 17, 'btn-icon') ?> <span class="btn-label">Update Profile</span></button>
        </div>
    </form>
</section>

<section class="card">
<div class="card-head"><h3>Change Password</h3><span class="pill">12+ characters</span></div>
<form method="post" action="<?= e(url('index.php?page=profile')) ?>" class="form-grid">
<input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="profile_action" value="change_password">
<label>New Password<input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label>
<label>Confirm Password<input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></label>
<button type="submit" class="btn btn-primary"><?= icon('lock', 17, 'btn-icon') ?> <span class="btn-label">Change Password</span></button>
</form>
</section>
