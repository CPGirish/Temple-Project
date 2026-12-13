<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class UserSession
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $sessionHash, int $timeoutMinutes): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_sessions (user_id, session_identifier_hash, expires_at, created_at, last_activity_at)
             VALUES (:user_id, :hash, :expires_at, :created_at, :last_activity_at)
             ON DUPLICATE KEY UPDATE
                user_id = VALUES(user_id),
                expires_at = VALUES(expires_at),
                revoked_at = NULL,
                last_activity_at = VALUES(last_activity_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':hash' => $sessionHash,
            ':expires_at' => gmdate('Y-m-d H:i:s', $now + ($timeoutMinutes * 60)),
            ':created_at' => gmdate('Y-m-d H:i:s', $now),
            ':last_activity_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }

    public function findActive(int $userId, string $sessionHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, expires_at, last_activity_at
             FROM user_sessions
             WHERE user_id = :user_id
               AND session_identifier_hash = :hash
               AND revoked_at IS NULL
               AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':hash' => $sessionHash,
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function touch(int $id, int $timeoutMinutes): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'UPDATE user_sessions
             SET last_activity_at = :now,
                 expires_at = :expires_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s', $now),
            ':expires_at' => gmdate('Y-m-d H:i:s', $now + ($timeoutMinutes * 60)),
            ':id' => $id,
        ]);
    }

    public function revokeByHash(string $sessionHash): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_sessions SET revoked_at = :now WHERE session_identifier_hash = :hash AND revoked_at IS NULL'
        );
        $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s'),
            ':hash' => $sessionHash,
        ]);
    }

    public function revokeAllForUser(int $userId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_sessions SET revoked_at = :now WHERE user_id = :user_id AND revoked_at IS NULL'
        );
        $stmt->execute([
            ':now' => gmdate('Y-m-d H:i:s'),
            ':user_id' => $userId,
        ]);
    }
}
