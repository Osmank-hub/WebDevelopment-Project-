<?php
if(PHP_SAPI!=='cli')exit;
if($argc!==2||strlen($argv[1])<12||strlen($argv[1])>72)exit("Usage: php seed.php 'Demo-password-123'\n");
require __DIR__.'/config.php';$db=db();
$db->beginTransaction();
try {
$s=$db->prepare('INSERT OR IGNORE INTO users(first_name,last_name,email,password_hash,role,interests,bio,created_at) VALUES(?,?,?,?,?,?,?,CURRENT_TIMESTAMP)');
foreach([['Demo','Member','member@example.test','member','Web','Learning web development'],['Demo','Mentor','mentor@example.test','mentor','Web','Volunteer programming mentor']] as $r)$s->execute([$r[0],$r[1],$r[2],password_hash($argv[1],PASSWORD_DEFAULT),$r[3],$r[4],$r[5]]);
$s=$db->prepare('INSERT INTO events(title,description,event_date,capacity) SELECT ?,?,?,? WHERE NOT EXISTS(SELECT 1 FROM events WHERE title=?)');foreach([['Web development workshop',7,20],['Python fundamentals',14,15]] as $r)$s->execute([$r[0],'Illustrative academic demo event',date('Y-m-d',strtotime('+'.$r[1].' days')),$r[2],$r[0]]);
$s=$db->prepare('INSERT INTO resources(title,category,description,url) SELECT ?,?,?,? WHERE NOT EXISTS(SELECT 1 FROM resources WHERE title=?)');foreach([['MDN Web Docs','Web','HTML and CSS learning','https://developer.mozilla.org/'],['PHP Manual','Web','PHP documentation','https://www.php.net/manual/en/'],['Python Tutorial','Python','Python learning','https://docs.python.org/3/tutorial/']] as $r)$s->execute([...$r,$r[0]]);
$db->commit();echo "Demo data ready. Existing demo passwords are unchanged.\n";
}catch(Throwable $e){$db->rollBack();throw $e;}
