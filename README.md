# Django Girls Sierra Leone Portal — Group Project v3
A direct extension of the supplied Assignment 1 native PHP project. Original home, signup, login, logout, dashboard, configuration, logo and shared components retained and enhanced. Academic demonstration, not an official Django Girls service.

Project leader and super administrator: Osman Aamir Kamara (905005240), BIT 2103F, DPROG207, Limkokwing University.

## Start
Read START_HERE.txt. PHP 8.1+ with PDO SQLite and Fileinfo. No Composer or MySQL required. Use the provided router for local development; do not serve the entire directory with an unrestricted server. Set APP_DB_PATH consistently in every terminal. No fixed superadmin password or assumed personal email is embedded.

## Edit
- config.php: security, database, branding constants and migration.
- index.php, signup.php, login.php, logout.php: original public/authentication pages.
- dashboard.php: account and learning statistics.
- portal.php: member modules and administration (actions and views).
- includes/: shared header/footer.
- assets/css/style.css and assets/img/portal-logo.svg: appearance.
- schema.sql and modules.sql: original and extended schema.
- setup.php and seed.php: CLI-only initialisation.
- GROUP_TESTING.md: acceptance checklist; tests/ contains original Assignment 1 tests, not a verified v3 suite.

## Scope and limitations
Supports profiles, workshops, resources, progress, discussions, mentorship approval, administrative content management, CSV export, role/status management and module audit logging. Original logo is a student portal mark. No email verification, password recovery, MFA or notification inbox. No production deployment or runtime verification in the build environment because PDO SQLite is unavailable. Use HTTPS and a reviewed hosting configuration before any public deployment. The built-in server is for local testing only.
