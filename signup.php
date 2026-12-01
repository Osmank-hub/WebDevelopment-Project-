<?php
require_once __DIR__ . '/config.php';
if (current_user()) { redirect('dashboard.php'); }
$title = 'Create an account'; $active = 'signup'; $errors = [];
$values = ['first_name' => '', 'last_name' => '', 'email' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($values as $key => $_) { $values[$key] = trim(field($key)); }
    $values['email'] = strtolower($values['email']);
    foreach (['first_name' => 'First name', 'last_name' => 'Last name'] as $key => $label) {
        if (!valid_name($values[$key])) { $errors[$key] = $label . ' must contain letters, with optional spaces, apostrophes or hyphens (maximum 150 bytes).'; }
    }
    if (strlen($values['email']) > 254 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address (maximum 254 characters).';
    }
    $password = field('password');
    if (preg_match('/^.{12,}$/us', $password) !== 1 || strlen($password) > PASSWORD_MAX_BYTES ||
        preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/[0-9]/', $password) !== 1 || str_contains($password, "\0")) {
        $errors['password'] = 'Use at least 12 characters, including a letter and a number; maximum 72 bytes. Longer passphrases are encouraged.';
    }
    if ($password !== field('confirm_password')) { $errors['confirm_password'] = 'The passwords do not match.'; }
    if (!$errors) {
        try {
            $insert = db()->prepare('INSERT INTO users (first_name, last_name, email, password_hash, created_at) VALUES (:first_name, :last_name, :email, :hash, :created)');
            $insert->execute([
                'first_name' => $values['first_name'], 'last_name' => $values['last_name'],
                'email' => $values['email'], 'hash' => password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                'created' => gmdate('Y-m-d H:i:s'),
            ]);
            flash('Your account has been created. Please log in.'); redirect('login.php');
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 19 && str_contains($exception->getMessage(), 'users.email')) {
                $errors['email'] = 'This email address is already registered. Please log in.';
            } else {
                error_log('Registration failed: ' . $exception->getMessage());
                $errors['general'] = 'We could not create your account. Please try again later.';
            }
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="form-card">
<p class="eyebrow">Join the community</p><h1>Create your account</h1>
<p>Enter your details to access your personal dashboard.</p>
<?php if ($errors): ?><div class="error-summary" role="alert"><h2>Please check your details</h2><ul><?php foreach ($errors as $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form action="signup.php" method="post">
<?= csrf_input() ?>
<?php foreach (['first_name' => ['First name', 'given-name'], 'last_name' => ['Last name', 'family-name'], 'email' => ['Email address', 'email']] as $key => $meta): ?>
<div class="field"><label for="<?= e($key) ?>"><?= e($meta[0]) ?></label>
<input id="<?= e($key) ?>" name="<?= e($key) ?>" type="<?= $key === 'email' ? 'email' : 'text' ?>" autocomplete="<?= e($meta[1]) ?>" maxlength="<?= $key === 'email' ? '254' : '150' ?>" value="<?= e($values[$key]) ?>" required<?= isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . e($key) . '-error"' : '' ?>>
<?php if (isset($errors[$key])): ?><p class="field-error" id="<?= e($key) ?>-error"><?= e($errors[$key]) ?></p><?php endif; ?></div>
<?php endforeach; ?>
<div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="password-help<?= isset($errors['password']) ? ' password-error' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
<p class="help" id="password-help">At least 12 characters with a letter and a number; maximum 72 bytes (usually 72 English characters).</p>
<?php if (isset($errors['password'])): ?><p class="field-error" id="password-error"><?= e($errors['password']) ?></p><?php endif; ?></div>
<div class="field"><label for="confirm_password">Confirm password</label><input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required<?= isset($errors['confirm_password']) ? ' aria-invalid="true" aria-describedby="confirm-error"' : '' ?>>
<?php if (isset($errors['confirm_password'])): ?><p class="field-error" id="confirm-error"><?= e($errors['confirm_password']) ?></p><?php endif; ?></div>
<button class="button full" type="submit">Create account</button>
</form>
<p class="form-bottom">Already registered? <a href="login.php">Log in</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
