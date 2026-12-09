<?php require_once APP_ROOT.'/views/partials/icons.php'; ?>
<?php
$pendingOtp = $_SESSION['pending_login_otp'] ?? null;
$otpEmail = is_array($pendingOtp) ? (string)($pendingOtp['email'] ?? '') : '';
$otpEmailParts = explode('@', $otpEmail, 2);
$maskedOtpEmail = count($otpEmailParts) === 2
    ? substr($otpEmailParts[0], 0, 1).str_repeat('*', max(3, min(8, strlen($otpEmailParts[0]) - 1))).'@'.$otpEmailParts[1]
    : '';
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="St. Agnes Academy HRMS login"><meta name="theme-color" content="#E71E6C"><link rel="icon" type="image/png" href="<?=e(asset('images/st-agnes-logo.png'))?>"><title>Sign In | St. Agnes Academy HRMS</title><link rel="stylesheet" href="<?=e(asset('css/landing.css'))?>"><link rel="stylesheet" href="<?=e(asset('css/auth.css'))?>"></head>
<body>
<div class="auth-shell">
 <section class="auth-hero"><div class="auth-hero-inner">
  <a class="auth-brand" href="<?=e(url('index.php'))?>"><div class="auth-mark"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy logo"></div><div><div class="auth-brand-name">ST. AGNES ACADEMY</div><div class="auth-brand-sub">HUMAN RESOURCES MANAGEMENT SYSTEM</div></div></a>
  <div class="auth-eyebrow"><?=icon('shield',15,'auth-icon')?> RA 10173-aligned employee portal</div>
  <h1>Welcome back to your Academic HRMS workspace.</h1>
  <div class="auth-points"><div class="auth-point"><?=icon('lock',17,'auth-icon')?> Secure sessions</div><div class="auth-point"><?=icon('shield',17,'auth-icon')?> Role-based access</div><div class="auth-point"><?=icon('database',17,'auth-icon')?> Protected database</div><div class="auth-point"><?=icon('clock',17,'auth-icon')?> Session timeout</div></div>
 </div></section>
 <main class="auth-panel"><div class="auth-card">
  <a class="auth-mobile-brand" href="<?=e(url('index.php'))?>"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt=""><span>ST. AGNES ACADEMY</span></a>
  <div class="section-kicker">Employee Portal</div><h2><?= is_array($pendingOtp) ? 'Verify your email' : 'Sign in' ?></h2><p class="sub"><?= is_array($pendingOtp) ? 'Enter the 6-digit code sent to '.e($maskedOtpEmail).'. It expires in 5 minutes.' : 'Use your St. Agnes Academy email or employee ID.' ?></p>
  <?php if($flash=getFlash()): ?><div class="flash flash-<?=e($flash['type'])?> auth-alert"><?=e($flash['message'])?></div><?php endif; ?>
  <?php if(is_array($pendingOtp)): ?>
   <form method="post" action="<?=e(url('index.php?page=login'))?>" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="verify_login_otp" value="1">
    <div class="otp-countdown" data-otp-countdown data-remaining-seconds="<?=max(0,(int)($pendingOtp['expires_at'] ?? 0)-time())?>" role="timer" aria-label="Verification code expiration countdown">
     <span>Time remaining</span><strong data-otp-countdown-value>05:00</strong>
    </div>
    <p class="otp-expired" data-otp-expired role="status" hidden>Your code has expired. Request a new code to continue.</p>
    <div class="auth-field"><label for="otp_code">6-digit verification code *</label><input id="otp_code" name="otp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000"></div>
    <button class="btn btn-primary auth-submit" type="submit" data-otp-verify><?=icon('shield',18,'auth-icon')?> Verify code</button>
   </form>
   <form method="post" action="<?=e(url('index.php?page=login'))?>">
    <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="resend_login_otp" value="1">
    <button class="auth-back" type="submit">Send a new code</button>
   </form>
   <form method="post" action="<?=e(url('index.php?page=login'))?>">
    <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="cancel_login_otp" value="1">
    <button class="auth-back" type="submit">Back to sign in</button>
   </form>
  <?php else: ?>
   <form method="post" action="<?=e(url('index.php?page=login'))?>" autocomplete="on">
    <input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="login" value="1">
    <div class="auth-field"><label for="email">Email or Employee ID *</label><input id="email" name="email" required autocomplete="username" placeholder="Enter your email or employee ID"></div>
    <div class="auth-field"><label for="password">Password *</label><input id="password" type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"></div>
    <button class="btn btn-primary auth-submit" type="submit"><?=icon('login',18,'auth-icon')?> Login</button>
   </form>
   <div class="auth-login-links">
    <a class="auth-back auth-forgot" href="<?=e(url('index.php?page=forgot_password'))?>">Forgot password?</a>
    <a class="auth-back auth-home" href="<?=e(url('index.php'))?>"><?=icon('arrow-left',15,'auth-icon')?> Back to St. Agnes Academy</a>
   </div>
  <?php endif; ?>
  <?php if(is_array($pendingOtp)): ?>
   <a class="auth-back" href="<?=e(url('index.php'))?>"><?=icon('arrow-left',15,'auth-icon')?> Back to St. Agnes Academy</a>
  <?php endif; ?>
 </div></main>
 <?php if(is_array($pendingOtp)): ?><script src="<?=e(asset('js/login-otp.js'))?>" defer></script><?php endif; ?>
 </div>
</body></html>
