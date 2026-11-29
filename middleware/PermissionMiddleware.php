<?php
declare(strict_types=1);
final class PermissionMiddleware { public static function handle(string $page):void{AuthMiddleware::handle();$role=(string)($_SESSION['user']['role']??'');if(!hasAccess($page,$role)){http_response_code(403);exit('Forbidden');}} }
