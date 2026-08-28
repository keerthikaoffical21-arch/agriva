<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use PDO;

class Notification {
    public static function create(int $userId, string $type, string $titleEn, string $titleTa, string $messageEn, string $messageTa, ?string $link = null): int {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, type, title_en, title_ta, message_en, message_ta, action_link, is_read)
            VALUES (:uid, :type, :ten, :tta, :men, :mta, :link, 0)
        ");
        $stmt->execute([
            ':uid' => $userId,
            ':type' => $type,
            ':ten' => $titleEn,
            ':tta' => $titleTa,
            ':men' => $messageEn,
            ':mta' => $messageTa,
            ':link' => $link
        ]);

        return (int)$db->lastInsertId();
    }

    public static function getByUser(int $userId, int $limit = 15): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT * FROM notifications 
            WHERE user_id = :uid 
            ORDER BY id DESC 
            LIMIT :lim
        ");
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function getUnreadCount(int $userId): int {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function markAsRead(int $notificationId, int $userId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = :nid AND user_id = :uid");
        return $stmt->execute([':nid' => $notificationId, ':uid' => $userId]);
    }

    public static function markAllAsRead(int $userId): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid");
        return $stmt->execute([':uid' => $userId]);
    }
}
