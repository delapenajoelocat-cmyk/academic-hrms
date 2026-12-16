<?php $contactShowIntro = $contactShowIntro ?? true; ?>
<section class="section contact-section" id="contact">
  <div class="container">
    <?php if ($contactShowIntro): ?>
    <div class="section-intro">
      <p class="section-kicker">Get in touch</p>
      <h2>Contact St. Agnes Academy</h2>
      <p>For general inquiries, reach the Academy through one of these channels.</p>
    </div>
    <?php endif; ?>
    <div class="contact-grid">
      <a class="contact-card" href="tel:+63289901206">
        <span class="contact-icon" aria-hidden="true"><?=icon('phone',20,'ui-icon')?></span>
        <span class="contact-detail"><small>Telephone</small><strong>(02) 8990-1206</strong><small>Call the Academy</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
      <a class="contact-card" href="tel:+639957793280">
        <span class="contact-icon" aria-hidden="true"><?=icon('mobile',20,'ui-icon')?></span>
        <span class="contact-detail"><small>Mobile</small><strong>0995-779-3280</strong><small>Call or message</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
      <a class="contact-card" href="https://www.facebook.com/StAgnesAcademyOfCaloocanInc" target="_blank" rel="noopener noreferrer">
        <span class="contact-icon" aria-hidden="true"><?=icon('facebook',20,'ui-icon')?></span>
        <span class="contact-detail"><small>Facebook</small><strong>St. Agnes Academy of Caloocan Inc.</strong><small>Visit our official page</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
    </div>
  </div>
</section>
