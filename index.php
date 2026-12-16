<?php
require __DIR__.'/config/app.php';
require __DIR__.'/views/partials/public/application_post.php';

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
$pageTitle = 'St. Agnes Academy of Caloocan Inc. — Careers & HRMS';
$pageDescription = 'St. Agnes Academy of Caloocan Inc. Human Resources Management System — explore careers, submit a job application, and contact the Academy. DTR, leave, payroll, recruitment, AI analytics and SMS notifications in one portal.';
$navActive = 'home';
require __DIR__.'/views/partials/public/header.php';
?>

<header class="hero" id="home" aria-label="St. Agnes Academy Human Resources Management System">
  <div class="container hero-inner">
    <div class="hero-copy">
      <p class="eyebrow">Official Academy HRMS Portal</p>
      <h1>Academic Human<br>Resources</h1>
      <p class="hero-lead">Explore careers at St. Agnes Academy or sign in to manage your attendance, leave, and payroll.</p>
      <div class="hero-actions">
        <a class="btn btn-light" href="<?=e(url('careers.php').'#available-jobs')?>">Explore available jobs <?=icon('arrow-right',17,'ui-icon')?></a>
      </div>
    </div>
    <figure class="hero-figure">
      <img src="<?=e(asset('images/hero-campus.jpg'))?>" alt="St. Agnes Academy of Caloocan Inc. campus signage" width="990" height="763" decoding="async">
      <figcaption><span>Welcome back to school, Agnesians!</span><span>Caloocan</span></figcaption>
    </figure>
  </div>
</header>

<?php require __DIR__.'/views/partials/public/about_section.php'; ?>

<?php require __DIR__.'/views/partials/public/positions.php'; ?>
<?php
$jobsApplyHref = url('careers.php').'#careers';
require __DIR__.'/views/partials/public/jobs_section.php';
require __DIR__.'/views/partials/public/faq_section.php';
$applicationAction = url('index.php').'#careers';
require __DIR__.'/views/partials/public/apply_section.php';
require __DIR__.'/views/partials/public/contact_section.php';
$includeApplicationModal = true;
require __DIR__.'/views/partials/public/footer.php';
