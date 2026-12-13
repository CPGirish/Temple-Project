<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class FamilyMember
{
    public function __construct(private PDO $pdo) {}

    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, member_name, relationship, birth_star, gothra, rashi, created_at, updated_at
             FROM family_members
             WHERE user_id = :user_id
             ORDER BY id ASC'
        );
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function createForUser(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO family_members (user_id, member_name, relationship, birth_star, gothra, rashi)
             VALUES (:user_id, :member_name, :relationship, :birth_star, :gothra, :rashi)'
        );
        $stmt->execute([
            ':user_id'      => $userId,
            ':member_name'  => (string) $data['member_name'],
            ':relationship' => ($data['relationship'] ?? null) !== '' ? ($data['relationship'] ?? null) : null,
            ':birth_star'   => (string) $data['birth_star'],
            ':gothra'       => ($data['gothra'] ?? null) !== '' ? ($data['gothra'] ?? null) : null,
            ':rashi'        => ($data['rashi'] ?? null) !== '' ? ($data['rashi'] ?? null) : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function deleteForUser(int $memberId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM family_members WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            ':id'      => $memberId,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }
}