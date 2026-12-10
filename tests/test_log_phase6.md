# Phase 6 Test Log — Sales Orders and Stock Reservation

Date executed: 2026-12-10
Environment: XAMPP, Apache 2.4.58, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect`
Tooling: `php -l`, `node --check`, PowerShell `Invoke-WebRequest`, `curl.exe`, MySQL CLI

Phase 3 authentication evidence (TC-101 to TC-116), Phase 4 navigation evidence
(TC-201 to TC-210) and Phase 5 inventory evidence (TC-501 to TC-517) remain valid
and were not re-executed. TC-621 re-checks only the two inventory protections that
Phase 6 stock reservations depend on.

## 1. Static checks

| Check | Result | Status |
|---|---|---|
| `php -l` on `includes/sales_support.php`, the four sales pages, `config/navigation.php`, `config/modules.php`, `public/dashboard.php` | 8 files checked, 0 failures | PASS |
| `node --check assets/js/app.js` | exit 0, no syntax errors | PASS |
| Authenticated sales list, create, view and dashboard pages | HTTP 200 with 0 PHP warnings, notices or fatal errors | PASS |
| Inventory list after Phase 6 changes | HTTP 200 with 0 PHP errors | PASS |

## 2. Focused functional tests

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| TC-601 | Order list and test inventory | HTTP 200. Search, status and location filters, summary counters and order rows rendered; `Partial functionality` badge shown; fictional test inventory #23 created for product 1 / location 1 with on hand 5, reserved 0 | PASS |
| TC-602 | Single-item order reserved | Order 22 saved as Reserved; inventory 2 reserved 0 to 2 with on hand unchanged at 40; 1 Active reservation of 2; 1 `Reservation` movement with reserved change +2; flash "created and Reserved" | PASS |
| TC-603 | Order view | HTTP 200. Customer, line, Active reservation, availability and stock movement sections rendered | PASS |
| TC-604 | Multi-item order reserved | Order 23 Reserved; inventory 3 reserved 1, inventory 4 reserved 2; 2 Active reservations totalling 3 units; 2 Reservation movements summing +3 | PASS |
| TC-605 | Insufficient stock becomes Pending | Order 24 saved as Pending; inventory 6 stayed 5 / 0 and inventory 9 stayed 55 / 0; 0 reservations; 0 movements; page carried "No stock was reserved" warning | PASS |
| TC-606 | Invalid quantities | `0`, `-1`, `2.5`, `abc` and empty each rejected with a validation message; order count unchanged at 15 | PASS |
| TC-607 | Duplicate inventory line | Two lines for inventory 2 rejected with "more than one line"; order count unchanged | PASS |
| TC-608 | Inactive inventory, invalid customer, invalid location, location mismatch | Archived inventory 19 rejected with "no longer active"; customer 999, location 999 and a location-6 order containing location-5 inventory each rejected; order count unchanged at 15 | PASS |
| TC-609 | Transaction rollback | Archived inventory line rejected with "no longer active"; a line for nonexistent inventory 999999 failed with the generic save error (foreign key); order count stayed 15 and item count stayed 22 | PASS |
| TC-610 | CSRF rejection on create | Invalid token showed "session expired"; order count unchanged | PASS |
| TC-611 | Unauthorized writes, authorized reads | POST create as Administrator and Warehouse returned 403; POST cancel as Administrator and Management returned 403; Administrator, Warehouse and Management list/view pages returned 200 without create or cancel controls; order 22 stayed Reserved | PASS |
| TC-612 | CSRF rejection on cancel | Invalid token showed "session expired"; order 23 stayed Reserved with 2 Active reservations | PASS |
| TC-613 | Cancel Reserved order | Order 22 became Cancelled; inventory 2 moved 40 / 2 to 40 / 0; reservation became Released with release timestamp and user; 1 Release movement with reserved change −2 | PASS |
| TC-614 | Duplicate cancellation | Second cancel showed "already cancelled"; still 1 Release movement; inventory 2 stayed 40 / 0 | PASS |
| TC-615 | Cancel Pending order | Order 24 became Cancelled; inventory 6 reserved stayed 0; "No stock was reserved" confirmation shown | PASS |
| TC-616 | Cancel multi-item Reserved order | Order 23 became Cancelled; inventory 3 and 4 returned to 120 / 0 and 90 / 0; both reservations Released; 2 Release movements summing −3 | PASS |
| TC-617 | Concurrent reservation requests | Two simultaneous identical order requests against 5 available units produced order 29 Reserved and order 30 Pending; no overselling; inventory reserved ended at 5 | PASS |
| TC-618 | Cancel concurrent orders | Both concurrent orders became Cancelled; inventory reserved returned to 0; 1 Release movement summing −5 | PASS |
| TC-619 | Dashboard consistency | Dashboard showed 17 orders (1 Pending, 1 Reserved, 15 Cancelled) and 18 / 730 / 10 inventory totals, identical to SQL | PASS |
| TC-620 | Persistence and unique order numbers | Cancelled order page still rendered after reload; the three test orders persisted; order count equalled distinct order-number count | PASS |
| TC-621 | Reservation-protection regression | Archiving inventory 1 still blocked by active reservations; editing it below reserved still blocked ("lower than the reserved quantity"); record stayed 12 / 6 / active | PASS |
| TC-622 | Cleanup and baseline return | Test inventory 23 reduced to zero and archived; active totals returned to 18 records / 730 on hand / 10 reserved; active reservations back to 2 | PASS |

Result: 22 of 22 focused scenarios PASS after two application defects discovered and
fixed in this phase (see Section 3) and three test-harness corrections (Section 4).

## 3. Defects found and fixed during Phase 6 testing

1. **Sales order create page warning.** The item dropdown read an `available` key the
   SQL query did not return, producing 108 PHP warnings and blank availability text.
   Fixed by reading availability from the normalised inventory map. After the fix the
   page returned HTTP 200 with 0 PHP errors.
2. **Cancellation always failed.** `public/modules/sales/cancel.php` reused the named
   placeholder `:quantity` twice in one native prepared statement, so every cancel
   raised `SQLSTATE[HY093]: Invalid parameter number` and rolled back. Fixed by adding
   the distinct `:guard_quantity` placeholder for the non-negative check. Order 4 then
   cancelled correctly and inventory 2 moved from 40 / 2 to 40 / 0.

Both defects were reproduced from server evidence, fixed, and re-tested through the
scenarios above.

## 4. Test-harness corrections (not application defects)

1. Two harness queries joined `stock_reservations` and `sales_order_items` without a
   table alias, so MariaDB rejected the ambiguous `quantity` column. Aliased to
   `r.quantity`; the application was unaffected.
2. TC-609 originally expected a "does not exist" message for inventory id 999999, but
   the foreign key on `sales_order_items.inventory_id` rejects that insert first and
   the page correctly shows the generic save error. The test now covers both the
   application guard path (archived inventory) and the foreign-key path, and asserts
   that header and item counts are unchanged.
3. Earlier aborted runs left archived inventory rows and cancelled orders. The test
   pair was moved to a product/location pair with no existing row (product 1 /
   location 1), because archived pairs cannot be recreated by design. Concurrent test
   orders now carry a run timestamp in their notes so reruns cannot match old rows.

## 5. Database state after testing

| Item | Value |
|---|---|
| Active inventory records | 18 |
| Active on hand | 730 |
| Active reserved | 10 |
| Archived fictional test rows | 5 (inventory ids 19, 20, 21, 22, 23) |
| Active stock reservations | 2 (the two seeded reservations) |
| Released stock reservations | 13 |
| Sales orders | 17 (1 Pending, 1 Reserved, 15 Cancelled) |
| Inventory rows with negative reserved | 0 |
| Active reservations attached to non-Reserved orders | 0 |

Archived test rows and cancelled test orders are retained deliberately as evidence.
No seeded row was deleted, and no physical on-hand quantity was reduced by any
reservation. Test orders 4 to 7, 11, 12, 15 to 17, 22 to 24, 29 and 30 are fictional
records created by these runs; orders 1 to 3 are the seeded case-study records.

## 6. Not run

| Item | Reason |
|---|---|
| Browser execution of product selection filtering, add/remove line buttons, live availability feedback, client-side validation blocking and the cancel confirmation dialog | No browser automation available; only server responses and the `node --check` syntax pass were verified |
| Browser console error capture and responsive screenshots of the order form | No browser automation available |
| Reservation behaviour under a real multi-connection MySQL load beyond the two-request concurrent test | Two simultaneous requests were exercised; broader load testing is out of phase scope |
