<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class RememberToken
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function create(int $userId, string $selector, string $validatorHash, int $days): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at, created_at)
             VALUES (:user_id, :selector, :validator_hash, :expires_at, :created_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':selector' => $selector,
            ':validator_hash' => $validatorHash,
            ':expires_at' => gmdate('Y-m-d H:i:s', $now + ($days * 86400)),
            ':created_at' => gmdate('Y-m-d H:i:s', $now),
        ]);
    }

    public function findValidBySelector(string $selector): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, selector, validator_hash, expires_at
             FROM remember_tokens
             WHERE selector = :selector
               AND expires_at > :now
             LIMIT 1'
        );
        $stmt->execute([
            ':selector' => $selector,
            ':now' => gmdate('Y-m-d H:i:s'),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function rotate(int $id, string $newValidatorHash, int $days): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'UPDATE remember_tokens
             SET validator_hash = :validator_hash,
                 expires_at = :expires_at,
                 last_used_at = :last_used_at
             WHERE id = :id'
        );
        $stmt->execute([
            ':validator_hash' => $newValidatorHash,
            ':expires_at' => gmdate('Y-m-d H:i:s', $now + ($days * 86400)),
            ':last_used_at' => gmdate('Y-m-d H:i:s', $now),
            ':id' => $id,
        ]);
    }

    public function deleteBySelector(string $selector): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE selector = :selector');
        $stmt->execute([':selector' => $selector]);
    }

    public function deleteAllForUser(int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM remember_tokens WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    }
}
