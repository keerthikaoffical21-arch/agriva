<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;

$user = Auth::user();
$farmer = $user['farmer_profile'] ?? [];
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Farmer Banner -->
  <div class="card" style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%); color: #ffffff; margin-bottom: 2.5rem; padding: 2.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #fef08a; margin-bottom: 0.75rem;">
        FARMER PRODUCER PORTAL • <?= htmlspecialchars($farmer['farmer_code'] ?? 'AG-FRM') ?>
      </span>
      <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;">
        <?= htmlspecialchars($farmer['farm_name'] ?? 'My Organic Farm') ?> 🌾
      </h1>
      <p style="color: rgba(255, 255, 255, 0.85); font-size: 0.95rem;">
        Managed by <?= htmlspecialchars($user['full_name']) ?> • <?= htmlspecialchars($farmer['district'] ?? 'Tamil Nadu') ?>
      </p>
    </div>
    <div style="display: flex; gap: 1rem;">
      <a href="/farmer/daily-availability" class="btn btn-accent btn-lg">
        <i class="fa-solid fa-calendar-check"></i> Update Today's Harvests
      </a>
      <a href="/farmer/orders" class="btn btn-outline btn-lg" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">
        <i class="fa-solid fa-clipboard-list"></i> Incoming Orders
      </a>
    </div>
  </div>

  <!-- Metric Stats -->
  <div class="grid grid-cols-4" style="margin-bottom: 2.5rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Total Earnings</span>
        <span class="metric-value">₹<?= number_format($farmer['total_earnings'] ?? 0, 2) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-sprout-dark);">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Active Produce</span>
        <span class="metric-value"><?= count($products) ?></span>
      </div>
      <div class="metric-icon-wrap">
        <i class="fa-solid fa-carrot"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Incoming Orders</span>
        <span class="metric-value"><?= count($orders) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #fef3c7; color: #b45309;">
        <i class="fa-solid fa-clipboard-check"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Farmer Rating</span>
        <span class="metric-value">★ <?= number_format($farmer['rating'] ?? 5.0, 1) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #fef3c7; color: #d97706;">
        <i class="fa-solid fa-star"></i>
      </div>
    </div>
  </div>

  <!-- Navigation Quick Tabs -->
  <div style="display: flex; gap: 0.75rem; border-bottom: 2px solid var(--color-border); margin-bottom: 2rem; overflow-x: auto;">
    <a href="/farmer/dashboard" class="btn btn-sm btn-primary">Overview</a>
    <a href="/farmer/daily-availability" class="btn btn-sm btn-outline">Daily Availability & Price Engine</a>
    <a href="/farmer/products" class="btn btn-sm btn-outline">Manage Products Catalog</a>
    <a href="/farmer/orders" class="btn btn-sm btn-outline">Incoming Orders (<?= count($orders) ?>)</a>
    <a href="/farmer/settlements" class="btn btn-sm btn-outline">Settlement Ledger</a>
  </div>

  <!-- Recent Incoming Orders -->
  <div style="margin-bottom: 3rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
      <h3 style="font-size: 1.3rem; font-weight: 800;">Recent Incoming Harvest Orders</h3>
      <a href="/farmer/orders" style="font-weight: 700; color: var(--color-primary);">View All Orders →</a>
    </div>

    <?php if (empty($orders)): ?>
      <div class="card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--color-text-muted);">No orders received yet today. Keep daily harvest availability updated!</p>
      </div>
    <?php else: ?>
      <div class="data-table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Sub-Order</th>
              <th>Customer</th>
              <th>Items</th>
              <th>Subtotal</th>
              <th>Commission (5%)</th>
              <th>Net Earnings</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($orders, 0, 5) as $ord): ?>
              <tr>
                <td><strong><?= htmlspecialchars($ord['sub_order_number']) ?></strong></td>
                <td>
                  <?= htmlspecialchars($ord['customer_name']) ?><br>
                  <span style="font-size: 0.75rem; color: var(--color-text-muted);"><?= htmlspecialchars($ord['customer_phone']) ?></span>
                </td>
                <td><?= count($ord['items']) ?> items</td>
                <td>₹<?= number_format($ord['subtotal_products'], 2) ?></td>
                <td style="color: var(--color-danger);">-₹<?= number_format($ord['agriva_commission_amount'], 2) ?></td>
                <td style="font-weight: 800; color: var(--color-primary);">₹<?= number_format($ord['farmer_net_earnings'], 2) ?></td>
                <td>
                  <span class="badge <?= $ord['status'] === 'completed' ? 'badge-success' : ($ord['status'] === 'packed' ? 'badge-warning' : 'badge-primary') ?>">
                    <?= ucfirst($ord['status']) ?>
                  </span>
                </td>
                <td>
                  <?php if ($ord['status'] === 'pending'): ?>
                    <button class="btn btn-primary btn-sm" onclick="updateOrderStatus(<?= $ord['id'] ?>, 'accepted')">Accept</button>
                  <?php elseif ($ord['status'] === 'accepted'): ?>
                    <button class="btn btn-accent btn-sm" onclick="updateOrderStatus(<?= $ord['id'] ?>, 'packed')">Mark Packed</button>
                  <?php else: ?>
                    <span style="font-size: 0.8rem; color: var(--color-text-muted);">Ready</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
async function updateOrderStatus(orderId, status) {
  try {
    const res = await fetch(`/api/farmer/orders/${orderId}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `status=${status}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Order Updated', data.message);
      setTimeout(() => location.reload(), 600);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
