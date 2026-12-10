# AgriSphere Connect — Demonstration Guide

## Overview

This guide walks through the core features of AgriSphere Connect, a partially functional enterprise information system for agricultural equipment supply. The demonstration uses fictional data and verification accounts. Expected duration: 15–20 minutes.

## Prerequisites

- XAMPP running (Apache and MySQL)
- Application accessible at `http://localhost/AgriSphere/public/`
- Database initialized with schema and seed data
- Demonstration accounts active (see README.md)

---

## Demonstration Sequence

### 1. Administrative Account Creation (3 minutes)

**Objective:** Show role-based access control and account management.

**Steps:**
1. Open `http://localhost/AgriSphere/public/`
2. Sign in with `admin` / `AgriSphere#2026`
3. Click **Users & Roles** in sidebar
4. Click **Create account**
5. Enter:
   - Username: `demo_user`
   - Full name: `Demo User`
   - Role: `Sales`
   - Password: `Demo@2026` (or any 8+ char with letter and digit)
   - Confirm password: `Demo@2026`
6. Click **Create account**
7. Observe: Account created message, row appears in table with `is_active = 1`
8. Navigate back to **Dashboard**

**Evidence of:** F-001 authentication, account creation, RBAC role assignment.

---

### 2. Login and Role-Based Dashboard (2 minutes)

**Objective:** Show dashboard filtering and navigation based on user role.

**Steps:**
1. Sign out (top-right logout button)
2. Sign in with `sales1` / `AgriSphere#2026`
3. Observe **Dashboard:**
   - **Live data section** shows: Inventory records (18), On hand (730), Reserved (10), Orders (17)
   - **Baseline comparison** shows fictional case-study figures (780 on-hand, 96 reserved) with disclaimer "not live system data"
   - **Sidebar** shows only Sales-accessible modules: Dashboard, Sales Orders, Inventory, Procurement (read-only)

**Evidence of:** F-002 live statistics, baseline separation, F-003 role-based sidebar filtering.

---

### 3. Inventory Management — CRUD and Search (4 minutes)

**Objective:** Demonstrate create, read, update, archive, and search/filter. Use `warehouse1` for all CRUD operations.

**Steps:**
1. Sign out, then sign in with `warehouse1` / `AgriSphere#2026`
2. Click **Inventory** in sidebar
3. Observe list: 18 active records, columns show On hand, Reserved, Available, Status
4. Click **Search** field, enter `Thresher`, press Enter → Results filter to show Rice Thresher Portable (1 match)
5. Click **Reset** to clear search
6. Click **Category** dropdown, select any category → Results filter
7. Click **Reset**
8. Click **View** on any record (e.g., "Hand Tractor 8HP" at location WH-NORTH)
   - Observe: Product details, SKU, location, on-hand, reserved, available, movement history
9. Go back, click **Create**
10. Select:
    - Product: `Corn Seed 10 kg` (product 9)
    - Location: `Kabankalan Branch` (location 2, currently has no product 9 inventory)
    - On hand: `15`
11. Click **Create record**
    - Observe: New record appears in list; movement recorded as "Receive +15"
12. View the new record; note movement history entry
13. Edit the record: Change on-hand to `10`
    - Observe: Movement recorded as "Adjustment -5"
14. Try to archive the record: First reduce on-hand to `0`, then archive
    - Observe: Archive button appears, click it; record marked inactive but retained

**Evidence of:** FR-005 CRUD with correct location, FR-005 search/filters, FR-005 audit trail, reserved protection.

---

### 4. Sales Order — Successful Reservation (3 minutes)

**Objective:** Show stock verification and reservation creation. Use `sales1` for order creation.

**Steps:**
1. Sign out, sign in with `sales1` / `AgriSphere#2026`
2. Click **Sales Orders** in sidebar
3. Observe: List shows 17 orders (1 Pending, 1 Reserved, 15 Cancelled from testing)
4. Click **Create sales order**
5. Select:
   - Customer: `Bacolod Farmers Cooperative` (customer 2)
   - Fulfilment location: `Central Warehouse South` (location 6, has active inventory)
6. Add order items (all items must belong to location 6):
   - Item 1: Select `Complete Fertilizer 50 kg @ WH-SOUTH` (inventory 7, 30 available), Quantity: `10`
   - Observe: "10 of 30 available will be reserved"
   - Item 2: Click **Add item line**, select `Corn Seed 10 kg @ WH-SOUTH` (inventory 8, 80 available), Quantity: `15`
   - Observe: "15 of 80 available will be reserved"
7. Click **Create order**
8. Observe:
   - Success message: "Order SO-2026-00XX created and Reserved. 25 unit(s) held."
   - Redirects to order view
   - Status badge shows **Reserved**
   - Two reservation rows with "Active" status
   - Inventory totals updated

**Evidence of:** FR-010 order creation with verified location pairs, FR-011 multi-item reservation, FR-011 real-time availability feedback.

---

### 5. Sales Order — Insufficient Stock (2 minutes)

**Objective:** Show Pending order creation when stock is insufficient.

**Steps:**
1. Click **Create sales order**
2. Select:
   - Customer: `North Negros Commercial Farm` (customer 3)
   - Fulfilment location: `Central Warehouse South` (location 6)
3. Add order item (must belong to location 6):
   - Product: `Sprinkler Set 20 m @ WH-SOUTH` (inventory 7, 30 available)
   - Quantity: `50` (greater than 30 available)
4. Click **Create order**
5. Observe:
   - Warning message: "Order SO-2026-00YY saved as Pending. No stock was reserved. Shortages: Inventory #7: requested 50, available 30."
   - Status badge shows **Pending**
   - No reservation rows created

**Evidence of:** FR-010 insufficient-stock handling, FR-011 Pending status, explicit warning message.

---

### 6. Order Cancellation and Reservation Release (2 minutes)

**Objective:** Show cancellation, reservation release, and stock consistency.

**Steps:**
1. Go back to **Sales Orders** list
2. Click **View** on the Reserved order created in Step 4
3. Observe: 2 Active reservations listed
4. Click **Cancel order** button
5. Confirm cancellation dialog
6. Observe:
   - Status changes to **Cancelled**
   - Reservation rows now show **Released** status
   - Movement records show "Release" entries
   - Success message shows "Released 25 unit(s) across 2 reservation(s)"
7. Go to **Inventory** list
   - Verify that inventory records for the cancelled order show Reserved decreased

**Evidence of:** FR-012 cancellation, FR-012 one-time release, stock consistency.

---

### 7. Interactive Prototype Modules (4 minutes)

**Objective:** Demonstrate all six non-persistent prototype interfaces. Use `admin` for access to all prototype modules.

**Steps:**

#### 7a. Procurement Management (MM)
1. Click **Procurement** in sidebar
2. Observe:
   - 5 fictional purchase requests (PR-2026-001 through PR-2026-005)
   - Summary counters: Total, Pending Review, Approved, with supplier commitment dates
   - **Status** filter dropdown showing: All statuses, Pending Review, Approved, Cancelled
3. Click **Status** filter, select **Pending Review**
4. Click **Apply filters**
5. Observe: Results filter to show only Pending Review records; page reloads with query string
6. Click **Reset**

#### 7b. HR and Technician Management (HCM)
1. Click **Employees & Scheduling** in sidebar
2. Observe:
   - 5 fictional employees with qualifications (Electrical, Mechanical, etc.)
   - Leave status: Available or On leave dates
   - **Role** and **Availability** filter dropdowns
3. Click **Availability** filter, select **On leave**
4. Click **Apply filters**
5. Observe: Shows only employees currently on leave
6. Click **Reset**

#### 7c. Asset Maintenance (EAM)
1. Click **Asset Maintenance** in sidebar
2. Observe:
   - 5 company assets (tractors, forklift, service vehicle, etc.)
   - Maintenance dates with urgency status: "Overdue", "Due in N days", "Scheduled"
   - Summary: Overdue, Due soon, Scheduled counts
   - **Status** filter showing: All assets, Overdue, Due within 7 days, Scheduled
3. Click **Status** filter, select **Overdue**
4. Click **Apply filters**
5. Observe: Shows overdue assets
6. Click **Reset**

#### 7d. Customer Service (CS)
1. Click **Customer Service** in sidebar
2. Observe:
   - 4 service request tickets with warranty badges (Valid, Expired, Pending)
   - Technician assignment column
   - Issue descriptions
   - **Status** filter
3. Click **Status** filter, select **In Progress**
4. Click **Apply filters**
5. Observe: Results update with GET parameter; page reloads

#### 7e. Quality Management (QM)
1. Click **Quality Inspection** in sidebar
2. Observe:
   - 4 incoming product batches with Pass/Hold status
   - Expiration dates with "Expiring soon" indicator
   - Batch details and findings
   - **Status** filter showing: All batches, Passed, On hold
3. Click **Status** filter, select **On hold**
4. Click **Apply filters**
5. Observe: Shows held batches only

#### 7f. Branch Transfer Monitoring
1. Click **Branch Transfers** (under Inventory in sidebar)
2. Observe:
   - 4 interbranch stock transfers
   - Source/destination location codes
   - Confirmation status: Pending Confirmation or Confirmed
   - Summary counters
   - **Status** filter
3. Click **Status** filter, select **Pending Confirmation**
4. Click **Apply filters**
5. Observe: Results update; filters are GET-based with page reload

**Evidence of:** F-004a–f prototype interfaces, F-003 role-based access, F-004 labelling and workflow. All filters use GET parameters and page reloads; not AJAX.

---

### 8. Logout and Unauthorized Access (1 minute)

**Objective:** Show session protection and role enforcement.

**Steps:**
1. Click **Logout** (top-right)
2. Observe: "You have been signed out" confirmation, redirect to sign-in
3. Try to access `http://localhost/AgriSphere/public/dashboard.php` directly
4. Observe: Redirect to sign-in page (session required)
5. Sign in with `quality1` / `AgriSphere#2026`
6. Try to access `http://localhost/AgriSphere/public/modules/procurement/index.php`
7. Observe: HTTP 403 Access denied (Quality Inspector cannot access Procurement)

**Evidence of:** F-001 logout, F-001 session protection, F-003 role enforcement.

---

## Demonstration Data Summary

| Category | Count | Note |
|---|---|---|
| Active inventory records | 18 | Seeded data, unchanged from baseline |
| Active orders | 2 | 1 Pending (seeded), 1 Reserved (seeded) |
| Test/cancelled orders | 15 | Evidence of creation/cancellation testing |
| Active roles | 9 | From seed; includes 9 test accounts |
| Test accounts created | 3 | qa_tester (active), qa_test_* (inactive) |
| Prototype records per module | 4–5 each | In-memory, non-persistent sample data |

---

## Expected Outcomes Checklist

- [ ] Admin creates account successfully
- [ ] Sales role sees filtered dashboard and sidebar
- [ ] Inventory list, search, filters, create, view, edit, archive all work
- [ ] Multi-item sales order created and Reserved
- [ ] Insufficient-stock order created as Pending with warning
- [ ] Order cancellation releases reservations and shows success
- [ ] All six prototype modules render correctly
- [ ] Prototype filters and toolbars work
- [ ] Unauthorized role access returns 403
- [ ] Logout clears session

---

## Notes for Demonstrator

1. **Sample data integrity:** Archived test inventory and cancelled orders are retained as evidence; they do not affect live counts or demonstrations.
2. **Prototype limitations:** All six modules display "Interactive Prototype" badge and state that data is fictional and not stored. Clicking Submit or Save buttons on prototype forms may reload the page or show a confirmation, but no database changes occur.
3. **Performance:** The first access to a module page may take 1–2 seconds due to PDO connection overhead; subsequent requests are faster.
4. **Browser compatibility:** Demonstrated on Chrome/Firefox. Sidebar may appear narrower on mobile viewports.

---

## Support Contact

For questions during demonstration, refer to the README.md file in the project root for system requirements, setup instructions, and account credentials.
