<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Security;
use PDO;

final class RateLimitMiddleware
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function identifierHash(string $key): string
    {
        return hash('sha256', Security::clientIp() . '|' . strtolower(trim($key)));
    }

    public function isRateLimited(string $attemptType, string $key, int $maxAttempts = 5, int $windowMinutes = 15): bool
    {
        $hash = $this->identifierHash($key);
        $since = gmdate('Y-m-d H:i:s', time() - ($windowMinutes * 60));

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) AS cnt
             FROM login_attempts
             WHERE identifier_hash = :hash
               AND attempt_type = :type
               AND successful = 0
               AND attempted_at >= :since'
        );
        $stmt->execute([
            ':hash' => $hash,
            ':type' => $attemptType,
            ':since' => $since,
        ]);

        $count = (int) ($stmt->fetchColumn() ?: 0);
        return $count >= $maxAttempts;
    }

    public function recordAttempt(string $attemptType, string $key, bool $successful): void
    {
        $hash = $this->identifierHash($key);
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (identifier_hash, attempt_type, attempted_at, successful)
             VALUES (:hash, :type, :attempted_at, :successful)'
        );
        $stmt->execute([
            ':hash' => $hash,
            ':type' => $attemptType,
            ':attempted_at' => gmdate('Y-m-d H:i:s'),
            ':successful' => $successful ? 1 : 0,
        ]);
    }

    public function clearFailures(string $attemptType, string $key): void
    {
        $hash = $this->identifierHash($key);
        $stmt = $this->pdo->prepare(
            'DELETE FROM login_attempts
             WHERE identifier_hash = :hash
               AND attempt_type = :type
               AND successful = 0'
        );
        $stmt->execute([
            ':hash' => $hash,
            ':type' => $attemptType,
        ]);
    }
}
