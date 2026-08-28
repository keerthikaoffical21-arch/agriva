<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Notification;

class NotificationController {
    public function listApi(): void {
        if (!Auth::isLoggedIn()) {
            Response::json(['notifications' => [], 'unread_count' => 0]);
        }

        $userId = Auth::id();
        $notifications = Notification::getByUser($userId, 15);
        $unreadCount = Notification::getUnreadCount($userId);

        Response::json([
            'success' => true,
            'notifications' => $notifications,
            'unread_count' => $unreadCount
        ]);
    }

    public function markAsRead(string $id): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 401);
        }

        Notification::markAsRead((int)$id, Auth::id());
        Response::success('Notification marked as read', 'அறிவிப்பு வாசிக்கப்பட்டது');
    }

    public function markAllAsRead(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 401);
        }

        Notification::markAllAsRead(Auth::id());
        Response::success('All notifications marked as read', 'அனைத்து அறிவிப்புகளும் வாசிக்கப்பட்டன');
    }
}
