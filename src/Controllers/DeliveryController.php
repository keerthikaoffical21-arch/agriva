<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Delivery;

class DeliveryController {
    public function toggleOnline(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['delivery_partner', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $partnerId = $user['delivery_profile']['id'] ?? (int)($_POST['partner_id'] ?? 0);
        $isOnline = !empty($_POST['is_online']);
        $lat = isset($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $lng = isset($_POST['longitude']) ? (float)$_POST['longitude'] : null;

        Delivery::setOnlineStatus($partnerId, $isOnline, $lat, $lng);

        if ($isOnline) {
            Response::success('You are now Online! Receiving delivery requests.', 'நீங்கள் இப்போது ஆன்லைனில் உள்ளீர்கள்! டெலிவரி கோரிக்கைகள் பெறப்படும்.', ['is_online' => true]);
        } else {
            Response::success('You are now Offline.', 'நீங்கள் இப்போது ஆஃப்லைனில் உள்ளீர்கள்.', ['is_online' => false]);
        }
    }

    public function activeTasks(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['delivery_partner', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $partnerId = $user['delivery_profile']['id'] ?? (int)($_GET['partner_id'] ?? 0);

        $tasks = Delivery::getActiveTasks($partnerId);
        Response::json(['success' => true, 'tasks' => $tasks]);
    }

    public function accept(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['delivery_partner', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $partnerId = $user['delivery_profile']['id'] ?? (int)($_POST['partner_id'] ?? 0);
        $deliveryId = (int)($_POST['delivery_id'] ?? 0);

        $res = Delivery::acceptDelivery($deliveryId, $partnerId);
        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message'], $res['message']);
        }
    }

    public function markPickedUp(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['delivery_partner', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $partnerId = $user['delivery_profile']['id'] ?? (int)($_POST['partner_id'] ?? 0);
        $deliveryId = (int)($_POST['delivery_id'] ?? 0);

        $res = Delivery::markPickedUp($deliveryId, $partnerId);
        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message'], $res['message']);
        }
    }

    public function complete(): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['delivery_partner', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $partnerId = $user['delivery_profile']['id'] ?? (int)($_POST['partner_id'] ?? 0);
        $deliveryId = (int)($_POST['delivery_id'] ?? 0);
        $otp = trim($_POST['otp'] ?? '');

        if (empty($otp)) {
            Response::error('Please enter the customer delivery handover OTP.', 'வாடிக்கையாளர் டெலிவரி OTP குறியீட்டை உள்ளிடவும்.');
        }

        $res = Delivery::completeDelivery($deliveryId, $partnerId, $otp);
        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message_en'], $res['message_ta']);
        }
    }
}
