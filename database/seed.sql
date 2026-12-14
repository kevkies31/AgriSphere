-- =====================================================================
-- AgriSphere Connect
-- Fictional demonstration data for local academic use only.
--
-- Import after schema.sql into database agrisphere_connect.
--
-- WARNING
--   * Every record below is fictional. No real company, customer,
--     supplier or employee data is included.
--   * Demonstration credentials exist for local development only and
--     must never be reused in a deployed system.
--   * Import once into an empty schema. Re-importing causes duplicate
--     key errors instead of overwriting records.
--
-- Demonstration accounts: nine fictional users, one per approved role.
-- Only the password_hash column is stored. Plaintext is never saved.
-- The shared local demonstration password is documented in README.md and
-- must not be reused outside this development machine.
-- =====================================================================

USE agrisphere_connect;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Roles (nine approved roles)
-- ---------------------------------------------------------------------
INSERT INTO roles (id, name, description) VALUES
(1, 'Administrator', 'Creates accounts, assigns roles, reads all modules'),
(2, 'Sales', 'Creates and cancels sales orders, reads inventory'),
(3, 'Warehouse', 'Maintains inventory records and confirms stock'),
(4, 'Procurement', 'Reviews purchase requests and supplier commitments (prototype)'),
(5, 'HR / Branch Manager', 'Reviews employee records and technician assignments (prototype)'),
(6, 'Asset Personnel', 'Reviews company asset maintenance schedules (prototype)'),
(7, 'Customer Service / Technician', 'Reviews repair tickets and warranty checks (prototype)'),
(8, 'Quality Inspector', 'Reviews inspection and batch expiry records (prototype)'),
(9, 'Management', 'Reads live inventory and order indicators');

-- ---------------------------------------------------------------------
-- Users
-- Bcrypt cost 12 digests generated with password_hash().
-- ---------------------------------------------------------------------
INSERT INTO users (id, username, password_hash, full_name, email, role_id) VALUES
(1, 'admin',        '$2y$12$YK.Oa/Cm9W.2fPLNQakelevRyuANlKMH1IVYlLDKd2PjccOmjEtla', 'Ana Villanueva',  'admin@agrisphere.local',        1),
(2, 'sales1',       '$2y$12$iPHmFOiJ1X43EUoYgd.Vcekst0EnVZIWFcTJiCVnNfcsSizhF8E86', 'Marco Salazar',   'sales1@agrisphere.local',       2),
(3, 'warehouse1',   '$2y$12$lQJEnfs5v40b40/bixxclexiL83gTefkUOft3jyafybXwstcVXYqS', 'Rosa Magbanua',   'warehouse1@agrisphere.local',   3),
(4, 'procurement1', '$2y$12$kHesNYP.W92TBmaJyujcEeBNgXhkvrneoLALOwpQc1T0ygghLa9Oq', 'Nilo Bacalso',    'procurement1@agrisphere.local', 4),
(5, 'hr1',          '$2y$12$qZ7x7rDUCXu68GrFe0LK1OOx5y6Hm1o.NefVZ129mg4/X4gzLUTk2', 'Grace Mendoza',   'hr1@agrisphere.local',          5),
(6, 'asset1',       '$2y$12$IOP40UOwkKSzS1d0D3Dwl.nqvKIn7Y/Rkfk8xgpgufReuoQMaTzfC', 'Ernesto Padilla', 'asset1@agrisphere.local',       6),
(7, 'service1',     '$2y$12$XlG1oGpryeDGtVwqiZFar.vDOT.mM36ra4sRj0uBSWr4KPeiHMnha', 'Liza Cordero',    'service1@agrisphere.local',     7),
(8, 'quality1',     '$2y$12$MbNPeTWuZ4Nvlfej6bNCKOfnVGBF7qE42Q1qqLXZnZ7mDPTAZS1ju', 'Ferdinand Ochoa', 'quality1@agrisphere.local',     8),
(9, 'manager1',     '$2y$12$0gSBRLJLG1mHmiMK7WGvhes0rQ8CA9PkECPsgtl16chLUtxBMS4Uu', 'Teresita Gomez',  'manager1@agrisphere.local',     9);

-- ---------------------------------------------------------------------
-- Categories
-- ---------------------------------------------------------------------
INSERT INTO categories (id, name, description) VALUES
(1, 'Machinery',              'Tractors, threshers and powered equipment'),
(2, 'Irrigation Systems',     'Sprinkler, drip and pump irrigation sets'),
(3, 'Fertilizers',            'Bagged soil amendments and nutrient blends'),
(4, 'Seeds',                  'Certified hybrid and open-pollinated seed'),
(5, 'Protective Equipment',    'Personal protective gear for field work'),
(6, 'Hand Tools',             'Manual farm and maintenance tools'),
(7, 'Replacement Parts',      'Filters, belts and machinery spares'),
(8, 'Agricultural Chemicals', 'Herbicides, pesticides and disinfectants');

-- ---------------------------------------------------------------------
-- Products
-- ---------------------------------------------------------------------
INSERT INTO products (id, sku, name, category_id, unit, reorder_level) VALUES
(1,  'AGR-MCH-001', 'Hand Tractor 8HP',              1, 'unit',   3),
(2,  'AGR-MCH-002', 'Rice Thresher Portable',        1, 'unit',   2),
(3,  'AGR-MCH-003', 'Water Pump 3 inch',             1, 'unit',   4),
(4,  'AGR-IRR-001', 'Sprinkler Set 20 m',            2, 'set',   10),
(5,  'AGR-IRR-002', 'Drip Irrigation Kit 100 m',     2, 'kit',    8),
(6,  'AGR-FRT-001', 'Urea Fertilizer 50 kg',         3, 'bag',   40),
(7,  'AGR-FRT-002', 'Complete Fertilizer 50 kg',     3, 'bag',   40),
(8,  'AGR-SED-001', 'Hybrid Rice Seed 20 kg',        4, 'bag',   30),
(9,  'AGR-SED-002', 'Corn Seed 10 kg',               4, 'bag',   25),
(10, 'AGR-PPE-001', 'Safety Gloves (pair)',          5, 'pair',  50),
(11, 'AGR-PPE-002', 'Insecticide Respirator',        5, 'unit',  15),
(12, 'AGR-TLS-001', 'Steel Bolo',                    6, 'unit',  20),
(13, 'AGR-PRT-001', 'Tractor Oil Filter',            7, 'unit',  12),
(14, 'AGR-CHM-001', 'Herbicide Concentrate 1 L',     8, 'bottle',25);

-- ---------------------------------------------------------------------
-- Locations: four branches and two central warehouses
-- ---------------------------------------------------------------------
INSERT INTO locations (id, code, name, type, address) VALUES
(1, 'BR-BCD', 'Bacolod Branch',           'Branch',            'Fictional address, Bacolod City'),
(2, 'BR-KBN', 'Kabankalan Branch',        'Branch',            'Fictional address, Kabankalan City'),
(3, 'BR-SCR', 'San Carlos Branch',        'Branch',            'Fictional address, San Carlos City'),
(4, 'BR-BGO', 'Bago Branch',              'Branch',            'Fictional address, Bago City'),
(5, 'WH-NORTH', 'Central Warehouse North','Central Warehouse', 'Fictional address, north service area'),
(6, 'WH-SOUTH', 'Central Warehouse South','Central Warehouse', 'Fictional address, south service area');

-- ---------------------------------------------------------------------
-- Customers
-- ---------------------------------------------------------------------
INSERT INTO customers (id, name, type, contact_no, email, address) VALUES
(1, 'Riverside Farmers Association', 'Farmer',          '0900-000-0001', 'riverside@example.test',  'Fictional address, Bago City'),
(2, 'Bacolod Farmers Cooperative',   'Cooperative',     '0900-000-0002', 'bacolod.coop@example.test','Fictional address, Bacolod City'),
(3, 'North Negros Commercial Farm',  'Commercial Farm', '0900-000-0003', 'northfarm@example.test',  'Fictional address, San Carlos City'),
(4, 'Bago Agri Retailers',           'Retailer',        '0900-000-0004', 'bagoretail@example.test', 'Fictional address, Bago City'),
(5, 'Municipal Agriculture Office',  'Government',      '0900-000-0005', 'mao@example.test',        'Fictional address, Kabankalan City');

-- ---------------------------------------------------------------------
-- Inventory
-- available = on_hand - reserved. Reserved values below are mirrored by
-- the Active rows in stock_reservations inserted further down.
-- ---------------------------------------------------------------------
INSERT INTO inventory (id, product_id, location_id, on_hand, reserved) VALUES
(1,  1,  5, 12,  6),   -- Hand Tractor 8HP at WH-NORTH, 6 reserved by SO-2026-0001
(2,  4,  5, 40,  0),
(3,  6,  5, 120, 0),
(4,  8,  5, 90,  0),
(5,  13, 5, 60,  4),   -- Tractor Oil Filter at WH-NORTH, 4 reserved by SO-2026-0001
(6,  2,  6, 5,   0),
(7,  5,  6, 30,  0),   -- released reservation from cancelled SO-2026-0003
(8,  7,  6, 80,  0),
(9,  9,  6, 55,  0),
(10, 10, 1, 100, 0),
(11, 11, 1, 18,  0),
(12, 12, 2, 40,  0),
(13, 3,  2, 9,   0),
(14, 14, 3, 22,  0),
(15, 1,  6, 3,   0),
(16, 4,  4, 15,  0),
(17, 6,  4, 25,  0),
(18, 5,  1, 6,   0);

-- ---------------------------------------------------------------------
-- Sales orders
-- SO-2026-0001 : Reserved  (stock held)
-- SO-2026-0002 : Pending   (requested 20, only 6 available)
-- SO-2026-0003 : Cancelled (reservation released)
-- ---------------------------------------------------------------------
INSERT INTO sales_orders (id, order_no, customer_id, location_id, status, notes, created_by, created_at) VALUES
(1, 'SO-2026-0001', 2, 5, 'Reserved',  'Window 1 requirement, fictional',          2, '2026-12-01 08:15:00'),
(2, 'SO-2026-0002', 1, 5, 'Pending',   'Stock insufficient at encoding, fictional', 2, '2026-12-02 09:40:00'),
(3, 'SO-2026-0003', 3, 6, 'Cancelled', 'Cancelled by customer, fictional',          2, '2026-12-03 10:05:00');

-- ---------------------------------------------------------------------
-- Sales order items
-- ---------------------------------------------------------------------
INSERT INTO sales_order_items (id, order_id, inventory_id, quantity) VALUES
(1, 1, 1, 6),
(2, 1, 5, 4),
(3, 2, 1, 20),
(4, 3, 7, 3);

-- ---------------------------------------------------------------------
-- Stock reservations
-- Active rows total 6 + 4 = 10, matching inventory rows 1 and 5.
-- Released row belongs to the cancelled order and does not count.
-- ---------------------------------------------------------------------
INSERT INTO stock_reservations (id, order_item_id, inventory_id, quantity, status, released_at, released_by) VALUES
(1, 1, 1, 6, 'Active',   NULL,                   NULL),
(2, 2, 5, 4, 'Active',   NULL,                   NULL),
(3, 4, 7, 3, 'Released', '2026-12-03 11:00:00',  1);

-- ---------------------------------------------------------------------
-- Stock movements (audit trail)
-- ---------------------------------------------------------------------
INSERT INTO stock_movements (id, inventory_id, movement_type, qty_change, reserved_change, reference_type, reference_id, notes, created_by, created_at) VALUES
(1, 1, 'Reservation', 0,  6, 'sales_order', 1, 'Reserved for SO-2026-0001',        2, '2026-12-01 08:15:00'),
(2, 5, 'Reservation', 0,  4, 'sales_order', 1, 'Reserved for SO-2026-0001',        2, '2026-12-01 08:15:00'),
(3, 7, 'Release',     0, -3, 'sales_order', 3, 'Released on cancellation of SO-2026-0003', 1, '2026-12-03 11:00:00');
