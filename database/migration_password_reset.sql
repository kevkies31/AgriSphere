-- =====================================================================
-- AgriSphere Connect
-- Migration: local forgot-password support
--
-- Run this ONCE against an existing database that was created before the
-- forgot-password feature was added. A fresh install already receives
-- these objects from database/schema.sql.
--
-- Existing accounts receive a fictional local address built from their
-- username. Administrators can replace those addresses later.
--
-- Command line:
--   C:\xampp\mysql\bin\mysql.exe -u root < database\migration_password_reset.sql
-- =====================================================================

USE agrisphere_connect;

ALTER TABLE users
    ADD COLUMN email VARCHAR(150) DEFAULT NULL AFTER full_name,
    ADD UNIQUE KEY uq_users_email (email);

UPDATE users
   SET email = CONCAT(username, '@agrisphere.local')
 WHERE email IS NULL;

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
