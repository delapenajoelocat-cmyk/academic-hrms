<?php
$ctaKicker = $ctaKicker ?? '';
$ctaTitle = $ctaTitle ?? '';
$ctaText = $ctaText ?? '';
$ctaLabel = $ctaLabel ?? '';
$ctaHref = $ctaHref ?? url('index.php');
?>
<section class="page-cta">
  <div class="container page-cta-inner">
    <div class="page-cta-copy">
      <?php if ($ctaKicker !== ''): ?><p class="section-kicker"><?=e($ctaKicker)?></p><?php endif; ?>
      <h2><?=e($ctaTitle)?></h2>
      <?php if ($ctaText !== ''): ?><p><?=e($ctaText)?></p><?php endif; ?>
    </div>
    <a class="btn btn-light" href="<?=e($ctaHref)?>"><?=e($ctaLabel)?> <?=icon('arrow-right',16,'ui-icon')?></a>
  </div>
</section>
