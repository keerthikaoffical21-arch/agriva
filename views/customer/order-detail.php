<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Models\Order;
use Agriva\Core\Auth;

$orderId = (int)($id ?? $_GET['id'] ?? 1);
$order = Order::getById($orderId);

if (!$order) {
    echo "<div class='container' style='padding: 4rem 1.5rem; text-align: center;'><h2>Order Not Found</h2><a href='/customer/orders' class='btn btn-primary'>View Orders</a></div>";
    require_once __DIR__ . '/../layout/footer.php';
    exit;
}

// Compute Stepper progress step index (1 to 5)
$statusMap = [
    'placed' => 1,
    'confirmed' => 2,
    'ready_for_dispatch' => 3,
    'ready_for_pickup' => 3,
    'out_for_delivery' => 4,
    'completed' => 5,
    'cancelled' => 0
];
$currentStep = $statusMap[$order['order_status']] ?? 1;
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Breadcrumb -->
  <div style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">
    <a href="/">Home</a> / <a href="/customer/orders">My Orders</a> / <span><?= htmlspecialchars($order['order_number']) ?></span>
  </div>

  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
      <div style="display: flex; align-items: center; gap: 0.75rem;">
        <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--color-text-main);">
          Order #<?= htmlspecialchars($order['order_number']) ?>
        </h1>
        <span class="badge <?= $order['fulfillment_type'] === 'home_delivery' ? 'badge-primary' : 'badge-organic' ?>" style="font-size: 0.9rem;">
          <i class="fa-solid <?= $order['fulfillment_type'] === 'home_delivery' ? 'fa-truck-fast' : 'fa-person-walking' ?>"></i>
          <?= $order['fulfillment_type'] === 'home_delivery' ? 'Home Delivery' : 'Self Pickup at Farm' ?>
        </span>
      </div>
      <p style="color: var(--color-text-muted); font-size: 0.95rem;">
        Placed on <?= date('d F Y, h:i A', strtotime($order['created_at'])) ?>
      </p>
    </div>

    <!-- Handover Verification Code Box -->
    <?php if ($order['fulfillment_type'] === 'home_delivery' && !empty($order['delivery_handover_otp'])): ?>
      <div style="background: var(--color-primary-subtle); border: 2px dashed var(--color-primary); padding: 1rem 1.75rem; border-radius: var(--radius-lg); text-align: center;">
        <div style="font-size: 0.78rem; font-weight: 700; color: var(--color-primary); text-transform: uppercase; letter-spacing: 0.05em;">
          Delivery Handover OTP
        </div>
        <div style="font-size: 1.8rem; font-weight: 900; color: var(--color-primary); letter-spacing: 0.15em;">
          <?= htmlspecialchars($order['delivery_handover_otp']) ?>
        </div>
        <div style="font-size: 0.75rem; color: var(--color-text-muted);">Share with delivery driver upon arrival</div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Stepper Progress Timeline -->
  <div class="card" style="margin-bottom: 2.5rem; padding: 2rem;">
    <h3 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
      <i class="fa-solid fa-route" style="color: var(--color-primary);"></i> Live Order Timeline
    </h3>

    <div class="timeline-stepper">
      <div class="step-item <?= $currentStep >= 1 ? ($currentStep == 1 ? 'active' : 'completed') : '' ?>">
        <div class="step-circle"><i class="fa-solid fa-file-invoice"></i></div>
        <div class="step-label">Order Placed</div>
        <div class="step-time"><?= date('h:i A', strtotime($order['created_at'])) ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 2 ? ($currentStep == 2 ? 'active' : 'completed') : '' ?>">
        <div class="step-circle"><i class="fa-solid fa-tractor"></i></div>
        <div class="step-label">Farm Packed</div>
        <div class="step-time"><?= $currentStep >= 2 ? 'Confirmed' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 3 ? ($currentStep == 3 ? 'active' : 'completed') : '' ?>">
        <div class="step-circle"><i class="fa-solid <?= $order['fulfillment_type'] === 'home_delivery' ? 'fa-box-open' : 'fa-map-pin' ?>"></i></div>
        <div class="step-label"><?= $order['fulfillment_type'] === 'home_delivery' ? 'Dispatch Assigned' : 'Ready at Farm' ?></div>
        <div class="step-time"><?= $currentStep >= 3 ? 'Ready' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 4 ? ($currentStep == 4 ? 'active' : 'completed') : '' ?>">
        <div class="step-circle"><i class="fa-solid fa-truck-fast"></i></div>
        <div class="step-label">Out for Delivery</div>
        <div class="step-time"><?= $currentStep >= 4 ? 'In Transit' : 'Pending' ?></div>
      </div>

      <div class="step-item <?= $currentStep >= 5 ? 'completed' : '' ?>">
        <div class="step-circle"><i class="fa-solid fa-circle-check"></i></div>
        <div class="step-label">Delivered</div>
        <div class="step-time"><?= $currentStep >= 5 ? 'Completed' : 'Pending' ?></div>
      </div>
    </div>
  </div>

  <div style="display: grid; grid-template-columns: 1fr 380px; gap: 2.5rem;">
    <!-- Left: Sub Orders by Farmer -->
    <div>
      <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 1.25rem;">
        Farmer-Wise Harvest Breakdown (<?= count($order['farmer_orders']) ?> Farms)
      </h3>

      <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <?php foreach ($order['farmer_orders'] as $sub): ?>
          <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
              <div>
                <div style="font-weight: 800; font-size: 1.1rem; color: var(--color-primary);">
                  <i class="fa-solid fa-tractor"></i> <?= htmlspecialchars($sub['farm_name']) ?>
                </div>
                <div style="font-size: 0.82rem; color: var(--color-text-muted);">
                  Farmer: <?= htmlspecialchars($sub['farmer_name']) ?> (<?= htmlspecialchars($sub['farmer_phone']) ?>) • <?= htmlspecialchars($sub['farm_district']) ?>
                </div>
              </div>

              <div style="text-align: right;">
                <span class="badge <?= $sub['status'] === 'completed' ? 'badge-success' : 'badge-primary' ?>">
                  <?= ucfirst($sub['status']) ?>
                </span>
                <?php if ($order['fulfillment_type'] === 'self_pickup'): ?>
                  <div style="font-size: 0.8rem; font-weight: 700; color: var(--color-accent); margin-top: 0.3rem;">
                    Pickup PIN: <?= htmlspecialchars($sub['pickup_pin']) ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <!-- Items -->
            <div style="display: flex; flex-direction: column; gap: 0.75rem; margin-bottom: 1rem;">
              <?php foreach ($sub['items'] as $item): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; font-size: 0.95rem;">
                  <div style="display: flex; align-items: center; gap: 0.75rem;">
                    <img src="<?= htmlspecialchars($item['image_url']) ?>" style="width: 44px; height: 44px; border-radius: var(--radius-sm); object-fit: cover;">
                    <div>
                      <div style="font-weight: 700;"><?= htmlspecialchars($item['product_title_en']) ?></div>
                      <div style="font-size: 0.8rem; color: var(--color-text-muted);">
                        <?= $item['quantity'] ?> <?= htmlspecialchars($item['unit']) ?> × ₹<?= number_format($item['unit_price'], 2) ?>
                      </div>
                    </div>
                  </div>
                  <div style="font-weight: 800;">₹<?= number_format($item['item_subtotal'], 2) ?></div>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Review Button if completed -->
            <?php if ($order['order_status'] === 'completed'): ?>
              <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px dashed var(--color-border); display: flex; justify-content: flex-end;">
                <button type="button" class="btn btn-outline btn-sm" onclick="openReviewModal(<?= $sub['farmer_id'] ?>, '<?= htmlspecialchars($sub['farm_name']) ?>')">
                  <i class="fa-solid fa-star" style="color: #d97706;"></i> Write Farmer Review
                </button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Right: Summary & Fulfillment info -->
    <div>
      <!-- Delivery / Pickup Info -->
      <div class="card" style="margin-bottom: 1.5rem;">
        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">
          <?= $order['fulfillment_type'] === 'home_delivery' ? 'Delivery Information' : 'Pickup Instructions' ?>
        </h4>

        <?php if ($order['fulfillment_type'] === 'home_delivery'): ?>
          <p style="font-size: 0.9rem; color: var(--color-text-main); margin-bottom: 0.5rem;">
            <strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?>, <?= htmlspecialchars($order['delivery_city']) ?> - <?= htmlspecialchars($order['delivery_pincode']) ?>
          </p>
          <?php if (!empty($order['delivery_partner_name'])): ?>
            <div style="background: var(--color-surface-subtle); padding: 0.75rem; border-radius: var(--radius-sm); margin-top: 1rem; font-size: 0.85rem;">
              <strong>Delivery Driver:</strong> <?= htmlspecialchars($order['delivery_partner_name']) ?> (<?= htmlspecialchars($order['delivery_partner_phone']) ?>)
            </div>
          <?php endif; ?>
        <?php else: ?>
          <p style="font-size: 0.9rem; color: var(--color-text-main);">
            Please visit the farm during open hours (7:00 AM - 6:30 PM) and show your <strong>Pickup PIN</strong> to collect the packed basket.
          </p>
        <?php endif; ?>
      </div>

      <!-- Payment Ledger -->
      <div class="card">
        <h4 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 1rem;">Financial Summary</h4>
        <div style="display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.95rem; margin-bottom: 1rem;">
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Products Subtotal</span>
            <span>₹<?= number_format($order['total_products_amount'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Delivery Fee</span>
            <span>₹<?= number_format($order['delivery_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between;">
            <span style="color: var(--color-text-muted);">Platform Convenience Fee</span>
            <span>₹<?= number_format($order['platform_fee'], 2) ?></span>
          </div>
          <div style="display: flex; justify-content: space-between; font-weight: 800; font-size: 1.25rem; color: var(--color-primary); padding-top: 0.5rem; border-top: 1px dashed var(--color-border);">
            <span>Total Paid</span>
            <span>₹<?= number_format($order['total_amount'], 2) ?></span>
          </div>
        </div>

        <div style="background: var(--color-surface-subtle); padding: 0.75rem; border-radius: var(--radius-sm); font-size: 0.85rem;">
          <strong>Payment:</strong> <?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?> 
          <span class="badge badge-success" style="margin-left: 0.5rem;"><?= strtoupper($order['payment_status']) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Review Modal -->
<div class="modal-overlay" id="review-modal">
  <div class="modal-card">
    <button type="button" class="modal-close"><i class="fa-solid fa-xmark"></i></button>
    <h3 style="font-size: 1.3rem; font-weight: 800; margin-bottom: 0.5rem;">Rate & Review Farm Harvest</h3>
    <p style="font-size: 0.85rem; color: var(--color-text-muted); margin-bottom: 1.5rem;" id="review-farm-title">Review for Farm</p>

    <form id="review-form" onsubmit="submitReview(event)">
      <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
      <input type="hidden" id="modal-farmer-id" name="farmer_id" value="">

      <div class="form-group">
        <label class="form-label">Your Rating</label>
        <select name="rating" class="form-control">
          <option value="5">★★★★★ - Excellent 5 Stars</option>
          <option value="4">★★★★☆ - Very Good 4 Stars</option>
          <option value="3">★★★☆☆ - Average 3 Stars</option>
          <option value="2">★★☆☆☆ - Poor 2 Stars</option>
          <option value="1">★☆☆☆☆ - Bad 1 Star</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label">Review in English</label>
        <textarea name="comment_en" class="form-control" rows="3" placeholder="How was the freshness and taste of the produce?"></textarea>
      </div>

      <div class="form-group">
        <label class="form-label">விமர்சனம் (தமிழ் - விருப்பத்தேர்வு)</label>
        <textarea name="comment_ta" class="form-control" rows="2" placeholder="பொருட்களின் தரம் மற்றும் சுவை எப்படி இருந்தது?"></textarea>
      </div>

      <button type="submit" class="btn btn-primary" style="width: 100%;">
        Submit Verified Review
      </button>
    </form>
  </div>
</div>

<script>
function openReviewModal(farmerId, farmName) {
  document.getElementById('modal-farmer-id').value = farmerId;
  document.getElementById('review-farm-title').textContent = `Review for ${farmName}`;
  document.getElementById('review-modal').classList.add('open');
}

async function submitReview(e) {
  e.preventDefault();
  const formData = new FormData(document.getElementById('review-form'));

  try {
    const res = await fetch('/api/reviews/submit', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      AgrivaApp.showToast('success', 'Thank you!', data.message);
      document.getElementById('review-modal').classList.remove('open');
    } else {
      AgrivaApp.showToast('error', 'Error', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
