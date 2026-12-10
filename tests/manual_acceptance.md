# Manual Browser Acceptance Test Checklist

**Date:** ________________
**Tester:** ________________
**Browser:** ________________ (Chrome / Firefox / Safari / Edge)
**Screen Size:** ________________ (Desktop / Mobile / Tablet)

This checklist covers 14 manual browser tests that require real browser execution. All test results must be recorded with actual observations, not assumptions.

---

## Desktop Navigation and Layout (3 tests)

### MA-001: Sidebar Open/Close on Desktop (1920x1080)

**Precondition:** Signed in as `admin`
**Expected result:** Sidebar toggles open and closed; no layout shift; content adjusts responsively

**Steps:**
1. Open dashboard at `http://localhost/AgriSphere/public/dashboard.php`
2. Click hamburger menu icon (top-left)
3. Observe sidebar appears or hides
4. Click the same icon again
5. Observe sidebar returns to original state

**Evidence (screenshot filename):** `desktop_sidebar_toggle.png`

**Actual observation:**
- Sidebar toggle works? ✓ ✗ N/A
- Layout adjustment smooth (no flash)? ✓ ✗ N/A
- All nav items readable? ✓ ✗ N/A

**Notes:**

---

### MA-002: Mobile Viewport Sidebar (375x667)

**Precondition:** Resized browser to mobile width; signed in as `sales1`
**Expected result:** Sidebar collapses to icon view; tap icon opens side panel; tap backdrop closes

**Steps:**
1. Open DevTools (F12 / Cmd+Option+I)
2. Toggle device emulation (Ctrl+Shift+M / Cmd+Shift+M)
3. Set viewport to 375x667 (iPhone SE or similar)
4. Navigate to `http://localhost/AgriSphere/public/dashboard.php`
5. Tap hamburger icon
6. Observe: Sidebar slides in from left, overlay appears
7. Tap outside sidebar (on backdrop)
8. Observe: Sidebar closes

**Evidence (screenshot filename):** `mobile_sidebar_open.png`, `mobile_sidebar_closed.png`

**Actual observation:**
- Hamburger icon visible on mobile? ✓ ✗ N/A
- Sidebar opens on tap? ✓ ✗ N/A
- Backdrop click closes sidebar? ✓ ✗ N/A
- Touch target size adequate (>44px)? ✓ ✗ N/A

**Notes:**

---

### MA-003: Responsive Layout — Tablet (768x1024)

**Precondition:** Resized to tablet width; signed in as `warehouse1`
**Expected result:** Sidebar visible or toggles appropriately; content area adjusts; no horizontal scroll

**Steps:**
1. Set viewport to 768x1024 (iPad or similar)
2. Navigate to `http://localhost/AgriSphere/public/modules/inventory/index.php`
3. Scroll through the page vertically
4. Observe: No horizontal scrollbar; content fits viewport width
5. Click on a row (e.g., View button)
6. Observe: Detail page renders without horizontal scroll

**Evidence (screenshot filename):** `tablet_layout.png`, `tablet_detail_page.png`

**Actual observation:**
- Content fits viewport without horizontal scroll? ✓ ✗ N/A
- Text readable (font size adequate)? ✓ ✗ N/A
- Buttons and links tap-friendly (>44px)? ✓ ✗ N/A

**Notes:**

---

## Form Submission and Real-Time Feedback (4 tests)

### MA-004: Inventory Create Form Submission

**Precondition:** Signed in as `warehouse1`; screen size 1920x1080
**Expected result:** Form submits, success message shown, new record appears in list

**Steps:**
1. Navigate to `http://localhost/AgriSphere/public/modules/inventory/create.php`
2. Select:
   - Product: `Hand Sprayer 5L`
   - Location: `BR-BCD (Bacolod Branch)`
   - On hand: `25`
3. Click **Create record**
4. Observe: Page redirects to inventory view page
5. Observe: Green success message: "Inventory record #XXX created"
6. Go back to inventory list
7. Search for `Hand Sprayer` and confirm new record appears

**Evidence (screenshot filename):** `create_success_message.png`, `new_inventory_in_list.png`

**Actual observation:**
- Form submits without errors? ✓ ✗ N/A
- Success message displayed? ✓ ✗ N/A
- Redirect to view page successful? ✓ ✗ N/A
- New record visible in list (after refresh if needed)? ✓ ✗ N/A

**Notes:**

---

### MA-005: Inventory Edit Form with Reserved Protection

**Precondition:** Signed in as `warehouse1`; view inventory record #1 (Hand Tractor 8HP, 12 on hand, 6 reserved)
**Expected result:** Form accepts on-hand change down to reserved value but rejects below

**Steps:**
1. Navigate to inventory record #1 view page
2. Click **Edit**
3. Try to change on-hand to `5` (below reserved 6)
4. Click **Save**
5. Observe: Error message: "On-hand quantity cannot be lower than the reserved quantity (6)"
6. Form remains on edit page; value unchanged
7. Change on-hand to `8` (above reserved)
8. Click **Save**
9. Observe: Success message, record updates to 8 / 6 / 2 available

**Evidence (screenshot filename):** `reserved_protection_error.png`, `edit_success.png`

**Actual observation:**
- Reserved protection error shown correctly? ✓ ✗ N/A
- Form remains on edit page after error? ✓ ✗ N/A
- Valid edit submission successful? ✓ ✗ N/A

**Notes:**

---

### MA-006: Sales Order Create — Real-Time Availability Feedback

**Precondition:** Signed in as `sales1`; opening sales order create page
**Expected result:** Selecting product shows available quantity; changing quantity triggers feedback

**Steps:**
1. Navigate to `http://localhost/AgriSphere/public/modules/sales/create.php`
2. Select:
   - Customer: `Riverside Farmers Association`
   - Fulfilment location: `WH-NORTH (Warehouse North)`
3. In first item row, click **Inventory item** dropdown
4. Select `Tractor Oil Filter @ WH-NORTH (available 60)`
5. Observe: Feedback shows "Select a product to see available stock" (before quantity entered)
6. Enter Quantity: `10`
7. Observe: Feedback updates to "10 of 60 available will be reserved"
8. Change Quantity to `70`
9. Observe: Feedback changes to yellow warning: "Only 60 available. The order will be saved as Pending without a reservation."

**Evidence (screenshot filename):** `availability_feedback_valid.png`, `availability_feedback_warning.png`

**Actual observation:**
- Feedback message updates on quantity change? ✓ ✗ N/A
- Warning shown for insufficient stock? ✓ ✗ N/A
- Text color changes (green/yellow) appropriately? ✓ ✗ N/A

**Notes:**

---

### MA-007: Sales Order Cancellation Dialog and Confirmation

**Precondition:** Signed in as `sales1`; view an existing Reserved order (e.g., SO-2026-0001)
**Expected result:** Cancel button shows confirmation dialog; cancellation is confirmed and executed

**Steps:**
1. Navigate to a Reserved order view page (e.g., `/sales/view.php?id=1`)
2. Scroll to top, click **Cancel order**
3. Observe: Modal dialog appears with:
   - Title: "Cancel [Order No]?"
   - Message: "Active reservations will be released"
   - **Cancel** button (grey, dismisses dialog)
   - **Confirm** button (red, executes cancellation)
4. Click **Cancel** button
5. Observe: Dialog closes, order status unchanged
6. Click **Cancel order** again
7. Click **Confirm**
8. Observe: Page reloads, success message shown, status changes to Cancelled

**Evidence (screenshot filename):** `cancel_confirmation_dialog.png`, `cancel_success_message.png`

**Actual observation:**
- Modal dialog appears on button click? ✓ ✗ N/A
- Cancel button dismisses dialog without side effects? ✓ ✗ N/A
- Confirm button executes cancellation? ✓ ✗ N/A

**Notes:**

---

## Prototype Interactivity (3 tests)

### MA-008: Procurement Prototype Filter Submit

**Precondition:** Signed in as `admin` or `procurement1`; open Procurement module
**Expected result:** Clicking Apply filter submits form and updates results without page reload

**Steps:**
1. Navigate to `http://localhost/AgriSphere/public/modules/procurement/index.php`
2. Observe: All 5 procurement requests shown (PR-2026-001 to PR-2026-005)
3. Click **Status** dropdown
4. Select `Pending Review`
5. Click **Apply filters**
6. Observe: Results update to show only 2 records (PR-2026-002, PR-2026-004)
7. Table rows change without full page reload (address bar may show query string)
8. Click **Reset**
9. Observe: All 5 records reappear

**Evidence (screenshot filename):** `procurement_filtered.png`, `procurement_reset.png`

**Actual observation:**
- Filter dropdown updates? ✓ ✗ N/A
- Apply button submits form? ✓ ✗ N/A
- Results update correctly? ✓ ✗ N/A
- Reset button clears filter? ✓ ✗ N/A

**Notes:**

---

### MA-009: Prototype Data — Consistency and Realism

**Precondition:** Signed in as `admin`; reviewing all six prototype modules sequentially
**Expected result:** All sample data is realistic, consistent, and contains no errors or blank cells

**Steps:**
1. Open each prototype module:
   - Procurement Management (MM)
   - HR and Technician Management (HCM)
   - Asset Maintenance (EAM)
   - Customer Service (CS)
   - Quality Inspection (QM)
   - Branch Transfer Monitoring
2. For each module, observe:
   - No blank cells in table rows
   - Dates are in YYYY-MM-DD format and appear realistic (all in Dec 2026 or reasonable past)
   - IDs follow naming patterns (PR-*, E-*, A-*, SR-*, QI-*, XFR-*)
   - Status badges display correctly with appropriate colors
   - No `undefined`, `null`, or error messages visible

**Evidence (screenshot filename):** `prototype_all_six_data.png` (composite or individual)

**Actual observation:**
- All rows have complete data (no blanks)? ✓ ✗ N/A
- Dates are realistic and formatted correctly? ✓ ✗ N/A
- ID patterns consistent? ✓ ✗ N/A
- Status badges render with correct colors? ✓ ✗ N/A
- No error messages or unusual text? ✓ ✗ N/A

**Notes:**

---

### MA-010: Inventory Search and Filter — Real Results

**Precondition:** Signed in as `warehouse1`; open Inventory module
**Expected result:** Search and filter dropdowns return accurate, filtered results

**Steps:**
1. Navigate to Inventory list
2. Click **Search** field, type `Oil`, press Enter
3. Observe: Results show only records with "Oil" in SKU or product name (expect 1–2 matches)
4. Click **Reset**
5. Click **Category** dropdown, select `Hand Tools`
6. Observe: Results filter by category (expect 2–3 matches)
7. Click **Reset**
8. Click **Status** dropdown, select `Low stock`
9. Observe: Results show records where available = on_hand - reserved is between 1 and reorder_level (expect 1 match)
10. Click **Reset**
11. Verify all 18 records are displayed again

**Evidence (screenshot filename):** `inventory_search_oil.png`, `inventory_filter_category.png`, `inventory_low_stock.png`

**Actual observation:**
- Search returns accurate matches? ✓ ✗ N/A
- Category filter returns correct records? ✓ ✗ N/A
- Low-stock filter correctly identifies records? ✓ ✗ N/A
- Reset restores full list? ✓ ✗ N/A

**Notes:**

---

## Authorization and Security (2 tests)

### MA-011: Unauthorized Role Access — HTTP 403

**Precondition:** Browser with no special tools or cookies from previous tests
**Expected result:** Invalid role returns HTTP 403 Access Denied without exposing stack trace

**Steps:**
1. Sign in as `quality1` / `AgriSphere#2026`
2. Navigate directly to Procurement module: `http://localhost/AgriSphere/public/modules/procurement/index.php`
3. Observe: HTTP 403 Access Denied page appears
4. Check page source (Ctrl+Shift+K / Cmd+Shift+K, Console tab):
   - No `Stack trace`, `Exception`, or file paths visible
   - Only user-friendly message: "You do not have permission to access this page"
5. Try another unauthorized page: `http://localhost/AgriSphere/public/admin/users.php` as `quality1`
6. Observe: Same 403 response with no debug information

**Evidence (screenshot filename):** `http_403_access_denied.png`

**Actual observation:**
- HTTP 403 page renders for unauthorized role? ✓ ✗ N/A
- Stack trace or file paths NOT visible? ✓ ✗ N/A
- Error message is user-friendly? ✓ ✗ N/A

**Notes:**

---

### MA-012: Browser Console Errors — None Expected

**Precondition:** Signed in as `admin`; DevTools console open
**Expected result:** No `console.error`, `console.warn` messages on any page

**Steps:**
1. Open DevTools (F12 / Cmd+Option+I)
2. Navigate to **Console** tab
3. Clear console (right-click, select Clear or type `console.clear()`)
4. Visit each major page:
   - Dashboard
   - Inventory list
   - Inventory create
   - Sales orders list
   - Procurement prototype
   - Quality prototype
5. After each navigation, review console for red (error) or yellow (warning) messages
6. Expected: No messages, or only browser-generated notices (not application errors)

**Evidence (screenshot filename):** `console_clean_dashboard.png`, `console_clean_sales.png`

**Actual observation:**
- Dashboard loads with no errors? ✓ ✗ N/A
- Inventory pages load with no errors? ✓ ✗ N/A
- Sales pages load with no errors? ✓ ✗ N/A
- Prototype pages load with no errors? ✓ ✗ N/A

**Notes:**

---

## Login/Logout and Session Management (2 tests)

### MA-013: Login Session Regeneration

**Precondition:** Fresh browser session; no prior cookies
**Expected result:** Successful login regenerates session ID; cookies are set securely

**Steps:**
1. Open browser DevTools, **Network** tab
2. Navigate to `http://localhost/AgriSphere/public/index.php`
3. Clear all existing cookies: DevTools Storage → Cookies → localhost/AgriSphere/public → Delete all
4. Reload page
5. Enter credentials: `sales1` / `AgriSphere#2026`
6. Click **Sign in**
7. Observe: 302 redirect to dashboard
8. In DevTools Network tab, right-click on the POST to index.php
9. Click **Response Headers**, find `Set-Cookie`
10. Observe: Session cookie includes `HttpOnly`, `SameSite=Lax` (or similar)
11. Navigate to dashboard
12. Verify logged-in state persists and "Sales" role controls visible

**Evidence (screenshot filename):** `login_response_headers.png`, `dashboard_after_login.png`

**Actual observation:**
- Login submission successful (302 redirect)? ✓ ✗ N/A
- Session cookie set with security flags? ✓ ✗ N/A
- Dashboard accessible after login? ✓ ✗ N/A

**Notes:**

---

### MA-014: Logout and Session Clearance

**Precondition:** Signed in as any user; on dashboard
**Expected result:** Logout destroys session and clears cookie; subsequent dashboard access redirects to sign-in

**Steps:**
1. Click **Logout** (top-right menu)
2. Observe: Redirect to sign-in page with "You have been signed out" message
3. Check DevTools Network tab for logout response:
   - Should show 302 redirect or 200 with sign-out confirmation
   - `Set-Cookie` should include `Max-Age=0` or `expires=...Thu, 01 Jan 1970...`
4. Close DevTools
5. Try to access dashboard directly: `http://localhost/AgriSphere/public/dashboard.php`
6. Observe: Redirect to sign-in page (session destroyed)
7. Verify sign-in form is accessible

**Evidence (screenshot filename):** `logout_confirmation.png`, `dashboard_redirects_to_signin.png`

**Actual observation:**
- Logout displays confirmation message? ✓ ✗ N/A
- Session cookie cleared (Max-Age=0)? ✓ ✗ N/A
- Dashboard access redirects to sign-in? ✓ ✗ N/A

**Notes:**

---

## Summary and Sign-Off

**Total tests:** 14  
**Tests passed:** _____ / 14  
**Tests NOT RUN:** _____ (list reason)  

**Browser console errors found:** ✓ None / ✗ [specify count and severity]

**Security findings:**
- Stack traces or sensitive paths exposed? ✓ No / ✗ Yes [describe]
- Session cookies secure (HttpOnly, SameSite)? ✓ Yes / ✗ No
- Unauthorized access correctly denied (403)? ✓ Yes / ✗ No

**Usability observations:**
- Text and buttons readable and appropriately sized? ✓ Yes / ✗ [describe]
- Form feedback clear and actionable? ✓ Yes / ✗ [describe]
- Navigation intuitive? ✓ Yes / ✗ [describe]

**Overall assessment:** [Pass / Fail / Conditional]

**Tester signature:** ______________________ **Date:** ________________

---

## Notes for Tester

1. **Screenshot evidence:** Save all screenshots to a folder named `evidence/` with descriptive filenames matching the references above.
2. **Conditional passes:** If a feature fails but can be explained (e.g., "timeout due to network"), mark as conditional and note in the evidence folder.
3. **Deviations:** If a feature behaves differently than documented, record the actual behaviour in the Notes section.
4. **Unknown features:** If a feature cannot be tested (e.g., HTTPS not available), mark NOT RUN and explain.
5. **Performance:** Note any page load times >3 seconds or unusual delays.
6. **Data state:** Report any unexpected database changes or test data persistence.

This checklist is designed for a single tester to execute manually in one session. Total expected duration: 30–45 minutes.
