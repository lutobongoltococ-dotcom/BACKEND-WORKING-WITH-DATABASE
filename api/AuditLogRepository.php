<?php
/**
 * AuditLogRepository
 * Records all significant actions to the audit_logs table
 */

require_once __DIR__ . '/database.php';

class AuditLogRepository {

    /**
     * Log an action to the audit trail
     * @param int|null $userId     User performing the action
     * @param string   $action     Action name (e.g., 'approve_loan', 'create_loan')
     * @param string   $tableName  Affected table name
     * @param int|null $recordId   Affected record ID
     * @param array|null $oldValues Previous values (for updates)
     * @param array|null $newValues New values (for creates/updates)
     */
    public static function log($userId, $action, $tableName = null, $recordId = null, $oldValues = null, $newValues = null) {
        try {
            $db = Database::getConnection();

            $stmt = $db->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $userId,
                $action,
                $tableName,
                $recordId,
                $oldValues  ? json_encode($oldValues)  : null,
                $newValues  ? json_encode($newValues)  : null,
                $_SERVER['REMOTE_ADDR']     ?? null,
                $_SERVER['HTTP_USER_AGENT'] ?? null,
            ]);

            return $db->lastInsertId();
        } catch (PDOException $e) {
            // Audit logging should never break the main flow
            error_log("Audit log failed: " . $e->getMessage());
            return false;
        }
    }
}
