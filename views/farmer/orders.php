<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <div>
      <h1 style="font-size: 2rem; font-weight: 800;">Incoming Farm Orders</h1>
      <p style="color: var(--color-text-muted);">Manage order acceptance, packing, pickup pins, and delivery partner handovers.</p>
    </div>
  </div>

  <!-- Navigation Quick Tabs -->
  <div style="display: flex; gap: 0.75rem; border-bottom: 2px solid var(--color-border); margin-bottom: 2rem; overflow-x: auto;">
    <a href="/farmer/dashboard" class="btn btn-sm btn-outline">Overview</a>
    <a href="/farmer/daily-availability" class="btn btn-sm btn-outline">Daily Availability & Price Engine</a>
    <a href="/farmer/products" class="btn btn-sm btn-outline">Manage Products Catalog</a>
    <a href="/farmer/orders" class="btn btn-sm btn-primary">Incoming Orders (<?= count($orders) ?>)</a>
    <a href="/farmer/settlements" class="btn btn-sm btn-outline">Settlement Ledger</a>
  </div>

  <?php if (empty($orders)): ?>
    <div class="card" style="text-align: center; padding: 4rem 2rem;">
      <i class="fa-solid fa-clipboard-list fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
      <h3 style="font-weight: 700;">No incoming orders yet</h3>
      <p style="color: var(--color-text-muted);">Orders from customers will appear here in real-time.</p>
    </div>
  <?php else: ?>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
      <?php foreach ($orders as $ord): ?>
        <div class="card">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; border-bottom: 1px solid var(--color-border); padding-bottom: 1rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <span style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary);"><?= htmlspecialchars($ord['sub_order_number']) ?></span>
                <span class="badge <?= $ord['fulfillment_type'] === 'home_delivery' ? 'badge-primary' : 'badge-organic' ?>">
                  <i class="fa-solid <?= $ord['fulfillment_type'] === 'home_delivery' ? 'fa-truck-fast' : 'fa-person-walking' ?>"></i>
                  <?= $ord['fulfillment_type'] === 'home_delivery' ? 'Home Delivery' : 'Self Pickup at Farm' ?>
                </span>
                <?php if ($ord['fulfillment_type'] === 'self_pickup'): ?>
                  <span class="badge badge-warning">Pickup PIN: <?= htmlspecialchars($ord['pickup_pin']) ?></span>
                <?php endif; ?>
              </div>
              <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-top: 0.2rem;">
                Customer: <?= htmlspecialchars($ord['customer_name']) ?> (<?= htmlspecialchars($ord['customer_phone']) ?>) • Placed on <?= date('d M, h:i A', strtotime($ord['created_at'])) ?>
              </div>
            </div>

            <!-- Status Action Buttons -->
            <div style="display: flex; align-items: center; gap: 0.75rem;">
              <span class="badge <?= $ord['status'] === 'completed' ? 'badge-success' : ($ord['status'] === 'packed' ? 'badge-warning' : 'badge-primary') ?>" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;">
                <?= ucfirst($ord['status']) ?>
              </span>

              <?php if ($ord['status'] === 'pending'): ?>
                <button type="button" class="btn btn-primary btn-sm" onclick="updateSubOrderStatus(<?= $ord['id'] ?>, 'accepted')">
                  <i class="fa-solid fa-check"></i> Accept Order
                </button>
              <?php elseif ($ord['status'] === 'accepted'): ?>
                <button type="button" class="btn btn-accent btn-sm" onclick="updateSubOrderStatus(<?= $ord['id'] ?>, 'packed')">
                  <i class="fa-solid fa-box-open"></i> Mark Packed
                </button>
              <?php elseif ($ord['status'] === 'packed' && $ord['fulfillment_type'] === 'self_pickup'): ?>
                <button type="button" class="btn btn-sprout btn-sm" onclick="updateSubOrderStatus(<?= $ord['id'] ?>, 'completed')">
                  <i class="fa-solid fa-handshake"></i> Complete Pickup Handover
                </button>
              <?php endif; ?>
            </div>
          </div>

          <!-- Items list -->
          <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1.25rem;">
            <?php foreach ($ord['items'] as $it): ?>
              <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.95rem;">
                <div style="display: flex; align-items: center; gap: 0.75rem;">
                  <img src="<?= htmlspecialchars($it['image_url']) ?>" style="width: 44px; height: 44px; border-radius: var(--radius-sm); object-fit: cover;">
                  <div>
                    <div style="font-weight: 700;"><?= htmlspecialchars($it['product_title_en']) ?></div>
                    <div style="font-size: 0.8rem; color: var(--color-text-muted);">
                      <?= $it['quantity'] ?> <?= htmlspecialchars($it['unit']) ?> × ₹<?= number_format($it['unit_price'], 2) ?>
                    </div>
                  </div>
                </div>
                <div style="font-weight: 800;">₹<?= number_format($it['item_subtotal'], 2) ?></div>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Financial split footer -->
          <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 0.75rem; border-top: 1px dashed var(--color-border); font-size: 0.9rem; background: var(--color-surface-subtle); padding: 0.75rem 1rem; border-radius: var(--radius-sm);">
            <div>Subtotal: <strong>₹<?= number_format($ord['subtotal_products'], 2) ?></strong></div>
            <div style="color: var(--color-danger);">AGRIVA Fee (5%): -₹<?= number_format($ord['agriva_commission_amount'], 2) ?></div>
            <div style="font-size: 1.1rem; font-weight: 800; color: var(--color-primary);">
              Your Net Payout: ₹<?= number_format($ord['farmer_net_earnings'], 2) ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
async function updateSubOrderStatus(orderId, status) {
  try {
    const res = await fetch(`/api/farmer/orders/${orderId}/status`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `status=${status}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Status Updated', data.message);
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
