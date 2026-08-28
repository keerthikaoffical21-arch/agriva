<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;
use Agriva\Models\Delivery;

$user = Auth::user();
$deliveryPartner = $user['delivery_profile'] ?? [];
$partnerId = $deliveryPartner['id'] ?? 0;
$activeTasks = Delivery::getActiveTasks($partnerId);
$history = Delivery::getTripHistory($partnerId);
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Driver Header Banner with Online/Offline Toggle -->
  <div class="card" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; padding: 2.5rem; margin-bottom: 2.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #38bdf8; margin-bottom: 0.75rem;">
        DELIVERY FLEET • <?= htmlspecialchars($deliveryPartner['partner_code'] ?? 'AG-DEL') ?>
      </span>
      <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;">
        <?= htmlspecialchars($user['full_name']) ?> 🛵
      </h1>
      <p style="color: rgba(255, 255, 255, 0.8); font-size: 0.95rem;">
        Vehicle: <?= strtoupper(str_replace('_', ' ', $deliveryPartner['vehicle_type'] ?? 'TWO WHEELER')) ?> (<?= htmlspecialchars($deliveryPartner['vehicle_number'] ?? 'TN-37') ?>)
      </p>
    </div>

    <!-- Live Status Switcher -->
    <div style="background: rgba(255, 255, 255, 0.1); padding: 1.25rem 2rem; border-radius: var(--radius-lg); backdrop-filter: blur(8px); display: flex; align-items: center; gap: 1.5rem;">
      <div>
        <div style="font-size: 0.8rem; text-transform: uppercase; color: rgba(255, 255, 255, 0.7); font-weight: 700;">Shift Status</div>
        <div style="font-size: 1.25rem; font-weight: 800; color: <?= !empty($deliveryPartner['is_online']) ? '#4ade80' : '#f87171' ?>;" id="driver-status-text">
          <i class="fa-solid fa-circle" style="font-size: 0.8rem;"></i> <?= !empty($deliveryPartner['is_online']) ? 'ONLINE' : 'OFFLINE' ?>
        </div>
      </div>
      <button type="button" class="btn <?= !empty($deliveryPartner['is_online']) ? 'btn-outline' : 'btn-sprout' ?>" id="btn-toggle-shift" onclick="toggleOnline(<?= !empty($deliveryPartner['is_online']) ? 0 : 1 ?>)" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.4);">
        <?= !empty($deliveryPartner['is_online']) ? 'Go Offline' : 'Go Online' ?>
      </button>
    </div>
  </div>

  <!-- Metric Stats -->
  <div class="grid grid-cols-4" style="margin-bottom: 2.5rem;">
    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Active Trips</span>
        <span class="metric-value"><?= count($activeTasks) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
        <i class="fa-solid fa-truck-fast"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Completed Trips</span>
        <span class="metric-value"><?= (int)($deliveryPartner['total_trips_completed'] ?? 0) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #ecfdf5; color: var(--color-sprout-dark);">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Total Trip Payouts</span>
        <span class="metric-value">₹<?= number_format(((int)($deliveryPartner['total_trips_completed'] ?? 0)) * 45.0, 2) ?></span>
      </div>
      <div class="metric-icon-wrap">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>

    <div class="metric-card">
      <div class="metric-info">
        <span class="metric-title">Driver Rating</span>
        <span class="metric-value">★ <?= number_format($deliveryPartner['rating'] ?? 5.0, 1) ?></span>
      </div>
      <div class="metric-icon-wrap" style="background: #fef3c7; color: #d97706;">
        <i class="fa-solid fa-star"></i>
      </div>
    </div>
  </div>

  <!-- Active Tasks Section -->
  <div style="margin-bottom: 3rem;">
    <h2 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 1.25rem;">Active Delivery Missions</h2>

    <?php if (empty($activeTasks)): ?>
      <div class="card" style="text-align: center; padding: 4rem 2rem;">
        <i class="fa-solid fa-location-crosshairs fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
        <h3 style="font-weight: 700; margin-bottom: 0.5rem;">No active deliveries right now</h3>
        <p style="color: var(--color-text-muted);">Stay online to receive instant dispatch offers when customers place orders.</p>
      </div>
    <?php else: ?>
      <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <?php foreach ($activeTasks as $task): ?>
          <div class="task-card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
              <div>
                <span style="font-size: 1.2rem; font-weight: 800; color: var(--color-primary);"><?= htmlspecialchars($task['order_number']) ?></span>
                <span class="badge badge-warning" style="margin-left: 0.5rem;"><?= ucfirst(str_replace('_', ' ', $task['delivery_status'])) ?></span>
              </div>
              <div style="font-size: 1.2rem; font-weight: 800; color: var(--color-primary);">
                Payout: ₹<?= number_format($task['partner_fee_payout'], 2) ?>
              </div>
            </div>

            <!-- Route Info -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
              <!-- Pickup Farms -->
              <div style="background: var(--color-surface-subtle); padding: 1rem; border-radius: var(--radius-md);">
                <div style="font-weight: 700; font-size: 0.9rem; color: var(--color-primary); margin-bottom: 0.5rem;">
                  <i class="fa-solid fa-tractor"></i> Step 1: Farm Pickup
                </div>
                <?php foreach ($task['pickup_farms'] as $f): ?>
                  <div style="margin-bottom: 0.5rem; font-size: 0.88rem;">
                    <strong><?= htmlspecialchars($f['farm_name']) ?></strong><br>
                    <span style="color: var(--color-text-muted);"><?= htmlspecialchars($f['farm_address']) ?></span><br>
                    <span>Farmer: <?= htmlspecialchars($f['farmer_name']) ?> (<?= htmlspecialchars($f['farmer_phone']) ?>)</span><br>
                    <span style="font-size: 0.78rem; color: var(--color-accent); font-weight: 700;">Status: <?= ucfirst($f['farmer_order_status']) ?></span>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Customer Drop-off -->
              <div style="background: var(--color-surface-subtle); padding: 1rem; border-radius: var(--radius-md);">
                <div style="font-weight: 700; font-size: 0.9rem; color: var(--color-accent); margin-bottom: 0.5rem;">
                  <i class="fa-solid fa-house"></i> Step 2: Customer Drop-off
                </div>
                <div style="font-size: 0.88rem;">
                  <strong><?= htmlspecialchars($task['customer_name']) ?></strong> (<?= htmlspecialchars($task['customer_phone']) ?>)<br>
                  <span style="color: var(--color-text-muted);"><?= htmlspecialchars($task['delivery_address']) ?>, <?= htmlspecialchars($task['delivery_city']) ?></span><br>
                  <?php if (!empty($task['delivery_instructions'])): ?>
                    <span style="font-size: 0.8rem; color: var(--color-primary);">Notes: <?= htmlspecialchars($task['delivery_instructions']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Action Buttons based on delivery state -->
            <div style="display: flex; justify-content: flex-end; gap: 1rem; align-items: center;">
              <?php if ($task['delivery_status'] === 'assigned'): ?>
                <button class="btn btn-primary" onclick="acceptDelivery(<?= $task['id'] ?>)">
                  <i class="fa-solid fa-check"></i> Accept Mission
                </button>
              <?php elseif ($task['delivery_status'] === 'partner_accepted' || $task['delivery_status'] === 'going_to_farm'): ?>
                <button class="btn btn-accent" onclick="markPickedUp(<?= $task['id'] ?>)">
                  <i class="fa-solid fa-box-open"></i> Confirm Farm Pickup Complete
                </button>
              <?php elseif ($task['delivery_status'] === 'picked_up_from_farm' || $task['delivery_status'] === 'out_for_delivery'): ?>
                <div style="display: flex; gap: 0.5rem; align-items: center;">
                  <input type="text" id="otp-<?= $task['id'] ?>" class="form-control" placeholder="Customer OTP" style="width: 150px; font-weight: 800; letter-spacing: 0.1em; text-align: center;">
                  <button class="btn btn-sprout" onclick="completeDelivery(<?= $task['id'] ?>)">
                    <i class="fa-solid fa-circle-check"></i> Verify & Deliver
                  </button>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
async function toggleOnline(status) {
  try {
    const res = await fetch('/api/delivery/toggle-online', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `is_online=${status}&latitude=10.5910&longitude=76.9740`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Status Changed', data.message);
      setTimeout(() => location.reload(), 600);
    }
  } catch (e) {
    AgrivaApp.showToast('error', 'Error', e.message);
  }
}

async function acceptDelivery(delivId) {
  try {
    const res = await fetch('/api/delivery/accept', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `delivery_id=${delivId}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Accepted!', data.message);
      setTimeout(() => location.reload(), 600);
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (e) {
    AgrivaApp.showToast('error', 'Error', e.message);
  }
}

async function markPickedUp(delivId) {
  try {
    const res = await fetch('/api/delivery/mark-picked-up', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `delivery_id=${delivId}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Picked Up!', data.message);
      setTimeout(() => location.reload(), 600);
    }
  } catch (e) {
    AgrivaApp.showToast('error', 'Error', e.message);
  }
}

async function completeDelivery(delivId) {
  const otpInput = document.getElementById(`otp-${delivId}`);
  const otp = otpInput ? otpInput.value.trim() : '';

  if (!otp) {
    AgrivaApp.showToast('error', 'OTP Required', 'Please enter customer handover OTP.');
    return;
  }

  try {
    const res = await fetch('/api/delivery/complete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `delivery_id=${delivId}&otp=${encodeURIComponent(otp)}`
    });
    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Delivered!', data.message);
      setTimeout(() => location.reload(), 800);
    } else {
      AgrivaApp.showToast('error', 'OTP Error', data.message);
    }
  } catch (e) {
    AgrivaApp.showToast('error', 'Error', e.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
