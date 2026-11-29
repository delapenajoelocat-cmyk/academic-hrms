<?php
// Shared across every authenticated page (included from layout.php), so
// live dashboard stats, the notification toast, and the new-applicant
// popup all work no matter which module the user is currently viewing —
// previously this only existed on the Dashboard page itself, and only for
// Admin/HR I, so other roles do not receive recruitment live events.
$liveUpdatesRole = (string) ($_SESSION['user']['role'] ?? '');
$liveUpdatesRecruitmentManager = hasAccess('recruitment', $liveUpdatesRole);
require_once APP_ROOT.'/views/partials/icons.php';
?>
<div id="dashboard-live" data-endpoint="<?= e(url('index.php?page=dashboard_feed')) ?>" data-realtime-endpoint="<?= $liveUpdatesRecruitmentManager ? e(url('index.php?page=realtime_feed')) : '' ?>" hidden></div>
<?php if ($liveUpdatesRecruitmentManager): ?>
<div class="live-recruitment-modal" id="liveRecruitmentModal" hidden aria-hidden="true">
    <div class="live-recruitment-card" role="dialog" aria-modal="true" aria-labelledby="liveRecruitmentTitle">
        <div class="live-recruitment-head">
            <div class="live-recruitment-icon"><?= icon('briefcase', 20, 'btn-icon') ?></div>
            <button type="button" class="icon-btn" id="closeLiveRecruitment" aria-label="Close new application alert" title="Close"><?= icon('x', 18, 'btn-icon') ?></button>
        </div>
        <p class="eyebrow">Live recruitment update</p>
        <h2 id="liveRecruitmentTitle">New application received</h2>
        <p id="liveRecruitmentMessage">A new candidate has entered the recruitment pipeline.</p>
        <div class="live-recruitment-meta" id="liveRecruitmentMeta"></div>
        <div class="modal-actions">
            <button type="button" class="btn btn-secondary" id="dismissLiveRecruitment">Dismiss</button>
            <a class="btn btn-primary" href="<?= e(url('index.php?page=recruitment')) ?>"><?= icon('users', 17, 'btn-icon') ?> Open Recruitment</a>
        </div>
    </div>
</div>
<?php endif; ?>
