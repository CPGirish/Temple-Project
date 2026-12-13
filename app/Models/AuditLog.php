<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class AuditLog
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Records non-sensitive audit events (no passwords, OAuth tokens, reset tokens, or PII).
     */
    public function record(?int $userId, string $action, string $entityType, ?int $entityId = null): void
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, created_at)
                 VALUES (:user_id, :action, :entity_type, :entity_id, :created_at)'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => mb_substr($action, 0, 80, 'UTF-8'),
                ':entity_type' => mb_substr($entityType, 0, 60, 'UTF-8'),
                ':entity_id' => $entityId,
                ':created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Audit logging should not crash user flow if transient DB error occurs
        }
    }
}
