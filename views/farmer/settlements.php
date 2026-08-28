<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
    <div>
      <h1 style="font-size: 2rem; font-weight: 800;">Farmer Financial Settlement Ledger</h1>
      <p style="color: var(--color-text-muted);">Transparent records of sales earnings, platform commission deductions, and payout status.</p>
    </div>
  </div>

  <!-- Navigation Quick Tabs -->
  <div style="display: flex; gap: 0.75rem; border-bottom: 2px solid var(--color-border); margin-bottom: 2rem; overflow-x: auto;">
    <a href="/farmer/dashboard" class="btn btn-sm btn-outline">Overview</a>
    <a href="/farmer/daily-availability" class="btn btn-sm btn-outline">Daily Availability & Price Engine</a>
    <a href="/farmer/products" class="btn btn-sm btn-outline">Manage Products Catalog</a>
    <a href="/farmer/orders" class="btn btn-sm btn-outline">Incoming Orders</a>
    <a href="/farmer/settlements" class="btn btn-sm btn-primary">Settlement Ledger</a>
  </div>

  <!-- Settlement Table -->
  <?php if (empty($settlements)): ?>
    <div class="card" style="text-align: center; padding: 4rem 2rem;">
      <i class="fa-solid fa-receipt fa-3x" style="color: var(--color-text-light); margin-bottom: 1rem;"></i>
      <h3 style="font-weight: 700;">No settlement records yet</h3>
      <p style="color: var(--color-text-muted);">Payout records are created automatically when orders are placed.</p>
    </div>
  <?php else: ?>
    <div class="data-table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sub-Order</th>
            <th>Order Date</th>
            <th>Gross Sales</th>
            <th>AGRIVA Fee (5%)</th>
            <th>Net Farmer Payout</th>
            <th>Payout Method</th>
            <th>Status</th>
            <th>Reference / Notes</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($settlements as $st): ?>
            <tr>
              <td><strong><?= htmlspecialchars($st['sub_order_number']) ?></strong></td>
              <td><?= date('d M Y, h:i A', strtotime($st['order_date'])) ?></td>
              <td>₹<?= number_format($st['gross_amount'], 2) ?></td>
              <td style="color: var(--color-danger);">-₹<?= number_format($st['platform_commission'], 2) ?></td>
              <td style="font-weight: 800; color: var(--color-primary); font-size: 1.05rem;">
                ₹<?= number_format($st['net_payout'], 2) ?>
              </td>
              <td><?= strtoupper($st['payout_method']) ?></td>
              <td>
                <span class="badge <?= $st['status'] === 'settled' ? 'badge-success' : 'badge-warning' ?>">
                  <?= ucfirst(str_replace('_', ' ', $st['status'])) ?>
                </span>
              </td>
              <td style="font-size: 0.82rem; color: var(--color-text-muted);">
                <?= htmlspecialchars($st['payout_reference'] ?: $st['notes']) ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
