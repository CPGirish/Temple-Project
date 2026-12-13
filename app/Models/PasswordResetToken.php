<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class PasswordResetToken
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $tokenHash, int $expiryMinutes): int
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (:user_id, :token_hash, :expires_at, :created_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':token_hash' => $tokenHash,
            ':expires_at' => gmdate('Y-m-d H:i:s', $now + ($expiryMinutes * 60)),
            ':created_at' => gmdate('Y-m-d H:i:s', $now),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findValidByHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, token_hash, expires_at, used_at, created_at
             FROM password_reset_tokens
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':token_hash' => $tokenHash,
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markUsedAndInvalidateOthers(int $tokenId, int $userId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'UPDATE password_reset_tokens
             SET used_at = :now
             WHERE user_id = :user_id
               AND (id = :id OR used_at IS NULL)'
        );
        $stmt->execute([
            ':now' => $now,
            ':user_id' => $userId,
            ':id' => $tokenId,
        ]);
    }
}
