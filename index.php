<?php
require __DIR__.'/config/app.php';

// Handle the public careers form before the normal authenticated page router.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['job_apply'])) {
    require __DIR__.'/controllers/PageController.php';
    (new PageController())->handle();
    exit;
}

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    !isset($_GET['page']) &&
    !isset($_POST['job_apply']) &&
    str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode([
        'ok'=>false,
        'message'=>'The application form data was not received. Refresh the page and try again. PDF files must be 5 MB or smaller.'
    ]);
    exit;
}

if (isset($_GET['page'])) {
    require __DIR__.'/controllers/PageController.php';
    if (($_GET['page'] ?? '') === 'analytics') {
        if (isset($_SESSION['user']['id']) && !AuthMiddleware::refreshSession()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok'=>false,'error'=>'Your session is no longer active. Sign in again.']);
            exit;
        }
        require __DIR__.'/controllers/AnalyticsController.php';
        $db=getDatabaseConnection();
        if(!$db){http_response_code(503);header('Content-Type: application/json');echo json_encode(['ok'=>false,'error'=>'Database unavailable']);exit;}
        (new AnalyticsController($db))->dashboard(); exit;
    }
    (new PageController())->handle(); exit;
}

$flash = getFlash();

$positions = [
    ['Teacher', 'Help students learn and grow in the classroom.', 'book-open'],
    ['Administrative Staff', "Support the Academy's daily operations and school community.", 'briefcase'],
    ['Guidance Counselor', 'Help students navigate academic and personal decisions.', 'user-circle'],
    ['IT / Systems', 'Support the technology faculty, staff, and students use each day.', 'monitor'],
    ['Finance / Accounting', 'Help maintain accurate financial records and school accounts.', 'calculator'],
    ['Facilities / Support', 'Keep Academy facilities ready for learning and daily use.', 'building'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="St. Agnes Academy of Caloocan Inc. Human Resources Management System — explore careers, submit a job application, and contact the Academy. DTR, leave, payroll, recruitment, AI analytics and SMS notifications in one portal.">
<meta name="theme-color" content="#460526">
<link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo-sm.png'))?>">
<title>St. Agnes Academy of Caloocan Inc. — Careers &amp; HRMS</title>
<link rel="stylesheet" href="<?=e(asset('css/landing.css'))?>">
<?php require_once __DIR__.'/views/partials/icons.php'; ?>
</head>
<body>

<nav class="nav" id="mainNav">
  <div class="container">
    <a class="brand" href="<?=e(url('index.php'))?>">
      <img class="brand-logo" src="<?=e(asset('images/st-agnes-logo-sm.png'))?>" alt="St. Agnes Academy logo" width="42" height="42">
      <span class="brand-text">
        <span class="brand-name">St. Agnes Academy</span>
        <span class="brand-sub">Human Resources Management System</span>
      </span>
    </a>
    <div class="nav-links">
      <a href="#home">Home</a>
      <a href="#about">About Us</a>
      <a href="#available-jobs">Careers</a>
      <a href="#faq">FAQ</a>
      <a href="#contact">Contact</a>
    </div>
    <div class="nav-actions">
      <a class="btn btn-login" href="<?=e(url('login.php'))?>">Login</a>
      <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Open menu" aria-expanded="false"><?=icon('menu',22,'ui-icon')?></button>
    </div>
  </div>
</nav>

<?php if($flash): ?><div class="flash-wrap"><div class="container"><div class="flash flash-<?=e($flash['type'])?>"><?=e($flash['message'])?></div></div></div><?php endif; ?>

<header class="hero" id="home" aria-label="St. Agnes Academy Human Resources Management System">
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow">Official Academy HRMS Portal</p>
      <h1>Academic Human<br>Resources</h1>
      <p class="hero-lead">Explore careers at St. Agnes Academy or sign in to manage your attendance, leave, and payroll.</p>
      <div class="hero-actions">
        <a class="btn btn-light" href="#available-jobs">Explore available jobs <?=icon('arrow-right',17,'ui-icon')?></a>
      </div>
    </div>
    <figure class="hero-figure">
      <img src="<?=e(asset('images/hero-campus.jpg'))?>" alt="St. Agnes Academy of Caloocan Inc. campus signage" width="990" height="763" decoding="async">
      <figcaption><span>Welcome back to school, Agnesians!</span><span>Caloocan</span></figcaption>
    </figure>
  </div>
</header>

<section class="section about-section" id="about">
  <div class="container about-grid">
    <div class="about-head">
      <p class="section-kicker">About the Academy</p>
      <h2>St. Agnes Academy of Caloocan Inc.</h2>
    </div>
    <div class="about-copy">
      <h3>A community for learning and growth</h3>
      <p>St. Agnes Academy is an academic institution in Caloocan, committed to supporting learning through the work of its faculty and staff.</p>
      <p>Applicants can explore career opportunities and apply here. Staff can use the HRMS for attendance, leave, payroll, and recruitment.</p>
    </div>
  </div>
</section>

<section class="section jobs-section" id="available-jobs">
  <div class="container">
    <div class="jobs-head">
      <div class="section-intro">
        <p class="section-kicker">Careers at St. Agnes Academy</p>
        <h2>Available jobs</h2>
        <p>Explore roles at the Academy. We welcome applications for current and future openings.</p>
      </div>
      <a class="btn btn-soft" href="#careers">Start an application <?=icon('arrow-right',17,'ui-icon')?></a>
    </div>
    <div class="jobs-grid">
      <?php foreach ($positions as [$position, $summary, $glyph]): ?>
      <article class="job-card">
        <span class="job-icon" aria-hidden="true"><?=icon($glyph,22,'ui-icon')?></span>
        <h3><?=e($position)?></h3>
        <p><?=e($summary)?></p>
        <a class="job-link" href="#careers">Apply now <?=icon('arrow-right',16,'ui-icon')?></a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section faq-section" id="faq">
  <div class="container faq-grid">
    <div class="section-intro">
      <p class="section-kicker">Frequently asked questions</p>
      <h2>Applying to St. Agnes Academy</h2>
      <p>Helpful information about available roles and the application process.</p>
    </div>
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
      <form id="jobApplicationForm" method="post" enctype="multipart/form-data" action="<?=e(url('index.php#careers'))?>" autocomplete="on" novalidate>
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

<section class="section contact-section" id="contact">
  <div class="container">
    <div class="section-intro">
      <p class="section-kicker">Get in touch</p>
      <h2>Contact St. Agnes Academy</h2>
      <p>For general inquiries, reach the Academy through one of these channels.</p>
    </div>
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
