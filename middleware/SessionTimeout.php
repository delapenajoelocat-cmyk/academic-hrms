<?php
declare(strict_types=1);
final class SessionTimeout { public function __construct(private int $timeout=1800){} public function handle():void{if(session_status()!==PHP_SESSION_ACTIVE)session_start();if(isset($_SESSION['last_activity'])&&time()-(int)$_SESSION['last_activity']>$this->timeout){$_SESSION=[];session_destroy();session_start();$_SESSION['csrf_token']=bin2hex(random_bytes(32));setFlash('Your session expired due to inactivity.','error');redirect(url('index.php?page=login'));}$_SESSION['last_activity']=time();} }
