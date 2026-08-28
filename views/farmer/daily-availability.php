<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div class="container" style="padding: 3rem 1.5rem;">
  <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
    <div>
      <span class="badge badge-primary" style="margin-bottom: 0.5rem;">FARMER INVENTORY ENGINE</span>
      <h1 style="font-size: 2.2rem; font-weight: 800; color: var(--color-text-main);">
        Today's Harvest Availability & Daily Pricing
      </h1>
      <p style="color: var(--color-text-muted);">
        Update today's harvest price, available quantities, and harvest time. Historic order records remain 100% preserved.
      </p>
    </div>

    <div style="background: var(--color-surface); border: 1.5px solid var(--color-border); padding: 0.6rem 1.25rem; border-radius: var(--radius-md); font-weight: 700;">
      <i class="fa-regular fa-calendar-check" style="color: var(--color-primary);"></i> Today: <?= date('d F Y') ?>
    </div>
  </div>

  <!-- Navigation Quick Tabs -->
  <div style="display: flex; gap: 0.75rem; border-bottom: 2px solid var(--color-border); margin-bottom: 2rem; overflow-x: auto;">
    <a href="/farmer/dashboard" class="btn btn-sm btn-outline">Overview</a>
    <a href="/farmer/daily-availability" class="btn btn-sm btn-primary">Daily Availability & Price Engine</a>
    <a href="/farmer/products" class="btn btn-sm btn-outline">Manage Products Catalog</a>
    <a href="/farmer/orders" class="btn btn-sm btn-outline">Incoming Orders</a>
    <a href="/farmer/settlements" class="btn btn-sm btn-outline">Settlement Ledger</a>
  </div>

  <!-- Produce Daily Update Table -->
  <div class="data-table-wrap" style="box-shadow: var(--shadow-sm); margin-bottom: 3rem;">
    <table class="data-table">
      <thead>
        <tr>
          <th style="width: 280px;">Produce Item</th>
          <th>Base Price</th>
          <th>Today's Price (₹)</th>
          <th>Today's Harvest Qty</th>
          <th>Remaining Stock</th>
          <th>Available Today?</th>
          <th>Harvest Notes</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($products as $prod): ?>
          <tr id="row-<?= $prod['id'] ?>">
            <td>
              <div style="display: flex; align-items: center; gap: 0.75rem;">
                <img src="<?= htmlspecialchars($prod['image_url']) ?>" style="width: 50px; height: 50px; border-radius: var(--radius-sm); object-fit: cover;">
                <div>
                  <div style="font-weight: 700; font-size: 0.95rem;"><?= htmlspecialchars($prod['title_en']) ?></div>
                  <div style="font-size: 0.8rem; color: var(--color-text-muted);"><?= htmlspecialchars($prod['title_ta']) ?> (<?= htmlspecialchars($prod['unit_value']) ?>)</div>
                </div>
              </div>
            </td>
            <td>₹<?= number_format($prod['base_price'], 2) ?></td>
            <td>
              <input type="number" step="0.5" id="price-<?= $prod['id'] ?>" class="form-control" style="width: 90px; padding: 0.4rem 0.6rem; font-weight: 700;" value="<?= $prod['today_price'] ?>">
            </td>
            <td>
              <input type="number" step="1" id="qty-<?= $prod['id'] ?>" class="form-control" style="width: 85px; padding: 0.4rem 0.6rem; font-weight: 700;" value="<?= $prod['today_available_qty'] ?>">
            </td>
            <td>
              <span class="badge <?= $prod['today_remaining_qty'] > 0 ? 'badge-success' : 'badge-danger' ?>">
                <?= $prod['today_remaining_qty'] ?> <?= htmlspecialchars($prod['unit']) ?>
              </span>
            </td>
            <td>
              <label style="display: flex; align-items: center; gap: 0.4rem; cursor: pointer;">
                <input type="checkbox" id="avail-<?= $prod['id'] ?>" <?= $prod['is_available_today'] ? 'checked' : '' ?>>
                <span style="font-size: 0.85rem; font-weight: 600;">In Stock</span>
              </label>
            </td>
            <td>
              <input type="text" id="notes-<?= $prod['id'] ?>" class="form-control" style="width: 170px; padding: 0.4rem 0.6rem; font-size: 0.85rem;" value="<?= htmlspecialchars($prod['harvest_time_notes'] ?? 'Harvested Fresh Today') ?>">
            </td>
            <td>
              <button type="button" class="btn btn-primary btn-sm" onclick="saveDailyAvailability(<?= $prod['id'] ?>)">
                <i class="fa-solid fa-floppy-disk"></i> Update
              </button>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
async function saveDailyAvailability(productId) {
  const price = document.getElementById(`price-${productId}`).value;
  const qty = document.getElementById(`qty-${productId}`).value;
  const isAvail = document.getElementById(`avail-${productId}`).checked ? 1 : 0;
  const notes = document.getElementById(`notes-${productId}`).value;

  const payload = new URLSearchParams();
  payload.append('product_id', productId);
  payload.append('daily_price', price);
  payload.append('available_qty', qty);
  payload.append('is_available', isAvail);
  payload.append('harvest_time_notes', notes);

  try {
    const res = await fetch('/api/products/daily-availability', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: payload.toString()
    });

    const data = await res.json();
    if (data.success) {
      AgrivaApp.showToast('success', 'Daily Inventory Saved!', data.message);
    } else {
      AgrivaApp.showToast('error', 'Update Failed', data.message);
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
