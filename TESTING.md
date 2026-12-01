# Verification

## Syntax checks

From auth-app on Linux/macOS:

```sh
find . -name '*.php' -exec php -l {} \;
```

From PowerShell (adjust PHP path if needed):

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { & C:\xampp\php\php.exe -l $_.FullName }
```

## Automated HTTP integration suite

From auth-app:

```sh
python3 tests/integration.py
```

Windows PowerShell:

```powershell
$env:PHP_BINARY = 'C:\xampp\php\php.exe'
py tests/integration.py
```

The runner starts PHP on an available loopback port with a new temporary SQLite
database, creates disposable example.com accounts, and removes test data when it
finishes. It does not connect to the user's normal database. PHP must be installed
with PDO_SQLITE. Tests cover homepage/footer/headers, unauthorised access, logout
method restrictions, CSRF rejection, validation/escaping, duplicate registration,
stored password hashes, login ID rotation, previous login, logout, wrong
credentials/SQL-like input, account isolation, bcrypt input limits and throttling.

## Manual acceptance checks

1. Create two accounts, using a Unicode or hyphenated name for one. Verify feedback
   for invalid email, duplicate email, weak passwords and mismatched confirmation.
2. In two separate browsers, log in as different accounts. Confirm profile data is
   separated. Changing a dashboard URL query must not switch the account.
3. Use Back/Refresh after logout and request dashboard.php directly. Private data
   should require a current authenticated session. Browser history behaviour can
   vary, so check fresh requests and the Cache-Control response header too.
4. Stay inactive for 30 minutes. The next request should end the authenticated
   session and require login. A page already open does not disappear automatically.
5. Resize to a narrow phone viewport. Check scrolling, readable labels and buttons.
   Use Tab/Shift+Tab/Enter to complete forms and inspect visible focus.
6. On HTTPS inspect the session cookie: Secure, HttpOnly and SameSite=Lax. Plain
   local HTTP intentionally does not set Secure, so local sign-in remains possible.
7. Confirm the database is outside all served directories; a direct URL must not
   download it. Check Apache restrictions separately when deploying with Apache.
8. Capture the home, signup, login and dashboard pages with disposable data for the
   report. Never publish passwords, cookies, real personal data or SQLite files.

Automated checks do not replace accessibility review, visual browser checks,
HTTPS configuration checks or production security review.

## Helper checks including idle expiry

```sh
php tests/helpers.php
```

This CLI-only script checks Unicode name validation, HTML escaping, CSRF token
stability, password verification and expiry of an idle session. It does not
create a user database. PHP itself must be available to execute it.

## Verification performed for this delivery

Tested with PHP 8.3.6 and PDO_SQLITE on 29 October 2026:

- All 9 PHP files: syntax checks passed.
- Helper checks: 14 passed.
- HTTP/database integration suite: 10 tests passed.

The test environment used PHP's development server on loopback and an isolated
SQLite database. Visual browser/accessibility review, XAMPP/Apache configuration,
HTTPS cookie checks and a real 30-minute browser wait remain manual checks.
The helper test exercises expiry by setting an old last-activity timestamp.
