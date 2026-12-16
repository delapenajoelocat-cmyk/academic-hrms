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
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand" href="<?=e(url('index.php'))?>">
        <img class="brand-logo footer-logo" src="<?=e(asset('images/st-agnes-logo-sm.png'))?>" alt="St. Agnes Academy logo" width="40" height="40">
        <span class="brand-text">
          <span class="brand-name">St. Agnes Academy</span>
          <span class="brand-sub">Human Resources Management System</span>
        </span>
      </a>
      <p>A community for learning and growth in Caloocan. Explore careers or sign in to the Academy HRMS portal.</p>
    </div>
    <nav class="footer-col" aria-label="Footer navigation">
      <h3>Explore</h3>
      <ul>
        <li><a href="<?=e(url('index.php'))?>">Home</a></li>
        <li><a href="<?=e(url('about.php'))?>">About Us</a></li>
        <li><a href="<?=e(url('careers.php'))?>">Careers</a></li>
        <li><a href="<?=e(url('faq.php'))?>">FAQ</a></li>
        <li><a href="<?=e(url('contact.php'))?>">Contact</a></li>
      </ul>
    </nav>
    <nav class="footer-col" aria-label="Portal links">
      <h3>Portal</h3>
      <ul>
        <li><a href="<?=e(url('login.php'))?>">Employee login</a></li>
        <li><a href="<?=e(url('careers.php').'#careers')?>">Apply for a position</a></li>
        <li><a href="<?=e(url('faq.php'))?>">Application FAQ</a></li>
      </ul>
    </nav>
    <div class="footer-col footer-contact">
      <h3>Contact</h3>
      <ul>
        <li><a href="tel:+63289901206"><?=icon('phone',15,'ui-icon')?><span>(02) 8990-1206</span></a></li>
        <li><a href="tel:+639957793280"><?=icon('mobile',15,'ui-icon')?><span>0995-779-3280</span></a></li>
        <li><a href="https://www.facebook.com/StAgnesAcademyOfCaloocanInc" target="_blank" rel="noopener noreferrer"><?=icon('facebook',15,'ui-icon')?><span>Facebook page</span></a></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <small>&copy; <?=date('Y')?> St. Agnes Academy of Caloocan Inc. All rights reserved.</small>
    <small>Secure HR operations &middot; St. Agnes Academy</small>
  </div>
</footer>

<script src="<?=e(asset('js/site.js'))?>" defer></script>
</body>
</html>
