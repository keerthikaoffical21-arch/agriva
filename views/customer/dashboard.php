<?php
require_once __DIR__ . '/../layout/header.php';

use Agriva\Core\Auth;
use Agriva\Models\Order;

$user = Auth::user();
$customerId = $user['customer_profile']['id'] ?? 0;
$recentOrders = Order::getByCustomer($customerId);
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <!-- Welcome Banner -->
  <div class="card" style="background: linear-gradient(135deg, var(--color-primary-dark) 0%, var(--color-primary) 100%); color: #ffffff; margin-bottom: 2.5rem; padding: 2.5rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1.5rem;">
    <div>
      <span class="badge" style="background: rgba(255, 255, 255, 0.2); color: #fef08a; margin-bottom: 0.75rem;">
        CUSTOMER PORTAL
      </span>
      <h1 style="font-size: 2.2rem; font-weight: 800; margin-bottom: 0.5rem;">
        Vanakkam, <?= htmlspecialchars($user['full_name']) ?>! 🌿
      </h1>
      <p style="color: rgba(255, 255, 255, 0.85); font-size: 1rem;">
        <?= htmlspecialchars($user['customer_profile']['default_address'] ?? 'Coimbatore, Tamil Nadu') ?>
      </p>
    </div>
    <div style="display: flex; gap: 1rem;">
      <a href="/catalog" class="btn btn-accent btn-lg">
        <i class="fa-solid fa-basket-shopping"></i> Order Fresh Produce
      </a>
      <a href="/customer/orders" class="btn btn-outline btn-lg" style="color: #ffffff; border-color: rgba(255, 255, 255, 0.5);">
        <i class="fa-solid fa-box"></i> View All Orders
      </a>
    </div>
  </div>

  <!-- Recent Orders Grid -->
  <div style="margin-bottom: 3rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
      <h2 style="font-size: 1.5rem; font-weight: 800;">Recent Farm Orders</h2>
      <a href="/customer/orders" style="font-weight: 700; color: var(--color-primary);">See All Orders →</a>
    </div>

    <?php if (empty($recentOrders)): ?>
      <div class="card" style="text-align: center; padding: 3rem 1.5rem;">
        <i class="fa-solid fa-box-open fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
        <h3 style="font-weight: 700; margin-bottom: 0.5rem;">No orders placed yet</h3>
        <p style="color: var(--color-text-muted); margin-bottom: 1.5rem;">Explore our farmer catalog to place your first direct harvest order.</p>
        <a href="/catalog" class="btn btn-primary">Browse Fresh Catalog</a>
      </div>
    <?php else: ?>
      <div class="grid grid-cols-2" style="gap: 1.5rem;">
        <?php foreach (array_slice($recentOrders, 0, 4) as $ord): ?>
          <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--color-border); padding-bottom: 0.75rem;">
              <div>
                <span style="font-weight: 800; font-size: 1.05rem;"><?= htmlspecialchars($ord['order_number']) ?></span>
                <div style="font-size: 0.8rem; color: var(--color-text-muted);"><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></div>
              </div>
              <span class="badge <?= $ord['order_status'] === 'completed' ? 'badge-success' : ($ord['order_status'] === 'out_for_delivery' ? 'badge-warning' : 'badge-primary') ?>">
                <?= ucfirst(str_replace('_', ' ', $ord['order_status'])) ?>
              </span>
            </div>

            <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem; overflow-x: auto;">
              <?php foreach ($ord['preview_items'] as $it): ?>
                <img src="<?= htmlspecialchars($it['image_url']) ?>" title="<?= htmlspecialchars($it['product_title_en']) ?> (<?= $it['quantity'] ?> <?= $it['unit'] ?>)" style="width: 50px; height: 50px; border-radius: var(--radius-sm); object-fit: cover; border: 1px solid var(--color-border);">
              <?php endforeach; ?>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto; padding-top: 0.75rem; border-top: 1px solid var(--color-border);">
              <div>
                <span style="font-size: 0.8rem; color: var(--color-text-muted);">Total Paid:</span>
                <span style="font-size: 1.15rem; font-weight: 800; color: var(--color-primary); margin-left: 0.3rem;">₹<?= number_format($ord['total_amount'], 2) ?></span>
              </div>
              <a href="/orders/<?= $ord['id'] ?>" class="btn btn-outline btn-sm">
                Track Live Order <i class="fa-solid fa-arrow-right"></i>
              </a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
