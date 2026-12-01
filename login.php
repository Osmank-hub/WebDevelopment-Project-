<?php
require_once __DIR__ . '/config.php';
if (current_user()) { redirect('dashboard.php'); }
$title = 'Log in'; $active = 'login'; $email = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf(); $email = strtolower(trim(field('email'))); $password = field('password');
    if (rate_limited()) {
        http_response_code(429); header('Retry-After: 900');
        $error = 'Too many login attempts from this connection. Please try again in 15 minutes.';
    } else {
        count_login_attempt();
        $s = db()->prepare('SELECT * FROM users WHERE email = ? AND active=1');
        $s->execute([$email]); $account = $s->fetch();
        // A fixed valid dummy hash makes unknown-account verification take comparable work.
        $hash = $account ? $account['password_hash'] : '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = strlen($password) <= PASSWORD_MAX_BYTES && !str_contains($password, "\0") && password_verify($password, $hash);
        if (!$account || !$valid) {
            $error = 'Incorrect email or password.';
        } else {
            try {
                $pdo = db(); $pdo->beginTransaction();
                $read = $pdo->prepare('SELECT last_login FROM users WHERE id = ?');
                $read->execute([$account['id']]); $previous = $read->fetchColumn();
                $update = $pdo->prepare('UPDATE users SET last_login = ?, login_count = login_count + 1 WHERE id = ?');
                $update->execute([gmdate('Y-m-d H:i:s'), $account['id']]);
                $pdo->commit();
                session_regenerate_id(true);
                $_SESSION = [
                    'user_id' => (int)$account['id'], 'last_activity' => time(), 'authenticated_at' => time(),
                    'previous_login' => is_string($previous) ? $previous : null,
                    'csrf' => bin2hex(random_bytes(32)),
                ];
                flash('Welcome back, ' . $account['first_name'] . '.'); redirect('dashboard.php');
            } catch (Throwable $exception) {
                if (db()->inTransaction()) { db()->rollBack(); }
                error_log('Login update failed: ' . $exception->getMessage());
                $error = 'We could not complete your login. Please try again.';
            }
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="form-card">
<p class="eyebrow">Your journey continues</p><h1>Log in</h1><p>Access your personal account and activity.</p>
<?php if ($error): ?><p class="error-summary" role="alert"><?= e($error) ?></p><?php endif; ?>
<form action="login.php" method="post">
<?= csrf_input() ?>
<div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= e($email) ?>" required></div>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
<button class="button full" type="submit">Log in securely</button>
</form>
<p class="form-bottom">New here? <a href="signup.php">Create an account</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
