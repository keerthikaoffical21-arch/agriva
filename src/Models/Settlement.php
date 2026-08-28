<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use PDO;

class Settlement {
    public static function getByFarmer(int $farmerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT 
                s.*,
                fo.sub_order_number, fo.status as sub_order_status,
                o.order_number, o.payment_method, o.created_at as order_date
            FROM settlements s
            JOIN farmer_orders fo ON s.farmer_order_id = fo.id
            JOIN orders o ON fo.order_id = o.id
            WHERE s.farmer_id = :fid
            ORDER BY s.id DESC
        ");
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    public static function getAll(array $filters = []): array {
        $db = Database::getConnection();

        $sql = "
            SELECT 
                s.*,
                fo.sub_order_number,
                f.farmer_code, f.bank_account_number, f.bank_ifsc, f.upi_id,
                u.full_name as farmer_name, u.phone as farmer_phone,
                fm.farm_name
            FROM settlements s
            JOIN farmers f ON s.farmer_id = f.id
            JOIN users u ON f.user_id = u.id
            JOIN farms fm ON fm.farmer_id = f.id
            JOIN farmer_orders fo ON s.farmer_order_id = fo.id
            WHERE 1=1
        ";

        if (!empty($filters['status'])) {
            $sql .= " AND s.status = :status";
            $params[':status'] = $filters['status'];
        }

        $sql .= " ORDER BY s.id DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params ?? []);
        return $stmt->fetchAll();
    }

    public static function processPayout(int $settlementId, string $payoutReference, string $notes = ''): bool {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            UPDATE settlements 
            SET status = 'settled', payout_reference = :ref, notes = :notes, settled_at = NOW(), updated_at = NOW()
            WHERE id = :id
        ");
        $res = $stmt->execute([
            ':id' => $settlementId,
            ':ref' => $payoutReference,
            ':notes' => $notes
        ]);

        Auth::logAudit(Auth::id(), 'PROCESS_SETTLEMENT_PAYOUT', 'settlements', $settlementId, [
            'reference' => $payoutReference
        ]);

        return $res;
    }
}
