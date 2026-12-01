<?php
$userForNavigation = current_user();
$notice = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Home') ?> | <?= e(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<header class="site-header">
<a class="brand" href="index.php" aria-label="Django Girls Sierra Leone home">
<img src="assets/img/portal-logo.svg" alt="Django Girls Sierra Leone student portal" width="230" height="84">
</a>
<nav aria-label="Main navigation">
<a href="index.php"<?= ($active ?? '') === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
<?php if ($userForNavigation): ?>
<a href="dashboard.php"<?= ($active ?? '') === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
<?php foreach (['profile'=>'Profile','events'=>'Workshops','resources'=>'Learning','community'=>'Community','mentorship'=>'Mentorship'] as $key=>$label): ?><a href="portal.php?p=<?= e($key) ?>"><?= e($label) ?></a><?php endforeach; ?>
<?php if (in_array($userForNavigation['role'],['admin','superadmin'],true)): ?><a href="portal.php?p=admin">Administration</a><?php endif; ?>
<form action="logout.php" method="post" class="inline-form"><?= csrf_input() ?><button class="button small" type="submit">Log out</button></form>
<?php else: ?>
<a href="login.php"<?= ($active ?? '') === 'login' ? ' aria-current="page"' : '' ?>>Log in</a>
<a class="button small" href="signup.php"<?= ($active ?? '') === 'signup' ? ' aria-current="page"' : '' ?>>Sign up</a>
<?php endif; ?>
</nav>
</header>
<main id="main" class="container">
<?php if ($notice): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
