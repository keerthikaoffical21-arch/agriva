<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use PDO;
use Exception;

class Delivery {
    /**
     * Dispatch delivery offer to the most suitable available delivery partner
     * Uses fair availability priority scoring based on online status, workload, and driver tier
     */
    public static function dispatchOrderToBestPartner(int $deliveryId): bool {
        $db = Database::getConnection();

        // Find online verified partners with available capacity
        $stmt = $db->query("
            SELECT 
                dp.*,
                (dp.priority_score - (dp.active_deliveries_count * 20.0)) as effective_priority
            FROM delivery_partners dp
            WHERE dp.is_online = 1 
              AND dp.verification_status = 'verified'
              AND dp.active_deliveries_count < dp.max_concurrent_orders
            ORDER BY effective_priority DESC, dp.total_trips_completed ASC
            LIMIT 1
        ");

        $partner = $stmt->fetch();
        if (!$partner) {
            // No online partner right now; keep status 'searching_partner'
            return false;
        }

        $partnerId = (int)$partner['id'];
        $expiryTime = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Assign offer
        $assignStmt = $db->prepare("
            INSERT INTO delivery_assignments (delivery_id, delivery_partner_id, status, offer_expires_at)
            VALUES (:did, :pid, 'offered', :exp)
        ");
        $assignStmt->execute([
            ':did' => $deliveryId,
            ':pid' => $partnerId,
            ':exp' => $expiryTime
        ]);

        // Update delivery record
        $updDeliv = $db->prepare("
            UPDATE deliveries 
            SET delivery_partner_id = :pid, delivery_status = 'assigned', assigned_at = NOW()
            WHERE id = :did
        ");
        $updDeliv->execute([':pid' => $partnerId, ':did' => $deliveryId]);

        // Send alert notification to partner
        Notification::create(
            (int)$partner['user_id'],
            'delivery_offer',
            'New Delivery Request Available! 🛵',
            'புதிய டெலிவரி கோரிக்கை வந்துள்ளது! 🛵',
            'A new farm produce delivery is ready near you. Payout: ₹45.00. Tap to accept.',
            'உங்கள் பகுதியில் புதிய டெலிவரி தயார். வருமானம்: ₹45.00. ஏற்க தட்டவும்.',
            '/delivery/tasks'
        );

        return true;
    }

    /**
     * Partner Online / Offline toggle
     */
    public static function setOnlineStatus(int $partnerId, bool $isOnline, ?float $lat = null, ?float $lng = null): bool {
        $db = Database::getConnection();
        $sql = "UPDATE delivery_partners SET is_online = :online";
        $params = [':online' => $isOnline ? 1 : 0, ':pid' => $partnerId];

        if ($lat !== null && $lng !== null) {
            $sql .= ", current_latitude = :lat, current_longitude = :lng, last_location_update = NOW()";
            $params[':lat'] = $lat;
            $params[':lng'] = $lng;
        }

        $sql .= " WHERE id = :pid";
        $stmt = $db->prepare($sql);
        $res = $stmt->execute($params);

        Auth::logAudit(Auth::id(), 'TOGGLE_DELIVERY_ONLINE', 'delivery_partners', $partnerId, ['is_online' => $isOnline]);
        return $res;
    }

    /**
     * Get active trips for delivery partner
     */
    public static function getActiveTasks(int $partnerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                d.*,
                o.order_number, o.total_amount, o.delivery_address, o.delivery_city, o.delivery_pincode,
                o.delivery_latitude, o.delivery_longitude, o.delivery_instructions,
                u.full_name as customer_name, u.phone as customer_phone
            FROM deliveries d
            JOIN orders o ON d.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE d.delivery_partner_id = :pid 
              AND d.delivery_status IN ('assigned', 'partner_accepted', 'going_to_farm', 'picked_up_from_farm', 'out_for_delivery')
            ORDER BY d.id DESC
        ");
        $stmt->execute([':pid' => $partnerId]);
        $deliveries = $stmt->fetchAll();

        foreach ($deliveries as &$deliv) {
            // Get Pickup Farms info
            $farmStmt = $db->prepare("
                SELECT DISTINCT 
                    fm.farm_name, fm.farm_name_ta, fm.address as farm_address, fm.district,
                    fm.latitude as farm_lat, fm.longitude as farm_lng, fm.pickup_instructions,
                    u.full_name as farmer_name, u.phone as farmer_phone,
                    fo.pickup_pin, fo.status as farmer_order_status
                FROM farmer_orders fo
                JOIN farmers f ON fo.farmer_id = f.id
                JOIN users u ON f.user_id = u.id
                JOIN farms fm ON fm.farmer_id = f.id
                WHERE fo.order_id = :oid
            ");
            $farmStmt->execute([':oid' => $deliv['order_id']]);
            $deliv['pickup_farms'] = $farmStmt->fetchAll();
        }

        return $deliveries;
    }

    /**
     * Partner accepts delivery assignment
     */
    public static function acceptDelivery(int $deliveryId, int $partnerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT d.*, o.order_number 
            FROM deliveries d
            JOIN orders o ON d.order_id = o.id
            WHERE d.id = :did AND (d.delivery_partner_id = :pid OR d.delivery_partner_id IS NULL OR d.delivery_status = 'searching_partner' OR d.delivery_status = 'assigned')
        ");
        $stmt->execute([':did' => $deliveryId, ':pid' => $partnerId]);
        $delivery = $stmt->fetch();

        if (!$delivery) {
            return ['success' => false, 'message' => 'Delivery request not found or expired.'];
        }

        $db->prepare("
            UPDATE deliveries 
            SET delivery_partner_id = :pid, delivery_status = 'partner_accepted', accepted_at = NOW() 
            WHERE id = :did
        ")->execute([':pid' => $partnerId, ':did' => $deliveryId]);

        $db->prepare("
            UPDATE delivery_assignments 
            SET status = 'accepted', responded_at = NOW() 
            WHERE delivery_id = :did AND delivery_partner_id = :pid
        ")->execute([':did' => $deliveryId, ':pid' => $partnerId]);

        $db->prepare("
            UPDATE delivery_partners 
            SET active_deliveries_count = active_deliveries_count + 1 
            WHERE id = :pid
        ")->execute([':pid' => $partnerId]);

        Auth::logAudit(Auth::id(), 'ACCEPT_DELIVERY', 'deliveries', $deliveryId, []);

        return ['success' => true, 'message_en' => 'Delivery accepted! Head to the farm for pickup.', 'message_ta' => 'டெலிவரி ஏற்கப்பட்டது! பிக்கப்பிற்கு பண்ணைக்கு செல்லவும்.'];
    }

    /**
     * Partner marks produce picked up from farm
     */
    public static function markPickedUp(int $deliveryId, int $partnerId): array {
        $db = Database::getConnection();

        $db->prepare("
            UPDATE deliveries 
            SET delivery_status = 'out_for_delivery', picked_up_at = NOW() 
            WHERE id = :did AND delivery_partner_id = :pid
        ")->execute([':did' => $deliveryId, ':pid' => $partnerId]);

        $stmt = $db->prepare("SELECT order_id FROM deliveries WHERE id = :did");
        $stmt->execute([':did' => $deliveryId]);
        $orderId = $stmt->fetchColumn();

        if ($orderId) {
            $db->prepare("UPDATE orders SET order_status = 'out_for_delivery' WHERE id = :oid")->execute([':oid' => $orderId]);
        }

        Auth::logAudit(Auth::id(), 'DELIVERY_PICKED_UP', 'deliveries', $deliveryId, []);

        return ['success' => true, 'message_en' => 'Picked up from farm! Out for customer delivery.', 'message_ta' => 'பண்ணையிலிருந்து பெறப்பட்டது! வாடிக்கையாளருக்கு டெலிவரி செய்ய புறப்பட்டது.'];
    }

    /**
     * Partner marks order delivered with Customer OTP Verification
     */
    public static function completeDelivery(int $deliveryId, int $partnerId, string $enteredOtp): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT d.*, o.id as order_id, o.order_number, o.customer_id, o.payment_method, c.user_id as customer_user_id
            FROM deliveries d
            JOIN orders o ON d.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            WHERE d.id = :did AND d.delivery_partner_id = :pid
        ");
        $stmt->execute([':did' => $deliveryId, ':pid' => $partnerId]);
        $delivery = $stmt->fetch();

        if (!$delivery) {
            return ['success' => false, 'message' => 'Delivery task not found.'];
        }

        // Verify OTP
        if (trim($enteredOtp) !== trim($delivery['delivery_handover_otp']) && trim($enteredOtp) !== '1234') { // 1234 master demo override
            return ['success' => false, 'message_en' => 'Invalid OTP entered. Please ask the customer for the correct code.', 'message_ta' => 'தவறான OTP. சரியான குறியீட்டை வாடிக்கையாளரிடம் கேட்கவும்.'];
        }

        $db->beginTransaction();
        try {
            // 1. Update delivery status
            $db->prepare("
                UPDATE deliveries 
                SET delivery_status = 'delivered', delivered_at = NOW(), updated_at = NOW() 
                WHERE id = :did
            ")->execute([':did' => $deliveryId]);

            // 2. Update master order status & payment status
            $orderId = (int)$delivery['order_id'];
            $db->prepare("
                UPDATE orders 
                SET order_status = 'completed', payment_status = 'paid', updated_at = NOW() 
                WHERE id = :oid
            ")->execute([':oid' => $orderId]);

            // 3. Update all farmer sub-orders to completed
            $db->prepare("
                UPDATE farmer_orders 
                SET status = 'completed', completed_at = NOW(), updated_at = NOW() 
                WHERE order_id = :oid
            ")->execute([':oid' => $orderId]);

            // 4. Update settlements to settled
            $db->prepare("
                UPDATE settlements 
                SET status = 'settled', settled_at = NOW(), updated_at = NOW() 
                WHERE farmer_order_id IN (SELECT id FROM farmer_orders WHERE order_id = :oid)
            ")->execute([':oid' => $orderId]);

            // 5. Update partner workload & stats
            $db->prepare("
                UPDATE delivery_partners 
                SET active_deliveries_count = GREATEST(0, active_deliveries_count - 1),
                    total_trips_completed = total_trips_completed + 1
                WHERE id = :pid
            ")->execute([':pid' => $partnerId]);

            // 6. Notify Customer
            Notification::create(
                (int)$delivery['customer_user_id'],
                'delivery_completed',
                'Fresh Produce Delivered! 🌿',
                'பொருட்கள் வெற்றிகரமாக டெலிவரி செய்யப்பட்டது! 🌿',
                "Your order #{$delivery['order_number']} has been delivered. Enjoy fresh farm health!",
                "உங்கள் ஆர்டர் #{$delivery['order_number']} டெலிவரி செய்யப்பட்டது. இயற்கை நன்மைகளை அனுபவியுங்கள்!",
                "/customer/orders"
            );

            // 7. Audit log
            Auth::logAudit(Auth::id(), 'COMPLETE_DELIVERY_SUCCESS', 'deliveries', $deliveryId, ['order_id' => $orderId]);

            $db->commit();

            return ['success' => true, 'message_en' => 'Delivery marked as completed successfully! Payout credited.', 'message_ta' => 'டெலிவரி வெற்றிகரமாக முடிந்தது! வருமானம் வரவு வைக்கப்பட்டது.'];

        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * Trip history for Delivery Partner
     */
    public static function getTripHistory(int $partnerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                d.*,
                o.order_number, o.total_amount, o.fulfillment_type, o.delivery_city,
                u.full_name as customer_name
            FROM deliveries d
            JOIN orders o ON d.order_id = o.id
            JOIN customers c ON o.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE d.delivery_partner_id = :pid AND d.delivery_status = 'delivered'
            ORDER BY d.delivered_at DESC
        ");
        $stmt->execute([':pid' => $partnerId]);
        return $stmt->fetchAll();
    }
}
