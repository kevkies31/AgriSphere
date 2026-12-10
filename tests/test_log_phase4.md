# Phase 4 Test Log — Dashboard and navigation

Date executed: 2026-12-10
Environment: XAMPP, Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect` (read-only queries for dashboard statistics)
Tooling: `php -l`, `node --check`, PowerShell `Invoke-WebRequest`

Phase 3 authentication evidence (TC-101 to TC-116) remains valid and was not re-executed.

## 1. Static checks

| Check | Result | Status |
|---|---|---|
| `php -l` on all 28 PHP files | 0 failures | PASS |
| `node --check assets/js/app.js` | exit 0, no syntax errors | PASS |
| Module pages `php -l` after path fix | 8 pages, 0 failures | PASS |

## 2. Dashboard and navigation

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| TC-201 | Dashboard live statistics | Inventory records 18, on hand 730, reserved 10, available 720, orders total 3 — all match `SELECT` output | PASS |
| TC-202 | Baseline separation | "Live data" badge present; "Case study baseline figures" section present with 780 and 96; caption states "not live system data" | PASS |
| TC-203 | Sidebar interaction markup | `data-sidebar-toggle`, `data-sidebar-close`, `aria-expanded="false"` present | PASS |
| TC-204-SD | SD route + active nav | HTTP 200, one active nav item matching route, planned/status sections shown | PASS |
| TC-204-WM | WM route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-MM | MM route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-HCM | HCM route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-EAM | EAM route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-CS | CS route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-QM | QM route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-204-TRANSFER | Branch transfer route + active nav | HTTP 200, active nav, planned/status sections | PASS |
| TC-205 | Procurement role opens SD route | HTTP 403 Access denied | PASS |
| TC-206 | Warehouse role opens HCM route | HTTP 403 Access denied | PASS |
| TC-207 | Sales role opens MM route | HTTP 403 Access denied | PASS |
| TC-208 | Warehouse inventory page | HTTP 200; sidebar contains no HR or admin links | PASS |
| TC-209 | Sales dashboard | Shows order statistics; no "Active accounts" block; no admin link | PASS |
| TC-210 | Dashboard after logout | Redirected to sign-in page | PASS |

Summary: 17 of 17 PASS, 0 FAIL.

Additional active-state check across pages: exactly one `nav-item is-active` per page on dashboard, inventory and quality screens; Branch Transfer entry rendered with `nav-item-sub` under Inventory.

## 3. Defect found and fixed during validation

Module pages initially required `../../includes/...`, which resolved to `public/includes/`. PHP emitted a fatal error while Apache still returned HTTP 200 because display errors were enabled, so the first run failed 8 route assertions. Paths corrected to `../../../includes/...`; all eight routes then returned rendered pages with active navigation. Lesson recorded: response code alone is not proof when `display_errors` is on.

## 4. Not run

| Item | Reason |
|---|---|
| Browser console error capture | No browser automation available |
| Real viewport sidebar open/close, backdrop tap, Escape key | JavaScript and markup verified statically; interaction not executed in a real browser |
| Screenshot evidence | No screenshot tool used |
