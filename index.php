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
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="St. Agnes Academy of Caloocan Inc. Human Resources Management System — explore careers, submit a job application, and contact the Academy. DTR, leave, payroll, recruitment, AI analytics and SMS notifications in one portal.">
<meta name="theme-color" content="#2b0b1b">
<link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo.png'))?>">
<title>St. Agnes Academy of Caloocan Inc. — Careers &amp; HRMS</title>
<link rel="stylesheet" href="<?=e(asset('css/landing.css'))?>">
<?php require_once __DIR__.'/views/partials/icons.php'; ?>
</head>
<body>
<div class="topbar">
  <div class="container">
    <span class="topbar-time"><?=icon('calendar',14,'ui-icon')?> <span id="liveClock">Loading...</span></span>
    <strong>Official Academy HRMS Portal</strong>
  </div>
</div>

<nav class="nav" id="mainNav">
  <div class="container">
    <a class="brand" href="<?=e(url('index.php'))?>">
      <img class="brand-logo" src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy logo">
      <div>
        <div class="brand-name">ST. AGNES ACADEMY</div>
        <div class="brand-sub">HUMAN RESOURCES MANAGEMENT SYSTEM</div>
      </div>
    </a>
    <div class="nav-links">
      <a href="#home">Home</a>
      <a href="#about">About Us</a>
      <a href="#available-jobs">Careers</a>
      <a href="#faq">FAQ</a>
      <a href="#careers">Apply</a>
      <a href="#contact">Contact</a>
    </div>
    <div class="nav-actions">
      <button class="btn btn-outline mobile-menu" id="mobileMenu" type="button" aria-label="Open menu" aria-expanded="false"><?=icon('menu',18,'ui-icon')?></button>
      <a class="btn btn-primary" href="<?=e(url('login.php'))?>"><?=icon('login',16,'ui-icon')?> Login</a>
    </div>
  </div>
</nav>

<?php if($flash): ?><div class="flash-wrap"><div class="container"><div class="flash flash-<?=e($flash['type'])?>"><?=e($flash['message'])?></div></div></div><?php endif; ?>

<header class="hero" id="home" aria-label="St. Agnes Academy Human Resources Management System">
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow"><?=icon('graduation',14,'ui-icon')?> St. Agnes Academy · Caloocan</p>
      <h1>Where educators grow into their best.</h1>
      <p class="hero-lead">St. Agnes Academy of Caloocan Inc. gives faculty and staff the systems, support and community to do their best work — and gives prospective applicants a straightforward way to join us.</p>
      <div class="hero-actions">
        <a class="btn btn-accent btn-lg" href="#careers">Apply to join our team <?=icon('arrow-right',18,'ui-icon')?></a>
        <a class="btn btn-on-dark btn-lg" href="#available-jobs">See available jobs</a>
      </div>
    </div>
    <aside class="hero-panel" aria-label="HRMS at a glance">
      <div class="hero-panel-head">
        <div>
          <span class="hero-panel-kicker">HRMS at a glance</span>
          <strong>One portal for the Academy</strong>
        </div>
        <span class="status">Online</span>
      </div>
      <div class="mini-grid">
        <div class="mini-card"><?=icon('calendar',20,'ui-icon')?><strong>Attendance &amp; DTR</strong><span>Daily time records and monitoring</span></div>
        <div class="mini-card"><?=icon('file',20,'ui-icon')?><strong>Leave requests</strong><span>File, review and track approvals</span></div>
        <div class="mini-card"><?=icon('wallet',20,'ui-icon')?><strong>Payroll</strong><span>Clear and organized processing</span></div>
        <div class="mini-card"><?=icon('briefcase',20,'ui-icon')?><strong>Recruitment</strong><span>Applications and onboarding</span></div>
      </div>
    </aside>
  </div>
</header>

<section class="section paths-section" aria-label="Quick links">
  <div class="container">
    <div class="paths-grid">
      <a class="path-card" href="#careers">
        <span class="path-index">01 · Apply</span>
        <h2>Job Application</h2>
        <p>See how to join St. Agnes Academy and send an application for current or future openings.</p>
        <span class="card-link">Start applying <?=icon('arrow-right',16,'ui-icon')?></span>
      </a>
      <a class="path-card" href="#available-jobs">
        <span class="path-index">02 · Careers</span>
        <h2>Available Jobs</h2>
        <p>Browse our open teaching, administrative, guidance, IT, finance and support positions.</p>
        <span class="card-link">See available jobs <?=icon('arrow-right',16,'ui-icon')?></span>
      </a>
      <a class="path-card" href="#contact">
        <span class="path-index">03 · Contact</span>
        <h2>Contact St. Agnes Academy</h2>
        <p>Have a question? Reach the Academy by telephone, mobile or our official Facebook page.</p>
        <span class="card-link">Get in touch <?=icon('arrow-right',16,'ui-icon')?></span>
      </a>
    </div>
  </div>
</section>

<section class="section about-section" id="about">
  <div class="container">
    <div class="about-grid">
      <div class="about-visual">
        <img src="<?=e(asset('images/landing-hero-background.png'))?>" alt="St. Agnes Academy of Caloocan Inc. welcome banner" width="2061" height="763" loading="lazy" decoding="async">
        <span class="about-caption"><span class="about-caption-dot" aria-hidden="true"></span> St. Agnes Academy of Caloocan Inc. · Since 2011</span>
      </div>
      <div class="about-copy">
        <img class="about-crest" src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy crest" width="64" height="64" loading="lazy" decoding="async">
        <p class="section-kicker">About the Academy</p>
        <h2>St. Agnes Academy of Caloocan Inc.</h2>
        <h3>A community for learning and growth</h3>
        <p>St. Agnes Academy is an academic institution in Caloocan, committed to supporting learning through the work of its faculty and staff.</p>
        <p>This site gives prospective applicants a straightforward way to explore career opportunities and apply. Its HRMS also brings essential people operations — including attendance, leave, payroll, and recruitment — together in one place.</p>
        <a class="text-link" href="#available-jobs">Explore available jobs <?=icon('arrow-right',16,'ui-icon')?></a>
      </div>
    </div>
  </div>
</section>

<section class="section jobs-section" id="available-jobs">
  <div class="container">
    <div class="section-intro">
      <p class="section-kicker">Careers at St. Agnes Academy</p>
      <h2>Available Jobs</h2>
      <p>Explore opportunities at the Academy and submit your application below.</p>
    </div>
    <div class="jobs-grid">
      <?php foreach ([
        'Teacher' => 'Guide and inspire students across our academic programmes.',
        'Administrative Staff' => 'Keep school operations organized and running smoothly.',
        'Guidance Counselor' => 'Support student wellbeing, growth and academic success.',
        'IT / Systems' => 'Maintain the technology that powers teaching and learning.',
        'Finance / Accounting' => 'Manage records and finances with accuracy and care.',
        'Facilities / Support' => 'Help keep our campus safe, clean and ready to learn.',
      ] as $position => $summary): ?>
      <article class="job-card">
        <div class="job-card-heading">
          <span class="job-card-icon" aria-hidden="true"><?=icon('briefcase',20,'ui-icon')?></span>
          <span class="job-type">Open application</span>
        </div>
        <h3><?=e($position)?></h3>
        <p><?=e($summary)?></p>
        <a class="job-apply-link" href="#careers">Apply now <?=icon('arrow-right',16,'ui-icon')?></a>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section values-section" aria-label="Why join St. Agnes Academy">
  <div class="container">
    <div class="section-intro">
      <p class="section-kicker">Why St. Agnes Academy</p>
      <h2>Why join the Academy community</h2>
    </div>
    <div class="values-grid">
      <div class="value-item">
        <div class="value-icon" aria-hidden="true"><?=icon('book-open',22,'ui-icon')?></div>
        <h3>Work that matters</h3>
        <p>Faculty and staff support student learning and the Academy's mission every day.</p>
      </div>
      <div class="value-item">
        <div class="value-icon" aria-hidden="true"><?=icon('heart-handshake',22,'ui-icon')?></div>
        <h3>Support at every step</h3>
        <p>From your application to onboarding, the HR team keeps every process clear and approachable.</p>
      </div>
      <div class="value-item">
        <div class="value-icon" aria-hidden="true"><?=icon('users',22,'ui-icon')?></div>
        <h3>A place to belong</h3>
        <p>Join a welcoming community of educators and professionals in Caloocan.</p>
      </div>
    </div>
  </div>
</section>

<section class="section faq-section faq" id="faq">
  <div class="container">
    <div class="section-intro section-intro-center">
      <p class="section-kicker">Frequently asked questions</p>
      <h2>Applying to St. Agnes Academy</h2>
      <p>Helpful information about available roles and the application process.</p>
    </div>
    <div class="faq-list">
      <details>
        <summary><span>Who can apply for the listed positions?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>Anyone interested in a teaching, administrative, guidance, IT, finance, or facilities/support role may submit an application for consideration.</p>
      </details>
      <details>
        <summary><span>Do I need an account to apply?</span><span class="faq-toggle" aria-hidden="true"></span></summary>
        <p>No account is required. Complete the job application form in the Careers section and submit your details for HR review.</p>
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
  <div class="container">
    <div class="apply-wrap">
      <div class="apply-copy">
        <p class="section-kicker">Careers at St. Agnes Academy</p>
        <h2>Join the Academy team.</h2>
        <p>Apply for current or future openings in teaching, administrative, or support roles — no account needed.</p>
        <div class="apply-points">
          <div class="apply-point"><?=icon('check',16,'ui-icon')?><span>CSRF-protected, validated submissions.</span></div>
          <div class="apply-point"><?=icon('check',16,'ui-icon')?><span>No password or account required.</span></div>
          <div class="apply-point"><?=icon('check',16,'ui-icon')?><span>Visible only to authorized HR staff.</span></div>
        </div>
      </div>
      <div class="form-card application-card">
        <div class="application-card-heading">
          <span class="application-card-icon"><?=icon('file',22,'ui-icon')?></span>
          <div>
            <div class="section-kicker">Start your application</div>
            <h3>Job Application</h3>
          </div>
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
            <div class="field full"><label for="resume">Resume / CV <span class="optional-mark">Optional</span></label><div class="custom-file-input"><span class="file-upload-prompt"><?=icon('upload',18,'ui-icon')?> <span class="file-upload-name">Choose a PDF file to upload</span></span><input id="resume" name="resume" type="file" accept=".pdf,application/pdf" aria-label="Upload PDF resume" data-max-bytes="5242880"></div><small class="field-hint">PDF only, up to 5 MB.</small></div>
            <div class="field full"><div class="consent"><?=icon('shield',16,'ui-icon')?> By submitting, you confirm your information is accurate and may be reviewed by authorized St. Agnes Academy HR personnel for recruitment purposes.</div></div>
            <div class="field full"><button class="btn btn-primary application-submit" type="submit"><?=icon('paper-plane',16,'ui-icon')?> Submit Application</button><p class="application-secure-note"><?=icon('lock',13,'ui-icon')?> Your information is handled securely.</p></div>
          </div>
        </form>
      </div>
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
    <div class="section-intro section-intro-center">
      <p class="section-kicker">Get in touch</p>
      <h2>Contact St. Agnes Academy</h2>
      <p>For general inquiries, reach the Academy through one of the contact channels below.</p>
    </div>
    <div class="contact-grid">
      <a class="contact-card" href="tel:+63289901206">
        <span class="contact-icon" aria-hidden="true"><?=icon('phone',20,'ui-icon')?></span>
        <span class="contact-detail"><strong>Telephone</strong><span>(02) 8990-1206</span><small>Call the Academy</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
      <a class="contact-card" href="tel:+639957793280">
        <span class="contact-icon" aria-hidden="true"><?=icon('mobile',20,'ui-icon')?></span>
        <span class="contact-detail"><strong>Mobile</strong><span>0995-779-3280</span><small>Call or message</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
      <a class="contact-card" href="https://www.facebook.com/StAgnesAcademyOfCaloocanInc" target="_blank" rel="noopener noreferrer">
        <span class="contact-icon" aria-hidden="true"><?=icon('facebook',20,'ui-icon')?></span>
        <span class="contact-detail"><strong>Facebook</strong><span>St. Agnes Academy of Caloocan Inc.</span><small>Visit our official page</small></span>
        <span class="contact-arrow" aria-hidden="true"><?=icon('arrow-right',18,'ui-icon')?></span>
      </a>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container">
    <div class="brand">
      <img class="brand-logo footer-logo" src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy logo">
      <div>
        <div class="brand-name">ST. AGNES ACADEMY</div>
        <div class="brand-sub">HUMAN RESOURCES MANAGEMENT SYSTEM</div>
      </div>
    </div>
    <small>Secure HR operations &middot; St. Agnes Academy of Caloocan Inc.</small>
  </div>
</footer>

<script src="<?=e(asset('js/site.js'))?>" defer></script>
</body>
</html>
