<?php
require __DIR__.'/config/app.php';

$flash = getFlash();
$pageTitle = 'FAQ — St. Agnes Academy of Caloocan Inc.';
$pageDescription = 'Answers to frequently asked questions about applying for a position at St. Agnes Academy of Caloocan Inc.';
$navActive = 'faq';
require __DIR__.'/views/partials/public/header.php';

$pageHeroKicker = 'Support';
$pageHeroTitle = 'Frequently asked questions';
$pageHeroText = 'Helpful information about available roles and the application process.';
$breadcrumbLabel = 'FAQ';
require __DIR__.'/views/partials/public/page_hero.php';

$faqShowIntro = false;
require __DIR__.'/views/partials/public/faq_section.php';

$ctaKicker = 'Still have questions?';
$ctaTitle = 'We are here to help';
$ctaText = 'Reach the Academy by telephone, mobile, or our official Facebook page.';
$ctaLabel = 'Contact the Academy';
$ctaHref = url('contact.php');
require __DIR__.'/views/partials/public/page_cta.php';
require __DIR__.'/views/partials/public/footer.php';
