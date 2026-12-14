<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/functions.php';

/**
 * Unified In-Dashboard Notification Service for Super Admin & Partner Companies.
 */
final class NotificationService
{
    public static function notifyAdmin(
        string $type,
        string $title,
        string $message,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $linkUrl = null
    ): int {
        $pdo = db();
        $stmt = $pdo->prepare('
            INSERT INTO admin_notifications (type, title, message, entity_type, entity_id, link_url, is_read)
            VALUES (?, ?, ?, ?, ?, ?, 0)
        ');
        $stmt->execute([$type, $title, $message, $entityType, $entityId, $linkUrl]);
        $notifId = (int) $pdo->lastInsertId();

        self::logDelivery('dashboard', 'admin', null, $type, $entityId, 'delivered', $title);
        return $notifId;
    }

    public static function notifyCompany(
        int $companyId,
        string $type,
        string $title,
        string $message,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $linkUrl = null
    ): int {
        $pdo = db();
        $stmt = $pdo->prepare('
            INSERT INTO company_notifications (company_id, type, title, message, entity_type, entity_id, link_url, is_read)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0)
        ');
        $stmt->execute([$companyId, $type, $title, $message, $entityType, $entityId, $linkUrl]);
        $notifId = (int) $pdo->lastInsertId();

        self::logDelivery('dashboard', 'company', $companyId, $type, $entityId, 'delivered', $title);
        return $notifId;
    }

    public static function logDelivery(
        string $channel,
        string $recipientType,
        ?int $recipientId,
        string $notificationType,
        ?int $referenceId,
        string $status,
        ?string $detail = null
    ): void {
        try {
            db()->prepare('
                INSERT INTO notification_delivery_logs
                (channel, recipient_type, recipient_id, notification_type, reference_id, status, detail)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ')->execute([$channel, $recipientType, $recipientId, $notificationType, $referenceId, $status, $detail]);
        } catch (Throwable $e) {
            error_log('[NotificationService::logDelivery] ' . $e->getMessage());
        }
    }

    public static function getAdminFeed(int $limit = 15): array
    {
        $pdo = db();
        $unread = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();
        $stmt = $pdo->prepare('SELECT * FROM admin_notifications ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'unread_count'  => $unread,
            'latest_id'     => !empty($rows[0]['id']) ? (int) $rows[0]['id'] : 0,
            'notifications' => $rows,
        ];
    }

    public static function getCompanyFeed(int $companyId, int $limit = 15): array
    {
        $pdo = db();
        $unreadStmt = $pdo->prepare('SELECT COUNT(*) FROM company_notifications WHERE company_id = ? AND is_read = 0');
        $unreadStmt->execute([$companyId]);
        $unread = (int) $unreadStmt->fetchColumn();

        $stmt = $pdo->prepare('SELECT * FROM company_notifications WHERE company_id = ? ORDER BY id DESC LIMIT ?');
        $stmt->bindValue(1, $companyId, PDO::PARAM_INT);
        $stmt->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        return [
            'unread_count'  => $unread,
            'latest_id'     => !empty($rows[0]['id']) ? (int) $rows[0]['id'] : 0,
            'notifications' => $rows,
        ];
    }

    public static function markAdminRead(int $notifId): void
    {
        db()->prepare('UPDATE admin_notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = ?')
            ->execute([$notifId]);
    }

    public static function markAllAdminRead(): void
    {
        db()->query('UPDATE admin_notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE is_read = 0');
    }

    public static function markCompanyRead(int $notifId, int $companyId): void
    {
        db()->prepare('UPDATE company_notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE id = ? AND company_id = ?')
            ->execute([$notifId, $companyId]);
    }

    public static function markAllCompanyRead(int $companyId): void
    {
        db()->prepare('UPDATE company_notifications SET is_read = 1, read_at = COALESCE(read_at, NOW()) WHERE company_id = ? AND is_read = 0')
            ->execute([$companyId]);
    }
}

