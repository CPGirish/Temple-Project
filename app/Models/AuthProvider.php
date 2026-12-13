<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class AuthProvider
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByProviderSubject(string $provider, string $providerUserId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, provider, provider_user_id, created_at, updated_at
             FROM user_auth_providers
             WHERE provider = :provider AND provider_user_id = :subject
             LIMIT 1'
        );
        $stmt->execute([
            ':provider' => $provider,
            ':subject' => $providerUserId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByUserId(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, provider, provider_user_id, created_at
             FROM user_auth_providers
             WHERE user_id = :user_id'
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function linkProvider(int $userId, string $provider, string $providerUserId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare(
            'INSERT INTO user_auth_providers (user_id, provider, provider_user_id, created_at, updated_at)
             VALUES (:user_id, :provider, :subject, :created_at, :updated_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':provider' => $provider,
            ':subject' => $providerUserId,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
