# Phase 5 Test Log — Inventory CRUD

Date executed: 2026-12-10
Environment: XAMPP, Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect`
Tooling: `php -l`, `node --check`, PowerShell `Invoke-WebRequest`, `curl.exe`, MySQL CLI

Phase 3 authentication evidence (TC-101 to TC-116) and Phase 4 navigation evidence
(TC-201 to TC-210) remain valid and were not re-executed.

## 1. Static checks

| Check | Result | Status |
|---|---|---|
| `php -l` on all 33 PHP files | 0 failures | PASS |
| `node --check assets/js/app.js` | exit 0, no syntax errors | PASS |
| Authenticated inventory pages | 0 PHP warnings or fatal errors on list, create, view and edit | PASS |

## 2. Focused functional tests

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| TC-501 | Inventory list | HTTP 200. Columns On hand, Reserved, Available and Status rendered; seeded SKU `AGR-MCH-001` present; `Functional CRUD` badge shown | PASS |
| TC-502 | Create record | Record #19 created for product 14 / location 1 with on hand 7, reserved 0, active 1; movement `Receive +7` written | PASS |
| TC-503 | View record | HTTP 200. Product, SKU, quantities and movement history rendered | PASS |
| TC-504 | Duplicate product/location | Second create for the same pair rejected with "already exists"; row count stayed 1 | PASS |
| TC-505 | Invalid quantities | `-5`, `2.5`, `abc` and empty each rejected with the whole-number message; no row created for the attempted pair | PASS |
| TC-506 | Update record | On hand changed 7 to 3; `Adjustment -4` movement written in the same transaction | PASS |
| TC-507 | Below reserved | Updating record 1 to 5 rejected because reserved is 6; stored values remained 12 / 6 | PASS |
| TC-508 | Archive restrictions | Record 1 blocked by active reservations; record 15 blocked by 3 on-hand units; both stayed active | PASS |
| TC-509 | Unauthorized direct writes | Sales and Administrator POST create returned 403; Sales GET edit returned 403; Sales POST archive returned 403; no row written | PASS |
| TC-510 | CSRF rejection (create) | Invalid token showed "session expired"; no record created | PASS |
| TC-510B | CSRF rejection (archive) | Invalid token showed "session expired"; record 15 remained active | PASS |
| TC-511 | Archive success | Zero-stock record #20 archived (`is_active = 0`); row retained; archived notice shown on view page | PASS |
| TC-512 | Search and filters | q, category, location, low-stock, out-of-stock and archived filters returned the expected records and empty state | PASS (re-executed) |
| TC-513 | Read-only roles and persistence | Sales, Quality Inspector and Management read HTTP 200 without create/edit controls; saved quantity 3 visible on reload | PASS (re-executed) |
| TC-514 | Dashboard reflects changes | Dashboard showed 19 records / 733 on hand / 10 reserved, identical to SQL for active records | PASS |
| TC-515 | Reservation and order consistency | Active reservations stayed 2; orders stayed 3 total (1 Pending, 1 Reserved, 1 Cancelled); record 1 stayed 12 / 6; test rows reserved 0 | PASS |
| TC-516 | Movement consistency | Record 19 had 2 movements summing +3; record 20 had 1 opening movement | PASS |
| TC-517 | Archive created record + baseline | Record 19 reduced to zero and archived; active totals returned to 18 records / 730 on hand / 10 reserved; archived test rows retained | PASS (re-executed) |

Result: 17 of 17 focused scenarios PASS after correcting two test assertions.

## 3. First-run findings (test harness, not application)

The first execution reported three FAIL rows. Root causes were in the test script:

1. TC-512 expected `AGR-MCH-003` in the low-stock list. Record 15 is actually
   `AGR-MCH-001`; the low-stock record checked was `AGR-IRR-002`. Filter itself
   was correct.
2. TC-513 checked a view response captured before the update, so the expected
   quantity 3 was stale. Fresh response showed 3.
3. TC-517 expected the created record to be archived, but the script had not
   archived it before comparing totals. The missing edit-to-zero and archive
   steps were executed in the recheck.

Re-execution: TC-512-R, TC-513-R, TC-517-A and TC-517-R all PASS.

## 4. Database state after testing

| Item | Value |
|---|---|
| Active inventory records | 18 |
| Active on hand | 730 |
| Active reserved | 10 |
| Archived fictional test rows | 2 (inventory ids 19 and 20) |
| Active stock reservations | 2 |
| Sales orders | 3 (1 Pending, 1 Reserved, 1 Cancelled) |
| Record 1 | on hand 12, reserved 6 |

Archived test rows are retained deliberately to demonstrate that archived records
remain stored and distinguishable. No seeded row was deleted or altered except
through the tested update and archive rules.

## 5. Not run

| Item | Reason |
|---|---|
| Browser execution of pair-duplicate feedback, edit availability preview, debounced search and archive confirmation dialog | No browser automation available |
| Browser console error capture and responsive screenshot evidence | No browser automation available |
| Concurrent create/update race beyond the row-lock code path | Single-request test only |
