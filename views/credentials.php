<?php
require_once APP_ROOT.'/views/partials/icons.php';
$credentials=$credentials??[];
$role=(string)($user['role']??'');
$canManage=canPerform('credentials','create',$role);
$credentialTypes=array_values(array_unique(array_filter(array_map(static fn(array $item): string => (string)($item['credential_type']??''),$credentials))));
sort($credentialTypes,SORT_NATURAL|SORT_FLAG_CASE);
$credentialStatuses=array_values(array_unique(array_filter(array_map(static fn(array $item): string => (string)($item['verification_status']??''),$credentials))));
sort($credentialStatuses,SORT_NATURAL|SORT_FLAG_CASE);
?>
<section class="page-header">
  <div><p class="eyebrow eyebrow-with-icon"><?=icon('file',14,'eyebrow-icon')?> Personnel Credentials</p><h1>Credentials &amp; Compliance</h1><p>Track professional licenses and employee credentials with expiry monitoring.</p></div>
  <?php if($canManage): ?><button type="button" class="btn btn-primary" data-action="open-modal" data-modal="credentialModal"><?=icon('plus',17,'btn-icon')?> Add Credential</button><?php endif; ?>
</section>
<section class="card">
  <div class="card-head"><h3>Credential Register</h3><span class="pill"><span id="credentialVisibleCount"><?=count($credentials)?></span> of <?=count($credentials)?> records</span></div>
  <div class="credential-filters" role="search" aria-label="Filter credentials">
    <label class="credential-search">Search credentials<input id="credentialSearch" type="search" placeholder="Employee name, ID, or credential"></label>
    <label>Type<select id="credentialTypeFilter"><option value="">All types</option><?php foreach($credentialTypes as $type): ?><option value="<?=e(mb_strtolower($type))?>"><?=e($type)?></option><?php endforeach; ?></select></label>
    <label>Status<select id="credentialStatusFilter"><option value="">All statuses</option><?php foreach($credentialStatuses as $status): ?><option value="<?=e(mb_strtolower($status))?>"><?=e($status)?></option><?php endforeach; ?></select></label>
  </div>
  <div class="table-wrap"><table class="credential-table"><thead><tr><th>Employee</th><th>Employee ID</th><th>Credential</th><th>Type</th><th>Expiry</th><th>Status</th><?php if($canManage):?><th>Actions</th><?php endif;?></tr></thead><tbody id="credentialTableBody">
  <?php foreach($credentials as $c):
    $employeeCode=(string)($c['employee_code']??$c['employee_id']??'');
    $status=(string)($c['verification_status']??'');
    $searchText=implode(' ',[$c['full_name']??'',$employeeCode,$c['credential_name']??'',$c['credential_type']??'',$status]);
  ?>
    <tr data-credential-row data-search="<?=e(mb_strtolower($searchText))?>" data-type="<?=e(mb_strtolower((string)($c['credential_type']??'')))?>" data-status="<?=e(mb_strtolower($status))?>">
      <td class="credential-employee"><strong><?=e($c['full_name']??'Unknown employee')?></strong></td><td><?=e($employeeCode)?></td>
      <td><?=e($c['credential_name']??'')?></td><td><?=e($c['credential_type']??'')?></td><td><?=e($c['expiry_date']??'No expiry')?></td>
      <td><span class="pill <?= $status==='Verified'?'success':'' ?>"><?=e($status)?></span></td>
      <?php if($canManage):?><td><div class="action-links"><button type="button" class="icon-btn" data-action="edit-credential" data-record="<?=e(json_encode($c,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT))?>" title="Edit credential" aria-label="Edit credential"><?=icon('edit',18,'btn-icon')?></button><form method="post" action="<?=e(url('index.php?page=credentials'))?>"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="credential_action" value="delete"><input type="hidden" name="credential_id" value="<?=e($c['id'])?>"><input type="hidden" name="employee_id" value="<?=e($employeeCode)?>"><button type="submit" class="icon-btn danger" data-confirm="Remove this credential record?" title="Delete credential" aria-label="Delete credential"><?=icon('trash',18,'btn-icon')?></button></form></div></td><?php endif;?>
    </tr>
  <?php endforeach; ?>
  <tr id="credentialNoResults" hidden><td colspan="<?= $canManage?7:6 ?>" class="empty-row">No credentials match these filters.</td></tr>
  <?php if(!$credentials):?><tr><td colspan="<?= $canManage?7:6 ?>" class="empty-row">No credential records have been added.</td></tr><?php endif;?>
  </tbody></table></div>
</section>
<?php if($canManage): ?>
<div class="modal" id="credentialModal" data-create-action="create"><div class="modal-card"><div class="card-head"><h3 id="credentialModalTitle">Add Credential</h3><button type="button" class="icon-btn" data-action="close-modal" data-modal="credentialModal" title="Close" aria-label="Close"><?=icon('x',18,'btn-icon')?></button></div><form method="post" action="<?=e(url('index.php?page=credentials'))?>" class="form-grid"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="credential_action" value="create" id="credentialAction"><input type="hidden" name="credential_id" value="" id="credentialId"><label>Employee<select name="employee_id" id="credentialEmployee" required><?php foreach(($employees??[]) as $e):?><option value="<?=e($e['id'])?>"><?=e($e['employee_id'].' — '.$e['full_name'])?></option><?php endforeach;?></select></label><label>Credential Type<input name="credential_type" id="credentialType" maxlength="120" required placeholder="Professional License"></label><label>Credential Name<input name="credential_name" id="credentialName" maxlength="200" required placeholder="Professional Teaching License"></label><label>Issued Date<input type="date" name="issued_date" id="credentialIssued"></label><label>Expiry Date<input type="date" name="expiry_date" id="credentialExpiry"></label><label>Status<select name="verification_status" id="credentialStatus"><option>Pending</option><option>Verified</option><option>Expired</option></select></label><label>Reference No.<input name="reference_no" id="credentialReference" maxlength="120"></label><label class="full">Notes<textarea name="notes" id="credentialNotes" maxlength="1000"></textarea></label><div class="modal-actions full"><button type="button" class="btn btn-secondary" data-action="close-modal" data-modal="credentialModal"><?=icon('x',17,'btn-icon')?> Cancel</button><button type="submit" class="btn btn-primary"><?=icon('save',17,'btn-icon')?> Save Credential</button></div></form></div></div>
<?php endif; ?>
