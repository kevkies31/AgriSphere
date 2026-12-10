# Phase 3 Test Log — Database initialization and authentication

Date executed: 2026-12-10
Environment: XAMPP, Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect` (dedicated, created empty for this project)
Tooling: `mysql.exe` CLI, `php.exe` CLI, PowerShell `Invoke-WebRequest`, `curl.exe`

All records and accounts used below are fictional.

## 1. Database initialization

| Check | Command (summary) | Actual result | Status |
|---|---|---|---|
| Database absent before import | `SHOW DATABASES LIKE 'agrisphere_connect'` | No row returned | PASS |
| Schema import | `mysql < database/schema.sql` | Exit code 0, no errors | PASS |
| Seed import | `mysql < database/seed.sql` | Exit code 0, no errors | PASS |
| Tables created | `information_schema.tables` | 11 base tables | PASS |
| View created | `information_schema.views` | 1 view (`v_inventory_availability`) | PASS |
| Seed row counts | `COUNT(*)` per table | roles 9, users 9, locations 6, products 14, inventory 18, customers 5, orders 3, items 4, reservations 3, movements 3 | PASS |
| Reservation counters | inventory LEFT JOIN active reservations, `HAVING reserved <> SUM` | 0 mismatching rows | PASS |
| Reserved ≤ on-hand constraint | `UPDATE inventory SET reserved = on_hand + 1 WHERE id = 1` | `ERROR 4025 (23000): CONSTRAINT ck_inventory_reserved_not_above_on_hand failed` | PASS |
| Row unchanged after failed update | `SELECT reserved, on_hand FROM inventory WHERE id = 1` | 6 / 12 (unchanged) | PASS |
| PDO connectivity | `db()` from `config/database.php` | driver mysql, server 10.4.32-MariaDB, database `agrisphere_connect`, users 9, available row 1 = 6 | PASS |

## 2. Authentication and authorization

Executed with the Phase 3 scripted HTTP suite. Each row records the actual observed result.

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| TC-101 | Open dashboard while signed out | Redirected to sign-in page with "Please sign in" | PASS |
| TC-102 | Load sign-in page | HTTP 200, sign-in form rendered | PASS |
| TC-103 | Sign in with wrong password | HTTP 200, "Invalid username or password" | PASS |
| TC-104 | Sign in without CSRF token | HTTP 200, "Your session expired" | PASS |
| TC-105 | Valid administrator sign-in | Redirected to dashboard, session ID changed before/after (regenerated=True) | PASS |
| TC-106 | Open account creation while signed out | Redirected to sign-in page | PASS |
| TC-107 | Administrator creates account | HTTP 200, account row created, hash prefix `$2y$12$` | PASS |
| TC-108 | Create duplicate username | HTTP 200, "already in use", row count remained 1 | PASS |
| TC-109 | Submit invalid fields (short username, short name, role 999, short password, mismatched confirmation) | HTTP 200, all five validation messages shown | PASS |
| TC-110 | Sales role opens account creation | HTTP 403 Access denied | PASS |
| TC-111 | Sales role opens admin user list | HTTP 403 Access denied | PASS |
| TC-112 | Change account status without CSRF token | Redirected to user list, `is_active` before=1, after=1 | PASS |
| TC-113 | Deactivate account, then sign in | Deactivated (is_active=0); sign-in rejected with inactive message | PASS |
| TC-114 | Sign out, then request dashboard | "signed out" confirmation; dashboard redirected to sign-in | PASS |
| TC-115 | Sign out without CSRF token | Sign-out blocked; session still authenticated | PASS |
| TC-116 | Assign non-existent role (99) | Account not created, "Select a valid role" shown | PASS |

Summary: 16 of 16 PASS, 0 FAIL.

## 3. Supporting evidence

Sign-out response headers:

```
HTTP/1.1 302 Found
Set-Cookie: agrisphere_session=deleted; expires=Thu, 01 Jan 1970 00:00:01 GMT; Max-Age=0; path=/; HttpOnly; SameSite=Lax
Location: /AgriSphere/public/index.php?logged_out=1
```

Dashboard request after sign-out:

```
dashboard=302 redirect=http://localhost/AgriSphere/public/index.php
```

Password storage check:

```
plaintext_like_hashes = 0   (no hash equals a demo password or deviates from bcrypt $2y$12$)
counter_mismatches    = 0
orders: Pending 1, Reserved 1, Cancelled 1
users: 12 total, 10 active
```

Users count includes three fictional verification accounts created during testing: `qa_tester` (active), plus two timestamped `qa_test_*` accounts left inactive as evidence. They are not seed accounts.

## 4. Not run

| Item | Reason |
|---|---|
| Browser screenshot of styled pages | Text/HTTP evidence captured; no screenshot tool used |
| Session expiry by idle timeout | Not specified in requirements |
| Full Phase 4 navigation | Out of authorized scope |
