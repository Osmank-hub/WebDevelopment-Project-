# Group 7 release 3.1
Direct extension of supplied v3 archive.

## Windows execution
Extract, open folder in VS Code PowerShell.
```powershell
$env:Path = "C:\xampp\php;" + $env:Path
php -m
New-Item -ItemType Directory -Force C:\Projects\DG-private
$env:APP_DB_PATH = "C:\Projects\DG-private\portal.sqlite"
php setup.php YOUR_EMAIL "YOUR_UNIQUE_PASSWORD"
php team_setup.php
php seed.php "DemoMember2026!"
php -S 127.0.0.1:8000 router.php
```
Enable PDO SQLite and Fileinfo first. Replace example credentials. Team setup prints unique random passwords once; distribute privately. The .test addresses are local identifiers, not real mailboxes. Do not publish group7.json or student IDs publicly without consent. Keep database outside project. Use the router, not a bare PHP server.

Changes: team provisioning, dashboard recommendations and upcoming workshops, administrative editing/deletion forms. Existing accounts are not overwritten. Back up before migration. Deletion removes associated participation/progress.

Testing: use GROUP_TESTING.md and additionally verify all six team accounts, admin editing, recommendations and owner protection. Runtime verification pending PDO SQLite. No public deployment or repository URL supplied.
