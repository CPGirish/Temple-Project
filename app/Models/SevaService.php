<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class SevaService
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function listActive(): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, service_code, service_name, description, category, display_order
             FROM seva_services
             WHERE is_active = 1
             ORDER BY display_order ASC, id ASC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Retrieves only active services matching the provided integer IDs.
     *
     * @param int[] $ids
     */
    public function findActiveByIds(array $ids): array
    {
        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($cleanIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT id, service_code, service_name, description, category, display_order
             FROM seva_services
             WHERE is_active = 1 AND id IN ($placeholders)
             ORDER BY display_order ASC, id ASC"
        );
        $stmt->execute($cleanIds);
        return $stmt->fetchAll();
    }
}
