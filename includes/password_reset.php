<?php

/**
 * AgriSphere Connect - local password reset support.
 *
 * The requested token is generated with random_bytes(), returned once to
 * the caller, and stored only as a SHA-256 hash. Expiry and use timestamps
 * are UTC so the check does not depend on the PHP or MariaDB time zone.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Normalise a submitted address for comparison and storage.
 */
function password_reset_normalize_email(string $email): string
{
    return mb_strtolower(trim($email), 'UTF-8');
}

/**
 * Return an active account for a registered email address.
 *
 * @return array{id: int, username: string}|null
 */
function password_reset_find_user(string $email): ?array
{
    $email = password_reset_normalize_email($email);

    if ($email === '') {
        return null;
    }

    $statement = db()->prepare(
        'SELECT id, username
           FROM users
          WHERE email = :email
            AND is_active = 1
          LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $row = $statement->fetch();

    if ($row === false) {
        return null;
    }

    return ['id' => (int) $row['id'], 'username' => (string) $row['username']];
}

/**
 * Generate a new reset token for a user.
 *
 * All earlier tokens for the same user are removed, so only the latest
 * link can be used. Returns the raw token; only its hash is stored.
 */
function password_reset_create_token(int $userId): string
{
    $token     = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + (password_reset_ttl_minutes() * 60));

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $delete = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :user_id');
        $delete->execute(['user_id' => $userId]);

        $insert = $pdo->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );
        $insert->execute([
            'user_id'    => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }

    return $token;
}

/**
 * Look up a token by its hash and report its state.
 *
 * States: valid, expired, used, invalid.
 *
 * @return array{state: string, id: int, user_id: int, username: string}|null
 */
function password_reset_lookup(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT pr.id, pr.user_id, pr.used_at, pr.expires_at,
                (pr.expires_at <= UTC_TIMESTAMP()) AS is_expired,
                u.username, u.is_active
           FROM password_resets pr
           INNER JOIN users u ON u.id = pr.user_id
          WHERE pr.token_hash = :token_hash
          LIMIT 1'
    );
    $statement->execute(['token_hash' => hash('sha256', $token)]);
    $row = $statement->fetch();

    if ($row === false) {
        return null;
    }

    if ($row['used_at'] !== null) {
        $state = 'used';
    } elseif ((int) $row['is_expired'] === 1) {
        $state = 'expired';
    } elseif ((int) $row['is_active'] !== 1) {
        $state = 'invalid';
    } else {
        $state = 'valid';
    }

    return [
        'state'    => $state,
        'id'       => (int) $row['id'],
        'user_id'  => (int) $row['user_id'],
        'username' => (string) $row['username'],
    ];
}

/**
 * Set a new password and consume the token atomically.
 *
 * Returns false when the token is missing, expired, already used or the
 * account is no longer active. A row lock prevents two requests from
 * consuming the same token.
 */
function password_reset_apply(string $token, string $newPasswordHash): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            'SELECT pr.id, pr.user_id, pr.used_at,
                    (pr.expires_at <= UTC_TIMESTAMP()) AS is_expired,
                    u.is_active
               FROM password_resets pr
               INNER JOIN users u ON u.id = pr.user_id
              WHERE pr.token_hash = :token_hash
              LIMIT 1
              FOR UPDATE'
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();

        if (
            $row === false
            || $row['used_at'] !== null
            || (int) $row['is_expired'] === 1
            || (int) $row['is_active'] !== 1
        ) {
            $pdo->rollBack();

            return false;
        }

        $updateUser = $pdo->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :user_id'
        );
        $updateUser->execute([
            'password_hash' => $newPasswordHash,
            'user_id'       => (int) $row['user_id'],
        ]);

        $consume = $pdo->prepare(
            'UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE id = :id'
        );
        $consume->execute(['id' => (int) $row['id']]);

        // Any other outstanding link for this account also becomes invalid.
        $revoke = $pdo->prepare(
            'UPDATE password_resets
                SET used_at = UTC_TIMESTAMP()
              WHERE user_id = :user_id
                AND used_at IS NULL'
        );
        $revoke->execute(['user_id' => (int) $row['user_id']]);

        $pdo->commit();

        return true;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

/**
 * Configured token lifetime, clamped to the approved 15-30 minute range.
 */
function password_reset_ttl_minutes(): int
{
    $configured = (int) (app_config()['app']['password_reset_ttl_minutes'] ?? 30);

    return max(15, min(30, $configured));
}

/**
 * True when the development reset link may be shown.
 *
 * This setting must be false wherever reset tokens must stay private.
 */
function password_reset_display_link(): bool
{
    return (bool) (app_config()['app']['password_reset_display_link'] ?? false);
}
