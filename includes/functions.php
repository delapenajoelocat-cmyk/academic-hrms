<?php
declare(strict_types=1);
function e(mixed $value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function url(string $path=''):string{$base=rtrim(BASE_URL,'/');return ($base===''?'':$base).'/'.ltrim($path,'/');}
function absoluteAppUrl(string $path):string
{
    $base=trim((string)(getenv('APP_URL')?:getenv('RENDER_EXTERNAL_URL')?:''));
    if($base===''){
        $host=(string)($_SERVER['HTTP_HOST']??'');
        $localHost=parse_url('http://'.$host,PHP_URL_HOST);
        if(getenv('APP_ENV')==='production'||!in_array(strtolower((string)$localHost),['localhost','127.0.0.1','::1'],true)){
            throw new RuntimeException('Set APP_URL or RENDER_EXTERNAL_URL to build a secure account link.');
        }
        $scriptDirectory=dirname((string)($_SERVER['SCRIPT_NAME']??'/'));
        $scriptDirectory=$scriptDirectory==='\\'?'/':str_replace('\\','/',$scriptDirectory);
        $base='http://'.$host.($scriptDirectory==='/'?'':rtrim($scriptDirectory,'/'));
    }

    $parts=parse_url($base);
    if(!is_array($parts)||empty($parts['scheme'])||empty($parts['host'])
        ||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])
        ||!in_array(strtolower((string)$parts['scheme']),['http','https'],true)){
        throw new RuntimeException('APP_URL must be an absolute HTTP or HTTPS origin.');
    }
    $scheme=strtolower((string)$parts['scheme']);
    $host=strtolower((string)$parts['host']);
    if($scheme!=='https'&&!in_array($host,['localhost','127.0.0.1','::1'],true)){
        throw new RuntimeException('Account reset links must use HTTPS outside local development.');
    }
    $origin=$scheme.'://'.$host.(isset($parts['port'])?':'.(int)$parts['port']:'');
    $rootPath=trim((string)($parts['path']??''),'/');
    $route=ltrim(url($path),'/');
    return $origin.($rootPath!==''?'/'.$rootPath:'').'/'.$route;
}
function asset(string $path):string
{
    $assetPath='assets/'.ltrim($path,'/');
    $file=APP_ROOT.'/'.$assetPath;
    $version=is_file($file)?'?v='.filemtime($file):'';
    return url($assetPath).$version;
}
function redirect(string $location):never{header('Location: '.$location);exit;}
function setFlash(string $message,string $type='success'):void{$_SESSION['flash']=['message'=>$message,'type'=>$type];}
function getFlash():?array{$f=$_SESSION['flash']??null;unset($_SESSION['flash']);return is_array($f)?$f:null;}
function formatMoney(mixed $v):string{return '₱'.number_format((float)$v,2);}
function csrfToken():string{return $_SESSION['csrf_token']??=bin2hex(random_bytes(32));}
function verifyCsrfToken(?string $token):bool{return is_string($token)&&hash_equals((string)($_SESSION['csrf_token']??''),$token);}
function requireCsrf():void{if(!verifyCsrfToken($_POST['csrf_token']??null)){http_response_code(419);exit('Invalid CSRF token.');}}
function formNonce(string $name):string{
    $_SESSION['form_nonces'][$name]=$_SESSION['form_nonces'][$name]??[];
    $now=time();
    foreach($_SESSION['form_nonces'][$name] as $token=>$createdAt){if($createdAt<($now-900))unset($_SESSION['form_nonces'][$name][$token]);}
    $token=bin2hex(random_bytes(24));
    $_SESSION['form_nonces'][$name][$token]=$now;
    if(count($_SESSION['form_nonces'][$name])>10)array_shift($_SESSION['form_nonces'][$name]);
    return $token;
}
function validFormNonce(string $name,?string $token):bool{
    if(!is_string($token)||$token===''||empty($_SESSION['form_nonces'][$name][$token]))return false;
    return $_SESSION['form_nonces'][$name][$token] >= (time()-900);
}
function consumeFormNonce(string $name,string $token):void{unset($_SESSION['form_nonces'][$name][$token]);}
function loadEnvFile(string $path):void{if(!is_file($path))return;foreach(file($path,FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $line){$line=trim($line);if($line===''||$line[0]==='#'||!str_contains($line,'='))continue;[$k,$v]=explode('=',$line,2);$k=trim($k);$v=trim($v," \t\n\r\0\x0B\"'");if(getenv($k)===false)putenv($k.'='.$v);}}
