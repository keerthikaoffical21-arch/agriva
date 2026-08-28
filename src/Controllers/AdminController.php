<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Core\Database;
use Agriva\Models\User;
use Agriva\Models\Settlement;
use PDO;

class AdminController {
    public function dashboard(): void {
        $db = Database::getConnection();

        // High Level Metrics
        $totalGmv = (float)$db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE payment_status = 'paid'")->fetchColumn();
        $totalPlatformRevenue = (float)$db->query("SELECT COALESCE(SUM(agriva_commission_amount), 0) FROM farmer_orders WHERE status = 'completed'")->fetchColumn();
        $totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
        $totalFarmers = (int)$db->query("SELECT COUNT(*) FROM farmers")->fetchColumn();
        $totalCustomers = (int)$db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
        $totalDeliveryPartners = (int)$db->query("SELECT COUNT(*) FROM delivery_partners")->fetchColumn();

        // Recent Orders
        $recentOrders = $db->query("
            SELECT o.*, u.full_name as customer_name 
            FROM orders o 
            JOIN customers c ON o.customer_id = c.id 
            JOIN users u ON c.user_id = u.id 
            ORDER BY o.id DESC LIMIT 10
        ")->fetchAll();

        // Users list
        $users = User::getAll();

        // System Settings
        $settings = $db->query("SELECT * FROM system_settings")->fetchAll();

        // Audit Logs
        $auditLogs = $db->query("
            SELECT a.*, u.full_name as user_name, u.email as user_email, r.name as role_name 
            FROM audit_logs a 
            LEFT JOIN users u ON a.user_id = u.id 
            LEFT JOIN roles r ON u.role_id = r.id 
            ORDER BY a.id DESC LIMIT 30
        ")->fetchAll();

        // Settlements
        $settlements = Settlement::getAll();

        Response::render('admin/dashboard', [
            'metrics' => [
                'gmv' => $totalGmv,
                'platform_revenue' => $totalPlatformRevenue,
                'orders_count' => $totalOrders,
                'farmers_count' => $totalFarmers,
                'customers_count' => $totalCustomers,
                'partners_count' => $totalDeliveryPartners
            ],
            'recentOrders' => $recentOrders,
            'users' => $users,
            'settings' => $settings,
            'auditLogs' => $auditLogs,
            'settlements' => $settlements
        ]);
    }

    public function updateSetting(): void {
        $key = trim($_POST['setting_key'] ?? '');
        $value = trim($_POST['setting_value'] ?? '');

        if (empty($key)) {
            Response::error('Setting key cannot be empty.', 'அமைவு சாவி காலியாக இருக்க முடியாது.');
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE system_settings SET setting_value = :val, updated_at = NOW() WHERE setting_key = :key");
        $stmt->execute([':val' => $value, ':key' => $key]);

        Auth::logAudit(Auth::id(), 'UPDATE_SETTING', 'system_settings', null, ['key' => $key, 'new_value' => $value]);

        Response::success('Setting updated successfully!', 'அமைவு வெற்றிகரமாக மாற்றப்பட்டது!');
    }

    public function updateUserStatus(): void {
        $userId = (int)($_POST['user_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';

        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET status = :st, updated_at = NOW() WHERE id = :uid");
        $stmt->execute([':st' => $status, ':uid' => $userId]);

        Auth::logAudit(Auth::id(), 'UPDATE_USER_STATUS', 'users', $userId, ['status' => $status]);

        Response::success("User status changed to '$status'!", 'பயனர் நிலை மாற்றப்பட்டது!');
    }
}
