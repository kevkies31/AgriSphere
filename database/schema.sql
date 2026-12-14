-- =====================================================================
-- AgriSphere Connect
-- Integrated Agricultural Supply, Inventory, and Equipment Service
-- Management System
--
-- Database schema
-- Target platform : MariaDB 10.4.32 (XAMPP) / MySQL 8 compatible syntax
-- Storage engine  : InnoDB (transactional, row locking)
-- Character set   : utf8mb4 / utf8mb4_unicode_ci
--
-- Scope: account and access control, inventory (WM), sales orders and
-- stock reservations (SD-WM integration). Prototype modules (MM, HCM,
-- EAM, CS, QM, branch transfers) use interface sample data and do not
-- write to these tables.
--
-- Import order: schema.sql, then seed.sql.
-- Never import seed.sql over records that must be kept.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS agrisphere_connect
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE agrisphere_connect;

SET NAMES utf8mb4;
SET time_zone = '+08:00';

-- ---------------------------------------------------------------------
-- 1. roles
-- Closed allowlist of the nine roles approved for the system.
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id           TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(50)      NOT NULL,
    description  VARCHAR(255)     NOT NULL DEFAULT '',
    created_at   TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. users
-- Accounts are created by an administrator only. No public registration.
-- password_hash stores a password_hash() digest; plaintext is never saved.
-- email supports the local forgot-password flow. NULL is allowed for
-- legacy rows, but every seeded account has a fictional address.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    username       VARCHAR(50)      NOT NULL,
    password_hash  VARCHAR(255)     NOT NULL,
    full_name      VARCHAR(100)     NOT NULL,
    email          VARCHAR(150)     DEFAULT NULL,
    role_id        TINYINT UNSIGNED NOT NULL,
    is_active      TINYINT(1)       NOT NULL DEFAULT 1,
    created_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY ix_users_role (role_id),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_users_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2a. password_resets
-- Local forgot-password tokens. Only a SHA-256 hash of the token is
-- stored. expires_at and used_at are UTC values so expiry checks do not
-- depend on the PHP or MariaDB session time zone.
-- ---------------------------------------------------------------------
CREATE TABLE password_resets (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    token_hash    CHAR(64)     NOT NULL,
    expires_at    DATETIME     NOT NULL,
    used_at       DATETIME     DEFAULT NULL,
    requested_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token (token_hash),
    KEY ix_password_resets_user (user_id, expires_at),
    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. categories
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(60)       NOT NULL,
    description  VARCHAR(255)      NOT NULL DEFAULT '',
    is_active    TINYINT(1)        NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    CONSTRAINT ck_categories_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. products
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id             SMALLINT UNSIGNED  NOT NULL AUTO_INCREMENT,
    sku            VARCHAR(30)        NOT NULL,
    name           VARCHAR(120)       NOT NULL,
    category_id    SMALLINT UNSIGNED  NOT NULL,
    unit           VARCHAR(20)        NOT NULL DEFAULT 'pc',
    reorder_level  INT UNSIGNED       NOT NULL DEFAULT 0,
    is_active      TINYINT(1)         NOT NULL DEFAULT 1,
    created_at     TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_sku (sku),
    KEY ix_products_category (category_id),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_products_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. locations
-- Four provincial branches and two central warehouses.
-- ---------------------------------------------------------------------
CREATE TABLE locations (
    id           SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code         VARCHAR(20)       NOT NULL,
    name         VARCHAR(100)      NOT NULL,
    type         ENUM('Branch', 'Central Warehouse') NOT NULL,
    address      VARCHAR(150)      NOT NULL DEFAULT '',
    is_active    TINYINT(1)        NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_locations_code (code),
    CONSTRAINT ck_locations_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. inventory
-- One row per product/location pair. Available = on_hand - reserved.
-- Invariants: on_hand >= 0, reserved >= 0, reserved <= on_hand.
-- Row locking (SELECT ... FOR UPDATE) is applied by the sales handler.
-- ---------------------------------------------------------------------
CREATE TABLE inventory (
    id           INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    product_id   SMALLINT UNSIGNED  NOT NULL,
    location_id  SMALLINT UNSIGNED  NOT NULL,
    on_hand      INT                NOT NULL DEFAULT 0,
    reserved     INT                NOT NULL DEFAULT 0,
    is_active    TINYINT(1)         NOT NULL DEFAULT 1,
    updated_at   TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inventory_product_location (product_id, location_id),
    KEY ix_inventory_location (location_id),
    KEY ix_inventory_active (is_active),
    CONSTRAINT fk_inventory_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_inventory_location
        FOREIGN KEY (location_id) REFERENCES locations (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_inventory_is_active CHECK (is_active IN (0, 1)),
    CONSTRAINT ck_inventory_on_hand CHECK (on_hand >= 0),
    CONSTRAINT ck_inventory_reserved CHECK (reserved >= 0),
    CONSTRAINT ck_inventory_reserved_not_above_on_hand CHECK (reserved <= on_hand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. customers
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name         VARCHAR(120)  NOT NULL,
    type         ENUM('Farmer', 'Cooperative', 'Commercial Farm', 'Retailer', 'Government')
                 NOT NULL DEFAULT 'Farmer',
    contact_no   VARCHAR(30)   NOT NULL DEFAULT '',
    email        VARCHAR(120)  NOT NULL DEFAULT '',
    address      VARCHAR(150)  NOT NULL DEFAULT '',
    is_active    TINYINT(1)    NOT NULL DEFAULT 1,
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_customers_name (name),
    CONSTRAINT ck_customers_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. sales_orders
-- Header record. Status meanings:
--   Pending   - saved, no stock reserved (insufficient available stock)
--   Reserved  - stock reserved atomically for every line
--   Cancelled - reservation released or never created
-- No dispatch, delivery or billing state is implemented.
-- ---------------------------------------------------------------------
CREATE TABLE sales_orders (
    id           INT UNSIGNED       NOT NULL AUTO_INCREMENT,
    order_no     VARCHAR(20)        NOT NULL,
    customer_id  INT UNSIGNED       NOT NULL,
    location_id  SMALLINT UNSIGNED  NOT NULL,
    status       ENUM('Pending', 'Reserved', 'Cancelled') NOT NULL DEFAULT 'Pending',
    notes        VARCHAR(255)       NOT NULL DEFAULT '',
    created_by   INT UNSIGNED       NOT NULL,
    created_at   TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_sales_orders_order_no (order_no),
    KEY ix_sales_orders_status_created (status, created_at),
    KEY ix_sales_orders_customer (customer_id),
    KEY ix_sales_orders_location (location_id),
    KEY ix_sales_orders_created_by (created_by),
    CONSTRAINT fk_sales_orders_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sales_orders_location
        FOREIGN KEY (location_id) REFERENCES locations (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_sales_orders_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 9. sales_order_items
-- One line per product/location in an order.
-- ---------------------------------------------------------------------
CREATE TABLE sales_order_items (
    id            INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    order_id      INT UNSIGNED      NOT NULL,
    inventory_id  INT UNSIGNED      NOT NULL,
    quantity      INT               NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_items_line (order_id, inventory_id),
    KEY ix_order_items_inventory (inventory_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES sales_orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_inventory
        FOREIGN KEY (inventory_id) REFERENCES inventory (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT ck_order_items_quantity CHECK (quantity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10. stock_reservations
-- Audit record of each stock hold. One reservation per order line.
-- Active rows must mirror inventory.reserved; Released rows are history.
-- ---------------------------------------------------------------------
CREATE TABLE stock_reservations (
    id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    order_item_id  INT UNSIGNED  NOT NULL,
    inventory_id   INT UNSIGNED  NOT NULL,
    quantity       INT           NOT NULL,
    status         ENUM('Active', 'Released') NOT NULL DEFAULT 'Active',
    released_at    DATETIME      NULL DEFAULT NULL,
    released_by    INT UNSIGNED  NULL DEFAULT NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_reservations_item (order_item_id),
    KEY ix_stock_reservations_inventory_status (inventory_id, status),
    KEY ix_stock_reservations_released_by (released_by),
    CONSTRAINT fk_stock_reservations_item
        FOREIGN KEY (order_item_id) REFERENCES sales_order_items (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_stock_reservations_inventory
        FOREIGN KEY (inventory_id) REFERENCES inventory (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_reservations_released_by
        FOREIGN KEY (released_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT ck_stock_reservations_quantity CHECK (quantity > 0),
    CONSTRAINT ck_stock_reservations_release_state CHECK (
        (status = 'Active'   AND released_at IS NULL)
        OR
        (status = 'Released' AND released_at IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11. stock_movements
-- Append-only audit trail for every stock or reservation change.
-- qty_change affects on_hand; reserved_change affects reserved.
-- ---------------------------------------------------------------------
CREATE TABLE stock_movements (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    inventory_id    INT UNSIGNED    NOT NULL,
    movement_type   ENUM('Reservation', 'Release', 'Adjustment', 'Receive') NOT NULL,
    qty_change      INT             NOT NULL DEFAULT 0,
    reserved_change INT             NOT NULL DEFAULT 0,
    reference_type  VARCHAR(30)     NULL DEFAULT NULL,
    reference_id    INT UNSIGNED    NULL DEFAULT NULL,
    notes           VARCHAR(255)    NOT NULL DEFAULT '',
    created_by      INT UNSIGNED    NOT NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_stock_movements_inventory_created (inventory_id, created_at),
    KEY ix_stock_movements_reference (reference_type, reference_id),
    KEY ix_stock_movements_created_by (created_by),
    CONSTRAINT fk_stock_movements_inventory
        FOREIGN KEY (inventory_id) REFERENCES inventory (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_movements_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12. v_inventory_availability
-- Read-only convenience view. available is derived, never stored.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_inventory_availability AS
SELECT
    i.id                        AS inventory_id,
    p.sku                       AS sku,
    p.name                      AS product_name,
    c.name                      AS category_name,
    l.code                      AS location_code,
    l.name                      AS location_name,
    l.type                      AS location_type,
    i.on_hand                   AS on_hand,
    i.reserved                  AS reserved,
    (i.on_hand - i.reserved)    AS available,
    p.reorder_level             AS reorder_level
FROM inventory i
INNER JOIN products p   ON p.id = i.product_id
INNER JOIN categories c ON c.id = p.category_id
INNER JOIN locations l  ON l.id = i.location_id
WHERE i.is_active = 1
  AND p.is_active = 1
  AND l.is_active = 1;
