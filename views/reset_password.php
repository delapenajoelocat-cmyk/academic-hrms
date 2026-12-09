<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<!doctype html>
<html lang="en">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="robots" content="noindex,nofollow">
 <meta name="referrer" content="no-referrer">
 <meta name="theme-color" content="#E71E6C">
 <link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo.png'))?>">
 <title>Set New Password | St. Agnes Academy HRMS</title>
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
  <div class="auth-eyebrow"><?=icon('lock',15,'auth-icon')?> One-time secure link</div>
  <h1>Choose a new password.</h1>
  <p>Your new password will sign out existing HRMS sessions.</p>
 </div></section>
 <main class="auth-panel"><div class="auth-card">
  <a class="auth-mobile-brand" href="<?=e(url('index.php'))?>"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt=""><span>ST. AGNES ACADEMY</span></a>
  <?php if($validResetToken): ?>
   <div class="section-kicker">Account recovery</div>
   <h2>Set new password</h2>
   <p class="sub">Use 12–72 characters with uppercase and lowercase letters and at least one number.</p>
   <?php if($flash=getFlash()): ?><div class="flash flash-<?=e($flash['type'])?> auth-alert" role="alert"><?=e($flash['message'])?></div><?php endif; ?>
   <form method="post" action="<?=e(url('index.php?page=reset_password'))?>" autocomplete="on">
    <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>">
    <input type="hidden" name="complete_forgot_password" value="1">
    <input type="hidden" name="token" value="<?=e($resetToken)?>">
    <div class="auth-field">
     <label for="new_password">New password *</label>
     <input id="new_password" type="password" name="new_password" minlength="12" maxlength="72" required autocomplete="new-password">
    </div>
    <div class="auth-field">
     <label for="confirm_password">Confirm new password *</label>
     <input id="confirm_password" type="password" name="confirm_password" minlength="12" maxlength="72" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary auth-submit" type="submit"><?=icon('lock',18,'auth-icon')?> Reset password</button>
   </form>
  <?php else: ?>
   <div class="section-kicker">Account recovery</div>
   <h2>Link unavailable</h2>
   <p class="sub">This reset link is invalid, expired, or already used. Request a new link to continue.</p>
   <a class="btn btn-primary auth-submit" href="<?=e(url('index.php?page=forgot_password'))?>">Request a new link</a>
  <?php endif; ?>
  <a class="auth-back" href="<?=e(url('index.php?page=login'))?>"><?=icon('arrow-left',15,'auth-icon')?> Back to sign in</a>
 </div></main>
</div>
</body>
</html>
