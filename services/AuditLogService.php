<?php
declare(strict_types=1);

final class AuditLogService
{
    public function __construct(private ?PDO $db = null)
    {
        $this->db ??= getDatabaseConnection();
    }

    public function record(?string $userId, string $action, string $entityType, string $entityId = '', array $metadata = []): void
    {
        if (!$this->db) return;
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO audit_logs(user_id,action,entity_type,entity_id,metadata_json,ip_address,user_agent)
                 VALUES(:user_id,:action,:entity_type,:entity_id,:metadata_json,:ip_address,:user_agent)'
            );
            $stmt->execute([
                'user_id' => $userId ?: null,
                'action' => substr($action, 0, 100),
                'entity_type' => substr($entityType, 0, 100),
                'entity_id' => substr($entityId, 0, 100),
                'metadata_json' => $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address' => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
                'user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            ]);
        } catch (Throwable $e) {
            error_log('Audit log failed: '.$e->getMessage());
        }
    }
}
