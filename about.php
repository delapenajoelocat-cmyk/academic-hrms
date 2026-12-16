<?php
require __DIR__.'/config/app.php';

$flash = getFlash();
$pageTitle = 'About Us — St. Agnes Academy of Caloocan Inc.';
$pageDescription = 'Learn about St. Agnes Academy of Caloocan Inc., its community, and the HRMS that supports faculty and staff.';
$navActive = 'about';
require __DIR__.'/views/partials/public/header.php';

$pageHeroKicker = 'About St. Agnes Academy';
$pageHeroTitle = 'About Us';
$pageHeroText = 'Get to know the Academy and the community behind our learning environment.';
$breadcrumbLabel = 'About Us';
require __DIR__.'/views/partials/public/page_hero.php';
require __DIR__.'/views/partials/public/about_section.php';

$ctaKicker = 'Careers';
$ctaTitle = 'Explore opportunities at St. Agnes Academy';
$ctaText = 'Find a role that matches your skills and join our community of educators and professionals.';
$ctaLabel = 'View available jobs';
$ctaHref = url('careers.php').'#available-jobs';
require __DIR__.'/views/partials/public/page_cta.php';
require __DIR__.'/views/partials/public/footer.php';
