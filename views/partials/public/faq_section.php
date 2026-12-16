<?php $faqShowIntro = $faqShowIntro ?? true; ?>
<section class="section faq-section" id="faq">
  <div class="container faq-grid<?=$faqShowIntro ? '' : ' faq-grid-single'?>">
    <?php if ($faqShowIntro): ?>
    <div class="section-intro">
      <p class="section-kicker">Frequently asked questions</p>
      <h2>Applying to St. Agnes Academy</h2>
      <p>Helpful information about available roles and the application process.</p>
    </div>
    <?php endif; ?>
    <div class="faq-list">
      <details>
        <summary><span>Who can apply for the listed positions?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>Anyone interested in a teaching, administrative, guidance, IT, finance, or facilities/support role may submit an application for consideration.</p>
      </details>
      <details open>
        <summary><span>Do I need an account to apply?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>No. You can submit an application without an account or password.</p>
      </details>
      <details>
        <summary><span>What information should I include?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>Provide your name, email address, and the position you are applying for. You may also include your phone number, preferred department, a short introduction, and a resume/CV.</p>
      </details>
      <details>
        <summary><span>Who will review my application?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>Applications are reviewed by authorized St. Agnes Academy HR staff for recruitment purposes.</p>
      </details>
    </div>
  </div>
</section>
