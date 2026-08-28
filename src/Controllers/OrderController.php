<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Models\Order;
use Exception;

class OrderController {
    public function checkout(): void {
        if (!Auth::isLoggedIn()) {
            Response::error('Please login to complete your order.', 'ஆர்டரை முடிக்க தயவுசெய்து உள்நுழையவும்.', [], 401);
        }

        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true) ?? $_POST;

        $user = Auth::user();
        $customerId = $user['customer_profile']['id'] ?? 0;

        if (!$customerId) {
            Response::error('Customer profile not found. Only customer accounts can place orders.', 'வாடிக்கையாளர் கணக்கு தேவை.');
        }

        $items = $data['items'] ?? [];
        if (empty($items)) {
            Response::error('Shopping cart is empty.', 'கூடை காலியாக உள்ளது.');
        }

        $fulfillmentType = $data['fulfillment_type'] ?? 'home_delivery'; // 'self_pickup' or 'home_delivery'
        $paymentMethod = $data['payment_method'] ?? ($fulfillmentType === 'self_pickup' ? 'direct_farmer_pickup' : 'online_card_upi');

        $deliveryData = [
            'address' => $data['address'] ?? ($user['customer_profile']['default_address'] ?? 'Coimbatore'),
            'city' => $data['city'] ?? ($user['customer_profile']['city'] ?? 'Coimbatore'),
            'pincode' => $data['pincode'] ?? ($user['customer_profile']['pincode'] ?? '641001'),
            'latitude' => (float)($data['latitude'] ?? ($user['customer_profile']['latitude'] ?? 11.0018)),
            'longitude' => (float)($data['longitude'] ?? ($user['customer_profile']['longitude'] ?? 76.9629)),
            'instructions' => $data['instructions'] ?? ''
        ];

        try {
            $result = Order::createOrder($customerId, $items, $fulfillmentType, $deliveryData, $paymentMethod);
            Response::success($result['message_en'], $result['message_ta'], [
                'order_id' => $result['order_id'],
                'order_number' => $result['order_number'],
                'total_amount' => $result['total_amount'],
                'redirect' => '/customer/orders'
            ]);
        } catch (Exception $e) {
            Response::error($e->getMessage(), $e->getMessage());
        }
    }

    public function detail(string $id): void {
        $order = Order::getById((int)$id);
        if (!$order) {
            Response::error('Order not found.', 'ஆர்டர் கிடைக்கவில்லை.', [], 404);
        }

        // Check permission if not admin/staff
        if (Auth::role() === 'customer') {
            $user = Auth::user();
            if ($order['customer_id'] != ($user['customer_profile']['id'] ?? 0)) {
                Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
            }
        }

        Response::json(['success' => true, 'order' => $order]);
    }

    public function updateFarmerStatus(string $id): void {
        if (!Auth::isLoggedIn() || !Auth::hasRole(['farmer', 'super_admin'])) {
            Response::error('Unauthorized.', 'அனுமதி இல்லை.', [], 403);
        }

        $user = Auth::user();
        $farmerId = $user['farmer_profile']['id'] ?? (int)($_POST['farmer_id'] ?? 0);
        $newStatus = $_POST['status'] ?? 'accepted';

        $res = Order::updateFarmerSubOrderStatus((int)$id, $farmerId, $newStatus);
        if ($res['success']) {
            Response::success($res['message_en'], $res['message_ta']);
        } else {
            Response::error($res['message'], $res['message']);
        }
    }
}
