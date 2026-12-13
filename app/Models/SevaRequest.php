<?php
declare(strict_types=1);

namespace App\Models;

use App\Helpers\Security;
use PDO;

final class SevaRequest
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Atomically creates a Seva request header and its line items in a single transaction.
     *
     * @param int[] $serviceIds
     * @return array{id: int, request_reference: string, status: string}
     */
    public function createWithItems(int $userId, array $serviceIds): array
    {
        $uniqueIds = array_values(array_unique(array_map('intval', $serviceIds)));
        if ($uniqueIds === []) {
            throw new \InvalidArgumentException('At least one valid service must be selected.');
        }

        $reference = $this->generateUniqueReference();
        $now = gmdate('Y-m-d H:i:s');

        $this->pdo->beginTransaction();
        try {
            $headerStmt = $this->pdo->prepare(
                'INSERT INTO seva_requests (request_reference, user_id, status, created_at, updated_at)
                 VALUES (:ref, :user_id, :status, :created_at, :updated_at)'
            );
            $headerStmt->execute([
                ':ref' => $reference,
                ':user_id' => $userId,
                ':status' => 'Pending',
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
            $requestId = (int) $this->pdo->lastInsertId();

            $itemStmt = $this->pdo->prepare(
                'INSERT INTO seva_request_items (seva_request_id, seva_service_id, created_at)
                 VALUES (:request_id, :service_id, :created_at)'
            );
            foreach ($uniqueIds as $serviceId) {
                $itemStmt->execute([
                    ':request_id' => $requestId,
                    ':service_id' => $serviceId,
                    ':created_at' => $now,
                ]);
            }

            $this->pdo->commit();

            return [
                'id' => $requestId,
                'request_reference' => $reference,
                'status' => 'Pending',
            ];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findByReferenceForUser(string $reference, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, request_reference, status, created_at
             FROM seva_requests
             WHERE request_reference = :ref AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([
            ':ref' => $reference,
            ':user_id' => $userId,
        ]);
        $header = $stmt->fetch();
        if (!$header) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare(
            'SELECT s.id, s.service_name, s.description, s.category
             FROM seva_request_items i
             INNER JOIN seva_services s ON s.id = i.seva_service_id
             WHERE i.seva_request_id = :request_id
             ORDER BY s.display_order ASC'
        );
        $itemsStmt->execute([':request_id' => $header['id']]);
        $header['items'] = $itemsStmt->fetchAll();

        return $header;
    }

    private function generateUniqueReference(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $ref = 'SKV-' . gmdate('Ymd') . '-' . strtoupper(substr(Security::randomToken(4), 0, 6));
            $check = $this->pdo->prepare('SELECT 1 FROM seva_requests WHERE request_reference = :ref LIMIT 1');
            $check->execute([':ref' => $ref]);
            if (!$check->fetchColumn()) {
                return $ref;
            }
        }
        return 'SKV-' . gmdate('YmdHis') . '-' . strtoupper(substr(Security::randomToken(3), 0, 4));
    }
}
