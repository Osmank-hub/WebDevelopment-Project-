<?php
declare(strict_types=1);
// CLI only. Uses no application accounts or production database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/config.php';
$checks = 0;
function check(bool $ok, string $name): void {
    global $checks;
    if (!$ok) { fwrite(STDERR, "FAIL: $name\n"); exit(1); }
    $checks++;
}
check(valid_name('Osman'), 'ordinary name');
check(valid_name('Aminata-Kamara'), 'hyphenated name');
check(valid_name("O'Neil"), 'apostrophe name');
check(valid_name('José'), 'Unicode name');
check(!valid_name('<script>'), 'markup rejected as name');
check(!valid_name(''), 'blank name rejected');
check(e('<b>"x"</b>') === '&lt;b&gt;&quot;x&quot;&lt;/b&gt;', 'HTML output escaping');
check(strlen(csrf_token()) === 64, 'CSRF token length');
$first = csrf_token(); check($first === csrf_token(), 'stable token in session');
$hash = password_hash('Testing-Password-42', PASSWORD_BCRYPT, ['cost' => 12]);
check(password_verify('Testing-Password-42', $hash), 'password verification');
check(!password_verify('wrong', $hash), 'wrong password rejected');
$_SESSION['user_id'] = 123; $_SESSION['last_activity'] = time() - 1801;
expire_idle_session();
check(!isset($_SESSION['user_id']), 'idle session identity cleared');
check(str_contains(take_flash() ?? '', 'expired'), 'timeout message');
check(stamp(null) === 'First login', 'initial login display');
end_session();
echo "PASS: $checks helper checks\n";
