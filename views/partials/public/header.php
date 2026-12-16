<?php
$pageTitle = $pageTitle ?? 'St. Agnes Academy of Caloocan Inc. — Careers & HRMS';
$pageDescription = $pageDescription ?? 'St. Agnes Academy of Caloocan Inc. Human Resources Management System — explore careers, submit a job application, and contact the Academy.';
$navActive = $navActive ?? '';
$flash = $flash ?? getFlash();
$navItems = [
    'home' => ['Home', url('index.php')],
    'about' => ['About Us', url('about.php')],
    'careers' => ['Careers', url('careers.php')],
    'faq' => ['FAQ', url('faq.php')],
    'contact' => ['Contact', url('contact.php')],
];
require_once __DIR__.'/../icons.php';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=e($pageDescription)?>">
<meta name="theme-color" content="#460526">
<link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo-sm.png'))?>">
<title><?=e($pageTitle)?></title>
<link rel="stylesheet" href="<?=e(asset('css/landing.css'))?>">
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
      <?php foreach ($navItems as $key => [$label, $href]): ?>
      <a href="<?=e($href)?>"<?=$navActive === $key ? ' class="is-active" aria-current="page"' : ''?>><?=e($label)?></a>
      <?php endforeach; ?>
    </div>
    <div class="nav-actions">
      <a class="btn btn-login" href="<?=e(url('login.php'))?>">Login</a>
      <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Open menu" aria-expanded="false"><?=icon('menu',22,'ui-icon')?></button>
    </div>
  </div>
</nav>

<?php if($flash): ?><div class="flash-wrap"><div class="container"><div class="flash flash-<?=e($flash['type'])?>"><?=e($flash['message'])?></div></div></div><?php endif; ?>
