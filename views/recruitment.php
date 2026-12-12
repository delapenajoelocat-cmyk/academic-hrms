<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php $applicants = $applicants ?? []; ?>
<section class="page-header">
    <div>
        <p class="eyebrow">Talent Acquisition</p>
        <h1>Recruitment & Hiring</h1>
        <p>Track applicants, interviews, vacancies, and hiring decisions with ease.</p>
    </div>
    <button type="button" class="btn btn-primary" data-action="open-modal" data-modal="recruitmentModal"><?= icon('users', 18, 'btn-icon') ?> Add Applicant</button>
</section>

<section class="card">
    <div class="card-head">
        <h3>Applicant Pipeline</h3>
        <span class="pill">Shortlisted, Interview, Accepted</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Name</th><th>Department</th><th>Status</th><th>Email</th><th>Resume</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if (!$applicants): ?>
                    <tr><td colspan="6">No applicants yet. Use “Add Applicant” to create the first record.</td></tr>
                <?php endif; ?>
                <?php foreach ($applicants as $applicant): ?>
                    <tr>
                        <td><?= e($applicant['candidate_name']) ?></td>
                        <td><?= e($applicant['department']) ?></td>
                        <td><span class="pill"><?= e($applicant['status']) ?></span></td>
                        <td><?= e($applicant['email']) ?></td>
                        <td><?php if (!empty($applicant['resume_name'])): ?><a href="<?= e(url('index.php?page=resume_download&id='.rawurlencode((string)$applicant['id']))) ?>">Download PDF</a><?php else: ?>—<?php endif; ?></td>
                        <td>
                            <div class="action-links">
                                <button type="button" class="icon-btn" aria-label="Edit applicant" title="Edit applicant" data-action="edit-recruitment" data-record="<?= e(json_encode($applicant, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)) ?>"><?= icon('edit', 18, 'btn-icon') ?></button>
                                <form method="post" action="<?= e(url('index.php?page=recruitment')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="recruitment_action" value="delete">
                                    <input type="hidden" name="recruitment_id" value="<?= e($applicant['id']) ?>">
                                    <button class="icon-btn danger" type="submit" aria-label="Delete applicant" title="Delete applicant" data-confirm="Delete this applicant record?"><?= icon('trash', 18, 'btn-icon') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="modal" id="recruitmentModal" data-create-action="create">
    <div class="modal-card">
        <div class="card-head">
            <h3 id="recruitmentModalTitle">Add Applicant</h3>
            <button type="button" class="icon-btn" data-action="close-modal" data-modal="recruitmentModal" aria-label="Close applicant form" title="Close"><?= icon('x', 18, 'btn-icon') ?></button>
        </div>
        <form method="post" action="<?= e(url('index.php?page=recruitment')) ?>" class="form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="recruitment_action" value="create" id="recruitmentAction">
            <input type="hidden" name="recruitment_id" id="recruitmentId">
            <label>Candidate Name<input type="text" name="candidate_name" id="candidateName" required></label>
            <label>Department<input type="text" name="department" id="recruitmentDepartment" required></label>
            <label>Status<select name="status" id="recruitmentStatus"><option>New</option><option>Shortlisted</option><option>Interview</option><option <?= canPerform('recruitment','accept',(string)($_SESSION['user']['role']??'')) ? '' : 'disabled' ?>>Accepted</option><option>Rejected</option></select></label>
            <label>Email<input type="email" name="email" id="recruitmentEmail" required></label>
                <label>Phone<input type="text" name="phone" id="recruitmentPhone" maxlength="50"></label>
                <label>Position<select name="position" id="recruitmentPosition"><option>Teacher</option><option>Administrative Staff</option><option>Guidance Counselor</option><option>IT / Systems</option><option>Finance / Accounting</option><option>Facilities / Support</option></select></label>
                <label class="full">Cover Message<textarea name="cover_message" id="recruitmentCoverMessage" maxlength="2000"></textarea></label>
            <div class="modal-actions full">
                <button type="button" class="btn btn-secondary" data-action="close-modal" data-modal="recruitmentModal"><?= icon('x', 17, 'btn-icon') ?> <span class="btn-label">Cancel</span></button>
                <button type="submit" class="btn btn-primary"><?= icon('save', 17, 'btn-icon') ?> <span class="btn-label">Save Applicant</span></button>
            </div>
        </form>
    </div>
</div>
