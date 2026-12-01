# Group project acceptance tests
All runtime outcomes are pending local execution. PHP lint passed; schema checked separately. Use a disposable database, not real member data.

| Test | Action | Expected |
|---|---|---|
| 1 | Open dashboard signed out | Redirect to login |
| 2 | Register valid member | Account created, role member |
| 3 | Duplicate email or weak password | Rejected |
| 4 | Incorrect then correct login | Error then dashboard |
| 5 | Update bio/interests and upload valid small image | Saved profile |
| 6 | Upload non-image | Rejected |
| 7 | Superadmin creates workshop capacity 1 | Listed |
| 8 | Member joins twice | Only one registration |
| 9 | Another member joins full workshop | Rejected |
| 10 | Admin marks attendance | Member sees attended |
| 11 | Admin creates and edits resource | Updated listing |
| 12 | Member searches and completes resource | Progress updated |
| 13 | Member posts and replies | Discussion visible |
| 14 | Member requests mentor; mentor approves | Approved status |
| 15 | Member opens portal.php?p=admin | HTTP 403 |
| 16 | Superadmin promotes member to admin | Admin access available |
| 17 | Admin attempts role change via forged POST | No role change |
| 18 | Superadmin suspends member | Login and existing session denied |
| 19 | Attempt to change superadmin role/status | No change |
| 20 | Admin exports CSV | Download with numeric engagement data |
| 21 | POST without CSRF | HTTP 403 |
| 22 | Logout and revisit dashboard | Redirect to login |
| 23 | Delete disposable workshop/resource | Related registrations/progress removed |
| 24 | Resize browser to mobile | Inspect navigation and forms |
| 25 | Request /modules.sql or /config.php | HTTP 404 via router |

## Management
Use Administration to create/edit/delete content, track attendance and inspect recent audit events. Only the superadmin can change roles or suspend accounts. Use separate browser profiles to test each role. Stop the server before copying the SQLite database to a private backup directory; restore only with the server stopped. Never commit the database or passwords. For upgrading an existing Assignment 1 database, back it up and point APP_DB_PATH at a copy; new user columns and module tables are added automatically. Use a new email for superadmin setup; existing emails are not silently elevated.
