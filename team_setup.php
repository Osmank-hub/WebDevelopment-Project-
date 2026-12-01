<?php
if(PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require __DIR__.'/config.php';
$team=json_decode(file_get_contents(__DIR__.'/group7.json'),true,512,JSON_THROW_ON_ERROR);
if(!db()->query("SELECT COUNT(*) FROM users WHERE role='superadmin'")->fetchColumn()) {fwrite(STDERR,"Run setup.php first.\n");exit(1);}
foreach($team as $r){
 if($r['role']==='superadmin')continue;
 $email=$r['student_id'].'@group7.example.test';
 $password=bin2hex(random_bytes(16));
 $s=db()->prepare('INSERT OR IGNORE INTO users(first_name,last_name,email,password_hash,created_at,role,bio) VALUES(?,?,?,?,?,?,?)');
 $s->execute([$r['first_name'],$r['last_name'],$email,password_hash($password,PASSWORD_DEFAULT),gmdate('Y-m-d H:i:s'),$r['role'],'Group 7 project account']);
 if($s->rowCount())echo $email.' | '.$password.PHP_EOL;else echo $email.' already exists; unchanged'.PHP_EOL;
}
