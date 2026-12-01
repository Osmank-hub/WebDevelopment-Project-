<?php
$path=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if($path==='/') {require __DIR__.'/index.php';return true;}
if(in_array($path,['/index.php','/login.php','/signup.php','/dashboard.php','/logout.php','/portal.php','/assets/css/style.css','/assets/img/portal-logo.svg'],true))return false;
http_response_code(404);echo 'Not found';return true;
