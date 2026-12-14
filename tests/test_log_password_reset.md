# Test Log — Local forgot-password flow

Date executed: 2026-12-13
Environment: XAMPP, Apache, PHP 8.2.12, MariaDB 10.4.32
Database: `agrisphere_connect` with `database/migration_password_reset.sql` applied
Tooling: `php.exe` CLI with cURL, PDO checks against the live database

All accounts, email addresses and passwords used below are fictional.

## 1. HTTP and database acceptance checks

| ID | Scenario | Actual result | Status |
|---|---|---|---|
| FP-01 | Open sign-in page | HTTP 200, page rendered | PASS |
| FP-02 | Sign-in page shows Forgot password link | `forgot_password.php` link present | PASS |
| FP-03 | Open forgot-password page | HTTP 200, form rendered | PASS |
| FP-04 | Forgot-password form includes CSRF field | 64-character token present | PASS |
| FP-05 | Request with unknown email | Generic "If that email address belongs..." message | PASS |
| FP-06 | Unknown email response hides reset link | No `reset_password.php?token=` link | PASS |
| FP-07 | Unknown email creates no reset row | 0 rows | PASS |
| FP-08 | Submit malformed email | "Enter a valid email address" shown | PASS |
| FP-09 | Request with registered email | Local reset link displayed | PASS |
| FP-10 | Token format | 64 lowercase hexadecimal characters | PASS |
| FP-11 | Reset rows after one request | Exactly 1 row | PASS |
| FP-12 | Stored token value | SHA-256 hash matched; raw token absent | PASS |
| FP-13 | Open valid token | HTTP 200, new-password form shown | PASS |
| FP-14 | Reset form includes CSRF field | 64-character token present | PASS |
| FP-15 | Short password | "Password must be at least 8 characters" | PASS |
| FP-16 | Mismatched confirmation | "Password confirmation does not match" | PASS |
| FP-17 | Successful reset | HTTP 302 to `index.php` | PASS |
| FP-18 | Token after reset | `used_at` timestamp set | PASS |
| FP-19 | New password storage | `password_verify()` true against `password_hash()` value | PASS |
| FP-20 | Reuse consumed token | "already been used" message | PASS |
| FP-21 | Reused token form | Password form not rendered | PASS |
| FP-22 | Random invalid token | "invalid" message | PASS |
| FP-23 | Expired token | "has expired" message | PASS |
| FP-24 | Expired token form | Password form not rendered | PASS |
| FP-25 | Expired token POST | Password unchanged | PASS |
| FP-26 | Sign in with reset password | HTTP 302 to dashboard | PASS |
| FP-27 | Administrator sign-in for regression test | HTTP 302 | PASS |
| FP-28 | Create account with email | HTTP 302 to `admin/users.php` | PASS |
| FP-29 | Stored email on new account | `fp_test_user@agrisphere.local` | PASS |
| FP-30 | Account list email column | Email displayed | PASS |
| FP-31 | Create second account with duplicate email | "username or email address is already in use" | PASS |
| FP-32 | Second reset request | New link generated | PASS |
| FP-33 | Restore demonstration password | HTTP 302 | PASS |
| FP-34 | Original demonstration password sign-in | HTTP 302 to dashboard | PASS |
| FP-35 | Request for inactive account | Generic message | PASS |
| FP-36 | Inactive account reset link | Not displayed | PASS |
| FP-37 | POST with stale CSRF token | "Your session expired" | PASS |
| FP-38 | Stale-CSRF request token count | Unchanged | PASS |
| FP-39 | Newer request supersedes older link | Older token shows "invalid" | PASS |
| FP-40 | Newest link after supersede | Password form shown | PASS |
| FP-41 | Test users removed | 0 rows with `fp_test%` | PASS |
| FP-42 | Test reset tokens removed | 0 rows | PASS |

Summary: 42 of 42 PASS, 0 FAIL.

## 2. Production-style link hiding

`app.password_reset_display_link` was temporarily set to `false` in `config/config.local.php`, the request page was submitted with a registered email, and the setting was restored to `true`.

| Scenario | Actual result | Status |
|---|---|---|
| Generic response with display disabled | "If that email address belongs..." shown | PASS |
| Reset URL hidden with display disabled | No `reset_password.php?token=` link in response | PASS |
| Token still created server-side | 1 row in `password_resets` | PASS |

## 3. Database state after testing

- `users` columns include `email VARCHAR(150)` with unique index `uq_users_email`.
- `password_resets` exists with foreign key to `users`.
- `password_resets` row count after cleanup: 0.
- Administrator account email: `admin@agrisphere.local`.
- Administrator password restored to the documented demonstration value.
- Test accounts removed.

## 4. Scope note

This run covers the local forgot-password flow, the new email column, and regression checks for sign-in and administrator account creation. Existing Phase 3–8 test evidence was not re-run. No SMTP or external email service is used.
