<?php $jobsApplyHref = $jobsApplyHref ?? url('careers.php').'#careers'; ?>
<section class="section jobs-section" id="available-jobs">
  <div class="container">
    <div class="jobs-head">
      <div class="section-intro">
        <p class="section-kicker">Careers at St. Agnes Academy</p>
        <h2>Available jobs</h2>
        <p>Explore roles at the Academy. We welcome applications for current and future openings.</p>
      </div>
      <a class="btn btn-soft" href="<?=e($jobsApplyHref)?>">Start an application <?=icon('arrow-right',17,'ui-icon')?></a>
    </div>
    <div class="jobs-grid">
      <?php foreach ($positions as [$position, $summary, $glyph]): ?>
      <article class="job-card">
        <span class="job-icon" aria-hidden="true"><?=icon($glyph,22,'ui-icon')?></span>
        <h3><?=e($position)?></h3>
        <p><?=e($summary)?></p>
        <a class="job-link" href="<?=e($jobsApplyHref)?>">Apply now <?=icon('arrow-right',16,'ui-icon')?></a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
