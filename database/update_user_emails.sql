-- =====================================================================
-- AgriSphere Connect
-- Manual email update for existing seeded accounts.
--
-- Run only when you have a real address for each account. Do not insert
-- invented or borrowed Gmail addresses. No statement below changes a
-- username, role, account status or password hash.
--
-- Use the administrator page instead when possible:
--   http://localhost/AgriSphere/public/admin/users.php  ->  Edit email
--
-- Command line:
--   C:\xampp\mysql\bin\mysql.exe -u root < database\update_user_emails.sql
-- =====================================================================

USE agrisphere_connect;

-- ---------------------------------------------------------------------
-- 1. Review the current accounts and addresses.
-- ---------------------------------------------------------------------
SELECT id, username, full_name, email, is_active
  FROM users
 ORDER BY id;

-- ---------------------------------------------------------------------
-- 2. Check a proposed address before saving it.
--    Replace the sample value with the real address.
--    An empty result means the address is free. A row means it is taken.
-- ---------------------------------------------------------------------
SELECT id, username
  FROM users
 WHERE email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com';

-- ---------------------------------------------------------------------
-- 3. Save one account at a time.
--    Replace the username and the address. The unique key on
--    users.email rejects a duplicate with error 1062 and changes nothing.
-- ---------------------------------------------------------------------
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'admin';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'sales1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'warehouse1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'procurement1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'hr1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'asset1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'service1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'quality1';
-- UPDATE users SET email = 'REPLACE_WITH_REAL_ADDRESS@gmail.com' WHERE username = 'manager1';

-- ---------------------------------------------------------------------
-- 4. Confirm that no placeholder address remains.
-- ---------------------------------------------------------------------
SELECT id, username, email
  FROM users
 WHERE email LIKE '%@agrisphere.local';

-- ---------------------------------------------------------------------
-- 5. Confirm every account still has the expected username, role and status.
-- ---------------------------------------------------------------------
SELECT u.id, u.username, r.name AS role_name, u.is_active, u.email
  FROM users u
  INNER JOIN roles r ON r.id = u.role_id
 ORDER BY u.id;
