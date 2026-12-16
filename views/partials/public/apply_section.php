<?php
$applicationAction = $applicationAction ?? url('index.php').'#careers';
?>
<section class="section apply-section" id="careers">
  <div class="container apply-wrap">
    <div class="apply-copy">
      <p class="section-kicker">Start your application</p>
      <h2>Join the Academy team.</h2>
      <p>Apply for current or future openings in teaching, administrative, or support roles.</p>
      <div class="apply-note">
        <h3>Before you apply</h3>
        <ul>
          <li><?=icon('check',16,'ui-icon')?><span>No account or password is required.</span></li>
          <li><?=icon('check',16,'ui-icon')?><span>Only authorized HR staff can see your application.</span></li>
          <li><?=icon('check',16,'ui-icon')?><span>You can add a PDF r&eacute;sum&eacute; up to 5 MB.</span></li>
        </ul>
      </div>
    </div>
    <div class="form-card application-card">
      <div class="application-card-heading">
        <h3>Job application</h3>
      </div>
      <p class="hint">Share your details below. Fields marked <span class="required-mark">*</span> are required.</p>
      <form id="jobApplicationForm" method="post" enctype="multipart/form-data" action="<?=e($applicationAction)?>" autocomplete="on" novalidate>
        <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
        <input type="hidden" name="job_apply" value="1">
        <input type="hidden" name="application_nonce" value="<?=e(formNonce('public_job_application'))?>">
        <div class="honeypot" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="form-grid">
          <div class="field"><label for="candidate_name">Full name <span class="required-mark">*</span></label><input id="candidate_name" name="candidate_name" maxlength="255" autocomplete="name" placeholder="Enter your full name" required></div>
          <div class="field"><label for="email">Email address <span class="required-mark">*</span></label><input id="email" type="email" name="email" maxlength="255" autocomplete="email" placeholder="you@example.com" required></div>
          <div class="field"><label for="phone">Phone number <span class="optional-mark">Optional</span></label><input id="phone" name="phone" maxlength="50" inputmode="tel" autocomplete="tel" placeholder="Your contact number"></div>
          <div class="field"><label for="position">Position applying for <span class="required-mark">*</span></label><select id="position" name="position" required><option value="">Choose a position</option><option>Teacher</option><option>Administrative Staff</option><option>Guidance Counselor</option><option>IT / Systems</option><option>Finance / Accounting</option><option>Facilities / Support</option></select></div>
          <div class="field full"><label for="department">Preferred department <span class="optional-mark">Optional</span></label><input id="department" name="department" maxlength="100" placeholder="e.g. Junior High School, Finance, ICT"></div>
          <div class="field full"><label for="cover_message">Introduction or cover message <span class="optional-mark">Optional</span></label><textarea id="cover_message" name="cover_message" maxlength="2000" placeholder="Briefly share your relevant experience and interest in joining the Academy."></textarea><small class="field-hint">Up to 2,000 characters.</small></div>
          <div class="field full"><label for="resume">Resume / CV <span class="optional-mark">Optional</span></label><div class="custom-file-input"><span class="file-upload-btn"><?=icon('upload',15,'ui-icon')?> Choose PDF</span><span class="file-upload-name">No file selected</span><input id="resume" name="resume" type="file" accept=".pdf,application/pdf" aria-label="Upload PDF resume" data-max-bytes="5242880"></div><small class="field-hint">PDF only, up to 5 MB.</small></div>
          <div class="field full"><div class="consent"><?=icon('shield',16,'ui-icon')?> By submitting, you confirm your information is accurate and may be reviewed by authorized St. Agnes Academy HR personnel for recruitment purposes.</div></div>
          <div class="field full"><button class="btn btn-primary application-submit" type="submit">Submit application <?=icon('arrow-right',17,'ui-icon')?></button></div>
        </div>
      </form>
    </div>
  </div>
</section>
