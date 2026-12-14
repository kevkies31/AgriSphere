# AgriSphere Connect

Integrated Agricultural Supply, Inventory, and Equipment Service Management System — a partially functional academic enterprise information system for AgriSphere Agricultural Equipment and Farm Supply Corporation (case scenario 3).

**Status: Phase 7 complete — six interactive module prototypes.** Inventory and sales orders are live; six prototype modules replace planned pages with meaningful sample data, filters, role-based access and styled layouts.

## Verified environment

| Component | Version | Note |
|---|---|---|
| XAMPP / Apache | 2.4.58 | `AllowOverride All` enabled for htdocs |
| MariaDB | 10.4.32 | InnoDB, enforced `CHECK` constraints |
| PHP | 8.2.12 | `pdo_mysql`, `mbstring`, `openssl` loaded |

## Folder layout

```
AgriSphere/
├─ config/            configuration loader, PDO factory, navigation map
├─ database/          schema.sql, seed.sql
├─ includes/          bootstrap, helpers, shared layout components
├─ public/            application entry points (Phase 3 onwards)
├─ assets/            app.css, app.js
├─ tests/             test log and evidence, denied to browsers
├─ docs/              academic documents (read only)
└─ README.md
```

## Local database setup

1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open <http://localhost/phpmyadmin>.
3. Import `database/schema.sql`. This creates the `agrisphere_connect` database, tables, constraints and the `v_inventory_availability` view.
4. Import `database/seed.sql` **once** into the empty schema to load fictional demonstration records.
5. Copy `config/config.example.php` to `config/config.local.php` if that file is missing, then adjust `username` and `password` to match your local MySQL account.

Command-line alternative (run from the project folder):

```
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
```

The demonstration seed must not be imported over records that must be kept. It inserts fixed identifiers and fails with duplicate-key errors instead of overwriting data.

### Upgrading an existing installation

If the database was created before the local forgot-password feature was added, run the migration once:

```
C:\xampp\mysql\bin\mysql.exe -u root < database\migration_password_reset.sql
```

It adds `users.email` and creates `password_resets`. Existing accounts receive a fictional address built from their username, for example `admin@agrisphere.local`. A fresh schema import already includes both objects, so the migration is not needed then.

## Demonstration accounts

**Local development only.** Fictional accounts. Never reuse these credentials outside this machine.

| Username | Role | Shared password |
|---|---|---|
| `admin` | Administrator | `AgriSphere#2026` |
| `sales1` | Sales | `AgriSphere#2026` |
| `warehouse1` | Warehouse | `AgriSphere#2026` |
| `procurement1` | Procurement | `AgriSphere#2026` |
| `hr1` | HR / Branch Manager | `AgriSphere#2026` |
| `asset1` | Asset Personnel | `AgriSphere#2026` |
| `service1` | Customer Service / Technician | `AgriSphere#2026` |
| `quality1` | Quality Inspector | `AgriSphere#2026` |
| `manager1` | Management | `AgriSphere#2026` |

The database stores only bcrypt cost-12 digests in `users.password_hash`. Passwords are never stored as plaintext.

Seeded accounts use fictional addresses in the form `<username>@agrisphere.local`, for example `admin@agrisphere.local`, for the local forgot-password flow. These are placeholders, not real mailboxes.

### Updating seeded email addresses

No real address is invented or replaced automatically. An Administrator can open `admin/users.php`, choose **Edit email** on an account and save a real address. Only `users.email` changes; the username, role, account status and password hash stay the same. Duplicate addresses are rejected by the application and by the `uq_users_email` unique key.

For a manual database update, review and edit `database/update_user_emails.sql`. It includes the current-account listing, a duplicate check and one commented `UPDATE` per seeded username. Replace each placeholder with a real address you own before enabling the statement. Run it with:

```
C:\xampp\mysql\bin\mysql.exe -u root < database\update_user_emails.sql
```

Do not run all statements with the same address: the unique key accepts one account per address.

## Security decisions (Phase 2)

- `config/.htaccess`, `database/.htaccess`, `includes/.htaccess` and `tests/.htaccess` return **403** to every browser request.
- Root `.htaccess` denies `*.sql`, `*.md`, `*.log`, `*.ini`, `*.env`, `*.bak`, `*.docx` and archive files, and disables directory listings.
- `config/config.local.php` holds local credentials and is excluded by `.gitignore`. No credentials are printed by the application.
- PDO uses exceptions, real prepared statements (`ATTR_EMULATE_PREPARES = false`) and `utf8mb4`.
- Session cookies start with `HttpOnly`, `SameSite=Lax`, `use_strict_mode`, and `Secure` when HTTPS is present.
- The application entry point is `http://localhost/AgriSphere/public/`. A request to the project root is blocked rather than listed.

## Database rules already enforced

- `available = on_hand - reserved` is derived by the view, never stored.
- `inventory` checks: `on_hand >= 0`, `reserved >= 0`, `reserved <= on_hand`.
- One inventory row per product/location pair; one reservation row per order line.
- `stock_reservations.status` and `released_at` must agree.
- `stock_movements` is an append-only audit trail.
- Order status is limited to `Pending`, `Reserved`, `Cancelled`.

## Seed consistency

Seeded reservation counters match seeded reservations:

| Inventory row | Location | On hand | Reserved | Active reservation source |
|---|---|---|---|---|
| 1 — Hand Tractor 8HP | WH-NORTH | 12 | 6 | SO-2026-0001 line 1 |
| 5 — Tractor Oil Filter | WH-NORTH | 60 | 4 | SO-2026-0001 line 2 |

`SO-2026-0002` is `Pending` (20 requested, 6 available, nothing reserved). `SO-2026-0003` is `Cancelled`; its reservation is `Released` and excluded from counters.

## Access path

| URL | Result |
|---|---|
| `http://localhost/AgriSphere/public/` | Sign-in page |
| `http://localhost/AgriSphere/public/dashboard.php` | Dashboard after sign-in, otherwise redirects to sign-in |
| `http://localhost/AgriSphere/public/forgot_password.php` | Request a local password reset link |
| `http://localhost/AgriSphere/public/reset_password.php?token=…` | Choose a new password (valid, unused token only) |
| `http://localhost/AgriSphere/public/admin/users.php` | Administrator only; other roles get HTTP 403 |
| `http://localhost/AgriSphere/config/config.local.php` | 403 |
| `http://localhost/AgriSphere/database/schema.sql` | 403 |
| `http://localhost/AgriSphere/docs/` | 403 |

## Authentication behaviour

- Sign-in accepts active accounts only. Inactive accounts are rejected with a clear message.
- Successful sign-in regenerates the session ID to prevent session fixation.
- Logout is POST-only, CSRF-protected, destroys the session and deletes the cookie.
- Every protected page calls `require_login()` or `require_role()` before output.
- Unauthorized role access returns HTTP 403 with a styled denial page.
- Account creation and activation changes are limited to the Administrator role.
- Passwords require at least 8 characters with a letter and a digit, and are stored with bcrypt cost 12.
- Password fields on the sign-in, reset-password and administrator account-creation forms include an accessible show/hide button. Changing visibility does not change the submitted value or any validation rule.
- **Forgot password (local):** the sign-in page links to a request form. A 64-character token from `random_bytes(32)` is stored only as a SHA-256 hash, expires after 30 minutes and is consumed on use. No email is sent. Set `app.password_reset_display_link` to `true` in `config/config.local.php` to show the generated reset URL for development. Keep it `false` outside this machine so tokens are never displayed.
- Test accounts created during Phase 3 verification (`qa_tester`, `qa_test_*`) are fictional.

## Phase status

| Phase | Status |
|---|---|
| 1 Requirements review | Complete, approved |
| 2 Foundation | Complete — schema, seed, config, layout, assets, README |
| 3 Authentication and authorization | Complete — login, logout, RBAC, admin accounts |
| 4 Dashboard and navigation | Complete — live statistics, baseline separation, eight module pages |
| 5 Inventory CRUD | Complete — list, create, view, update, archive, search, filters, stock movements |
| 6 SD–WM stock reservation | Complete — order creation, reservation, pending handling, cancellation |
| 7 Prototype modules | Complete — MM, HCM, EAM, CS, QM, Branch Transfers |
| 8 Software testing | Complete — 89 test cases, 12 final checks, database consistency verified |
| 9 Documentation and demo guide | Complete — demonstration guide, manual acceptance checklist, implementation summary |

## Implemented functionality

### Live (database-backed)

- **Authentication (F-001):** Account creation, login, logout, session regeneration, role-based access control, CSRF protection.
- **Local password reset:** Email request, hashed single-use token, 30-minute expiry, development reset-link display, password change with bcrypt.
- **Dashboard (F-002):** Live inventory and order statistics; baseline case-study figures (780 monthly peak-season orders, 96 pending fulfillment orders) separated with disclaimer.
- **Navigation (F-003):** Eight module pages with role-based filtering; active state tracking; responsive sidebar.
- **Inventory Management (FR-005, FR-006):** Create, read, update, archive; search and filters; stock movement audit trail; reserved protection; authorization guards; CSRF protection.
- **Sales Orders and Stock Reservation (FR-010, FR-011, FR-012):** Order creation with real-time stock verification; atomic reservation; insufficient-stock Pending handling; multi-item orders; cancellation with one-time release; concurrency without overselling.

### Prototypes (interactive, non-persistent)

- **Procurement Management (F-004a):** Purchase request tracking, supplier commitments, approval workflow.
- **HR and Technician Management (F-004b):** Employee records, qualifications, leave tracking, availability status.
- **Asset Maintenance (F-004c):** Equipment register, maintenance schedules, overdue alerts.
- **Customer Service (F-004d):** Service request tickets, warranty verification, technician assignment.
- **Quality Management (F-004e):** Incoming inspection records, batch expiration monitoring, pass/hold status.
- **Branch Transfer Monitoring (F-004f):** Interbranch stock transfer tracking, confirmation status.

## Testing summary

| Phase | Test cases | Status | Evidence |
|---|---|---|---|
| 3 | TC-101–TC-116 (16) | 16/16 PASS | test_log_phase3.md |
| 4 | TC-201–TC-210 (17) | 17/17 PASS | test_log_phase4.md |
| 5 | TC-501–TC-517 (17) | 17/17 PASS | test_log_phase5.md |
| 6 | TC-601–TC-622 (22) | 22/22 PASS | test_log_phase6.md |
| 7 | TC-701–TC-717 (17) | 17/17 PASS | test_log_phase7.md |
| 8 | Readiness & integration | 12/12 PASS | test_log_phase8.md |
| Forgot password | FP-01–FP-42 plus 3 display checks (45) | 45/45 PASS | test_log_password_reset.md |
| **Total automated tests** | **89** | **89/89 PASS** | Phase 3–7 logs |
| **Total readiness checks** | **12** | **12/12 PASS** | Phase 8 log |
| **Total reported validations** | **101** | 89 + 12 | Complete evidence |
| **Manual browser acceptance** | **14 scenarios** | **NOT RUN** | tests/manual_acceptance.md |

## Known limitations

- **Prototypes are non-persistent:** All six modules use in-memory sample data. Forms, filters and status displays are interactive but do not write to the database.
- **No dispatch or delivery:** Sales orders do not track dispatch, delivery, or billing.
- **No real supplier integration:** Procurement module displays fictional supplier commitments only.
- **No payroll or attendance:** HR module does not track actual leave approvals or payroll.
- **No work-order execution:** Asset maintenance does not record actual maintenance work or technician time.
- **No warranty eligibility decision:** Customer service displays warranty status but does not validate warranty eligibility against purchase dates.
- **No quality release enforcement:** Quality inspection results do not automatically prevent stocking of held batches.
- **No browser automation in test suite:** JavaScript interaction, form submission, modal dialogs and console errors cannot be verified without browser automation.

## System requirements

- **Web server:** Apache 2.4 or later with `AllowOverride All` enabled.
- **PHP:** 8.2 or later with `pdo_mysql`, `mbstring`, `openssl` modules.
- **Database:** MariaDB 10.4 or later, or MySQL 8.0 or later with InnoDB.
- **Browser:** Chrome, Firefox, Safari or Edge; JavaScript enabled; cookies enabled.

## Local setup

1. **Start XAMPP:** Apache and MySQL from Control Panel.
2. **Create database:** `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\AgriSphere\database\schema.sql`
3. **Load seed:** `C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\AgriSphere\database\seed.sql`
4. **Configure:** Copy `config/config.example.php` to `config/config.local.php`; adjust `username` and `password` for your MySQL account.
5. **Access:** Open `http://localhost/AgriSphere/public/` in a browser.

## Demonstration accounts

| Username | Role | Password | Access |
|---|---|---|---|
| admin | Administrator | AgriSphere#2026 | Account management, all modules |
| sales1 | Sales | AgriSphere#2026 | Sales orders, inventory view, dashboard |
| warehouse1 | Warehouse | AgriSphere#2026 | Inventory CRUD, sales view, branch transfers |
| procurement1 | Procurement | AgriSphere#2026 | Procurement module, dashboard |
| hr1 | HR / Branch Manager | AgriSphere#2026 | HR module, dashboard |
| asset1 | Asset Personnel | AgriSphere#2026 | Asset Maintenance module |
| service1 | Customer Service / Technician | AgriSphere#2026 | Customer Service module, dashboard |
| quality1 | Quality Inspector | AgriSphere#2026 | Quality module, inventory view, branch transfers |
| manager1 | Management | AgriSphere#2026 | Read-only access to all modules, dashboard |

**All passwords are fictional and for local development only.**
