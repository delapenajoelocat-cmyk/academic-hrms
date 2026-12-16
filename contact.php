<?php
require __DIR__.'/config/app.php';

$flash = getFlash();
$pageTitle = 'Contact — St. Agnes Academy of Caloocan Inc.';
$pageDescription = 'Contact St. Agnes Academy of Caloocan Inc. by telephone, mobile, or Facebook for general inquiries.';
$navActive = 'contact';
require __DIR__.'/views/partials/public/header.php';

$pageHeroKicker = 'Get in touch';
$pageHeroTitle = 'Contact St. Agnes Academy';
$pageHeroText = 'For general inquiries, reach the Academy through one of these channels.';
$breadcrumbLabel = 'Contact';
require __DIR__.'/views/partials/public/page_hero.php';

$contactShowIntro = false;
require __DIR__.'/views/partials/public/contact_section.php';

$ctaKicker = 'Careers';
$ctaTitle = 'Ready to join the Academy?';
$ctaText = 'Browse current openings and submit an application for teaching, administrative, or support roles.';
$ctaLabel = 'View available jobs';
$ctaHref = url('careers.php').'#available-jobs';
require __DIR__.'/views/partials/public/page_cta.php';
require __DIR__.'/views/partials/public/footer.php';
