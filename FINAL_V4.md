# Group 7 — Version 4.0
Direct upgrade of Group 7 v3.1. Keep the existing database after making an offline backup. No destructive schema migration is required; new indexes are created automatically. PHP 8.1+ with PDO SQLite and Fileinfo is required.

Windows PowerShell (from extracted project directory):
```powershell
$env:Path = "C:\xampp\php;" + $env:Path
New-Item -ItemType Directory -Force C:\Projects\DG-private
$env:APP_DB_PATH = "C:\Projects\DG-private\portal.sqlite"
php setup.php YOUR_EMAIL "YOUR_UNIQUE_PASSWORD"
php team_setup.php
php seed.php "DemoMember2026!"
php -S 127.0.0.1:8000 router.php
```
Open http://127.0.0.1:8000. Setup and team provisioning preserve existing accounts. Keep generated passwords private. Demo data is optional; never use demo accounts in production. Stop server before copying the SQLite database for backup. Do not publish group7.json or student identifiers without consent; review all source files before public upload.

## Changes
Editable names, password change, workshop cancellation before attendance, reversible resource completion, mentor decline, admin audit viewer, indexed relationships, responsive tables and stronger registration password minimum. Existing passwords remain valid. Password changes do not revoke other active sessions. Existing features and original logo are retained.

## Acceptance checks (not yet executed)
1. Register with a 12-character password including a letter and number; reject duplicates and short passwords.
2. Login, edit name and photo, change password; verify old password fails on new login.
3. Register for a workshop, cancel, register again; mark attendance as admin; verify cancellation no longer offered.
4. Complete and undo a resource; confirm dashboard counts change.
5. Request mentorship; mentor declines or approves; verify other users cannot respond.
6. Admin creates/edits workshops and resources; verify member cannot access admin or audit routes.
7. Superadmin provisions roles and suspends accounts; verify protected superadmin cannot be changed.
8. Verify audit list, CSV export, CSRF rejection, logout and private file restrictions.
9. Run original integration tests after reviewing their password fixtures for the new minimum.

## Verification limits
PHP syntax and SQLite schema checked independently; authenticated PHP runtime requires PDO SQLite, unavailable in build environment. No live deployment or new screenshots claimed. Academic release, not production-certified. Use HTTPS and a dedicated public document root or reviewed server deny rules for deployment.
