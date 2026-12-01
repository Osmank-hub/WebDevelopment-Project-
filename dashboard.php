<?php
require_once __DIR__ . '/config.php';
$user = require_login(); $title = 'Dashboard'; $active = 'dashboard';
$hour = (int)gmdate('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$fullName = $user['first_name'] . ' ' . $user['last_name'];
// Unicode-safe initials without requiring the mbstring extension.
preg_match('/^./us', $user['first_name'], $first); preg_match('/^./us', $user['last_name'], $last);
$initials = ($first[0] ?? '') . ($last[0] ?? '');
require __DIR__ . '/includes/header.php';
?>
<section class="dashboard-heading"><div><p class="eyebrow">Your personal space</p><h1><?= e($greeting) ?>, <?= e($user['first_name']) ?>.</h1><p>Welcome to your account dashboard. Times are shown in UTC.</p></div><span class="avatar" aria-hidden="true"><?= e($initials) ?></span></section>
<section class="grid stats" aria-label="Account summary">
<article class="card"><h2>Account status</h2><p class="stat">Active</p><p>Signed in securely</p></article>
<article class="card"><h2>Total logins</h2><p class="stat"><?= (int)$user['login_count'] ?></p><p>Successful sign-ins</p></article>
<article class="card"><h2>Member since</h2><p class="stat date"><?= e((new DateTimeImmutable($user['created_at']))->format('d M Y')) ?></p><p>Your registration date</p></article>
<article class="card"><h2>Previous login</h2><p class="stat date"><?= e(stamp($_SESSION['previous_login'] ?? null)) ?></p><p>Before this session</p></article>
</section>
<section class="grid detail-grid">
<article class="card"><h2>Your profile</h2><dl><dt>Full name</dt><dd><?= e($fullName) ?></dd><dt>Email address</dt><dd><?= e($user['email']) ?></dd><dt>Account number</dt><dd><?= (int)$user['id'] ?></dd><dt>Current login</dt><dd><?= e(stamp($user['last_login'])) ?></dd></dl></article>
<article class="card"><h2>Keep your account safe</h2><ul class="tips"><li>Use a long, unique password.</li><li>Never share your login details.</li><li>Always log out on shared devices.</li><li>Your session expires after 30 minutes of inactivity.</li></ul><form action="logout.php" method="post"><?= csrf_input() ?><button class="button outline" type="submit">Log out of your account</button></form></article>
</section>
<section class="grid stats"><?php foreach (['registrations'=>'Workshops','progress'=>'Completed resources','mentorship'=>'Mentor requests'] as $table=>$label): $s=db()->prepare("SELECT COUNT(*) FROM $table WHERE user_id=?");$s->execute([$user['id']]); ?><article class="card"><h2><?= e($label) ?></h2><p class="stat"><?= (int)$s->fetchColumn() ?></p></article><?php endforeach; ?></section>
<?php $total=(int)db()->query('SELECT COUNT(*) FROM resources')->fetchColumn();$s=db()->prepare('SELECT COUNT(*) FROM progress WHERE user_id=?');$s->execute([$user['id']]);$done=(int)$s->fetchColumn(); ?><article class="card"><h2>Learning progress</h2><progress max="100" value="<?= $total?round(100*$done/$total):0 ?>"></progress><p><?= $done ?> of <?= $total ?> resources completed</p><a href="portal.php?p=resources">Continue learning</a></article>
<section class="grid detail-grid"><article class="card"><h2>Recommended learning</h2><?php $s=db()->prepare("SELECT * FROM resources WHERE id NOT IN (SELECT resource_id FROM progress WHERE user_id=?) ORDER BY CASE WHEN category<>'' AND instr(lower(?),lower(category))>0 THEN 0 ELSE 1 END,id LIMIT 5");$s->execute([$user['id'],$user['interests']]);foreach($s as $r): ?><p><a href="<?= e($r['url']) ?>"><?= e($r['title']) ?></a> · <?= e($r['category']) ?></p><?php endforeach; ?></article><article class="card"><h2>Upcoming workshops</h2><?php $s=db()->prepare('SELECT * FROM events WHERE event_date>=? ORDER BY event_date LIMIT 5');$s->execute([gmdate('Y-m-d')]);foreach($s as $r): ?><p><?= e($r['title']) ?> · <?= e($r['event_date']) ?></p><?php endforeach; ?><a href="portal.php?p=events">View workshops</a></article></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
