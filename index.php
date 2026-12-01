<?php
require_once __DIR__ . '/config.php';
$title = 'Welcome'; $active = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
<p class="eyebrow">Learn. Connect. Grow.</p>
<h1>Welcome to the Django Girls Sierra Leone Portal</h1>
<p class="lead">A welcoming space for women and girls in Sierra Leone to begin their web programming journey.</p>
<div class="actions">
<?php if ($userForNavigation): ?>
<a class="button" href="dashboard.php">Open your dashboard</a>
<?php else: ?>
<a class="button" href="signup.php">Create an account</a>
<a class="button outline" href="login.php">Log in</a>
<?php endif; ?>
</div>
</section>
<section class="grid features" aria-label="Portal features">
<article class="card"><span class="number">01</span><h2>Secure sign-up</h2><p>Create your account. Your password is stored as a one-way hash.</p></article>
<article class="card"><span class="number">02</span><h2>Personal dashboard</h2><p>View your profile, account status and successful login activity.</p></article>
<article class="card"><span class="number">03</span><h2>Safe logout</h2><p>End your session when you finish, especially on shared computers.</p></article>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
