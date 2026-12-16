<?php if (!empty($includeApplicationModal)): ?>
<div class="application-result-modal" id="applicationResultModal" hidden aria-hidden="true">
  <div class="application-result-card" role="dialog" aria-modal="true" aria-labelledby="applicationResultTitle">
    <div class="application-result-icon">✓</div>
    <p class="section-kicker">Application received</p>
    <h2 id="applicationResultTitle">Thank you for applying.</h2>
    <p id="applicationResultMessage">Your application has been securely submitted to the St. Agnes Academy HR team.</p>
    <div class="application-reference" id="applicationReference"></div>
    <button type="button" class="btn btn-primary" id="closeApplicationResult">Done</button>
  </div>
</div>
<?php endif; ?>

<footer class="footer">
  <div class="container">
    <div class="brand">
      <img class="brand-logo footer-logo" src="<?=e(asset('images/st-agnes-logo-sm.png'))?>" alt="St. Agnes Academy logo" width="40" height="40">
      <span class="brand-text">
        <span class="brand-name">St. Agnes Academy</span>
        <span class="brand-sub">Human Resources Management System</span>
      </span>
    </div>
    <small>Secure HR operations &middot; St. Agnes Academy</small>
  </div>
</footer>

<script src="<?=e(asset('js/site.js'))?>" defer></script>
</body>
</html>
