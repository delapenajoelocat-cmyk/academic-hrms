<?php
require __DIR__.'/config/app.php';
require __DIR__.'/views/partials/public/application_post.php';

$flash = getFlash();
$pageTitle = 'Careers & Job Application — St. Agnes Academy of Caloocan Inc.';
$pageDescription = 'Explore available teaching, administrative, guidance, IT, finance, and facilities roles at St. Agnes Academy of Caloocan Inc. and submit a job application online.';
$navActive = 'careers';
require __DIR__.'/views/partials/public/header.php';

$pageHeroKicker = 'Work with us';
$pageHeroTitle = 'Join the Academy team';
$pageHeroText = 'Explore current openings and apply for teaching, administrative, or support roles at St. Agnes Academy.';
$breadcrumbLabel = 'Careers';
require __DIR__.'/views/partials/public/page_hero.php';
require __DIR__.'/views/partials/public/positions.php';

$jobsApplyHref = '#careers';
require __DIR__.'/views/partials/public/jobs_section.php';
$applicationAction = url('careers.php').'#careers';
require __DIR__.'/views/partials/public/apply_section.php';

$ctaKicker = 'Questions?';
$ctaTitle = 'Learn more about applying';
$ctaText = 'Read the answers to common questions about roles and the application process.';
$ctaLabel = 'Read the FAQ';
$ctaHref = url('faq.php');
require __DIR__.'/views/partials/public/page_cta.php';
$includeApplicationModal = true;
require __DIR__.'/views/partials/public/footer.php';
