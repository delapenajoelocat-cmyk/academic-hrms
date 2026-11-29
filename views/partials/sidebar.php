<?php require_once APP_ROOT.'/views/partials/icons.php'; $page=$page??'dashboard'; $role=(string)($_SESSION['user']['role']??''); $nav=['dashboard'=>['Dashboard','dashboard'],'employees'=>['Employee Directory','users'],'recruitment'=>['Recruitment','briefcase'],'attendance'=>['Attendance','calendar'],'leave'=>['Leave Management','calendar'],'payroll'=>['Payroll','wallet'],'performance'=>['Performance','chart'],'credentials'=>['Credentials','file'],'training'=>['Training','graduation'],'benefits'=>['Benefits','heart'],'disciplinary'=>['Disciplinary','shield'],'reports'=>['Reports & Analytics','chart'],'ai_assistant'=>['AI Assistant','chart'],'settings'=>['Settings','settings'],'profile'=>['My Profile','users']]; ?>
<aside class="civ-sidebar" id="sidebar" aria-label="Primary navigation">
 <div class="civ-brand"><div class="civ-logo-mark"><img src="<?=e(asset('images/st-agnes-logo.png'))?>" alt="St. Agnes Academy logo"></div><div><div class="civ-brand-name">ST. AGNES ACADEMY</div><div class="civ-brand-sub">HR MANAGEMENT SYSTEM</div></div></div>
 <nav class="civ-nav">
 <?php foreach($nav as $key=>$item): if(hasAccess($key,$role)): ?><a class="civ-nav-link <?=$page===$key?'active':''?>" href="<?=e(url('index.php?page='.$key))?>"><?=icon($item[1],18,'nav-svg')?> <span><?=$item[0]?></span></a><?php endif; endforeach; ?>
 <form method="post" action="<?=e(url('index.php?page=dashboard'))?>" class="civ-logout"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="logout" value="1"><button type="submit"><?=icon('logout',18,'nav-svg')?> <span>Sign Out</span></button></form>
 </nav>
</aside>
<div class="civ-sidebar-overlay" id="sidebarOverlay"></div>
