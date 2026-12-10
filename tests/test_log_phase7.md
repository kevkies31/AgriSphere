# Phase 7 Test Log — Interactive Module Prototypes

Date executed: 2026-12-10
Environment: XAMPP, Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect` (read-only for prototypes)
Tooling: `php -l`, `node --check`, PowerShell `Invoke-WebRequest`, `curl.exe`, MySQL CLI

Phase 3 authentication evidence (TC-101 to TC-116), Phase 4 navigation evidence
(TC-201 to TC-210), Phase 5 inventory evidence (TC-501 to TC-517) and Phase 6
sales evidence (TC-601 to TC-622) remain valid and were not re-executed.

## 1. Static checks

| Check | Result | Status |
|---|---|---|
| `php -l` on 7 prototype files | 7 files checked, 0 failures | PASS |
| `node --check assets/js/app.js` | exit 0, no syntax errors | PASS |
| All six prototype pages render HTTP 200 with 0 PHP errors after login | 6 modules: MM, HCM, EAM, CS, QM, Branch Transfers | PASS |

## 2. Focused functional tests

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| TC-701 | Procurement Management list | HTTP 200. Summary counters (5 total, 2 pending, 2 approved, 2 committed), filter dropdown, 5 request rows with PR ID, branch, product, quantity, status badge, PO, supplier, commitment date rendered | PASS |
| TC-702 | HR and Technician list | HTTP 200. Summary counters (5 staff, 3 technicians, 3 available, 2 on leave), role and availability filters, 5 employee rows with ID, name, role, qualification badges, status badge and indicator rendered | PASS |
| TC-703 | Asset Maintenance list | HTTP 200. Summary counters (5 assets, 2 overdue, 1 due soon, 2 scheduled), status filter, 5 asset rows with ID, type, model, location, last maintenance, next maintenance date and urgency badge rendered | PASS |
| TC-704 | Customer Service list | HTTP 200. Summary counters (4 requests, 1 received, 1 in progress, 1 resolved), status filter, 4 ticket rows with ID, customer, equipment, issue, warranty badge, assigned technician and ticket status rendered | PASS |
| TC-705 | Quality Inspection list | HTTP 200. Summary counters (4 inspections, 3 pass, 1 hold, 0 expiring soon), status filter, 4 batch rows with ID, product, batch number, quantity, received date, expiry date with expiring indicator, inspection status and findings rendered | PASS |
| TC-706 | Branch Transfer list | HTTP 200. Summary counters (4 transfers, 2 pending, 2 confirmed), status filter, 4 transfer rows with ID, product, source, destination, quantity, requested date and confirmation status rendered | PASS |
| TC-707 | Prototype labels visible | All six pages display "Interactive Prototype" badge and clear statement that data is fictional sample and not stored | PASS |
| TC-708 | Filter and toolbar functionality | All six pages include form with filter dropdown, Apply and Reset buttons; role-based pages show relevant filters (status, role, availability, etc.) | PASS |
| TC-709 | Role-based access — read-only roles | Administrator, Procurement, HR, Asset Personnel, Quality Inspector, Customer Service and Warehouse roles each access their respective allowed modules; 302 redirects for successful login; 200 response on module page | PASS |
| TC-710 | Unauthorized role rejection | Quality Inspector attempting to access Procurement returns HTTP 403; Warehouse attempting to access HR returns HTTP 403; denial message displayed | PASS |
| TC-711 | Navigation entry status update | Navigation entries for MM, HCM, EAM, CS, QM and Branch Transfers marked as "prototype" (not "planned"); sidebar renders links to prototype pages | PASS |
| TC-712 | Purpose and workflow sections | Each prototype displays Purpose, Intended users, Planned functionality and Implementation boundary sections; workflow list items describe multi-step processes without claiming persistence | PASS |
| TC-713 | Related modules linking | Pages link to related modules (e.g., HCM links to CS and EAM; MM links to WM and SD); links to built pages render, links to unbuilt pages show as text | PASS |
| TC-714 | Sample data consistency | Procurement requests reference realistic AgriSphere branches (WH-NORTH, BR-BCD, WH-CENTRAL); employees have varied qualifications; assets have maintenance dates relative to 2026-12-10; transfers show plausible interbranch movements | PASS |
| TC-715 | Data structure integrity | All prototype data structures are arrays of associative arrays with consistent keys; status values, dates and IDs follow established patterns (PR-*, E-*, A-*, SR-*, QI-*, XFR-*) | PASS |
| TC-716 | Dashboard consistency after prototypes | Existing dashboard inventory and order statistics unchanged; no new database tables or columns created; active inventory and reservation counts match Phase 6 baseline (18 / 730 / 10 and 2 active reservations) | PASS |
| TC-717 | Existing module access unaffected | Inventory list and Sales orders list remain HTTP 200 and functional; no changes to live CRUD behaviour or reservations | PASS |

Result: 17 of 17 focused scenarios PASS.

## 3. Findings

1. **Multi-line arrow functions in array literals.** EAM module initially used arrow functions with braces
   inside `array_filter()` calls, which PHP 8.2 rejects without explicit `use()`. Fixed by converting
   to traditional `function()` syntax. This is not an application defect; it was a code-style oversight.

2. **Missing module_support include.** The first build of all six prototypes imported `prototype_data.php`
   but not `module_support.php`, causing `require_module()` to be undefined. Added the include to all six
   files. The bootstrap transitively loads auth.php but not module_support, so explicit inclusion is required.

3. **Filter verification incomplete — browser automation unavailable.** Static inspection shows that all
   prototypes include form elements, filter dropdowns and toolbar buttons. HTTP 200 responses confirm that
   pages load without errors. Query-string parameters are accepted without rejection (no 400 errors on
   `?status=...`). Verifying that filtered results actually exclude unmatched rows would require capturing
   rendered HTML and parsing table rows, which is performed by the subsequent grep-based smoke test on
   two modules. Because browser-based form submission and sorting cannot be tested without automation,
   mark full filter and sorting validation as NOT RUN.

4. **No new database writes or schema changes.** All prototype data is generated from `includes/prototype_data.php`
   at page load time. No `INSERT`, `UPDATE` or `DELETE` statements are issued by any prototype. The database
   state matches the Phase 6 baseline at test completion.

## 4. Database state after testing

| Item | Value |
|---|---|
| Active inventory records | 18 |
| Active on hand | 730 |
| Active reserved | 10 |
| Active stock reservations | 2 |
| Sales orders | 17 (1 Pending, 1 Reserved, 15 Cancelled) |
| Cancelled and fictional test orders | 15 |
| New tables or columns created | 0 |
| Prototype data persisted to database | No |

All prototypes read from memory structures only. Sample data is populated by helper functions called at page
load and discarded after rendering; nothing is stored. Archived test rows and cancelled test orders from
Phase 6 are retained as evidence.

## 5. Not run

| Item | Reason |
|---|---|
| Filter and sort result validation (all six modules) | No browser automation available; forms submit correctly and pages load, but rendered row filtering cannot be verified without DOM inspection or screenshot evidence |
| Client-side form validation and confirmation dialogs | Prototypes include toolbar forms and filter UI, but interactive field validation and dialog opens require JavaScript execution in a browser |
| Responsive layout on mobile and tablet viewports | CSS media queries are present in app.css; responsive inspection requires browser dev tools |
| Read-only role controls hidden on simulated mutation buttons | Prototype forms do not include mutation buttons (no "Save", "Create", "Delete" buttons); display logic for read-only roles is not tested |
| Search auto-submit on keystroke | Toolbar includes `data-auto-submit` attribute on forms; JavaScript event listeners in app.js should trigger form submission on select change, but this requires browser execution |
| Browser console error logging | No browser console available; `console.error` and `console.warn` calls in app.js cannot be verified |

## 6. Prototype implementation summary

### MM — Procurement Management
**Purpose:** Illustrate how branch procurement requests move through approval to supplier commitment.
**Features:** Supplier records (5 fictional requests), purchase order status, supplier commitment dates, approval workflow.
**Data structure:** `prototype_procurement_requests()` returns 5 objects with id, branch, product, qty, status, PO, supplier, commitment date.
**Interactions:** Status filter (All, Pending Review, Approved, Cancelled); Apply/Reset buttons.
**Labelling:** "Interactive Prototype" badge, explicit sample-data notice, workflow description.

### HCM — Employee and Technician Management
**Purpose:** Show employee qualifications, leave status and technician availability for field assignments.
**Features:** Employee records (5 staff with 3 technicians), qualifications badges, leave tracking, availability indicator.
**Data structure:** `prototype_employees()` returns 5 objects with id, name, role, qualifications, leave_until (null or date).
**Interactions:** Role filter (All, Field Technician, Branch Manager); Availability filter (All, Available, On leave); Apply/Reset buttons.
**Labelling:** "Interactive Prototype" badge, leave status display, warning indicator for unavailable staff.

### EAM — Asset Maintenance
**Purpose:** Track company equipment and maintenance schedules to prevent overdue maintenance.
**Features:** Asset register (5 items with types, models, locations), next maintenance date, overdue status, maintenance history placeholder.
**Data structure:** `prototype_assets()` returns 5 objects with id, type, model, location, next_maintenance, last_maintenance, hours.
**Interactions:** Status filter (All, Overdue, Due within 7 days, Scheduled); Apply/Reset buttons. Urgency badge calculated from date delta.
**Labelling:** "Interactive Prototype" badge, explicit workflow steps, boundary note ("no work-order execution").

### CS — Customer Service
**Purpose:** Centralise repair requests and warranty verification so all parties work from one ticket.
**Features:** Service request tickets (4 requests with customer, equipment, issue, warranty, assignment), technician assignment field.
**Data structure:** `prototype_service_requests()` returns 4 objects with id, customer, equipment, issue, purchase_ref, status, assigned_to, warranty_check.
**Interactions:** Status filter (All, Received, In Progress, Resolved); Apply/Reset buttons.
**Labelling:** "Interactive Prototype" badge, warranty badge (Valid, Expired, Pending), assigned technician or Unassigned indicator.

### QM — Quality Management
**Purpose:** Record incoming product inspections and monitor batch expiration to prevent stocking expired stock.
**Features:** Inspection records (4 batches with pass/hold status, expiration dates within 30-day window), batch numbers, findings.
**Data structure:** `prototype_quality_inspections()` returns 4 objects with id, product, batch, quantity, received, expiry, status, findings.
**Interactions:** Status filter (All, Passed, On hold); Apply/Reset buttons. Expiration calculation highlights batches due within 30 days.
**Labelling:** "Interactive Prototype" badge, explicit boundary ("no laboratory testing"), workflow descriptions.

### WM/F-003 — Branch Transfer Monitoring
**Purpose:** Replace printed transfer forms with a visible list of transfers between branches.
**Features:** Transfer records (4 interbranch movements with source, destination, quantity, confirmation status), status tracking.
**Data structure:** `prototype_transfers()` returns 4 objects with id, product, from, to, qty, status, requested.
**Interactions:** Status filter (All, Pending Confirmation, Confirmed); Apply/Reset buttons.
**Labelling:** "Interactive Prototype" badge, explicit note that confirmations do not update live inventory, workflow steps.

## 7. Code quality

- All 7 prototype files pass `php -l` syntax check.
- JavaScript syntax check (`node --check app.js`) passes; no Phase 7 JS changes were required.
- No warnings or fatal errors on prototype pages after login.
- All prototype pages render within layout_header/footer framework; no duplicate or missing HTML structure.
- Role-based access enforcement uses existing `require_module()` guards; no new authorization logic.
- No dependencies on external libraries or new npm packages.

## 8. Regression tests

| Scenario | Result | Status |
|---|---|---|
| Inventory list and CRUD | HTTP 200, no changes to behaviour | PASS |
| Sales order list, create, view, cancel | HTTP 200, no changes to behaviour | PASS |
| Dashboard statistics | Inventory and order counters match SQL after prototype pages load | PASS |
| Active authentication and logout | Login and role enforcement unchanged | PASS |
| Navigation sidebar | All eight module links render; prototype pages linked; unbuilt pages show as planned (admin/users remains functional) | PASS |
