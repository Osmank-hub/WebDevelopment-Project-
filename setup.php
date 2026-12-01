<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/config.php';
$email=strtolower(trim($argv[1]??''));$password=$argv[2]??'';
if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12||strlen($password)>72||str_contains($password,"\0")){fwrite(STDERR,"Usage: php setup.php EMAIL PASSWORD (12–72 bytes)\n");exit(1);}
if(db()->query("SELECT COUNT(*) FROM users WHERE role='superadmin'")->fetchColumn()){exit("Super administrator already exists. No changes made.\n");}
$s=db()->prepare("INSERT INTO users(first_name,last_name,email,password_hash,created_at,role,bio) VALUES(?,?,?,?,?,'superadmin',?)");
$s->execute(['Osman Aamir','Kamara',$email,password_hash($password,PASSWORD_DEFAULT),gmdate('Y-m-d H:i:s'),'Group Head and Project Leader · BIT 2103F']);echo "Super administrator created.\n";
