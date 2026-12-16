<?php
$pageHeroKicker = $pageHeroKicker ?? '';
$pageHeroTitle = $pageHeroTitle ?? '';
$pageHeroText = $pageHeroText ?? '';
$breadcrumbLabel = $breadcrumbLabel ?? $pageHeroTitle;
?>
<header class="page-hero">
  <div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="<?=e(url('index.php'))?>">Home</a>
      <span class="breadcrumb-sep" aria-hidden="true">/</span>
      <span aria-current="page"><?=e($breadcrumbLabel)?></span>
    </nav>
    <?php if ($pageHeroKicker !== ''): ?><p class="eyebrow"><?=e($pageHeroKicker)?></p><?php endif; ?>
    <h1><?=e($pageHeroTitle)?></h1>
    <?php if ($pageHeroText !== ''): ?><p class="page-hero-lead"><?=e($pageHeroText)?></p><?php endif; ?>
  </div>
</header>
