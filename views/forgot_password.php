<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<!doctype html>
<html lang="en">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="robots" content="noindex,nofollow">
 <meta name="theme-color" content="#E71E6C">
 <link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo.png'))?>">
 <title>Forgot Password | St. Agnes Academy HRMS</title>
 <link rel="stylesheet" href="<?=e(asset('css/landing.css'))?>">
 <link rel="stylesheet" href="<?=e(asset('css/auth.css'))?>">
</head>
<body>
<div class="auth-shell">
 <section class="auth-hero"><div class="auth-hero-inner">
  <a class="auth-brand" href="<?=e(url('index.php'))?>">
   <div class="auth-mark"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy logo"></div>
   <div><div class="auth-brand-name">ST. AGNES ACADEMY</div><div class="auth-brand-sub">HUMAN RESOURCES MANAGEMENT SYSTEM</div></div>
  </a>
  <div class="auth-eyebrow"><?=icon('shield',15,'auth-icon')?> Secure account recovery</div>
  <h1>Reset your password securely.</h1>
  <p>We will email a one-time reset link if the address belongs to an active account.</p>
 </div></section>
 <main class="auth-panel"><div class="auth-card">
  <a class="auth-mobile-brand" href="<?=e(url('index.php'))?>"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt=""><span>ST. AGNES ACADEMY</span></a>
  <div class="section-kicker">Account recovery</div>
  <h2>Forgot password?</h2>
  <p class="sub">Enter your registered email address. The reset link expires after 30 minutes.</p>
  <?php if($flash=getFlash()): ?><div class="flash flash-<?=e($flash['type'])?> auth-alert" role="status"><?=e($flash['message'])?></div><?php endif; ?>
  <form method="post" action="<?=e(url('index.php?page=forgot_password'))?>" autocomplete="on">
   <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
   <input type="hidden" name="request_password_reset" value="1">
   <div class="auth-field">
    <label for="email">Registered email address *</label>
    <input id="email" name="email" type="email" maxlength="255" required autocomplete="email" placeholder="you@example.com">
   </div>
   <button class="btn btn-primary auth-submit" type="submit"><?=icon('paper-plane',18,'auth-icon')?> Send reset link</button>
  </form>
  <a class="auth-back" href="<?=e(url('index.php?page=login'))?>"><?=icon('arrow-left',15,'auth-icon')?> Back to sign in</a>
 </div></main>
</div>
</body>
</html>
